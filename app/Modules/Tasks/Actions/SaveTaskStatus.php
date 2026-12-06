<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Tasks\Models\TaskStatus;
use Illuminate\Support\Facades\DB;

/**
 * Feladatállapot mentése. Pontosan egy alapértelmezett állapot lehet.
 */
final readonly class SaveTaskStatus
{
    public function __construct(private ActivityLogger $activity) {}

    /**
     * @param  array{name: string, color: string, position: int, is_default?: bool, is_completed?: bool}  $data
     */
    public function handle(array $data, ?TaskStatus $status = null): TaskStatus
    {
        return DB::transaction(function () use ($data, $status): TaskStatus {
            $isNew = $status === null;
            $status ??= new TaskStatus;
            $status->fill($data)->save();

            if ($status->is_default) {
                TaskStatus::query()->whereKeyNot($status->id)->update(['is_default' => false]);
            } elseif (! TaskStatus::query()->where('is_default', true)->exists()) {
                $status->forceFill(['is_default' => true])->save();
            }

            $this->activity->log($isNew ? 'task_status.created' : 'task_status.updated', $status, ['name' => $status->name]);

            return $status;
        });
    }
}
