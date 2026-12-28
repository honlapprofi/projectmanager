<?php

declare(strict_types=1);

namespace App\Modules\Projects\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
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
            // A visszaallitas csak azt hozza vissza, ami most, ezzel egyutt torlodott.
            $project->tasks()->update(['trashed_via' => Task::TRASHED_WITH_PROJECT]);
            $project->tasks()->delete();
            $project->delete();

            $this->activity->log('project.deleted', $project, ['name' => $project->name]);
        });
    }
}
