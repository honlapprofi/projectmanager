<?php

declare(strict_types=1);

use App\Modules\Projects\Actions\DeleteProject;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Actions\DeleteTask;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Users\Actions\DeleteUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

function trashTask(Task $task): Task
{
    app(DeleteTask::class)->handle($task);

    return $task;
}

it('restores a task with the subtasks deleted together with it, but not the ones deleted earlier', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $task = Task::factory()->for($project)->create();
    $earlier = Task::factory()->for($project)->create(['parent_id' => $task->id]);
    $together = Task::factory()->for($project)->create(['parent_id' => $task->id]);
    trashTask($earlier);
    trashTask($task);

    $this->actingAs($staff)->get(route('trash.index'))
        ->assertInertia(fn ($page) => $page->component('Trash')->has('items.data', 1)->where('items.data.0.id', $task->id));

    $this->actingAs($staff)->post(route('trash.restore', ['tasks', $task->id]))->assertRedirect();

    expect($task->fresh()->trashed())->toBeFalse()
        ->and($together->fresh()->trashed())->toBeFalse()
        ->and($together->fresh()->trashed_via)->toBeNull()
        ->and($earlier->fresh()->trashed())->toBeTrue();
});

it('restores a task deleted together with several subtasks', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $task = Task::factory()->for($project)->create();
    $children = Task::factory()->for($project)->count(3)->create(['parent_id' => $task->id]);
    trashTask($task);

    $this->actingAs($staff)->post(route('trash.restore', ['tasks', $task->id]))->assertRedirect();

    expect(Task::query()->whereKey([$task->id, ...$children->modelKeys()])->count())->toBe(4);
});

it('lists and restores when there are several items of every type', function (): void {
    $admin = admin();
    $projects = collect([projectWith([$admin]), projectWith([$admin])]);
    $tasks = $projects->map(fn (Project $project): Task => trashTask(Task::factory()->for($project)->create()));
    $kept = collect([projectWith([$admin]), projectWith([$admin])]);
    $kept->each(function (Project $project): void {
        Task::factory()->for($project)->count(2)->create();
        app(DeleteProject::class)->handle($project);
        $project->workspace->delete();
    });
    $users = collect([staff(), staff()])->each(fn ($user) => app(DeleteUser::class)->handle($user));

    foreach (['tasks', 'projects', 'workspaces', 'users'] as $type) {
        $this->actingAs($admin)->get(route('trash.index', ['type' => $type]))->assertOk()
            ->assertInertia(fn ($page) => $page->has('items.data', 2));
    }

    foreach ([['tasks', $tasks], ['workspaces', $kept->map->workspace], ['projects', $kept], ['users', $users]] as [$type, $items]) {
        foreach ($items as $item) {
            $this->actingAs($admin)->post(route('trash.restore', [$type, $item->id]))->assertRedirect();
            expect($item->fresh()->trashed())->toBeFalse();
        }
    }
});

it('puts a restored task into a visible column when its column was hidden meanwhile', function (): void {
    $admin = admin();
    $project = projectWith([$admin]);
    $status = TaskStatus::query()->where('is_default', false)->where('is_completed', false)->firstOrFail();
    $task = trashTask(Task::factory()->for($project)->create(['status_id' => $status->id]));
    $project->forceFill(['hidden_status_ids' => [$status->id]])->save();

    $this->actingAs($admin)->post(route('trash.restore', ['tasks', $task->id]))->assertRedirect();

    expect($project->fresh()->isStatusVisible($task->fresh()->status_id))->toBeTrue();
});

it('restores a project with its workspace and only the tasks deleted with it', function (): void {
    $admin = admin();
    $project = projectWith([$admin]);
    $old = trashTask(Task::factory()->for($project)->create());
    $task = Task::factory()->for($project)->create();
    app(DeleteProject::class)->handle($project);
    $project->workspace->delete();

    $this->actingAs($admin)->post(route('trash.restore', ['projects', $project->id]))->assertRedirect();

    expect($project->fresh()->trashed())->toBeFalse()
        ->and($project->fresh()->workspace->trashed())->toBeFalse()
        ->and($task->fresh()->trashed())->toBeFalse()
        ->and($old->fresh()->trashed())->toBeTrue();
});

it('restores a user in a suspended state', function (): void {
    $user = staff();
    app(DeleteUser::class)->handle($user);

    $this->actingAs(admin())->post(route('trash.restore', ['users', $user->id]))->assertRedirect();

    expect($user->fresh()->trashed())->toBeFalse()->and($user->fresh()->is_active)->toBeFalse();
});

