<?php

declare(strict_types=1);

namespace App\Modules\Templates\Resources;

use App\Modules\Templates\Models\ProjectTemplate;
use App\Modules\Templates\Models\ProjectTemplateTask;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ProjectTemplate
 */
final class ProjectTemplateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'color' => $this->color,
            // Objektumként megy ki (a JsonResource a számkulcsos tömböt listává alakítaná).
            'status_names' => (object) $this->statusNames(),
            'hidden_status_ids' => $this->hiddenStatusIds(),
            'tasks_count' => $this->whenCounted('tasks'),
            'tasks' => $this->whenLoaded('tasks', fn (): array => $this->tasks
                ->map(static fn (ProjectTemplateTask $task): array => [
                    'id' => $task->id,
                    'title' => $task->title,
                    'description' => $task->description,
                    'status_id' => $task->status_id,
                    'priority' => $task->priority->value,
                    'recurrence' => $task->recurrence?->value,
                    'start_offset_days' => $task->start_offset_days,
                    'due_offset_days' => $task->due_offset_days,
                    'subtasks' => $task->subtaskTitles(),
                ])
                ->values()
                ->all()),
            'creator' => $this->creator?->name,
            'updated_at' => $this->updated_at?->toIso8601String(),
            'can' => [
                'update' => $request->user()?->can('update', $this->resource) ?? false,
                'delete' => $request->user()?->can('delete', $this->resource) ?? false,
            ],
        ];
    }
}
