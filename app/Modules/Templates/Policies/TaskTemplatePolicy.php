<?php

declare(strict_types=1);

namespace App\Modules\Templates\Policies;

use App\Modules\Templates\Models\TaskTemplate;
use App\Modules\Users\Models\User;

/**
 * Sablonokat munkatárs és admin használ és hoz létre; módosítani,
 * törölni a létrehozó vagy admin tud.
 */
final class TaskTemplatePolicy
{
    public function viewAny(User $actor): bool
    {
        return ! $actor->isClient();
    }

    public function create(User $actor): bool
    {
        return ! $actor->isClient();
    }

    public function update(User $actor, TaskTemplate $template): bool
    {
        return $actor->isAdmin() || ($actor->isStaff() && $template->created_by === $actor->id);
    }

    public function delete(User $actor, TaskTemplate $template): bool
    {
        return $this->update($actor, $template);
    }
}
