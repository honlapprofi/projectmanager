<?php

declare(strict_types=1);

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Enums\TaskApprovalState;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Templates\Models\ProjectTemplate;
use App\Modules\Workspaces\Models\Workspace;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    Notification::fake();
    Mail::fake();
});

/**
 * A seedelt oszlopok: 0 = Új (alap), 1 = Folyamatban, 2 = Kész.
 */
function columnAt(int $index): TaskStatus
{
    return TaskStatus::query()->ordered()->get()[$index];
}

it('removes an empty column from one project only', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $other = projectWith([$staff]);
    $inProgress = columnAt(1);

    $this->actingAs($staff)->delete(route('projects.columns.destroy', [$project, $inProgress]))
        ->assertSessionHasNoErrors()->assertRedirect();

    expect($project->refresh()->hiddenStatusIds())->toBe([$inProgress->id])
        ->and($other->refresh()->hiddenStatusIds())->toBe([]);

    $this->actingAs($staff)->get(route('projects.show', $project))
        ->assertInertia(fn (Assert $page) => $page
            ->has('statuses', 2)
            ->where('statuses.0.id', columnAt(0)->id)
            ->where('statuses.1.id', columnAt(2)->id)
            ->where('project.hidden_status_ids', [$inProgress->id]));

    $this->actingAs($staff)->get(route('projects.show', $other))
        ->assertInertia(fn (Assert $page) => $page->has('statuses', 3));
});

it('moves the tasks of a deleted column to the chosen column', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $new = columnAt(0);
    $done = columnAt(2);
    $task = Task::factory()->for($project)->create(['status_id' => $new->id, 'completed_at' => null]);
    $subtask = Task::factory()->for($project)->create(['status_id' => $new->id, 'parent_id' => $task->id]);
    $elsewhere = Task::factory()->for(projectWith([$staff]))->create(['status_id' => $new->id]);

    $this->actingAs($staff)->delete(route('projects.columns.destroy', [$project, $new]))
        ->assertSessionHasErrors('move_to_status_id');
    expect($project->refresh()->hiddenStatusIds())->toBe([]);

    $this->actingAs($staff)->delete(route('projects.columns.destroy', [$project, $new]), [
        'move_to_status_id' => $new->id,
    ])->assertSessionHasErrors('move_to_status_id');

    $this->actingAs($staff)->delete(route('projects.columns.destroy', [$project, $new]), [
        'move_to_status_id' => $done->id,
    ])->assertSessionHasNoErrors();

    expect($task->refresh()->status_id)->toBe($done->id)
        ->and($task->completed_at)->not->toBeNull()
        ->and($subtask->refresh()->status_id)->toBe($done->id)
        ->and($elsewhere->refresh()->status_id)->toBe($new->id)
        ->and($project->refresh()->hiddenStatusIds())->toBe([$new->id]);
});

it('keeps at least one column and lets only project managers delete columns', function (): void {
    $staff = staff();
    $client = client();
    $project = projectWith([$staff, $client]);

    $this->actingAs($client)->delete(route('projects.columns.destroy', [$project, columnAt(1)]))->assertForbidden();
    $this->actingAs(staff())->delete(route('projects.columns.destroy', [$project, columnAt(1)]))->assertForbidden();

    $this->actingAs($staff)->delete(route('projects.columns.destroy', [$project, columnAt(1)]))->assertSessionHasNoErrors();
    $this->actingAs($staff)->delete(route('projects.columns.destroy', [$project, columnAt(2)]))->assertSessionHasNoErrors();
    $this->actingAs($staff)->delete(route('projects.columns.destroy', [$project, columnAt(0)]))->assertSessionHasErrors('status');

    expect($project->refresh()->visibleStatusIds())->toBe([columnAt(0)->id]);
});

it('uses the first visible column for new tasks when the default one is deleted', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $project->forceFill(['hidden_status_ids' => [columnAt(0)->id]])->save();

    $this->actingAs($staff)->get(route('projects.show', $project))
        ->assertInertia(fn (Assert $page) => $page
            ->where('statuses.0.id', columnAt(1)->id)
            ->where('statuses.0.is_default', true)
            ->where('statuses.1.is_default', false));

    // Elrejtett oszlopba nem lehet feladatot tenni.
    $this->actingAs($staff)->post(route('projects.tasks.store', $project), [
        'title' => 'Új feladat', 'status_id' => columnAt(0)->id, 'priority' => 'normal',
    ])->assertSessionHasErrors('status_id');

    $task = Task::factory()->for($project)->create(['status_id' => columnAt(1)->id]);
    $this->actingAs($staff)->patch(route('tasks.status', $task), ['status_id' => columnAt(0)->id])
        ->assertSessionHasErrors('status_id');
    $this->actingAs($staff)->patch(route('tasks.move', $task), ['status_id' => columnAt(0)->id, 'index' => 0])
        ->assertSessionHasErrors('status_id');

    expect($project->defaultStatus()->id)->toBe(columnAt(1)->id);
});

