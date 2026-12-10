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

    private ?int $projectDefaultId = null;

    /**
     * A megjelenített név a projekt egyedi státuszneve lesz, ha van.
     */
    public function forProject(?Project $project): self
    {
        $this->project = $project;

        return $this;
    }

    /**
     * A projektben látható státuszok sorrendben, a projekt egyedi neveivel.
     * Az „alapállapot” a projekt saját alap oszlopa (ha a globálisat elrejtették).
     * Projekt nélkül az összes státusz.
     *
     * @return list<array<array-key, mixed>>
     */
    public static function listFor(?Project $project, ?Request $request = null): array
    {
        $request ??= request();
        $statuses = $project?->visibleStatuses() ?? TaskStatus::query()->ordered()->get();
        $defaultId = $project?->defaultStatus()->id;

        return array_values($statuses
            ->map(static function (TaskStatus $status) use ($project, $defaultId, $request): array {
                $resource = self::make($status)->forProject($project);
                $resource->projectDefaultId = $defaultId;

                return $resource->resolve($request);
            })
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
            'is_default' => $this->projectDefaultId !== null ? $this->projectDefaultId === $this->id : $this->is_default,
            'is_completed' => $this->is_completed,
            'tasks_count' => $this->whenCounted('tasks'),
        ];
    }
}
