<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Tasks\Models\Task;
use Illuminate\Support\Facades\DB;

/**
 * Feladat törlése (soft delete) az alfeladataival együtt.
 */
final readonly class DeleteTask
{
    public function __construct(private ActivityLogger $activity) {}

    public function handle(Task $task): void
    {
        DB::transaction(function () use ($task): void {
            $task->subtasks()->delete();
            $task->delete();

            $this->activity->log('task.deleted', $task, ['title' => $task->title]);
        });
    }
}
