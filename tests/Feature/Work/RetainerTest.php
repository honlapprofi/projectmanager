<?php

declare(strict_types=1);

use App\Modules\Notifications\Services\NotificationCenter;
use App\Modules\Projects\Models\Project;
use App\Modules\Retainers\Models\Retainer;
use App\Modules\Retainers\Notifications\RetainerThresholdReached;
use App\Modules\Retainers\Services\RetainerAlerts;
use App\Modules\Retainers\Services\RetainerUsage;
use App\Modules\Tasks\Models\Task;
use App\Modules\TimeTracking\Models\TimeEntry;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->travelTo('2026-12-15 10:00:00');
    Notification::fake();
});

function retainerFor(Project $project, int $minutes = 300, int $warning = 80): Retainer
{
    $retainer = Retainer::query()->create(['name' => 'Karbantartás', 'monthly_minutes' => $minutes, 'warning_percent' => $warning, 'is_active' => true]);
    $project->forceFill(['retainer_id' => $retainer->id])->save();

    return $retainer;
}

function worked(Project $project, User $user, int $minutes, string $startedAt = '2026-12-10 08:00:00'): TimeEntry
{
    return TimeEntry::query()->create([
        'task_id' => Task::factory()->for($project)->create()->id, 'user_id' => $user->id,
        'started_at' => $startedAt, 'ended_at' => now()->parse($startedAt)->addMinutes($minutes), 'duration_seconds' => $minutes * 60,
    ]);
}

it('lets an admin create, change and delete a retainer', function (): void {
    $admin = admin();
    $project = projectWith([$admin]);
    $payload = ['name' => 'ACME', 'monthly_hours' => '2,5', 'warning_percent' => 80, 'is_active' => true, 'note' => '', 'project_ids' => [$project->id]];

    $this->actingAs($admin)->post(route('admin.retainers.store'), $payload)->assertSessionHasNoErrors();
    $retainer = Retainer::query()->sole();
    expect($retainer->monthly_minutes)->toBe(150)->and($project->fresh()->retainer_id)->toBe($retainer->id);

    // Masik keret nem viheti el a projektet.
    $this->post(route('admin.retainers.store'), $payload)->assertSessionHasErrors('project_ids.0');

    $this->put(route('admin.retainers.update', $retainer), ['project_ids' => []] + $payload)->assertSessionHasNoErrors();
    expect($project->fresh()->retainer_id)->toBeNull();

    $this->delete(route('admin.retainers.destroy', $retainer))->assertRedirect();
    expect(Retainer::query()->count())->toBe(0);
});

it('is managed by admins only', function (): void {
    $this->actingAs(staff())->get(route('admin.retainers.index'))->assertForbidden();
    $this->actingAs(client())->post(route('admin.retainers.store'), [])->assertForbidden();
});

it('counts the local calendar month, trashed tasks and running timers', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $second = projectWith([$staff]);
    $retainer = retainerFor($project);
    $second->forceFill(['retainer_id' => $retainer->id])->save();

    worked($project, $staff, 60);
    worked($second, $staff, 30)->task->delete();
    // Budapesten ez mar december 1. 00:30, ez pedig meg november 30. 23:30.
    worked($project, $staff, 10, '2026-11-30 23:30:00');
    worked($project, $staff, 500, '2026-11-30 22:30:00');
    worked(projectWith([$staff]), $staff, 100);
    TimeEntry::query()->create(['task_id' => Task::factory()->for($project)->create()->id, 'user_id' => $staff->id, 'started_at' => now()->subMinutes(20)]);

    expect(app(RetainerUsage::class)->secondsByRetainer(now()))->toBe([$retainer->id => (60 + 30 + 10 + 20) * 60]);

    $this->actingAs(admin())->get(route('admin.retainers.index'))
        ->assertInertia(fn ($page) => $page->component('admin/Retainers')
            ->where('retainers.0.used_seconds', 7200)->where('retainers.0.percent', 40)
            ->has('retainers.0.months', 6)->where('retainers.0.months.4.seconds', 30000));
});

it('counts a timer left running in an archived project only until the archiving', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $retainer = retainerFor($project);
    TimeEntry::query()->create(['task_id' => Task::factory()->for($project)->create()->id, 'user_id' => $staff->id, 'started_at' => now()->subHours(5)]);
    $project->forceFill(['archived_at' => now()->subHours(4)])->save();

    expect(app(RetainerUsage::class)->secondsByRetainer(now()))->toBe([$retainer->id => 3600]);
});

