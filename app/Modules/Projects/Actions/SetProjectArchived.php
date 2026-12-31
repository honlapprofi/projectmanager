<?php

declare(strict_types=1);

namespace App\Modules\Projects\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Projects\Models\Project;
use App\Modules\TimeTracking\Services\TimeTracker;
use App\Support\Cast;
use Illuminate\Support\Facades\DB;

/**
 * Projekt archiválása vagy visszaállítása archívumból. Archivalaskor a
 * projektben futo idomeresek leallnak.
 */
final readonly class SetProjectArchived
{
    public function __construct(
        private ActivityLogger $activity,
        private TimeTracker $timeTracker,
    ) {}

    public function handle(Project $project, bool $archived): void
    {
        // Ismetelt keres ne irja at az archivalas idejet, az idomeres eddig szamit.
        if ($project->isArchived() === $archived) {
            return;
        }

        DB::transaction(function () use ($project, $archived): void {
            if ($archived) {
                $project->archived_at = now();
                $project->save();
            }

            // Visszaallitaskor a regrol bennragadt meres meg az archivalas idejevel zarul.
            $this->timeTracker->stopForTasks(Cast::idList($project->tasks()->pluck('id')->all()));

            if (! $archived) {
                $project->archived_at = null;
                $project->save();
            }

            $this->activity->log($archived ? 'project.archived' : 'project.restored', $project);
        });
    }
}
