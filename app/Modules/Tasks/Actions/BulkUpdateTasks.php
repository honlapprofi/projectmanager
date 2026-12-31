<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Notifications\Services\TaskChangeNotifier;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tobb feladat statusza, felelose vagy hatarideje egyszerre. Vagy mindegyik
 * modosul, vagy egyik sem. Az ertesitok egy levelbe gyulnek cimzettenkent.
 */
final readonly class BulkUpdateTasks
{
    public function __construct(
        private SaveTask $saveTask,
        private CreateNextOccurrence $nextOccurrence,
        private ActivityLogger $activity,
        private TaskChangeNotifier $notifier,
    ) {}

    /**
     * @param  list<int>  $taskIds
     * @param  array{status_id: int|null, assignee_mode: string|null, assignee_id: int, due_mode: string|null, due_date: string|null}  $changes
     * @return int a tenylegesen modosult feladatok szama
     */
    public function handle(User $actor, Project $project, array $taskIds, array $changes): int
    {
        return DB::transaction(function () use ($actor, $project, $taskIds, $changes): int {
            $tasks = Task::query()
                ->where('project_id', $project->id)
                ->whereKey($taskIds)
                ->orderBy('position')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $tasks->each->setRelation('project', $project);

            $this->guardDueDate($tasks, $changes['due_mode'], $changes['due_date']);

            return $tasks->filter(fn (Task $task): bool => $this->update($actor, $task, $changes))->count();
        });
    }

    /**
     * @param  array{status_id: int|null, assignee_mode: string|null, assignee_id: int, due_mode: string|null, due_date: string|null}  $changes
     */
    private function update(User $actor, Task $task, array $changes): bool
    {
        $before = $this->notifier->snapshot($task);
        $fromStatus = $task->status_id;
        $fields = [];

        if ($changes['due_mode'] !== null) {
            $task->due_date = $changes['due_mode'] === 'set' ? CarbonImmutable::parse((string) $changes['due_date']) : null;

            if ($task->isDirty('due_date')) {
                $fields[] = 'due_date';
            }
        }

        if ($changes['assignee_mode'] !== null && $this->syncAssignees($actor, $task, $changes['assignee_mode'], $changes['assignee_id'])) {
            $fields[] = 'assignees';
        }

        $statusChanged = $changes['status_id'] !== null && $changes['status_id'] !== $fromStatus;

        if ($statusChanged) {
            $this->saveTask->applyStatus($task, (int) $changes['status_id']);
        }

        if ($fields === [] && ! $statusChanged) {
            return false;
        }

        $task->save();

        if ($fields !== []) {
            $this->activity->log('task.updated', $task, ['changes' => $fields, 'bulk' => true], $actor);
        }

        if ($statusChanged) {
            $this->activity->log('task.status_changed', $task, ['from' => $fromStatus, 'to' => $task->status_id, 'bulk' => true], $actor);
        }

        $this->notifier->updated($task, $before, $actor);
        // A kovetkezo elofordulas mar az uj hataridovel es felelossel jon letre.
        $this->nextOccurrence->handle($task);

        return true;
    }

    private function syncAssignees(User $actor, Task $task, string $mode, int $userId): bool
    {
        $target = $mode === 'clear' ? [] : [$userId => ['assigned_by' => $actor->id]];
        $current = $task->assignees()->pluck('users.id')->all();

        // Aki mar felelos, annal megmarad, hogy eredetileg ki osztotta ki.
        if (in_array($userId, $current, true)) {
            $target = $mode === 'clear' ? [] : [$userId];
        }

        $result = $task->assignees()->sync($target, $mode !== 'add');

        return $result['attached'] !== [] || $result['detached'] !== [];
    }

    /**
     * @param  Collection<int, Task>  $tasks
     */
    private function guardDueDate(Collection $tasks, ?string $mode, ?string $date): void
    {
        [$problems, $message] = match ($mode) {
            'set' => [$tasks->filter(static fn (Task $t): bool => $t->start_date !== null && $t->start_date->toDateString() > (string) $date), 'tasks.bulk.due_before_start'],
            'clear' => [$tasks->filter(static fn (Task $t): bool => $t->recurrence !== null), 'tasks.bulk.recurring_needs_due'],
            default => [new Collection, ''],
        };

        if ($problems->isNotEmpty()) {
            $titles = $problems->take(5)->map(static fn (Task $t): string => '„'.$t->title.'”')->implode(', ');

            throw ValidationException::withMessages([
                'due_date' => __($message, ['tasks' => $titles.($problems->count() > 5 ? ' …' : '')]),
            ]);
        }
    }
}
