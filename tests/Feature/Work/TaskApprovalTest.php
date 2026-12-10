<?php

declare(strict_types=1);

use App\Modules\Comments\Models\TaskComment;
use App\Modules\Notifications\Notifications\TaskChangesDigest;
use App\Modules\Tasks\Actions\DecideTaskApproval;
use App\Modules\Tasks\Enums\TaskApprovalState;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Tasks\Services\ApprovalTargets;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    Notification::fake();
    Mail::fake();
});

/**
 * Munkatárs (felelős), ügyfél és egy feladat az alap oszlopban.
 *
 * @return array{0: User, 1: User, 2: Task}
 */
function approvalScene(): array
{
    $staff = staff();
    $client = client();
    $project = projectWith([$staff, $client]);
    $task = Task::factory()->for($project)->create([
        'status_id' => TaskStatus::defaultStatus()->id,
        'title' => 'Nyitóoldal terv',
    ]);
    $task->assignees()->attach($staff->id);

    return [$staff, $client, $task];
}

function requestedApproval(Task $task, User $by): Task
{
    $task->forceFill([
        'approval_state' => TaskApprovalState::Requested,
        'approval_requested_at' => now(),
        'approval_requested_by' => $by->id,
    ])->save();

    return $task;
}

it('lets staff request approval and notifies the client', function (): void {
    [$staff, $client, $task] = approvalScene();

    $this->actingAs($staff)->post(route('tasks.approval.store', $task))
        ->assertSessionHasNoErrors()->assertRedirect();

    $task->refresh();
    expect($task->approval_state)->toBe(TaskApprovalState::Requested)
        ->and($task->approval_requested_by)->toBe($staff->id);

    Notification::assertSentTo($client, TaskChangesDigest::class, function (TaskChangesDigest $mail): bool {
        return $mail->entries[0]['type'] === 'approval_requested'
            && str_contains($mail->describe($mail->entries[0]), 'Nyitóoldal terv');
    });
});

it('refuses to request approval when the project has no client', function (): void {
    $staff = staff();
    $task = Task::factory()->for(projectWith([$staff]))->create();

    $this->actingAs($staff)->post(route('tasks.approval.store', $task))->assertForbidden();
});

it('lets staff cancel a pending request', function (): void {
    [$staff, , $task] = approvalScene();
    requestedApproval($task, $staff);

    $this->actingAs($staff)->delete(route('tasks.approval.destroy', $task))->assertRedirect();

    expect($task->refresh()->approval_state)->toBeNull();
});

it('moves the task to the completed column when the client approves', function (): void {
    [$staff, $client, $task] = approvalScene();
    requestedApproval($task, $staff);

    $this->actingAs($client)->post(route('tasks.approval.decide', $task), ['decision' => 'approve'])
        ->assertSessionHasNoErrors()->assertRedirect();

    $task->refresh();
    $done = TaskStatus::query()->ordered()->where('is_completed', true)->firstOrFail();

    expect($task->approval_state)->toBe(TaskApprovalState::Approved)
        ->and($task->approval_decided_by)->toBe($client->id)
        ->and($task->status_id)->toBe($done->id)
        ->and($task->completed_at)->not->toBeNull()
        ->and(TaskComment::query()->count())->toBe(0);

    Notification::assertSentTo($staff, TaskChangesDigest::class, function (TaskChangesDigest $mail): bool {
        return collect($mail->entries)->contains(fn (array $e): bool => $e['type'] === 'approved');
    });
});

it('requires a reason for a change request and records it as a client-visible comment', function (): void {
    [$staff, $client, $task] = approvalScene();
    requestedApproval($task, $staff);

    $this->actingAs($client)->post(route('tasks.approval.decide', $task), ['decision' => 'changes', 'reason' => ''])
        ->assertSessionHasErrors('reason');
    expect($task->refresh()->approval_state)->toBe(TaskApprovalState::Requested);

    $this->actingAs($client)->post(route('tasks.approval.decide', $task), [
        'decision' => 'changes',
        'reason' => 'A logó legyen nagyobb.',
    ])->assertSessionHasNoErrors();

    $task->refresh();
    $comment = TaskComment::query()->sole();
    $changesStatus = app(ApprovalTargets::class)->changes();

    expect($task->approval_state)->toBe(TaskApprovalState::ChangesRequested)
        ->and($task->status_id)->toBe($changesStatus?->id)
        ->and($changesStatus?->is_completed)->toBeFalse()
        ->and($comment->user_id)->toBe($client->id)
        ->and($comment->is_internal)->toBeFalse()
        ->and($comment->body)->toContain('A logó legyen nagyobb.');

    Notification::assertSentTo($staff, TaskChangesDigest::class, function (TaskChangesDigest $mail): bool {
        return collect($mail->entries)->contains(fn (array $e): bool => $e['type'] === 'changes_requested');
    });
});

