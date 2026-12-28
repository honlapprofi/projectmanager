<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Notifications\Services\TaskChangeNotifier;
use App\Modules\Tasks\Models\Task;
use Illuminate\Support\Facades\DB;

/**
 * Feladat törlése (soft delete) az alfeladataival együtt.
 */
final readonly class DeleteTask
{
    public function __construct(
        private ActivityLogger $activity,
        private TaskChangeNotifier $notifier,
    ) {}

    public function handle(Task $task): void
    {
        DB::transaction(function () use ($task): void {
            $this->notifier->deleted($task);
            // A visszaallitas csak azt hozza vissza, ami most, ezzel egyutt torlodott.
            $task->subtasks()->update(['trashed_via' => Task::TRASHED_WITH_PARENT]);
            $task->subtasks()->delete();
            $task->delete();

            $this->activity->log('task.deleted', $task, ['title' => $task->title]);
        });
    }
}
