<?php

declare(strict_types=1);

namespace App\Modules\Projects\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Actions\CreateNextOccurrence;
use App\Modules\Tasks\Actions\SaveTask;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Oszlop törlése egy projektből. A státusz globális marad (más projektek
 * továbbra is használják), ez a projekt csak elrejti. Ha vannak benne
 * feladatok (alfeladatok is), előbb a kiválasztott oszlopba kerülnek át.
 * Tömeges áthelyezés: feladatonként nem megy értesítő levél.
 */
final readonly class HideProjectColumn
{
    public function __construct(
        private SaveTask $saveTask,
        private CreateNextOccurrence $nextOccurrence,
        private ActivityLogger $activity,
    ) {}

    /**
     * @return int az áthelyezett feladatok száma
     */
    public function handle(User $actor, Project $project, TaskStatus $status, ?int $moveToStatusId): int
    {
        return DB::transaction(function () use ($actor, $project, $status, $moveToStatusId): int {
            // Párhuzamos törlés ellen a projekt sorát zároljuk.
            $project = Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            $visible = $project->visibleStatusIds();

            if (! in_array($status->id, $visible, true)) {
                throw ValidationException::withMessages(['status' => __('projects.columns.already_hidden')]);
            }

            if (count($visible) <= 1) {
                throw ValidationException::withMessages(['status' => __('projects.columns.last_column')]);
            }

            $tasks = Task::query()
                ->where('project_id', $project->id)
                ->where('status_id', $status->id)
                ->orderBy('position')
                ->orderBy('id')
                ->get();

            $target = null;

            if ($tasks->isNotEmpty()) {
                if ($moveToStatusId === null) {
                    throw ValidationException::withMessages(['move_to_status_id' => __('projects.columns.move_required')]);
                }

                if ($moveToStatusId === $status->id || ! in_array($moveToStatusId, $visible, true)) {
                    throw ValidationException::withMessages(['move_to_status_id' => __('projects.columns.move_invalid')]);
                }

                $target = TaskStatus::query()->findOrFail($moveToStatusId);

                foreach ($tasks as $task) {
                    $task->setRelation('project', $project);
                    $this->saveTask->applyStatus($task, $target->id);
                    $task->save();
                    $this->nextOccurrence->handle($task);
                }
            }

            $project->forceFill([
                'hidden_status_ids' => array_values(array_unique([...$project->hiddenStatusIds(), $status->id])),
            ])->save();

            $this->activity->log('project.column_hidden', $project, [
                'status' => $project->statusName($status),
                'moved' => $tasks->count(),
                'to' => $target !== null ? $project->statusName($target) : null,
            ], $actor);

            return $tasks->count();
        });
    }
}
