<?php

declare(strict_types=1);

namespace App\Modules\Projects\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Projects\Models\Project;
use Illuminate\Support\Facades\DB;

/**
 * Projekt törlése (soft delete) a feladataival együtt.
 */
final readonly class DeleteProject
{
    public function __construct(private ActivityLogger $activity) {}

    public function handle(Project $project): void
    {
        DB::transaction(function () use ($project): void {
            $project->tasks()->delete();
            $project->delete();

            $this->activity->log('project.deleted', $project, ['name' => $project->name]);
        });
    }
}
