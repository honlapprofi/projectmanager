<?php

declare(strict_types=1);

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Workspaces\Models\Workspace;
use Inertia\Testing\AssertableInertia as Assert;

function projectPayload(array $overrides = []): array
{
    return $overrides + [
        'workspace_id' => Workspace::factory()->create()->id,
        'name' => 'Weboldal relaunch',
        'description' => 'Új céges weboldal',
        'color' => '#6366f1',
        'start_date' => '2026-12-07',
        'due_date' => '2027-01-31',
        'member_ids' => [],
    ];
}

it('lets staff create projects and become owner and member', function (): void {
    $staff = staff();
    $colleague = staff();

    $this->actingAs($staff)->post(route('projects.store'), projectPayload(['member_ids' => [$colleague->id]]))
        ->assertRedirect();

    $project = Project::query()->where('name', 'Weboldal relaunch')->firstOrFail();
    expect($project->owner_id)->toBe($staff->id)
        ->and($project->created_by)->toBe($staff->id)
        ->and($project->members->pluck('id')->sort()->values()->all())->toBe(collect([$staff->id, $colleague->id])->sort()->values()->all());
});

it('does not let clients create projects', function (): void {
    $this->actingAs(client())->post(route('projects.store'), projectPayload())->assertForbidden();
    $this->actingAs(client())->get(route('projects.create'))->assertForbidden();
});

it('rejects a due date before the start date', function (): void {
    $this->actingAs(staff())->post(route('projects.store'), projectPayload(['start_date' => '2027-02-01', 'due_date' => '2027-01-01']))
        ->assertSessionHasErrors('due_date');
});

it('rejects clients as project owner', function (): void {
    $this->actingAs(admin())->post(route('projects.store'), projectPayload(['owner_id' => client()->id]))
        ->assertSessionHasErrors('owner_id');
});

it('only lists projects the user is a member of', function (): void {
    $user = client();
    projectWith([staff(), $user], ['name' => 'Látható']);
    projectWith([staff()], ['name' => 'Rejtett']);

    $this->actingAs($user)->get(route('projects.index'))
        ->assertInertia(fn ($page) => $page->component('projects/Index')
            ->has('projects.data', 1)
            ->where('projects.data.0.name', 'Látható'));
});

it('lets admins see every project', function (): void {
    projectWith([staff()]);
    projectWith([staff()]);

    $this->actingAs(admin())->get(route('projects.index'))
        ->assertInertia(fn ($page) => $page->has('projects.data', 2));
});

it('forbids opening a project the user is not a member of', function (): void {
    $project = projectWith([staff()]);

    $this->actingAs(staff())->get(route('projects.show', $project))->assertForbidden();
    $this->actingAs(client())->get(route('projects.show', $project))->assertForbidden();
});

