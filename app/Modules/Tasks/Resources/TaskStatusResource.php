<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Resources;

use App\Modules\Tasks\Models\TaskStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TaskStatus
 */
final class TaskStatusResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'color' => $this->color,
            'position' => $this->position,
            'is_default' => $this->is_default,
            'is_completed' => $this->is_completed,
            'tasks_count' => $this->whenCounted('tasks'),
        ];
    }
}
