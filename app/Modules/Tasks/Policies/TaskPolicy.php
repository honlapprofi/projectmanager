<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Policies;

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;

/**
 * Feladat-jogosultságok. Ügyfél csak olvas; munkatárs a saját projektjeiben
 * dolgozik; archivált projektben nem lehet módosítani.
 */
final class TaskPolicy
{
    public function view(User $actor, Task $task): bool
    {
        return $actor->isAdmin() || $task->project->hasMember($actor);
    }

    public function create(User $actor, Project $project): bool
    {
        return ! $project->isArchived() && $this->canWorkIn($actor, $project);
    }

    public function update(User $actor, Task $task): bool
    {
        return ! $task->project->isArchived() && $this->canWorkIn($actor, $task->project);
    }

    public function delete(User $actor, Task $task): bool
    {
        if ($task->project->isArchived()) {
            return false;
        }

        return $actor->isAdmin()
            || ($actor->isStaff() && $task->project->hasMember($actor)
                && ($task->created_by === $actor->id || $task->project->owner_id === $actor->id));
    }

    private function canWorkIn(User $actor, Project $project): bool
    {
        return $actor->isAdmin() || ($actor->isStaff() && $project->hasMember($actor));
    }
}
