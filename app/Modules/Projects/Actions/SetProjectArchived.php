<?php

declare(strict_types=1);

namespace App\Modules\Projects\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Projects\Models\Project;

/**
 * Projekt archiválása vagy visszaállítása archívumból.
 */
final readonly class SetProjectArchived
{
    public function __construct(private ActivityLogger $activity) {}

    public function handle(Project $project, bool $archived): void
    {
        $project->archived_at = $archived ? now() : null;
        $project->save();

        $this->activity->log($archived ? 'project.archived' : 'project.restored', $project);
    }
}