it('does not restore a user whose email belongs to another account meanwhile', function (): void {
    $old = staff(['email' => 'anna@example.com']);
    app(DeleteUser::class)->handle($old);
    $new = staff(['name' => 'Új Anna', 'email' => 'anna@example.com']);
    $restore = fn () => $this->actingAs(admin())->post(route('trash.restore', ['users', $old->id]))->assertRedirect();

    $restore();
    expect($old->fresh()->trashed())->toBeTrue()
        ->and($new->fresh()->is_active)->toBeTrue()
        ->and(session('inertia.flash_data.toast.message'))->toContain('anna@example.com')->toContain('Új Anna');

    // Ha a masik fiok cimet kap, a visszaallitas mar megy.
    $new->update(['email' => 'uj.anna@example.com']);
    $restore();
    expect($old->fresh()->trashed())->toBeFalse();
});

it('shows staff only the tasks they could delete', function (): void {
    $staff = staff();
    $project = projectWith([staff(), $staff]);
    $foreign = trashTask(Task::factory()->for($project)->create());
    $own = Task::factory()->for($project)->create();
    DB::table('tasks')->where('id', $own->id)->update(['created_by' => $staff->id]);
    trashTask($own->fresh());

    $this->actingAs($staff)->get(route('trash.index'))
        ->assertInertia(fn ($page) => $page->has('tabs', 1)->has('items.data', 1)->where('items.data.0.id', $own->id)->where('canPurge', false));
    $this->actingAs($staff)->post(route('trash.restore', ['tasks', $foreign->id]))->assertNotFound();
    $this->actingAs($staff)->get(route('trash.index', ['type' => 'projects']))->assertForbidden();
    $this->actingAs($staff)->post(route('trash.restore', ['projects', $project->id]))->assertForbidden();
    $this->actingAs($staff)->delete(route('trash.destroy', ['tasks', $own->id]))->assertForbidden();
});

it('is hidden from clients', function (): void {
    $this->actingAs(client())->get(route('trash.index'))->assertForbidden();
});

it('purges a project with every task and attached file', function (): void {
    Storage::fake('private');
    $admin = admin();
    $project = projectWith([$admin]);
    $task = Task::factory()->for($project)->create();
    Storage::disk('private')->put('attachments/x.txt', 'x');
    DB::table('task_attachments')->insert([
        'task_id' => $task->id, 'user_id' => $admin->id, 'disk' => 'private', 'path' => 'attachments/x.txt',
        'original_name' => 'x.txt', 'mime_type' => 'text/plain', 'size' => 1, 'checksum' => str_repeat('a', 64),
        'created_at' => now(), 'updated_at' => now(),
    ]);
    app(DeleteProject::class)->handle($project);

    $this->actingAs($admin)->delete(route('trash.destroy', ['workspaces', $project->workspace_id]))->assertNotFound();
    $this->actingAs($admin)->delete(route('trash.destroy', ['projects', $project->id]))->assertRedirect();

    expect(Project::withTrashed()->find($project->id))->toBeNull()
        ->and(Task::withTrashed()->find($task->id))->toBeNull();
    Storage::disk('private')->assertMissing('attachments/x.txt');
});

it('does not purge live items, users or a workspace that still has projects', function (): void {
    $admin = admin();
    $project = projectWith([$admin]);
    $user = staff();
    $user->delete();
    app(DeleteProject::class)->handle($project);
    $project->workspace->delete();

    $live = Task::factory()->for(projectWith([$admin]))->create();
    $this->actingAs($admin)->delete(route('trash.destroy', ['tasks', $live->id]))->assertNotFound();
    $this->actingAs($admin)->delete(route('trash.destroy', ['users', $user->id]))->assertForbidden();
    $this->actingAs($admin)->delete(route('trash.destroy', ['workspaces', $project->workspace_id]))->assertRedirect();

    expect($project->workspace()->withTrashed()->exists())->toBeTrue();
});

it('stops a timer running on a deleted task, so the pages keep working', function (): void {
    $staff = staff();
    $task = Task::factory()->for(projectWith([$staff]))->create();
    $this->actingAs($staff)->post(route('tasks.timer.start', $task));
    trashTask($task);

    expect(DB::table('time_entries')->whereNull('ended_at')->count())->toBe(0);
    $this->actingAs($staff)->get(route('dashboard'))->assertOk();
});
