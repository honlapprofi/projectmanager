<?php

declare(strict_types=1);

use App\Modules\Comments\Models\TaskComment;
use App\Modules\Comments\Notifications\MentionedInComment;
use App\Modules\Tasks\Models\Task;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

it('lets members comment and notifies mentioned colleagues', function (): void {
    Notification::fake();
    $staff = staff();
    $colleague = staff();
    $task = Task::factory()->for(projectWith([$staff, $colleague]))->create();

    $this->actingAs($staff)->post(route('tasks.comments.store', $task), [
        'body' => "Nézd meg @{$colleague->name}",
        'is_internal' => true,
        'mention_ids' => [$colleague->id, $staff->id],
    ])->assertSessionHasNoErrors()->assertRedirect();

    $comment = TaskComment::query()->sole();
    expect($comment->is_internal)->toBeTrue()
        ->and($comment->mentions)->toBe([$colleague->id, $staff->id]);

    Notification::assertSentTo($colleague, MentionedInComment::class, fn (MentionedInComment $n, array $channels) => $n->commentId === $comment->id && $channels === ['database', 'mail']);
    Notification::assertNotSentTo($staff, MentionedInComment::class);
});

it('rejects mentions of non-members and of clients in internal comments', function (): void {
    $staff = staff();
    $client = client();
    $task = Task::factory()->for(projectWith([$staff, $client]))->create();

    $this->actingAs($staff)->post(route('tasks.comments.store', $task), [
        'body' => 'Szia', 'is_internal' => true, 'mention_ids' => [staff()->id],
    ])->assertSessionHasErrors('mention_ids.0');

    $this->actingAs($staff)->post(route('tasks.comments.store', $task), [
        'body' => 'Szia', 'is_internal' => true, 'mention_ids' => [$client->id],
    ])->assertSessionHasErrors('mention_ids.0');

    $this->actingAs($staff)->post(route('tasks.comments.store', $task), [
        'body' => 'Szia', 'is_internal' => false, 'mention_ids' => [$client->id],
    ])->assertSessionHasNoErrors();
});

it('forces client comments to be visible to the client', function (): void {
    $staff = staff();
    $client = client();
    $task = Task::factory()->for(projectWith([$staff, $client]))->create();

    $this->actingAs($client)->post(route('tasks.comments.store', $task), [
        'body' => 'Mikor lesz kész?', 'is_internal' => true,
    ])->assertSessionHasNoErrors();

    expect(TaskComment::query()->sole()->is_internal)->toBeFalse();
});

it('hides internal comments from clients', function (): void {
    $staff = staff();
    $client = client();
    $task = Task::factory()->for(projectWith([$staff, $client]))->create();
    TaskComment::query()->create(['task_id' => $task->id, 'user_id' => $staff->id, 'body' => 'Belső', 'is_internal' => true]);
    TaskComment::query()->create(['task_id' => $task->id, 'user_id' => $staff->id, 'body' => 'Publikus', 'is_internal' => false]);

    $this->actingAs($client)->get(route('tasks.show', $task))
        ->assertInertia(fn (Assert $page) => $page->has('comments', 1)->where('comments.0.body', 'Publikus'));

    $this->actingAs($staff)->get(route('tasks.show', $task))
        ->assertInertia(fn (Assert $page) => $page->has('comments', 2)->where('can_comment', true));
});

it('blocks non-members and archived projects from commenting', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $task = Task::factory()->for($project)->create();

    $this->actingAs(staff())->post(route('tasks.comments.store', $task), ['body' => 'x'])->assertForbidden();

    $project->forceFill(['archived_at' => now()])->save();
    $this->actingAs($staff)->post(route('tasks.comments.store', $task), ['body' => 'x'])->assertForbidden();
});

it('lets only the author or an admin delete a comment', function (): void {
    $author = staff();
    $other = staff();
    $task = Task::factory()->for(projectWith([$author, $other]))->create();
    $comment = TaskComment::query()->create(['task_id' => $task->id, 'user_id' => $author->id, 'body' => 'x', 'is_internal' => true]);

    $this->actingAs($other)->delete(route('comments.destroy', $comment))->assertForbidden();
    $this->actingAs($author)->delete(route('comments.destroy', $comment))->assertRedirect();
    expect(TaskComment::query()->count())->toBe(0);

    $second = TaskComment::query()->create(['task_id' => $task->id, 'user_id' => $author->id, 'body' => 'y', 'is_internal' => true]);
    $this->actingAs(admin())->delete(route('comments.destroy', $second))->assertRedirect();
    expect(TaskComment::query()->count())->toBe(0);
});

it('requires a comment body', function (): void {
    $staff = staff();
    $task = Task::factory()->for(projectWith([$staff]))->create();

    $this->actingAs($staff)->post(route('tasks.comments.store', $task), ['body' => '   '])
        ->assertSessionHasErrors('body');
});
