<?php

declare(strict_types=1);

namespace App\Modules\Projects\Policies;

use App\Modules\Projects\Models\Project;
use App\Modules\Users\Models\User;

/**
 * Projektszintű hozzáférés: a szerepkör mellett a projekttagság dönt.
 */
final class ProjectPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, Project $project): bool
    {
        return $actor->isAdmin() || $project->hasMember($actor);
    }

    public function create(User $actor): bool
    {
        return $actor->isAdmin() || $actor->isStaff();
    }

    /**
     * Szerkesztés, archiválás, tagkezelés: admin vagy a projekt felelőse.
     */
    public function update(User $actor, Project $project): bool
    {
        return $actor->isAdmin()
            || ($actor->isStaff() && $project->owner_id === $actor->id);
    }

    public function manageMembers(User $actor, Project $project): bool
    {
        return $this->update($actor, $project);
    }

    public function archive(User $actor, Project $project): bool
    {
        return $this->update($actor, $project);
    }

    /**
     * Hibat az ugyfel jelent be, a sajat, nem archivalt projektjehez.
     */
    public function reportBug(User $actor, Project $project): bool
    {
        return $actor->isClient() && ! $project->isArchived() && $project->hasMember($actor);
    }

    public function delete(User $actor, Project $project): bool
    {
        return $actor->isAdmin();
    }
}
