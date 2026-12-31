<?php

declare(strict_types=1);

use App\Modules\Activity\Models\ActivityLog;
use App\Modules\Notifications\Notifications\TaskChangesDigest;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Users\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * @return Collection<int, Task>
 */
function bulkTasks(Project $project, int $count = 2, array $attributes = []): Collection
{
    return Task::factory()->count($count)->for($project)->create($attributes + [
        'status_id' => TaskStatus::defaultStatus()->id, 'start_date' => null, 'due_date' => '2026-12-20',
    ]);
}

function bulkDoneStatus(): TaskStatus
{
    return TaskStatus::query()->where('is_completed', true)->firstOrFail();
}

function bulk(User $user, Project $project, iterable $tasks, array $changes)
{
    return test()->actingAs($user)->patch(route('projects.tasks.bulk', $project), [
        'task_ids' => collect($tasks)->pluck('id')->all(), ...$changes,
    ]);
}

it('changes status, assignee and due date of the selected tasks only', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $tasks = bulkTasks($project, 3);

    bulk($staff, $project, $tasks->take(2), [
        'status_id' => bulkDoneStatus()->id, 'assignee_mode' => 'replace', 'assignee_id' => $staff->id,
        'due_mode' => 'set', 'due_date' => '2027-01-15',
    ])->assertSessionHasNoErrors();

    foreach ($tasks->take(2) as $task) {
        $fresh = $task->fresh();
        expect($fresh->status_id)->toBe(bulkDoneStatus()->id)
            ->and($fresh->completed_at)->not->toBeNull()
            ->and($fresh->due_date->toDateString())->toBe('2027-01-15')
            ->and($fresh->assignees()->pluck('users.id')->all())->toBe([$staff->id]);
    }

    $untouched = $tasks->last()->fresh();
    expect($untouched->status_id)->toBe(TaskStatus::defaultStatus()->id)
        ->and($untouched->due_date->toDateString())->toBe('2026-12-20')
        ->and($untouched->assignees()->count())->toBe(0);
});

it('can add an assignee next to the existing ones, or clear them', function (): void {
    [$staff, $other] = [staff(), staff()];
    $project = projectWith([$staff, $other]);
    $tasks = bulkTasks($project);
    $tasks->each(fn (Task $task) => $task->assignees()->attach($staff->id));

    bulk($staff, $project, $tasks, ['assignee_mode' => 'add', 'assignee_id' => $other->id])->assertSessionHasNoErrors();
    expect($tasks[0]->assignees()->count())->toBe(2);

    bulk($staff, $project, $tasks, ['assignee_mode' => 'clear'])->assertSessionHasNoErrors();
    expect($tasks[0]->assignees()->count())->toBe(0)->and($tasks[1]->assignees()->count())->toBe(0);
});

it('clears the due date', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $tasks = bulkTasks($project);

    bulk($staff, $project, $tasks, ['due_mode' => 'clear'])->assertSessionHasNoErrors();

    expect(Task::query()->whereNotNull('due_date')->count())->toBe(0);
});

it('changes nothing when one of the tasks cannot take the new due date', function (string $mode, array $attributes): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $tasks = bulkTasks($project);
    $problem = bulkTasks($project, 1, ['title' => 'Kilógó', ...$attributes])->sole();

    bulk($staff, $project, [...$tasks, $problem], ['status_id' => bulkDoneStatus()->id, 'due_mode' => $mode, 'due_date' => '2026-12-01'])
        ->assertSessionHasErrors('due_date');

    expect(session('errors')->first('due_date'))->toContain('Kilógó')
        ->and(Task::query()->where('status_id', bulkDoneStatus()->id)->count())->toBe(0);
})->with([
    'kezdes elotti hatarido' => ['set', ['start_date' => '2026-12-10']],
    'ismetlodo hatarido nelkul' => ['clear', ['recurrence' => 'weekly']],
]);

it('refuses tasks of another project, hidden columns, outsiders as assignee and empty changes', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $tasks = bulkTasks($project);
    $foreign = bulkTasks(projectWith([$staff]), 1);
    $project->forceFill(['hidden_status_ids' => [bulkDoneStatus()->id]])->save();

    bulk($staff, $project, $foreign, ['due_mode' => 'clear'])->assertSessionHasErrors('task_ids.0');
    bulk($staff, $project, $tasks, ['status_id' => bulkDoneStatus()->id])->assertSessionHasErrors('status_id');
    bulk($staff, $project, $tasks, ['assignee_mode' => 'add', 'assignee_id' => staff()->id])->assertSessionHasErrors('assignee_id');
    bulk($staff, $project, $tasks, [])->assertSessionHasErrors('changes');
    bulk($staff, $project, [], ['due_mode' => 'clear'])->assertSessionHasErrors('task_ids');
});

it('is forbidden for clients, outsiders and in archived projects', function (): void {
    [$staff, $client] = [staff(), client()];
    $project = projectWith([$staff, $client]);
    $tasks = bulkTasks($project);

    bulk($client, $project, $tasks, ['due_mode' => 'clear'])->assertForbidden();
    bulk(staff(), $project, $tasks, ['due_mode' => 'clear'])->assertForbidden();
    $project->forceFill(['archived_at' => now()])->save();
    bulk($staff, $project, $tasks, ['due_mode' => 'clear'])->assertForbidden();
});

it('sends one mail about the whole operation and logs every task', function (): void {
    Notification::fake();
    [$admin, $client] = [admin(), client()];
    $project = projectWith([$admin, $client]);
    $tasks = bulkTasks($project, 3);

    bulk($admin, $project, $tasks, ['status_id' => bulkDoneStatus()->id]);

    Notification::assertSentToTimes($client, TaskChangesDigest::class, 1);
    Notification::assertSentTo($client, TaskChangesDigest::class, fn (TaskChangesDigest $mail): bool => count($mail->entries) === 3);
    expect(ActivityLog::query()->where('event', 'task.status_changed')->count())->toBe(3);
});

it('leaves tasks alone that already have the requested values', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $tasks = bulkTasks($project);

    bulk($staff, $project, $tasks, ['status_id' => TaskStatus::defaultStatus()->id, 'due_mode' => 'set', 'due_date' => '2026-12-20']);

    expect(ActivityLog::query()->where('event', 'like', 'task.%')->count())->toBe(0);
});

it('creates the next occurrence with the new values when a recurring task is completed', function (): void {
    $staff = staff();
    $project = projectWith([$staff]);
    $tasks = bulkTasks($project, 1, ['recurrence' => 'weekly']);

    bulk($staff, $project, $tasks, [
        'status_id' => bulkDoneStatus()->id, 'due_mode' => 'set', 'due_date' => '2026-12-21',
        'assignee_mode' => 'replace', 'assignee_id' => $staff->id,
    ]);

    $next = Task::query()->whereKeyNot($tasks[0]->id)->sole();
    expect($next->due_date->toDateString())->toBe('2026-12-28')
        ->and($next->assignees()->pluck('users.id')->all())->toBe([$staff->id]);
});
