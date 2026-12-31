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

it('stops running timers when the project is archived', function (): void {
    [$admin, $staff] = [admin(), staff()];
    $project = projectWith([$staff]);
    [$task, $subtaskParent] = Task::factory()->for($project)->count(2)->create()->all();
    $subtask = Task::factory()->for($project)->create(['parent_id' => $subtaskParent->id]);
    $elsewhere = Task::factory()->for(projectWith([$admin]))->create();
    $other = staff();
    $project->members()->attach($other->id);

    $this->actingAs($staff)->post(route('tasks.timer.start', $task));
    $this->actingAs($other)->post(route('tasks.timer.start', $subtask));
    $this->actingAs($admin)->post(route('tasks.timer.start', $elsewhere));

    $this->travel(20)->minutes();
    $this->actingAs($admin)->post(route('projects.archive', $project))->assertRedirect();

    // Mas projekt idozitoje fut tovabb.
    expect(TimeEntry::query()->running()->sole()->task_id)->toBe($elsewhere->id)
        ->and(TimeEntry::query()->whereIn('task_id', [$task->id, $subtask->id])->pluck('duration_seconds')->all())->toBe([1200, 1200]);
});

it('counts a timer left running in an archived project only until the archiving', function (string $close): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $task = Task::factory()->for($project)->create();
    $other = Task::factory()->for(projectWith([$staff]))->create();
    $entry = TimeEntry::query()->create(['task_id' => $task->id, 'user_id' => $staff->id, 'started_at' => now()->subHours(5)]);
    // A javitas elott archivalt projekt: az idozito bennragadt.
    $project->forceFill(['archived_at' => now()->subHours(4)])->save();

    $this->actingAs($staff)->get(route('tasks.show', $task))
        ->assertInertia(fn (Assert $page) => $page->where('time.total_seconds', 3600)->where('time.entries.0.seconds', 3600));
    expect($entry->fresh()->ended_at)->toBeNull();

    match ($close) {
        'stop' => $this->post(route('timer.stop')),
        'start another' => $this->post(route('tasks.timer.start', $other)),
        'restore project' => $this->post(route('projects.restore', $project)),
    };

    expect($entry->fresh()->duration_seconds)->toBe(3600)
        ->and($entry->fresh()->ended_at?->equalTo($project->fresh()->archived_at ?? $entry->started_at->addHour()))->toBeTrue();
})->with(['stop', 'start another', 'restore project']);

it('keeps the original archiving time when the project is archived again', function (): void {
    $admin = admin();
    $project = projectWith([$admin], ['archived_at' => now()->subDay()->startOfSecond()]);

    $this->actingAs($admin)->post(route('projects.archive', $project))->assertRedirect();

    expect($project->fresh()->archived_at?->equalTo($project->archived_at))->toBeTrue();
});

it('accepts today in local time right after midnight, but not tomorrow', function (string $now): void {
    // Budapesten mar 15-e van, UTC szerint meg 14-e.
    $this->travelTo($now);
    $day = now('Europe/Budapest')->toDateString();
    $staff = staff();
    $task = Task::factory()->for(projectWith([$staff]))->create();
    $add = fn (string $date) => $this->actingAs($staff)->post(route('tasks.time-entries.store', $task), ['minutes' => 30, 'date' => $date]);

    expect($day)->not->toBe(now()->toDateString());
    $add($day)->assertSessionHasNoErrors();
    $add(now('Europe/Budapest')->addDay()->toDateString())->assertSessionHasErrors('date');

    expect(TimeEntry::query()->sole()->started_at->setTimezone('Europe/Budapest')->toDateString())->toBe($day);
})->with(['winter' => '2027-01-14 23:30:00', 'summer' => '2027-07-14 22:30:00']);
