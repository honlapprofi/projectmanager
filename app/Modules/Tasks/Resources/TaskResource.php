<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Resources;

use App\Modules\Projects\Resources\ProjectResource;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use App\Modules\Users\Resources\UserSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Task
 */
final class TaskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = $request->user();

        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'project' => ProjectResource::make($this->whenLoaded('project')),
            'parent_id' => $this->parent_id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => TaskStatusResource::make($this->whenLoaded('status')),
            'status_id' => $this->status_id,
            'priority' => $this->priority->value,
            'priority_label' => $this->priority->label(),
            'recurrence' => $this->recurrence?->value,
            'start_date' => $this->start_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'is_completed' => $this->isCompleted(),
            'is_overdue' => $this->isOverdue(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'position' => $this->position,
            'assignees' => UserSummaryResource::collection($this->whenLoaded('assignees')),
            'creator' => UserSummaryResource::make($this->whenLoaded('creator')),
            'editor' => UserSummaryResource::make($this->whenLoaded('editor')),
            'subtasks_count' => $this->whenCounted('subtasks'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'can' => $this->when($viewer instanceof User && $this->relationLoaded('project'), fn (): array => [
                'update' => $viewer?->can('update', $this->resource) ?? false,
                'delete' => $viewer?->can('delete', $this->resource) ?? false,
            ]),
        ];
    }
}
