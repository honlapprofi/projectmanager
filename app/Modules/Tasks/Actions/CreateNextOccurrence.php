<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Tasks\Models\Task;
use App\Support\Cast;
use Illuminate\Support\Facades\DB;

/**
 * Ismétlődő feladat befejezésekor létrehozza a következő előfordulást
 * (eltolt dátumokkal, ugyanazokkal a felelősökkel és címkékkel, alapállapotban).
 * Feladatonként legfeljebb egyszer: újranyitás és ismételt befejezés
 * után sem keletkezik másodpéldány.
 */
final readonly class CreateNextOccurrence
{
    public function __construct(private ActivityLogger $activity) {}

    public function handle(Task $task): ?Task
    {
        if ($task->recurrence === null || $task->completed_at === null || $task->parent_id !== null) {
            return null;
        }

        return DB::transaction(function () use ($task): ?Task {
            // Zárolva újraolvassuk, hogy párhuzamos kérés se hozzon létre kettőt.
            $locked = Task::query()->whereKey($task->id)->lockForUpdate()->first();

            if ($locked === null || $locked->recurred_task_id !== null || $locked->recurrence === null) {
                return null;
            }

            $recurrence = $locked->recurrence;
            $status = $locked->project->defaultStatus();
            $maxPosition = Task::query()
                ->where('project_id', $locked->project_id)
                ->where('status_id', $status->id)
                ->max('position');

            $next = new Task([
                'project_id' => $locked->project_id,
                'status_id' => $status->id,
                'title' => $locked->title,
                'description' => $locked->description,
                'priority' => $locked->priority,
                'recurrence' => $recurrence,
                'start_date' => $locked->start_date !== null ? $recurrence->next($locked->start_date) : null,
                'due_date' => $locked->due_date !== null ? $recurrence->next($locked->due_date) : null,
                'position' => (is_numeric($maxPosition) ? (int) $maxPosition : 0) + 1,
                'owner_id' => $locked->owner_id,
            ]);
            $next->save();

            $assignees = [];
            foreach (DB::table('task_user')->where('task_id', $locked->id)->get(['user_id', 'assigned_by']) as $row) {
                $assignees[Cast::int($row->user_id)] = ['assigned_by' => $row->assigned_by];
            }
            $next->assignees()->sync($assignees);
            $next->labels()->sync($locked->labels()->pluck('labels.id')->all());

            $locked->recurred_task_id = $next->id;
            $locked->saveQuietly();
            $task->recurred_task_id = $next->id;

            $this->activity->log('task.recurred', $next, ['from_task_id' => $locked->id]);

            return $next;
        });
    }
}
