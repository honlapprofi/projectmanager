<?php

declare(strict_types=1);

use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;

function taskPayload(array $overrides = []): array
{
    return $overrides + [
        'title' => 'Arculati kézikönyv átnézése',
        'description' => 'Színek, betűtípusok',
        'status_id' => TaskStatus::defaultStatus()->id,
        'priority' => 'high',
        'start_date' => null,
        'due_date' => '2026-12-20',
        'assignee_ids' => [],
        'parent_id' => null,
    ];
}

it('lets project members create tasks with assignees', function (): void {
    $staff = staff();
    $colleague = staff();
    $project = projectWith([$staff, $colleague]);

    $this->actingAs($staff)->post(route('projects.tasks.store', $project), taskPayload(['assignee_ids' => [$colleague->id]]))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $task = $project->tasks()->firstOrFail();
    expect($task->title)->toBe('Arculati kézikönyv átnézése')
        ->and($task->created_by)->toBe($staff->id)
        ->and($task->assignees->pluck('id')->all())->toBe([$colleague->id])
        ->and($task->priority->value)->toBe('high');
});

it('rejects assignees who are not project members', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);

    $this->actingAs($staff)->post(route('projects.tasks.store', $project), taskPayload(['assignee_ids' => [staff()->id]]))
        ->assertSessionHasErrors('assignee_ids.0');
});

it('rejects a parent task from another project', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $foreign = Task::factory()->for(projectWith([$staff]))->create();

    $this->actingAs($staff)->post(route('projects.tasks.store', $project), taskPayload(['parent_id' => $foreign->id]))
        ->assertSessionHasErrors('parent_id');
});

it('supports subtasks within the same project', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $parent = Task::factory()->for($project)->create();

    $this->actingAs($staff)->post(route('projects.tasks.store', $project), taskPayload(['parent_id' => $parent->id]))
        ->assertSessionHasNoErrors();

    expect($parent->subtasks()->count())->toBe(1);
});

it('keeps clients read only', function (): void {
    $client = client();
    $project = projectWith([staff(), $client]);
    $task = Task::factory()->for($project)->create();

    $this->actingAs($client)->get(route('tasks.show', $task))->assertOk();
    $this->actingAs($client)->post(route('projects.tasks.store', $project), taskPayload())->assertForbidden();
    $this->actingAs($client)->put(route('tasks.update', $task), taskPayload())->assertForbidden();
    $this->actingAs($client)->patch(route('tasks.status', $task), ['status_id' => $task->status_id])->assertForbidden();
    $this->actingAs($client)->delete(route('tasks.destroy', $task))->assertForbidden();
});

it('hides tasks of foreign projects', function (): void {
    $task = Task::factory()->for(projectWith([staff()]))->create();

    $this->actingAs(staff())->get(route('tasks.show', $task))->assertForbidden();
});

it('sets and clears the completion time when the status changes', function (): void {
    $staff = staff();
    $task = Task::factory()->for(projectWith([$staff]))->create();
    $done = TaskStatus::query()->where('is_completed', true)->firstOrFail();

    $this->actingAs($staff)->patch(route('tasks.status', $task), ['status_id' => $done->id])->assertRedirect();
    expect($task->fresh()->completed_at)->not->toBeNull();

    $this->actingAs($staff)->patch(route('tasks.status', $task), ['status_id' => TaskStatus::defaultStatus()->id]);
    expect($task->fresh()->completed_at)->toBeNull();
});

it('updates a task and records the editor', function (): void {
    $owner = staff();
    $editor = staff();
    $task = Task::factory()->for(projectWith([$owner, $editor]))->create();

    $this->actingAs($editor)->put(route('tasks.update', $task), taskPayload(['title' => 'Módosított cím']))
        ->assertSessionHasNoErrors();

    expect($task->fresh())
        ->title->toBe('Módosított cím')
        ->updated_by->toBe($editor->id);
});

it('soft deletes tasks', function (): void {
    $staff = staff();
    $task = Task::factory()->for(projectWith([$staff]))->create();

    $this->actingAs($staff)->delete(route('tasks.destroy', $task))->assertRedirect();

    $this->assertSoftDeleted($task);
});

it('filters and sorts the task list', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $mine = Task::factory()->for($project)->create(['title' => 'Enyém', 'due_date' => now()->subDays(2)->toDateString()]);
    $mine->assignees()->sync([$staff->id]);
    Task::factory()->for($project)->create(['title' => 'Másé', 'due_date' => now()->addDays(20)->toDateString()]);

    $this->actingAs($staff)->get(route('projects.show', ['project' => $project, 'view' => 'list', 'assignee' => 'me']))
        ->assertInertia(fn ($page) => $page->has('tasks.data', 1)->where('tasks.data.0.title', 'Enyém'));

    $this->actingAs($staff)->get(route('projects.show', ['project' => $project, 'view' => 'list', 'due' => 'overdue']))
        ->assertInertia(fn ($page) => $page->has('tasks.data', 1)->where('tasks.data.0.title', 'Enyém'));

    $this->actingAs($staff)->get(route('projects.show', ['project' => $project, 'view' => 'list', 'sort' => 'due_date', 'direction' => 'desc']))
        ->assertInertia(fn ($page) => $page->where('tasks.data.0.title', 'Másé'));
});

it('ignores unknown sort columns', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    Task::factory()->for($project)->create();

    $this->actingAs($staff)->get(route('projects.show', ['project' => $project, 'sort' => 'password; drop table users']))
        ->assertOk();
});

it('serializes nested task relations without a data wrapper', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $task = Task::factory()->for($project)->create();
    $task->assignees()->attach($staff->id);

    $this->actingAs($staff)->get(route('tasks.show', $task))
        ->assertInertia(fn ($page) => $page
            ->where('task.project.id', $project->id)
            ->where('task.status.id', $task->status_id)
            ->where('task.assignees.0.id', $staff->id));

});
