<?php

declare(strict_types=1);

use App\Modules\Notifications\Notifications\DeadlineReminder;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schedule as ScheduleFacade;

beforeEach(function (): void {
    // Budapesten mar 13-a, UTC-ben meg 12-e: a helyi nap szamit.
    $this->travelTo(CarbonImmutable::parse('2027-01-12 23:30:00', 'UTC'));
});

function dueTask(Project $project, User $assignee, string $title, ?string $due, array $attributes = []): Task
{
    $task = Task::factory()->for($project)->create(['title' => $title, 'start_date' => null, 'due_date' => $due] + $attributes);
    $task->assignees()->attach($assignee->id);

    return $task;
}

/**
 * @return array<string, list<string>>
 */
function remindedTitles(DeadlineReminder $mail): array
{
    return array_map(static fn (array $tasks): array => array_column($tasks, 'title'), $mail->groups);
}

it('mails the overdue, today and tomorrow tasks of the assignee', function (): void {
    Notification::fake();
    $staff = staff();
    $project = projectWith([$staff], ['name' => 'Webshop']);
    dueTask($project, $staff, 'Lejart', '2027-01-10');
    dueTask($project, $staff, 'Mai', '2027-01-13');
    dueTask($project, $staff, 'Holnapi', '2027-01-14');
    dueTask($project, $staff, 'Kesobbi', '2027-01-15');
    dueTask($project, $staff, 'Datum nelkul', null);
    dueTask($project, $staff, 'Kesz', '2027-01-13')->forceFill(['completed_at' => now()])->save();

    $this->artisan('notifications:remind-deadlines')->assertSuccessful();

    Notification::assertSentTo($staff, DeadlineReminder::class, function (DeadlineReminder $mail) use ($staff): bool {
        $text = implode("\n", $mail->toMail($staff)->introLines);

        return remindedTitles($mail) === ['overdue' => ['Lejart'], 'today' => ['Mai'], 'tomorrow' => ['Holnapi']]
            && str_contains($text, 'Webshop') && str_contains($text, '2027. 01. 10.');
    });
});

it('sends nothing when nothing is due', function (): void {
    Notification::fake();
    $staff = staff();
    dueTask(projectWith([$staff]), $staff, 'Kesobbi', '2027-02-15');

    $this->artisan('notifications:remind-deadlines')->assertSuccessful();

    Notification::assertNothingSent();
});

it('skips people who switched it off, suspended people, clients and former members', function (): void {
    Notification::fake();
    $muted = staff();
    $muted->forceFill(['muted_mails' => ['deadline']])->save();
    [$suspended, $client, $former, $active] = [staff(['is_active' => false]), client(), staff(), staff()];
    $project = projectWith([$active, $muted, $suspended, $client]);
    foreach ([$muted, $suspended, $client, $former, $active] as $user) {
        dueTask($project, $user, 'Mai', '2027-01-13');
    }

    $this->artisan('notifications:remind-deadlines')->assertSuccessful();

    Notification::assertCount(1);
    Notification::assertSentTo($active, DeadlineReminder::class);
});

it('ignores archived and trashed projects', function (): void {
    Notification::fake();
    $staff = staff();
    dueTask(projectWith([$staff], ['archived_at' => now()]), $staff, 'Archiv', '2027-01-13');
    $trashed = projectWith([$staff]);
    dueTask($trashed, $staff, 'Torolt', '2027-01-13');
    $trashed->delete();

    $this->artisan('notifications:remind-deadlines')->assertSuccessful();

    Notification::assertNothingSent();
});

it('mails everyone at most once a day', function (): void {
    Notification::fake();
    $staff = staff();
    dueTask(projectWith([$staff]), $staff, 'Mai', '2027-01-13');

    $this->artisan('notifications:remind-deadlines');
    $this->artisan('notifications:remind-deadlines');
    Notification::assertSentToTimes($staff, DeadlineReminder::class, 1);

    $this->travel(1)->days();
    $this->artisan('notifications:remind-deadlines');
    Notification::assertSentToTimes($staff, DeadlineReminder::class, 2);
});

it('tries again later when sending failed', function (): void {
    $staff = staff();
    dueTask(projectWith([$staff]), $staff, 'Mai', '2027-01-13');
    $this->mock(Dispatcher::class)->shouldReceive('sendNow')->once()->andThrow(new RuntimeException('SMTP hiba'));

    $this->artisan('notifications:remind-deadlines')->assertSuccessful();

    expect($staff->fresh()->deadline_reminded_on)->toBeNull();
});

it('can be switched off for the whole system', function (): void {
    Notification::fake();
    config()->set('projectmanager.deadline_reminder.enabled', false);
    $staff = staff();
    dueTask(projectWith([$staff]), $staff, 'Mai', '2027-01-13');

    $this->artisan('notifications:remind-deadlines')->assertSuccessful();

    Notification::assertNothingSent();
});

it('runs in the morning in the local timezone', function (): void {
    // A schedule:run minden percben uj folyamat, ezert az utemezest is ujra felepitjuk.
    $runsAt = function (string $local): bool {
        $this->travelTo(CarbonImmutable::parse($local, 'Europe/Budapest'));
        app()->instance(Schedule::class, new Schedule('Europe/Budapest'));
        ScheduleFacade::clearResolvedInstances();
        require base_path('routes/console.php');

        $event = collect(app(Schedule::class)->events())
            ->sole(fn (Event $event): bool => str_contains((string) $event->command, 'notifications:remind-deadlines'));

        return $event->isDue(app()) && $event->filtersPass(app());
    };

    expect($runsAt('2027-01-13 07:00'))->toBeTrue()
        ->and($runsAt('2027-07-13 07:15'))->toBeTrue()
        ->and($runsAt('2027-01-13 06:45'))->toBeFalse()
        ->and($runsAt('2027-01-13 12:00'))->toBeFalse();
});

it('offers the switch to the team but not to clients', function (): void {
    $this->actingAs(staff())->get(route('notification-preferences.edit'))
        ->assertInertia(fn ($page) => $page->where('categories.5', ['value' => 'deadline', 'enabled' => true]));
    $this->actingAs(client())->put(route('notification-preferences.update'), ['enabled' => ['deadline']])->assertSessionHasErrors();
});
