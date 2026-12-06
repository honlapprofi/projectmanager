<?php

declare(strict_types=1);

namespace App\Modules\Attachments\Policies;

use App\Modules\Attachments\Models\TaskAttachment;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;

/**
 * Csatolmány-jogosultságok. Aki látja a feladatot, tölthet fel (ügyfél csak
 * ügyfélnek is látható fájlt). Belső fájlt ügyfél nem lát és nem tölt le.
 * Törölni a feltöltő, a projekt felelőse vagy admin tud.
 */
final class TaskAttachmentPolicy
{
    public function view(User $actor, TaskAttachment $attachment): bool
    {
        return ! ($attachment->is_internal && $actor->isClient())
            && $this->canSeeTask($actor, $attachment->task);
    }

    public function create(User $actor, Task $task): bool
    {
        return ! $task->project->isArchived() && $this->canSeeTask($actor, $task);
    }

    public function delete(User $actor, TaskAttachment $attachment): bool
    {
        $project = $attachment->task->project;

        if ($project->isArchived()) {
            return false;
        }

        return $actor->isAdmin()
            || ($this->view($actor, $attachment)
                && ($attachment->user_id === $actor->id || ($actor->isStaff() && $project->owner_id === $actor->id)));
    }

    private function canSeeTask(User $actor, Task $task): bool
    {
        return $actor->isAdmin() || $task->project->hasMember($actor);
    }
}
