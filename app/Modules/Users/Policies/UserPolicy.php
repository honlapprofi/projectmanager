<?php

declare(strict_types=1);

namespace App\Modules\Users\Policies;

use App\Modules\Users\Models\User;

/**
 * Felhasználókezelés: kizárólag adminisztrátor.
 */
final class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function create(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function update(User $actor, User $user): bool
    {
        return $actor->isAdmin();
    }

    /**
     * Saját szerepkör vagy aktív állapot nem módosítható (kizárás elleni védelem).
     */
    public function changeRoleOrStatus(User $actor, User $user): bool
    {
        return $actor->isAdmin() && $actor->id !== $user->id;
    }

    public function delete(User $actor, User $user): bool
    {
        return $actor->isAdmin() && $actor->id !== $user->id;
    }

    public function resetTwoFactor(User $actor, User $user): bool
    {
        return $actor->isAdmin() && $actor->id !== $user->id;
    }
}
