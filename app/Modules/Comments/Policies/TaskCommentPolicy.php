<?php

declare(strict_types=1);

namespace App\Modules\Comments\Policies;

use App\Modules\Comments\Models\TaskComment;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;

/**
 * Hozzászólás-jogosultságok. Aki látja a feladatot, hozzászólhat (az ügyfél
 * csak ügyfélnek is látható hozzászólást írhat). Belső hozzászólást ügyfél nem
 * lát. Törölni a szerző vagy admin tud; archivált projektben senki.
 */
final class TaskCommentPolicy
{
    public function view(User $actor, TaskComment $comment): bool
    {
        return ! ($comment->is_internal && $actor->isClient())
            && $this->canSeeTask($actor, $comment->task);
    }

    public function create(User $actor, Task $task): bool
    {
        return ! $task->project->isArchived() && $this->canSeeTask($actor, $task);
    }

    public function delete(User $actor, TaskComment $comment): bool
    {
        if ($comment->task->project->isArchived()) {
            return false;
        }

        return $actor->isAdmin()
            || ($comment->user_id === $actor->id && $this->view($actor, $comment));
    }

    private function canSeeTask(User $actor, Task $task): bool
    {
        return $actor->isAdmin() || $task->project->hasMember($actor);
    }
}
