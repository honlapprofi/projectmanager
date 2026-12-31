<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Resources;

use App\Modules\Labels\Models\Label;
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
            'project' => $this->whenLoaded('project', fn () => ProjectResource::make($this->project)->resolve($request)),
            'parent_id' => $this->parent_id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->whenLoaded('status', fn () => TaskStatusResource::make($this->status)
                ->forProject($this->relationLoaded('project') ? $this->project : null)
                ->resolve($request)),
            'status_id' => $this->status_id,
            'priority' => $this->priority->value,
            'priority_label' => $this->priority->label(),
            'is_client_report' => $this->isClientReport(),
            'recurrence' => $this->recurrence?->value,
            'start_date' => $this->start_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'is_completed' => $this->isCompleted(),
            'is_overdue' => $this->isOverdue(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'approval_state' => $this->approval_state?->value,
            'approval_label' => $this->approval_state?->label(),
            'position' => $this->position,
            'assignees' => $this->whenLoaded('assignees', fn () => UserSummaryResource::collection($this->assignees)->resolve($request)),
            // A cimkek belsok, ugyfel nem kapja meg oket.
            'labels' => $this->when(
                $this->relationLoaded('labels') && $viewer instanceof User && ! $viewer->isClient(),
                fn (): array => $this->labels->sortBy('name')->map(static fn (Label $label): array => $label->summary())->values()->all(),
            ),
            'creator' => $this->whenLoaded('creator', fn () => $this->creator !== null ? UserSummaryResource::make($this->creator)->resolve($request) : null),
            'editor' => $this->whenLoaded('editor', fn () => $this->editor !== null ? UserSummaryResource::make($this->editor)->resolve($request) : null),
            // Hany nyitott feladatra var meg.
            'waiting_for_count' => $this->whenCounted('waiting_for_count'),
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
