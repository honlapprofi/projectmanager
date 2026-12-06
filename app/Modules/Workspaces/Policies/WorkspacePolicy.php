<?php

declare(strict_types=1);

namespace App\Modules\Workspaces\Policies;

use App\Modules\Users\Models\User;
use App\Modules\Workspaces\Models\Workspace;

final class WorkspacePolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, Workspace $workspace): bool
    {
        return $actor->isAdmin()
            || Workspace::query()->whereKey($workspace->id)->visibleTo($actor)->exists();
    }

    public function create(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function update(User $actor, Workspace $workspace): bool
    {
        return $actor->isAdmin();
    }

    public function delete(User $actor, Workspace $workspace): bool
    {
        return $actor->isAdmin();
    }
}
