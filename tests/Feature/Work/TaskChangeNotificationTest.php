<?php

declare(strict_types=1);

use App\Modules\Comments\Notifications\MentionedInComment;
use App\Modules\Notifications\Models\TaskChangeDigest;
use App\Modules\Notifications\Notifications\TaskChangesDigest;
use App\Modules\Notifications\Services\TaskChangeDigestSender;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\Notification;

/**
 * Admin, ügyfél és egy feladat a projektben, a feladat felelőse egy munkatárs.
 *
 * @return array{0: User, 1: User, 2: User, 3: Task}
 */
function notificationScene(): array
{
    $admin = admin();
    $client = client();
    $assignee = staff();
    $project = projectWith([$admin, $client, $assignee]);
    $task = Task::factory()->for($project)->create(['status_id' => TaskStatus::defaultStatus()->id, 'title' => 'Nyitóoldal']);
    $task->assignees()->attach($assignee->id);

    return [$admin, $client, $assignee, $task];
}

function otherStatus(): TaskStatus
{
    return TaskStatus::query()->whereKeyNot(TaskStatus::defaultStatus()->id)->firstOrFail();
}

it('emails the client, the assignee and the admin right away when an admin moves a task on the board', function (): void {
    Notification::fake();
    [$admin, $client, $assignee, $task] = notificationScene();
    $to = otherStatus();

    $this->actingAs($admin)->patch(route('tasks.move', $task), ['status_id' => $to->id, 'index' => 0])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($client, TaskChangesDigest::class, function (TaskChangesDigest $mail) use ($to): bool {
        $line = $mail->describe($mail->entries[0]);

        return count($mail->entries) === 1 && str_contains($line, 'Nyitóoldal') && str_contains($line, $to->name);
    });
    Notification::assertSentTo($assignee, TaskChangesDigest::class);
    // Az admin a saját módosításáról is kap levelet.
    Notification::assertSentTo($admin, TaskChangesDigest::class);
});

it('emails the admin about their own change when they are the only project member', function (): void {
    Notification::fake();
    $admin = admin();
    $project = projectWith([$admin]);
    $task = Task::factory()->for($project)->create(['status_id' => TaskStatus::defaultStatus()->id, 'title' => 'Tárhely']);

    $this->actingAs($admin)->patch(route('tasks.move', $task), ['status_id' => otherStatus()->id, 'index' => 0])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($admin, TaskChangesDigest::class, fn (TaskChangesDigest $mail): bool => str_contains($mail->describe($mail->entries[0]), 'Tárhely'));
});

it('does not email the admin about their own change when that is switched off', function (): void {
    Notification::fake();
    config()->set('projectmanager.task_change_mail.notify_admin_actor', false);
    [$admin, $client, , $task] = notificationScene();

    $this->actingAs($admin)->patch(route('tasks.move', $task), ['status_id' => otherStatus()->id, 'index' => 0]);

    Notification::assertNotSentTo($admin, TaskChangesDigest::class);
    Notification::assertSentTo($client, TaskChangesDigest::class);
});

it('does not email a staff member about their own change', function (): void {
    Notification::fake();
    [, $client, $assignee, $task] = notificationScene();

    $this->actingAs($assignee)->patch(route('tasks.move', $task), ['status_id' => otherStatus()->id, 'index' => 0])
        ->assertSessionHasNoErrors();

    Notification::assertNotSentTo($assignee, TaskChangesDigest::class);
    Notification::assertSentTo($client, TaskChangesDigest::class);
});

it('collects quick successive changes into one summary instead of many mails', function (): void {
    Notification::fake();
    [$admin, $client, , $task] = notificationScene();
    $default = TaskStatus::defaultStatus();
    $other = otherStatus();

    $this->actingAs($admin)->patch(route('tasks.move', $task), ['status_id' => $other->id, 'index' => 0]);
    $this->actingAs($admin)->patch(route('tasks.move', $task), ['status_id' => $default->id, 'index' => 0]);
    $this->actingAs($admin)->patch(route('tasks.move', $task), ['status_id' => $other->id, 'index' => 0]);

    // Csak az első ment ki azonnal, a másik kettő a várakozási időre gyűlik.
    Notification::assertSentToTimes($client, TaskChangesDigest::class, 1);
    $digest = TaskChangeDigest::query()->where('user_id', $client->id)->sole();
    expect($digest->entries)->toHaveCount(2)
        ->and($digest->send_after?->isFuture())->toBeTrue();

    $this->travel(config()->integer('projectmanager.task_change_mail.window_minutes') + 1)->minutes();

    // Bármely következő kérés végén kimegy az összefoglaló (cron nélkül).
    $this->actingAs($admin)->get(route('dashboard'));

    Notification::assertSentToTimes($client, TaskChangesDigest::class, 2);
    Notification::assertSentTo($client, TaskChangesDigest::class, fn (TaskChangesDigest $mail): bool => count($mail->entries) === 2);
    expect(TaskChangeDigest::query()->where('user_id', $client->id)->sole()->entries)->toBeNull();
});

