<?php

declare(strict_types=1);

namespace App\Modules\Templates\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Templates\Models\ProjectTemplate;
use App\Modules\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * A sablon feladatlistájának létrehozása egy (új) projektben.
 *
 * A határidők a projekt kezdőnapjához (ennek hiányában a mai naphoz)
 * viszonyítva számolódnak. Feladatonként nem megy értesítő levél: ez egy
 * tömeges létrehozás, a projekt létrejötte egy eseménynapló-bejegyzés.
 */
final readonly class ApplyProjectTemplate
{
    public function __construct(private ActivityLogger $activity) {}

    public function handle(User $actor, Project $project, ProjectTemplate $template): int
    {
        return DB::transaction(function () use ($actor, $project, $template): int {
            $statuses = TaskStatus::query()->get()->keyBy('id');
            $default = $project->defaultStatus();
            $base = $project->start_date ?? CarbonImmutable::today();

            /** @var array<int, int> $positions */
            $positions = [];
            $count = 0;

            foreach ($template->tasks()->get() as $item) {
                $wanted = $statuses->get($item->status_id ?? 0);
                // A projektben elrejtett oszlop helyett a legközelebbi látható.
                $status = $wanted !== null ? $project->closestVisibleStatus($wanted) : $default;
                $positions[$status->id] = ($positions[$status->id] ?? $this->maxPosition($project, $status->id)) + 1;

                $task = Task::query()->create([
                    'project_id' => $project->id,
                    'status_id' => $status->id,
                    'title' => $item->title,
                    'description' => $item->description,
                    'priority' => $item->priority,
                    // Ismétlődéshez határidő kell.
                    'recurrence' => $item->due_offset_days !== null ? $item->recurrence : null,
                    'start_date' => $item->start_offset_days !== null ? $base->addDays($item->start_offset_days) : null,
                    'due_date' => $item->due_offset_days !== null ? $base->addDays($item->due_offset_days) : null,
                    'position' => $positions[$status->id],
                    'owner_id' => $actor->id,
                ]);

                if ($status->is_completed) {
                    $task->forceFill(['completed_at' => now()])->save();
                }

                foreach ($item->subtaskTitles() as $i => $title) {
                    Task::query()->create([
                        'project_id' => $project->id,
                        'parent_id' => $task->id,
                        'status_id' => $default->id,
                        'title' => $title,
                        'priority' => $item->priority,
                        'position' => $i + 1,
                        'owner_id' => $actor->id,
                    ]);
                }

                $count++;
            }

            $this->activity->log('project.template_applied', $project, [
                'template' => $template->name,
                'tasks' => $count,
            ], $actor);

            return $count;
        });
    }

    private function maxPosition(Project $project, int $statusId): int
    {
        $max = Task::query()
            ->where('project_id', $project->id)
            ->where('status_id', $statusId)
            ->max('position');

        return is_numeric($max) ? (int) $max : 0;
    }
}
