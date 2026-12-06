<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Policies;

use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Users\Models\User;

final class TaskStatusPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function create(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function update(User $actor, TaskStatus $status): bool
    {
        return $actor->isAdmin();
    }

    public function delete(User $actor, TaskStatus $status): bool
    {
        return $actor->isAdmin();
    }
}