it('describes field changes made on the edit form', function (): void {
    Notification::fake();
    [$admin, $client, $assignee, $task] = notificationScene();
    // A gyar veletlen hatarideje neha epp a lenti datum lenne, akkor nincs valtozas.
    $task->forceFill(['due_date' => '2026-12-01', 'priority' => 'normal'])->save();
    $newAssignee = staff(['name' => 'Új Felelős']);
    $task->project->members()->attach($newAssignee->id);

    $this->actingAs($admin)->put(route('tasks.update', $task), [
        'title' => 'Nyitóoldal',
        'description' => null,
        'status_id' => $task->status_id,
        'priority' => 'urgent',
        'start_date' => null,
        'due_date' => '2026-12-24',
        'assignee_ids' => [$newAssignee->id],
        'parent_id' => null,
    ])->assertSessionHasNoErrors();

    Notification::assertSentTo($client, TaskChangesDigest::class, function (TaskChangesDigest $mail): bool {
        $types = array_column($mail->entries, 'type');
        sort($types);

        return $types === ['assignees', 'due_date', 'priority'];
    });
    // A levett felelős is értesül.
    Notification::assertSentTo($assignee, TaskChangesDigest::class);
    Notification::assertSentTo($newAssignee, TaskChangesDigest::class);
});

it('notifies the owner admin when a client comments, but never sends internal comments to clients', function (): void {
    Notification::fake();
    [$admin, $client, $assignee, $task] = notificationScene();
    $admin->forceFill(['is_owner' => true])->save();

    $this->actingAs($client)->post(route('tasks.comments.store', $task), ['body' => 'Mehet élesre?', 'is_internal' => false])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($admin, TaskChangesDigest::class);
    Notification::assertSentTo($assignee, TaskChangesDigest::class);
    Notification::assertNotSentTo($client, TaskChangesDigest::class);

    $this->actingAs($assignee)->post(route('tasks.comments.store', $task), ['body' => 'Belső megjegyzés', 'is_internal' => true])
        ->assertSessionHasNoErrors();

    Notification::assertNotSentTo($client, TaskChangesDigest::class);
});

it('does not duplicate the mention mail in the summary', function (): void {
    Notification::fake();
    [$admin, $client, $assignee, $task] = notificationScene();

    $this->actingAs($admin)->post(route('tasks.comments.store', $task), [
        'body' => "Kérlek nézd meg @{$client->name}",
        'is_internal' => false,
        'mention_ids' => [$client->id],
    ])->assertSessionHasNoErrors();

    Notification::assertSentTo($client, MentionedInComment::class);
    Notification::assertNotSentTo($client, TaskChangesDigest::class);
    Notification::assertSentTo($assignee, TaskChangesDigest::class);
});

it('never emails suspended users', function (): void {
    Notification::fake();
    [$admin, $client, , $task] = notificationScene();
    $client->forceFill(['is_active' => false])->save();

    $this->actingAs($admin)->patch(route('tasks.move', $task), ['status_id' => otherStatus()->id, 'index' => 0]);

    Notification::assertNotSentTo($client, TaskChangesDigest::class);
});

it('can be switched off', function (): void {
    Notification::fake();
    config()->set('projectmanager.task_change_mail.enabled', false);
    [$admin, , , $task] = notificationScene();

    $this->actingAs($admin)->patch(route('tasks.move', $task), ['status_id' => otherStatus()->id, 'index' => 0]);

    Notification::assertNothingSent();
});

it('sends each due summary only once', function (): void {
    Notification::fake();
    [, $client, , $task] = notificationScene();
    TaskChangeDigest::query()->create([
        'user_id' => $client->id,
        'project_id' => $task->project_id,
        'entries' => [['task_id' => $task->id, 'task_title' => $task->title, 'type' => 'created', 'actor' => 'Teszt', 'at' => now()->toIso8601String()]],
        'send_after' => now()->subMinute(),
    ]);

    $sender = app(TaskChangeDigestSender::class);
    expect($sender->flushDue())->toBe(1)->and($sender->flushDue())->toBe(0);

    $this->artisan('notifications:send-task-changes')->assertSuccessful();
    Notification::assertSentToTimes($client, TaskChangesDigest::class, 1);
});

it('renders the summary mail', function (): void {
    [, $client, , $task] = notificationScene();
    $mail = new TaskChangesDigest($task->project_id, 'Weboldal', [
        ['task_id' => $task->id, 'task_title' => 'Nyitóoldal', 'type' => 'status', 'from' => 'Új', 'to' => 'Kész', 'actor' => 'Laszlo', 'at' => now()->toIso8601String()],
    ]);

    $rendered = (string) $mail->toMail($client)->render();

    expect($rendered)->toContain('Nyitóoldal')->toContain('Új → Kész')->toContain('Laszlo');
});
