<?php

declare(strict_types=1);

namespace App\Modules\TimeTracking\Policies;

use App\Modules\Tasks\Models\Task;
use App\Modules\TimeTracking\Models\TimeEntry;
use App\Modules\Users\Models\User;

/**
 * Időmérés: csak munkatárs és admin, aktív projektben, ahol dolgozhat.
 * Ügyfél nem lát és nem rögzít időt.
 */
final class TimeEntryPolicy
{
    public function viewAny(User $actor, Task $task): bool
    {
        return ! $actor->isClient() && ($actor->isAdmin() || $task->project->hasMember($actor));
    }

    public function create(User $actor, Task $task): bool
    {
        return ! $task->project->isArchived()
            && ($actor->isAdmin() || ($actor->isStaff() && $task->project->hasMember($actor)));
    }

    public function delete(User $actor, TimeEntry $entry): bool
    {
        if ($entry->task->project->isArchived()) {
            return false;
        }

        return $actor->isAdmin() || ($entry->user_id === $actor->id && ! $actor->isClient());
    }
}
