<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Notifications\Services\TaskChangeNotifier;
use App\Modules\Tasks\Models\Task;
use Illuminate\Support\Facades\DB;

/**
 * Gyors állapotváltás (listából, később Kanban-tábláról).
 */
final readonly class ChangeTaskStatus
{
    public function __construct(
        private SaveTask $saveTask,
        private ActivityLogger $activity,
        private CreateNextOccurrence $nextOccurrence,
        private TaskChangeNotifier $notifier,
    ) {}

    public function handle(Task $task, int $statusId): Task
    {
        if ($task->status_id === $statusId) {
            return $task;
        }

        return DB::transaction(function () use ($task, $statusId): Task {
            $from = $task->status_id;
            $this->saveTask->applyStatus($task, $statusId);
            $task->save();

            $this->activity->log('task.status_changed', $task, ['from' => $from, 'to' => $statusId]);
            $this->notifier->statusChanged($task, $from, $statusId);
            $this->nextOccurrence->handle($task);

            return $task;
        });
    }
}
