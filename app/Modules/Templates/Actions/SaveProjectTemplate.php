<?php

declare(strict_types=1);

namespace App\Modules\Templates\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Templates\Models\ProjectTemplate;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Projekt sablon létrehozása / módosítása a feladatlistával együtt, egy
 * tranzakcióban. A feladatlista minden mentéskor teljes egészében cserélődik
 * (a sorrend az űrlap sorrendje).
 *
 * @phpstan-type TemplateTaskData array{title: string, description?: string|null, status_id?: int|null, priority: string, recurrence?: string|null, start_offset_days?: int|null, due_offset_days?: int|null, subtasks?: list<string>}
 * @phpstan-type TemplateData array{name: string, description?: string|null, color: string, status_names?: array<int, string>, hidden_status_ids?: list<int>, tasks?: list<TemplateTaskData>}
 */
final readonly class SaveProjectTemplate
{
    public function __construct(private ActivityLogger $activity) {}

    /**
     * @param  TemplateData  $data
     */
    public function handle(User $actor, array $data, ?ProjectTemplate $template = null): ProjectTemplate
    {
        return DB::transaction(function () use ($actor, $data, $template): ProjectTemplate {
            $isNew = $template === null;
            $template ??= new ProjectTemplate;

            $template->fill([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'color' => $data['color'],
                'status_names' => ($data['status_names'] ?? []) === [] ? null : $data['status_names'],
                'hidden_status_ids' => ($data['hidden_status_ids'] ?? []) === [] ? null : $data['hidden_status_ids'],
            ]);

            if ($isNew) {
                $template->created_by ??= $actor->id;
            }

            $template->save();

            $template->tasks()->delete();

            foreach ($data['tasks'] ?? [] as $position => $task) {
                $template->tasks()->create([
                    'title' => $task['title'],
                    'description' => $task['description'] ?? null,
                    'status_id' => $task['status_id'] ?? null,
                    'priority' => $task['priority'],
                    'recurrence' => $task['recurrence'] ?? null,
                    'start_offset_days' => $task['start_offset_days'] ?? null,
                    'due_offset_days' => $task['due_offset_days'] ?? null,
                    'subtasks' => $task['subtasks'] ?? [],
                    'position' => $position + 1,
                ]);
            }

            $this->activity->log(
                $isNew ? 'template.project_created' : 'template.project_updated',
                $template,
                ['name' => $template->name, 'tasks' => count($data['tasks'] ?? [])],
                $actor,
            );

            return $template;
        });
    }
}
