<?php

declare(strict_types=1);

use App\Modules\Tasks\Models\Task;
use App\Modules\TimeTracking\Models\TimeEntry;
use Inertia\Testing\AssertableInertia as Assert;

it('starts and stops a timer and shares it with every page', function (): void {
    $this->travelTo(now()->startOfMinute());
    $staff = staff();
    $task = Task::factory()->for(projectWith([$staff]))->create(['title' => 'Logó tervezés']);

    $this->actingAs($staff)->post(route('tasks.timer.start', $task))->assertRedirect();

    $this->actingAs($staff)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('timer.task_id', $task->id)
            ->where('timer.task_title', 'Logó tervezés'));

    $this->travel(25)->minutes();
    $this->actingAs($staff)->post(route('timer.stop'))->assertRedirect();

    $entry = TimeEntry::query()->sole();
    expect($entry->duration_seconds)->toBe(25 * 60)
        ->and($entry->ended_at)->not->toBeNull();

    $this->actingAs($staff)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('timer', null));
});

it('stops the running timer when another one starts', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    [$first, $second] = Task::factory()->for($project)->count(2)->create()->all();

    $this->actingAs($staff)->post(route('tasks.timer.start', $first));
    $this->travel(10)->minutes();
    $this->actingAs($staff)->post(route('tasks.timer.start', $second));
    // Ugyanarra a feladatra újraindítva nem nyit újat.
    $this->actingAs($staff)->post(route('tasks.timer.start', $second));

    expect(TimeEntry::query()->count())->toBe(2)
        ->and(TimeEntry::query()->running()->sole()->task_id)->toBe($second->id)
        ->and(TimeEntry::query()->where('task_id', $first->id)->sole()->duration_seconds)->toBe(600);
});

it('records manual time and shows totals on the task', function (): void {
    $staff = staff();
    $colleague = staff();
    $task = Task::factory()->for(projectWith([$staff, $colleague]))->create();

    $this->actingAs($staff)->post(route('tasks.time-entries.store', $task), [
        'minutes' => 90, 'date' => now()->toDateString(), 'note' => 'Egyeztetés',
    ])->assertSessionHasNoErrors();
    $this->actingAs($colleague)->post(route('tasks.time-entries.store', $task), [
        'minutes' => 30, 'date' => now()->toDateString(),
    ])->assertSessionHasNoErrors();

    $this->actingAs($staff)->get(route('tasks.show', $task))
        ->assertInertia(fn (Assert $page) => $page
            ->where('time.total_seconds', 120 * 60)
            ->where('time.mine_seconds', 90 * 60)
            ->has('time.entries', 2)
            ->where('time.can_track', true));
});

it('validates manual entries', function (): void {
    $staff = staff();
    $task = Task::factory()->for(projectWith([$staff]))->create();

    $this->actingAs($staff)->post(route('tasks.time-entries.store', $task), [
        'minutes' => 0, 'date' => now()->addDays(2)->toDateString(),
    ])->assertSessionHasErrors(['minutes', 'date']);
});

it('keeps clients and outsiders away from time tracking', function (): void {
    $staff = staff();
    $client = client();
    $project = projectWith([$staff, $client]);
    $task = Task::factory()->for($project)->create();

    $this->actingAs($client)->post(route('tasks.timer.start', $task))->assertForbidden();
    $this->actingAs(staff())->post(route('tasks.timer.start', $task))->assertForbidden();
    $this->actingAs($client)->get(route('tasks.show', $task))
        ->assertInertia(fn (Assert $page) => $page->where('time', null)->where('timer', null));

    $project->forceFill(['archived_at' => now()])->save();
    $this->actingAs($staff)->post(route('tasks.timer.start', $task))->assertForbidden();
});

it('lets only the owner or an admin delete an entry', function (): void {
    $staff = staff();
    $other = staff();
    $task = Task::factory()->for(projectWith([$staff, $other]))->create();
    $entry = TimeEntry::query()->create([
        'task_id' => $task->id, 'user_id' => $staff->id,
        'started_at' => now()->subHour(), 'ended_at' => now(), 'duration_seconds' => 3600,
    ]);

    $this->actingAs($other)->delete(route('time-entries.destroy', $entry))->assertForbidden();
    $this->actingAs($staff)->delete(route('time-entries.destroy', $entry))->assertRedirect();

    expect(TimeEntry::query()->count())->toBe(0);
});