it('shows the usage on the project page to staff but never to clients', function (): void {
    [$staff, $client] = [staff(), client()];
    $project = projectWith([$staff, $client]);
    retainerFor($project);
    worked($project, $staff, 150);

    $this->actingAs($staff)->get(route('projects.show', $project))->assertInertia(fn ($page) => $page->where('retainer.percent', 50));
    $this->actingAs($client)->get(route('projects.show', $project))->assertInertia(fn ($page) => $page->where('retainer', null));
});

it('warns admins and the project owner once per level when time is recorded', function (): void {
    [$admin, $owner, $other, $client] = [admin(), staff(), staff(), client()];
    $project = projectWith([$owner, $other, $client]);
    retainerFor($project);
    $task = Task::factory()->for($project)->create();
    $add = fn (int $minutes) => $this->actingAs($other)->post(route('tasks.time-entries.store', $task), ['minutes' => $minutes, 'date' => '2026-12-14'])->assertSessionHasNoErrors();

    $add(200);
    Notification::assertNothingSent();

    $add(40);
    $add(5);
    foreach ([$admin, $owner] as $user) {
        Notification::assertSentToTimes($user, RetainerThresholdReached::class, 1);
        expect(app(NotificationCenter::class)->unreadCount($user))->toBe(1);
    }
    Notification::assertNotSentTo([$other, $client], RetainerThresholdReached::class);

    $add(60);
    Notification::assertSentToTimes($admin, RetainerThresholdReached::class, 2);
    Notification::assertSentTo($admin, RetainerThresholdReached::class, fn (RetainerThresholdReached $n): bool => $n->level === RetainerAlerts::EXCEEDED && str_contains($n->summary(), '5,1 / 5 óra'));
});

it('sends only the exceeded alert when the limit is passed at once, and starts over next month', function (): void {
    $admin = admin();
    $project = projectWith([$admin]);
    retainerFor($project, 60);
    worked($project, $admin, 90);

    $this->artisan('retainers:check')->assertSuccessful();
    $this->artisan('retainers:check')->assertSuccessful();
    Notification::assertSentToTimes($admin, RetainerThresholdReached::class, 1);

    $this->travelTo('2027-01-10 10:00:00');
    worked($project, $admin, 50, '2027-01-09 08:00:00');
    $this->artisan('retainers:check')->assertSuccessful();
    Notification::assertSentToTimes($admin, RetainerThresholdReached::class, 2);
});

it('respects muted retainer mails and ignores paused retainers', function (): void {
    $admin = admin();
    $admin->forceFill(['muted_mails' => ['retainer']])->save();
    $project = projectWith([$admin]);
    $retainer = retainerFor($project, 60);
    worked($project, $admin, 90);

    $retainer->update(['is_active' => false]);
    expect(app(RetainerAlerts::class)->check())->toBe(0);

    $retainer->update(['is_active' => true]);
    expect(app(RetainerAlerts::class)->check())->toBe(1)
        ->and(app(NotificationCenter::class)->unreadCount($admin))->toBe(1);
    Notification::assertNothingSent();
});

it('hides earlier retainer alerts from someone who no longer owns the project or became a client', function (): void {
    [$admin, $owner, $next] = [admin(), staff(), staff()];
    $project = projectWith([$owner, $next]);
    retainerFor($project, 60);
    worked($project, $owner, 90);
    app(RetainerAlerts::class)->check();
    $unread = fn (User $user): int => app(NotificationCenter::class)->unreadCount(User::query()->findOrFail($user->id));
    expect($unread($owner))->toBe(1)->and($unread($admin))->toBe(1);

    $owner->forceFill(['role_id' => client()->role_id])->save();
    expect($unread($owner))->toBe(0);

    $admin->forceFill(['role_id' => $next->role_id])->save();
    expect($unread($admin))->toBe(0);

    $owner->forceFill(['role_id' => $next->role_id])->save();
    expect($unread($owner))->toBe(1);
    $project->forceFill(['owner_id' => $next->id])->save();
    expect($unread($owner))->toBe(0);
});

it('renders the warning mail', function (): void {
    $mail = (string) (new RetainerThresholdReached('ACME', RetainerAlerts::WARNING, 82, 14760, 300))
        ->withPath('/projects/1')->toMail(admin())->render();

    expect($mail)->toContain('ACME')->toContain('4,1 / 5 óra')->toContain('/projects/1');
});
