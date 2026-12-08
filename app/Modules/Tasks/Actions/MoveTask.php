<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Notifications\Services\TaskChangeNotifier;
use App\Modules\Tasks\Models\Task;
use Illuminate\Support\Facades\DB;

/**
 * Kanban-mozgatás: a feladat a cél státusz oszlopába kerül a megadott helyre,
 * az oszlop többi feladatának sorrendje folytonosan újraszámozódik.
 */
final readonly class MoveTask
{
    public function __construct(
        private SaveTask $saveTask,
        private ActivityLogger $activity,
        private CreateNextOccurrence $nextOccurrence,
        private TaskChangeNotifier $notifier,
    ) {}

    public function handle(Task $task, int $statusId, int $index): Task
    {
        return DB::transaction(function () use ($task, $statusId, $index): Task {
            $from = $task->status_id;

            if ($from !== $statusId) {
                $this->saveTask->applyStatus($task, $statusId);
            }

            // Az oszlop jelenlegi sorrendje a mozgatott feladat nélkül (zárolva).
            $ids = Task::query()
                ->where('project_id', $task->project_id)
                ->where('status_id', $statusId)
                ->whereNull('parent_id')
                ->whereKeyNot($task->id)
                ->orderBy('position')
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id')
                ->all();

            $index = max(0, min($index, count($ids)));
            array_splice($ids, $index, 0, [$task->id]);

            foreach ($ids as $position => $id) {
                if ($id === $task->id) {
                    $task->position = $position + 1;

                    continue;
                }

                Task::query()->whereKey($id)->update(['position' => $position + 1]);
            }

            $task->save();

            if ($from !== $statusId) {
                $this->activity->log('task.status_changed', $task, ['from' => $from, 'to' => $statusId]);
                $this->notifier->statusChanged($task, $from, $statusId);
                $this->nextOccurrence->handle($task);
            }

            return $task;
        });
    }
}