it('restores columns on the project form but only hides empty ones there', function (): void {
    $admin = admin();
    $project = projectWith([$admin]);
    $project->forceFill(['hidden_status_ids' => [columnAt(1)->id]])->save();
    Task::factory()->for($project)->create(['status_id' => columnAt(2)->id]);

    $payload = [
        'workspace_id' => $project->workspace_id,
        'name' => $project->name,
        'color' => $project->color,
        'member_ids' => [$admin->id],
    ];

    $this->actingAs($admin)->put(route('projects.update', $project), $payload + ['hidden_status_ids' => [columnAt(2)->id]])
        ->assertSessionHasErrors('hidden_status_ids');

    $this->actingAs($admin)->put(route('projects.update', $project), $payload + [
        'hidden_status_ids' => [columnAt(0)->id, columnAt(1)->id, columnAt(2)->id],
    ])->assertSessionHasErrors('hidden_status_ids');

    $this->actingAs($admin)->put(route('projects.update', $project), $payload + ['hidden_status_ids' => []])
        ->assertSessionHasNoErrors();

    expect($project->refresh()->hiddenStatusIds())->toBe([]);

    $this->actingAs($admin)->get(route('projects.edit', $project))
        ->assertInertia(fn (Assert $page) => $page->where('statusTaskCounts.'.columnAt(2)->id, 1));
});

it('carries hidden columns through project templates', function (): void {
    $staff = staff();
    $inProgress = columnAt(1);

    $this->actingAs($staff)->post(route('project-templates.store'), [
        'name' => 'Karbantartás egyszerűen',
        'color' => '#22c55e',
        'hidden_status_ids' => [$inProgress->id],
        'tasks' => [
            ['title' => 'Frissítések', 'priority' => 'normal', 'status_id' => $inProgress->id],
        ],
    ])->assertSessionHasNoErrors();

    $template = ProjectTemplate::query()->where('name', 'Karbantartás egyszerűen')->sole();
    expect($template->hiddenStatusIds())->toBe([$inProgress->id]);

    // Az űrlap nem küldi: a sablon elrejtett oszlopai érvényesek.
    $this->actingAs($staff)->post(route('projects.store'), [
        'workspace_id' => Workspace::factory()->create()->id,
        'name' => 'Ügyfél karbantartás',
        'color' => '#22c55e',
        'member_ids' => [],
        'template_id' => $template->id,
    ])->assertSessionHasNoErrors();

    $project = Project::query()->where('name', 'Ügyfél karbantartás')->sole();
    $task = $project->tasks()->sole();

    expect($project->hiddenStatusIds())->toBe([$inProgress->id])
        // Az elrejtett oszlop helyett a legközelebbi látható (itt az alap).
        ->and($task->status_id)->toBe(columnAt(0)->id);

    $this->actingAs($staff)->post(route('projects.save-as-template', $project))->assertSessionHasNoErrors();

    expect(ProjectTemplate::query()->latest('id')->firstOrFail()->hiddenStatusIds())->toBe([$inProgress->id]);
});

it('sends approval decisions to a visible column', function (): void {
    $staff = staff();
    $client = client();
    $project = projectWith([$staff, $client]);
    $project->forceFill(['hidden_status_ids' => [columnAt(1)->id]])->save();
    $task = Task::factory()->for($project)->create(['status_id' => columnAt(0)->id]);
    $task->forceFill([
        'approval_state' => TaskApprovalState::Requested,
        'approval_requested_at' => now(),
        'approval_requested_by' => $staff->id,
    ])->save();

    $this->actingAs($client)->post(route('tasks.approval.decide', $task), [
        'decision' => 'changes',
        'reason' => 'Más színt kérek.',
    ])->assertSessionHasNoErrors();

    expect($task->refresh()->status_id)->toBe(columnAt(0)->id)
        ->and($task->approval_state)->toBe(TaskApprovalState::ChangesRequested);
});
