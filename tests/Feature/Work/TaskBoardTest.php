<?php

declare(strict_types=1);

use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use Inertia\Testing\AssertableInertia as Assert;

it('reorders a task within its column', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $status = TaskStatus::defaultStatus();
    [$a, $b, $c] = collect([1, 2, 3])->map(fn (int $position) => Task::factory()->for($project)->create([
        'status_id' => $status->id,
        'position' => $position,
    ]))->all();

    $this->actingAs($staff)->patch(route('tasks.move', $c), ['status_id' => $status->id, 'index' => 0])
        ->assertSessionHasNoErrors();

    expect(Task::query()->whereKey([$a->id, $b->id, $c->id])->orderBy('position')->pluck('id')->all())
        ->toBe([$c->id, $a->id, $b->id]);
});

it('moves a task to another status column', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $from = TaskStatus::defaultStatus();
    $to = TaskStatus::query()->whereKeyNot($from->id)->where('is_completed', false)->firstOrFail();
    $existing = Task::factory()->for($project)->create(['status_id' => $to->id, 'position' => 1]);
    $task = Task::factory()->for($project)->create(['status_id' => $from->id, 'position' => 1]);

    $this->actingAs($staff)->patch(route('tasks.move', $task), ['status_id' => $to->id, 'index' => 1])
        ->assertSessionHasNoErrors();

    expect($task->fresh()?->status_id)->toBe($to->id)
        ->and($task->fresh()?->position)->toBe(2)
        ->and($existing->fresh()?->position)->toBe(1);
});

it('completes a task when moved to a completed status', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $done = TaskStatus::query()->where('is_completed', true)->firstOrFail();
    $task = Task::factory()->for($project)->create();

    $this->actingAs($staff)->patch(route('tasks.move', $task), ['status_id' => $done->id, 'index' => 0]);

    expect($task->fresh()?->completed_at)->not->toBeNull();
});

it('forbids clients and archived projects from moving tasks', function (): void {
    $staff = staff();
    $client = client();
    $project = projectWith([$staff, $client]);
    $task = Task::factory()->for($project)->create();
    $payload = ['status_id' => TaskStatus::defaultStatus()->id, 'index' => 0];

    $this->actingAs($client)->patch(route('tasks.move', $task), $payload)->assertForbidden();

    $project->forceFill(['archived_at' => now()])->save();
    $this->actingAs($staff)->patch(route('tasks.move', $task), $payload)->assertForbidden();
});

it('validates the move payload', function (): void {
    $staff = staff();
    $task = Task::factory()->for(projectWith([$staff]))->create();

    $this->actingAs($staff)->patch(route('tasks.move', $task), ['status_id' => 99999, 'index' => -1])
        ->assertSessionHasErrors(['status_id', 'index']);
});

it('renders the board view with all tasks including completed ones', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    Task::factory()->for($project)->count(2)->create();
    Task::factory()->for($project)->create([
        'status_id' => TaskStatus::query()->where('is_completed', true)->firstOrFail()->id,
        'completed_at' => now(),
    ]);

    $this->actingAs($staff)->get(route('projects.show', ['project' => $project, 'view' => 'board']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/Show')
            ->where('view', 'board')
            ->where('tasks', null)
            ->has('items', 3));
});

it('renders the calendar view limited to the month', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    Task::factory()->for($project)->create(['due_date' => '2026-03-10']);
    Task::factory()->for($project)->create(['due_date' => '2026-05-10']);

    $this->actingAs($staff)->get(route('projects.show', ['project' => $project, 'view' => 'calendar', 'month' => '2026-03']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('view', 'calendar')
            ->where('month', '2026-03')
            ->has('items', 1));
});

it('includes ranges passing through the month in the calendar view', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $through = Task::factory()->for($project)->create(['start_date' => '2026-01-05', 'due_date' => '2026-06-20']);
    Task::factory()->for($project)->create(['start_date' => '2026-01-05', 'due_date' => '2026-02-10']);

    $this->actingAs($staff)->get(route('projects.show', ['project' => $project, 'view' => 'calendar', 'month' => '2026-03']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('items', 1)
            ->where('items.0.id', $through->id));
});

it('opens the board view by default and for unknown views', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);

    $this->actingAs($staff)->get(route('projects.show', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('view', 'board')->has('items'));

    $this->actingAs($staff)->get(route('projects.show', ['project' => $project, 'view' => 'gantt', 'month' => 'nope']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('view', 'board')->has('items'));

    $this->actingAs($staff)->get(route('projects.show', ['project' => $project, 'view' => 'list']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('view', 'list')->where('items', null)->has('tasks.data'));
});
