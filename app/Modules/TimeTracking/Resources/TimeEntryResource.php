<?php

declare(strict_types=1);

namespace App\Modules\TimeTracking\Resources;

use App\Modules\TimeTracking\Models\TimeEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TimeEntry
 */
final class TimeEntryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => $this->user->name,
            'user_id' => $this->user_id,
            'started_at' => $this->started_at->toIso8601String(),
            'ended_at' => $this->ended_at?->toIso8601String(),
            'seconds' => $this->seconds($this->task->project->archived_at),
            'note' => $this->note,
            'is_running' => $this->isRunning(),
            'can' => [
                'delete' => $request->user()?->can('delete', $this->resource) ?? false,
            ],
        ];
    }
}
