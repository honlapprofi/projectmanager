<?php

declare(strict_types=1);

use App\Modules\Comments\Notifications\MentionedInComment;
use App\Modules\Notifications\Notifications\TaskChangesDigest;
use App\Modules\Notifications\Services\NotificationCenter;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * @return array{0: User, 1: User, 2: User, 3: Task}
 */
function centerScene(): array
{
    [$admin, $client, $staff] = [admin(), client(), staff()];
    $project = projectWith([$admin, $client, $staff]);
    $task = Task::factory()->for($project)->create(['status_id' => TaskStatus::defaultStatus()->id, 'title' => 'Nyitóoldal']);
    $task->assignees()->attach($staff->id);

    return [$admin, $client, $staff, $task];
}

function moveToOther(Task $task): array
{
    return ['status_id' => TaskStatus::query()->whereKeyNot($task->status_id)->firstOrFail()->id, 'index' => 0];
}

function unreadOf(User $user): int
{
    return app(NotificationCenter::class)->unreadCount($user);
}

it('shows task changes on the bell, but not to the one who made them', function (): void {
    Notification::fake();
    [$admin, $client, $staff, $task] = centerScene();

    $this->actingAs($admin)->patch(route('tasks.move', $task), moveToOther($task));

    expect(unreadOf($admin))->toBe(0)->and(unreadOf($client))->toBe(1)->and(unreadOf($staff))->toBe(1);

    $this->actingAs($staff)->get(route('dashboard'))->assertInertia(fn ($page) => $page->where('unreadNotifications', 1));
    $this->actingAs($staff)->getJson(route('notifications.latest'))
        ->assertOk()
        ->assertJsonPath('items.0.title', 'Nyitóoldal')
        ->assertJsonPath('items.0.category', 'status')
        ->assertJsonPath('items.0.url', route('tasks.show', $task, false));
});

it('shows changes on the bell even when mails are switched off globally', function (): void {
    Notification::fake();
    config()->set('projectmanager.task_change_mail.enabled', false);
    [$admin, , $staff, $task] = centerScene();

    $this->actingAs($admin)->patch(route('tasks.move', $task), moveToOther($task));

    Notification::assertNothingSent();
    expect(unreadOf($staff))->toBe(1);
});

it('sends no mail about muted categories, only about the rest', function (): void {
    Notification::fake();
    [$admin, , $staff, $task] = centerScene();

    $this->actingAs($staff)->put(route('notification-preferences.update'), ['enabled' => ['comment', 'task']])
        ->assertSessionHasNoErrors();
    expect($staff->fresh()->muted_mails)->toEqualCanonicalizing(['mention', 'approval', 'status', 'deadline', 'retainer']);

    $this->actingAs($admin)->patch(route('tasks.move', $task), moveToOther($task));
    Notification::assertNotSentTo($staff, TaskChangesDigest::class);

    $this->actingAs($admin)->post(route('tasks.comments.store', $task), ['body' => 'Szia', 'is_internal' => false]);
    Notification::assertSentTo($staff, TaskChangesDigest::class);
    expect(unreadOf($staff))->toBe(2);
});

it('keeps mentions on the bell when their mail is muted', function (): void {
    [, , $staff] = centerScene();
    $staff->forceFill(['muted_mails' => ['mention']])->save();
    $notification = new MentionedInComment(1, 1, 'Feladat', 'Admin', false);

    expect($notification->via($staff))->toBe(['database'])
        ->and($notification->via(staff()))->toBe(['database', 'mail']);
});

it('marks notifications as read one by one, all at once, and when the task is opened', function (): void {
    Notification::fake();
    [$admin, , $staff, $task] = centerScene();
    $comment = fn () => $this->actingAs($admin)->post(route('tasks.comments.store', $task), ['body' => 'Szia', 'is_internal' => true]);

    $comment();
    $comment();
    $id = DB::table('notifications')->where('notifiable_id', $staff->id)->value('id');
    $this->actingAs($staff)->post(route('notifications.read', $id))->assertRedirect();
    expect(unreadOf($staff))->toBe(1);

    $this->actingAs($staff)->post(route('notifications.read-all'))->assertRedirect();
    expect(unreadOf($staff))->toBe(0);

    $comment();
    $this->actingAs($staff)->get(route('tasks.show', $task))->assertInertia(fn ($page) => $page->where('unreadNotifications', 0));
});

it('never lets a user touch the notifications of someone else', function (): void {
    Notification::fake();
    [$admin, , $staff, $task] = centerScene();
    $this->actingAs($admin)->patch(route('tasks.move', $task), moveToOther($task));
    $id = DB::table('notifications')->where('notifiable_id', $staff->id)->value('id');

    $this->actingAs($admin)->post(route('notifications.read', $id))->assertNotFound();
    $this->actingAs($admin)->get(route('notifications.index'))->assertInertia(fn ($page) => $page->has('items', 0));
});

it('hides internal comments when a staff member becomes a client', function (): void {
    Notification::fake();
    [$admin, , $staff, $task] = centerScene();
    $this->actingAs($admin)->post(route('tasks.comments.store', $task), ['body' => 'Belső titok', 'is_internal' => true]);
    expect(unreadOf($staff))->toBe(1);

    $staff->forceFill(['role_id' => client()->role_id])->save();

    $this->actingAs($staff->fresh())->get(route('notifications.index'))
        ->assertInertia(fn ($page) => $page->has('items', 0))->assertDontSee('Belső titok');
});

it('hides task notifications from someone removed from the project', function (): void {
    Notification::fake();
    [$admin, , $staff, $task] = centerScene();
    $this->actingAs($admin)->post(route('tasks.comments.store', $task), ['body' => 'Bizalmas', 'is_internal' => false]);
    $id = DB::table('notifications')->where('notifiable_id', $staff->id)->value('id');
    expect(unreadOf($staff))->toBe(1);

    $task->project->members()->detach($staff->id);

    expect(unreadOf($staff))->toBe(0);
    $this->actingAs($staff)->getJson(route('notifications.latest'))->assertJsonCount(0, 'items')->assertDontSee('Bizalmas');
    $this->actingAs($staff)->post(route('notifications.read', $id))->assertNotFound();
});

it('does not link to a deleted task and lists only unread ones on request', function (): void {
    Notification::fake();
    [$admin, , $staff, $task] = centerScene();
    $this->actingAs($admin)->delete(route('tasks.destroy', $task));

    $this->actingAs($staff)->get(route('notifications.index', ['unread' => 1]))
        ->assertInertia(fn ($page) => $page->component('Notifications')->has('items', 1)->where('items.0.url', null));
});

it('does not offer the retainer category to clients', function (): void {
    $this->actingAs(client())->get(route('notification-preferences.edit'))
        ->assertInertia(fn ($page) => $page->has('categories', 5));
    $this->actingAs(client())->put(route('notification-preferences.update'), ['enabled' => ['retainer']])->assertSessionHasErrors();
});

it('prunes only old notifications that were read', function (): void {
    $user = staff();
    foreach ([[100, true], [100, false], [10, true]] as [$days, $read]) {
        DB::table('notifications')->insert([
            'id' => (string) str()->uuid(), 'type' => 'in_app', 'notifiable_type' => 'user', 'notifiable_id' => $user->id,
            'data' => '{"type":"task"}', 'read_at' => $read ? now() : null, 'created_at' => now()->subDays($days), 'updated_at' => now(),
        ]);
    }

    $this->artisan('notifications:prune')->assertSuccessful();
    expect(DB::table('notifications')->count())->toBe(2);
});
