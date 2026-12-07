<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Resources;

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\TaskStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TaskStatus
 */
final class TaskStatusResource extends JsonResource
{
    private ?Project $project = null;

    /**
     * A megjelenített név a projekt egyedi státuszneve lesz, ha van.
     */
    public function forProject(?Project $project): self
    {
        $this->project = $project;

        return $this;
    }

    /**
     * Az összes státusz sorrendben, a projekt egyedi neveivel.
     *
     * @return list<array<array-key, mixed>>
     */
    public static function listFor(?Project $project, ?Request $request = null): array
    {
        $request ??= request();

        return array_values(TaskStatus::query()->ordered()->get()
            ->map(static fn (TaskStatus $status): array => self::make($status)->forProject($project)->resolve($request))
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->project !== null && $this->resource instanceof TaskStatus
                ? $this->project->statusName($this->resource)
                : $this->name,
            'global_name' => $this->name,
            'color' => $this->color,
            'position' => $this->position,
            'is_default' => $this->is_default,
            'is_completed' => $this->is_completed,
            'tasks_count' => $this->whenCounted('tasks'),
        ];
    }
}