it('shows the project with its tasks to members', function (): void {
    $member = client();
    $project = projectWith([staff(), $member]);
    Task::factory()->count(3)->for($project)->create();

    $this->actingAs($member)->get(route('projects.show', ['project' => $project, 'view' => 'list']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('projects/Show')
            ->has('tasks.data', 3)
            ->where('project.can.update', false));
});

it('lets only the owner or an admin edit the project', function (): void {
    $owner = staff();
    $member = staff();
    $project = projectWith([$owner, $member]);
    $payload = projectPayload(['workspace_id' => $project->workspace_id, 'name' => 'Átnevezve']);

    $this->actingAs($member)->put(route('projects.update', $project), $payload)->assertForbidden();
    $this->actingAs($owner)->put(route('projects.update', $project), $payload)->assertRedirect();

    expect($project->fresh()->name)->toBe('Átnevezve');
});

it('removes task assignments when a member is removed from the project', function (): void {
    $owner = staff();
    $leaving = staff();
    $project = projectWith([$owner, $leaving]);
    $task = Task::factory()->for($project)->create();
    $task->assignees()->sync([$leaving->id]);

    $this->actingAs($owner)->put(route('projects.update', $project), projectPayload([
        'workspace_id' => $project->workspace_id,
        'member_ids' => [$owner->id],
    ]))->assertRedirect();

    expect($task->assignees()->count())->toBe(0);
});

it('archives and restores a project and blocks task changes while archived', function (): void {
    $owner = staff();
    $project = projectWith([$owner]);
    $task = Task::factory()->for($project)->create();

    $this->actingAs($owner)->post(route('projects.archive', $project))->assertRedirect();
    expect($project->fresh()->isArchived())->toBeTrue();

    $this->actingAs($owner)->patch(route('tasks.status', $task), ['status_id' => $task->status_id])->assertForbidden();

    $this->actingAs($owner)->post(route('projects.restore', $project))->assertRedirect();
    expect($project->fresh()->isArchived())->toBeFalse();
});

it('only lets admins delete projects, softly', function (): void {
    $owner = staff();
    $project = projectWith([$owner]);

    $this->actingAs($owner)->delete(route('projects.destroy', $project))->assertForbidden();
    $this->actingAs(admin())->delete(route('projects.destroy', $project))->assertRedirect(route('projects.index'));

    $this->assertSoftDeleted($project);
});

it('saves custom status names per project and keeps the global names elsewhere', function (): void {
    $owner = staff();
    $project = projectWith([$owner]);
    $other = projectWith([$owner]);
    $status = TaskStatus::defaultStatus();
    $done = TaskStatus::query()->where('is_completed', true)->firstOrFail();

    $this->actingAs($owner)->put(route('projects.update', $project), projectPayload([
        'workspace_id' => $project->workspace_id,
        'member_ids' => [$owner->id],
        'status_names' => [$status->id => '  Beérkezett  ', $done->id => '', 999999 => 'Ismeretlen'],
    ]))->assertSessionHasNoErrors();

    expect($project->fresh()?->status_names)->toBe([$status->id => 'Beérkezett'])
        ->and($status->fresh()?->name)->not->toBe('Beérkezett');

    $task = Task::factory()->for($project)->create(['status_id' => $status->id]);

    $this->actingAs($owner)->get(route('projects.show', ['project' => $project, 'view' => 'board']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('statuses.0.name', 'Beérkezett')
            ->where('statuses.0.global_name', $status->name)
            ->where('items.0.status.name', 'Beérkezett'));

    $this->actingAs($owner)->get(route('tasks.show', $task))
        ->assertInertia(fn (Assert $page) => $page->where('task.status.name', 'Beérkezett'));

    $this->actingAs($owner)->get(route('projects.show', ['project' => $other, 'view' => 'board']))
        ->assertInertia(fn (Assert $page) => $page->where('statuses.0.name', $status->name));
});

it('restores the global status name when the custom name is cleared', function (): void {
    $owner = staff();
    $project = projectWith([$owner]);
    $status = TaskStatus::defaultStatus();
    $project->forceFill(['status_names' => [$status->id => 'Egyedi']])->save();

    $this->actingAs($owner)->put(route('projects.update', $project), projectPayload([
        'workspace_id' => $project->workspace_id,
        'member_ids' => [$owner->id],
        'status_names' => [$status->id => ''],
    ]))->assertSessionHasNoErrors();

    expect($project->fresh()?->status_names)->toBeNull()
        ->and($project->fresh()?->statusName($status))->toBe($status->name);
});

it('rejects overly long custom status names', function (): void {
    $owner = staff();
    $project = projectWith([$owner]);

    $this->actingAs($owner)->put(route('projects.update', $project), projectPayload([
        'workspace_id' => $project->workspace_id,
        'status_names' => [TaskStatus::defaultStatus()->id => str_repeat('a', 61)],
    ]))->assertSessionHasErrors('status_names.'.TaskStatus::defaultStatus()->id);
});
