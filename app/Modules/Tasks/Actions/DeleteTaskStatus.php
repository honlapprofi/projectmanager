<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use Illuminate\Validation\ValidationException;

/**
 * Állapot törlése csak akkor, ha egyetlen feladat sem használja, és nem ez
 * az alapértelmezett.
 */
final readonly class DeleteTaskStatus
{
    public function __construct(private ActivityLogger $activity) {}

    public function handle(TaskStatus $status): void
    {
        if ($status->is_default) {
            throw ValidationException::withMessages(['status' => __('task_statuses.cannot_delete_default')]);
        }

        if (Task::withTrashed()->where('status_id', $status->id)->exists()) {
            throw ValidationException::withMessages(['status' => __('task_statuses.in_use')]);
        }

        $status->delete();

        $this->activity->log('task_status.deleted', properties: ['name' => $status->name]);
    }
}