it('only lets the clients of the project decide on a requested task', function (): void {
    [$staff, $client, $task] = approvalScene();

    // Nincs nyitott kérés.
    $this->actingAs($client)->post(route('tasks.approval.decide', $task), ['decision' => 'approve'])->assertForbidden();

    requestedApproval($task, $staff);

    // Munkatárs nem dönthet az ügyfél helyett.
    $this->actingAs($staff)->post(route('tasks.approval.decide', $task), ['decision' => 'approve'])->assertForbidden();
    // Más projekt ügyfele sem.
    $stranger = client();
    projectWith([$stranger]);
    $this->actingAs($stranger)->post(route('tasks.approval.decide', $task), ['decision' => 'approve'])->assertForbidden();
    // Ügyfél nem kérhet jóváhagyást.
    $this->actingAs($client)->post(route('tasks.approval.store', $task))->assertForbidden();

    expect($task->refresh()->approval_state)->toBe(TaskApprovalState::Requested);
});

it('blocks decisions in archived projects', function (): void {
    [$staff, $client, $task] = approvalScene();
    requestedApproval($task, $staff);
    $task->project->forceFill(['archived_at' => now()])->save();

    $this->actingAs($client)->post(route('tasks.approval.decide', $task), ['decision' => 'approve'])->assertForbidden();
});

it('rejects a second decision on the same request', function (): void {
    [$staff, $client, $task] = approvalScene();
    requestedApproval($task, $staff);
    $stale = Task::query()->findOrFail($task->id);

    app(DecideTaskApproval::class)->handle($client, $task, true);

    expect(fn () => app(DecideTaskApproval::class)->handle($client, $stale, false, 'Mégsem'))
        ->toThrow(ValidationException::class);
    expect($task->refresh()->approval_state)->toBe(TaskApprovalState::Approved);
});

it('uses the columns the admin configured', function (): void {
    $admin = admin();
    $statuses = TaskStatus::query()->ordered()->get();
    $approvedTarget = $statuses[1];
    $changesTarget = $statuses[0];

    $this->actingAs($admin)->put(route('admin.task-statuses.approval-targets'), [
        'approved_status_id' => $approvedTarget->id,
        'changes_status_id' => $changesTarget->id,
    ])->assertSessionHasNoErrors()->assertRedirect();

    $this->actingAs(staff())->put(route('admin.task-statuses.approval-targets'), [
        'approved_status_id' => $changesTarget->id,
        'changes_status_id' => $changesTarget->id,
    ])->assertForbidden();

    [$staff, $client, $task] = approvalScene();
    requestedApproval($task, $staff);

    $this->actingAs($client)->post(route('tasks.approval.decide', $task), ['decision' => 'approve']);

    expect($task->refresh()->status_id)->toBe($approvedTarget->id);

    $this->actingAs($admin)->get(route('admin.task-statuses.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('approvalTargets.approved_status_id', $approvedTarget->id)
            ->where('approvalTargets.changes_status_id', $changesTarget->id));
});

it('shows the right approval actions on the task page', function (): void {
    [$staff, $client, $task] = approvalScene();

    $this->actingAs($staff)->get(route('tasks.show', $task))
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/Show')
            ->where('approval.can_request', true)
            ->where('approval.can_decide', false)
            ->where('task.approval_state', null));

    requestedApproval($task, $staff);

    $this->actingAs($client)->get(route('tasks.show', $task))
        ->assertInertia(fn (Assert $page) => $page
            ->where('approval.can_request', false)
            ->where('approval.can_decide', true)
            ->where('task.approval_state', 'requested')
            ->where('task.approval_label', 'Jóváhagyásra vár'));
});
