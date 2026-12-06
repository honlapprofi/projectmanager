<?php

declare(strict_types=1);

namespace App\Modules\Templates\Resources;

use App\Modules\Templates\Models\TaskTemplate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TaskTemplate
 */
final class TaskTemplateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'title' => $this->title,
            'description' => $this->description,
            'priority' => $this->priority->value,
            'due_in_days' => $this->due_in_days,
            'subtasks' => $this->subtaskTitles(),
            'priority_label' => $this->priority->label(),
            'creator' => $this->creator?->name,
            'updated_at' => $this->updated_at?->toIso8601String(),
            'can' => [
                'update' => $request->user()?->can('update', $this->resource) ?? false,
                'delete' => $request->user()?->can('delete', $this->resource) ?? false,
            ],
        ];
    }
}
