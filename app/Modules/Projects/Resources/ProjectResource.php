<?php

declare(strict_types=1);

namespace App\Modules\Projects\Resources;

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use App\Modules\Users\Resources\UserSummaryResource;
use App\Modules\Workspaces\Resources\WorkspaceResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Project
 */
final class ProjectResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = $request->user();

        return [
            'id' => $this->id,
            'workspace_id' => $this->workspace_id,
            'workspace' => $this->whenLoaded('workspace', fn () => WorkspaceResource::make($this->workspace)->resolve($request)),
            'name' => $this->name,
            'description' => $this->description,
            'color' => $this->color,
            // Objektumként megy ki, hogy a JS oldalon azonosító szerint kereshető legyen.
            'status_names' => (object) ($this->status_names ?? []),
            'hidden_status_ids' => $this->hiddenStatusIds(),
            'start_date' => $this->start_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'is_archived' => $this->isArchived(),
            'archived_at' => $this->archived_at?->toIso8601String(),
            'owner' => $this->whenLoaded('owner', fn () => $this->owner !== null ? UserSummaryResource::make($this->owner)->resolve($request) : null),
            'members' => $this->whenLoaded('members', fn () => UserSummaryResource::collection($this->members)->resolve($request)),
            'members_count' => $this->whenCounted('members'),
            'tasks_count' => $this->whenCounted('tasks'),
            'open_tasks_count' => $this->whenCounted('tasks as open_tasks_count'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'can' => $this->when($viewer instanceof User, fn (): array => [
                'update' => $viewer?->can('update', $this->resource) ?? false,
                'delete' => $viewer?->can('delete', $this->resource) ?? false,
                'create_task' => $viewer?->can('create', [Task::class, $this->resource]) ?? false,
            ]),
        ];
    }
}
