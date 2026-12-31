<?php

declare(strict_types=1);

use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    // 2027. januar 13., szerda.
    $this->travelTo(CarbonImmutable::parse('2027-01-13 10:00', 'Europe/Budapest'));
});

function loadTask($project, array $assignees, ?string $due, array $attributes = []): Task
{
    $task = Task::factory()->for($project)->create($attributes + ['start_date' => null, 'due_date' => $due]);
    $task->assignees()->attach(array_map(fn (User $u): int => $u->id, $assignees));

    return $task;
}

/**
 * @return array<string, mixed>
 */
function workloadOf(User $viewer, ?User $person, ?string $week = null): array
{
    $people = test()->actingAs($viewer)->get(route('workload', array_filter(['week' => $week])))
        ->assertOk()->inertiaProps('people');

    return collect($people)->firstWhere('id', $person?->id) ?? [];
}

it('counts the open tasks of the week per person and day', function (): void {
    [$admin, $anna, $bela] = [admin(), staff(), staff()];
    $project = projectWith([$admin, $anna, $bela]);
    loadTask($project, [$anna], '2027-01-11');
    loadTask($project, [$anna, $bela], '2027-01-13');
    loadTask($project, [$anna], '2027-01-17');
    loadTask($project, [$anna], '2027-01-18');
    loadTask($project, [$anna], '2027-01-05');
    loadTask($project, [$anna], '2027-01-25', ['start_date' => '2027-01-12']);
    loadTask($project, [$anna], '2027-01-14')->forceFill(['completed_at' => now()])->save();
    loadTask($project, [$anna], null);

    // Hetfoi feladat szerdan mar lejart, de a het napjan szamoljuk, nem ketszer.
    expect(workloadOf($admin, $anna))->toMatchArray([
        'overdue' => 1, 'days' => [1, 0, 1, 0, 0, 0, 1], 'ongoing' => 1, 'total' => 5, 'done' => 1,
    ])->and(workloadOf($admin, $bela))->toMatchArray(['days' => [0, 0, 1, 0, 0, 0, 0], 'total' => 1])
        ->and(workloadOf($admin, $anna)['tasks'])->toHaveCount(5);
});

it('shows other weeks without the overdue tasks', function (): void {
    [$admin, $anna] = [admin(), staff()];
    $project = projectWith([$admin, $anna]);
    loadTask($project, [$anna], '2027-01-05');
    loadTask($project, [$anna], '2027-01-20');

    expect(workloadOf($admin, $anna, '2027-01-21'))->toMatchArray(['overdue' => 0, 'days' => [0, 0, 1, 0, 0, 0, 0], 'total' => 1]);
    $this->actingAs($admin)->get(route('workload', ['week' => '2027-01-21']))
        ->assertInertia(fn ($page) => $page->component('Workload')->where('week', '2027-01-18')->where('currentWeek', '2027-01-11'));
    $this->actingAs($admin)->get(route('workload', ['week' => 'rossz']))
        ->assertInertia(fn ($page) => $page->where('week', '2027-01-11'));
});

it('lists people without tasks and collects the tasks without an assignee', function (): void {
    [$admin, $idle] = [admin(), staff()];
    loadTask(projectWith([$admin]), [], '2027-01-13');

    expect(workloadOf($admin, $idle))->toMatchArray(['total' => 0])
        ->and(workloadOf($admin, null))->toMatchArray(['id' => null, 'total' => 1]);
});

it('shows staff only the tasks and people of their own projects', function (): void {
    [$anna, $bela, $stranger] = [staff(), staff(), staff()];
    loadTask(projectWith([$anna, $bela]), [$bela], '2027-01-13');
    loadTask(projectWith([$bela, $stranger]), [$bela, $stranger], '2027-01-13');

    expect(workloadOf($anna, $bela))->toMatchArray(['total' => 1])
        ->and(workloadOf($anna, $stranger))->toBe([])
        ->and(workloadOf($anna, $anna))->toMatchArray(['total' => 0]);
});

it('ignores archived projects', function (): void {
    [$admin, $anna] = [admin(), staff()];
    loadTask(projectWith([$anna], ['archived_at' => now()]), [$anna], '2027-01-13');

    expect(workloadOf($admin, $anna))->toMatchArray(['total' => 0]);
});

it('is closed to clients', function (): void {
    $this->actingAs(client())->get(route('workload'))->assertForbidden();
});
