<?php

declare(strict_types=1);

use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

it('groups my open tasks by due date', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-09 10:00', 'Europe/Budapest')); // szerda
    $me = staff();
    $project = projectWith([$me]);
    $make = function (?string $due) use ($project, $me): Task {
        $task = Task::factory()->for($project)->create(['due_date' => $due]);
        $task->assignees()->attach($me->id);

        return $task;
    };

    $overdue = $make('2026-12-01');
    $today = $make('2026-12-09');
    $week = $make('2026-12-13');
    $later = $make('2026-12-20');
    $none = $make(null);
    Task::factory()->for($project)->create(['due_date' => '2026-12-09']); // nem az enyém
    $done = $make('2026-12-09');
    $done->forceFill([
        'completed_at' => now(),
        'status_id' => TaskStatus::query()->where('is_completed', true)->firstOrFail()->id,
    ])->save();

    $this->actingAs($me)->get(route('tasks.mine'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/MyTasks')
            ->where('scope', 'assigned')
            ->where('groups.overdue.0.id', $overdue->id)
            ->has('groups.today', 1)
            ->where('groups.today.0.id', $today->id)
            ->where('groups.this_week.0.id', $week->id)
            ->where('groups.later.0.id', $later->id)
            ->where('groups.no_date.0.id', $none->id)
            ->where('groups.today.0.can.update', true));
});

it('excludes archived projects and shows clients their project tasks', function (): void {
    $staff = staff();
    $client = client();
    $active = projectWith([$staff, $client]);
    $archived = projectWith([$staff, $client], ['archived_at' => now()]);
    $visible = Task::factory()->for($active)->create(['due_date' => null]);
    Task::factory()->for($archived)->create(['due_date' => null]);

    $this->actingAs($client)->get(route('tasks.mine'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('scope', 'projects')
            ->has('groups.no_date', 1)
            ->where('groups.no_date.0.id', $visible->id)
            ->where('groups.no_date.0.can.update', false));
});
