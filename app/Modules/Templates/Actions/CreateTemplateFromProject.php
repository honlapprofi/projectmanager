<?php

declare(strict_types=1);

namespace App\Modules\Templates\Actions;

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Templates\Models\ProjectTemplate;
use App\Modules\Users\Models\User;
use Carbon\CarbonImmutable;

/**
 * Meglévő projekt mentése sablonként: szín, leírás, oszlopnevek és a fő
 * feladatok (alfeladat-címekkel, oszloppal, prioritással, ismétlődéssel).
 * A dátumok a projekt kezdőnapjához (ennek hiányában a létrehozás napjához)
 * viszonyított napokká alakulnak; a korábbiak elhagyódnak.
 */
final readonly class CreateTemplateFromProject
{
    public function __construct(private SaveProjectTemplate $save) {}

    public function handle(User $actor, Project $project, string $name): ProjectTemplate
    {
        $base = $project->start_date ?? ($project->created_at ?? CarbonImmutable::now())->startOfDay();

        $tasks = [];

        $items = $project->tasks()
            ->whereNull('parent_id')
            ->with(['subtasks' => static fn ($q) => $q->orderBy('position')->orderBy('id')])
            ->orderBy('status_id')
            ->orderBy('position')
            ->limit(ProjectTemplate::MAX_TASKS)
            ->get();

        foreach ($items as $task) {
            /** @var Task $task */
            $subtasks = [];

            foreach ($task->subtasks as $subtask) {
                $subtasks[] = $subtask->title;
            }

            $due = $this->offset($base, $task->due_date);

            $tasks[] = [
                'title' => $task->title,
                'description' => $task->description,
                'status_id' => $task->status_id,
                'priority' => $task->priority->value,
                'recurrence' => $due !== null ? $task->recurrence?->value : null,
                'start_offset_days' => $this->offset($base, $task->start_date),
                'due_offset_days' => $due,
                'subtasks' => array_slice($subtasks, 0, 50),
            ];
        }

        return $this->save->handle($actor, [
            'name' => mb_substr($name, 0, 120),
            'description' => $project->description,
            'color' => $project->color,
            'status_names' => $project->status_names ?? [],
            'hidden_status_ids' => $project->hiddenStatusIds(),
            'tasks' => $tasks,
        ]);
    }

    private function offset(CarbonImmutable $base, ?CarbonImmutable $date): ?int
    {
        if ($date === null) {
            return null;
        }

        $days = (int) $base->diffInDays($date, false);

        return $days >= 0 && $days <= 3650 ? $days : null;
    }
}
