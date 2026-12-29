<?php

declare(strict_types=1);

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A naptar bejegyzeseinek kulcsai (tipus:azonosito) a megadott honapban.
 *
 * @return list<string>
 */
function calendarKeys(User $user, string $month): array
{
    $keys = [];

    test()->actingAs($user)->get(route('calendar', ['month' => $month]))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$keys): void {
            $page->component('Calendar')->where('events', function ($events) use (&$keys): bool {
                $keys = collect($events)->pluck('key')->sort()->values()->all();

                return true;
            });
        });

    return $keys;
}

function undatedProject(array $members, array $attributes = []): Project
{
    return projectWith($members, $attributes + ['start_date' => null, 'due_date' => null]);
}

it('shows the dates of every accessible project together', function (): void {
    $me = staff();
    $first = undatedProject([$me], ['name' => 'Alfa', 'color' => '#112233']);
    $second = undatedProject([$me], ['start_date' => '2026-03-02', 'due_date' => '2026-03-20']);
    $task = Task::factory()->for($first)->create(['title' => 'Szoveg', 'start_date' => '2026-03-10', 'due_date' => '2026-03-13']);
    $subtask = Task::factory()->for($second)->create([
        'parent_id' => Task::factory()->for($second)->create(['due_date' => null])->id,
        'due_date' => '2026-03-05',
    ]);

    expect(calendarKeys($me, '2026-03'))->toBe(collect(["project:{$second->id}", "task:{$subtask->id}", "task:{$task->id}"])->sort()->values()->all());

    $this->actingAs($me)->get(route('calendar', ['month' => '2026-03']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('month', '2026-03')
            ->where('truncated', false)
            ->where('events.2.key', "task:{$task->id}")
            ->where('events.2.title', 'Szoveg')
            ->where('events.2.start', '2026-03-10')
            ->where('events.2.end', '2026-03-13')
            ->where('events.2.project.name', 'Alfa')
            ->where('events.2.project.color', '#112233'));
});

it('hides projects the user has no access to', function (string $role): void {
    $user = userWithRole($role);
    $other = undatedProject([staff()], ['start_date' => '2026-03-01', 'due_date' => '2026-03-31']);
    Task::factory()->for($other)->create(['due_date' => '2026-03-10']);
    $own = undatedProject([staff(), $user]);
    $task = Task::factory()->for($own)->create(['due_date' => '2026-03-10']);

    expect(calendarKeys($user, '2026-03'))->toBe(["task:{$task->id}"])
        ->and(calendarKeys(admin(), '2026-03'))->toHaveCount(3);
})->with(['staff', 'client']);

it('includes ranges that only pass through the visible weeks', function (): void {
    $me = staff();
    $project = undatedProject([$me]);
    $make = fn (?string $start, ?string $due): Task => Task::factory()->for($project)->create(['start_date' => $start, 'due_date' => $due]);

    $through = $make('2026-01-01', '2026-06-30');
    $startOnly = $make('2026-03-15', null);
    $gridEdge = $make(null, '2026-04-05'); // a marciusi racs utolso napja
    $make(null, '2026-04-06');
    $make('2026-01-01', '2026-02-22');
    $make(null, null);

    expect(calendarKeys($me, '2026-03'))
        ->toBe(collect([$through, $startOnly, $gridEdge])->map(fn (Task $t): string => "task:{$t->id}")->sort()->values()->all());
});

it('leaves out archived projects and trashed items', function (): void {
    $me = staff();
    $archived = undatedProject([$me], ['archived_at' => now(), 'due_date' => '2026-03-10']);
    Task::factory()->for($archived)->create(['due_date' => '2026-03-10']);
    Task::factory()->for(undatedProject([$me]))->create(['due_date' => '2026-03-10'])->delete();

    expect(calendarKeys($me, '2026-03'))->toBe([]);
});

it('uses the local day for today and overdue, and falls back to the current month', function (): void {
    // Budapesten mar aprilis 1., UTC szerint meg marcius 31.
    $this->travelTo(CarbonImmutable::parse('2026-04-01 00:30', 'Europe/Budapest'));
    $me = staff();
    Task::factory()->for(undatedProject([$me]))->create(['due_date' => '2026-03-31']);

    $this->actingAs($me)->get(route('calendar', ['month' => 'rossz']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('month', '2026-04')
            ->where('today', '2026-04-01')
            ->where('events.0.is_overdue', true));
});

it('requires login', function (): void {
    $this->get(route('calendar'))->assertRedirect(route('login'));
});
