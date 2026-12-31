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

    /**
     * A főadmin adatait csak ő maga módosíthatja.
     */
    public function update(User $actor, User $user): bool
    {
        return $actor->isAdmin() && (! $user->isOwner() || $actor->id === $user->id);
    }

    /**
     * Saját szerepkör vagy aktív állapot nem módosítható (kizárás elleni védelem),
     * és a főadmin senki által nem fokozható le és nem tiltható le.
     */
    public function changeRoleOrStatus(User $actor, User $user): bool
    {
        return $this->canManageOther($actor, $user);
    }

    /**
     * Felfüggesztés és feloldás: saját magát és a főadmint senki nem függesztheti fel.
     */
    public function suspend(User $actor, User $user): bool
    {
        return $this->canManageOther($actor, $user);
    }

    public function delete(User $actor, User $user): bool
    {
        return $this->canManageOther($actor, $user);
    }

    public function resetTwoFactor(User $actor, User $user): bool
    {
        return $this->canManageOther($actor, $user);
    }

    /**
     * Megtekintes a felhasznalo szemevel: kizarolag a foadmin, mas admin nem.
     */
    public function viewAs(User $actor, User $user): bool
    {
        return $actor->isOwner() && $actor->id !== $user->id && $user->is_active;
    }

    private function canManageOther(User $actor, User $user): bool
    {
        return $actor->isAdmin() && $actor->id !== $user->id && ! $user->isOwner();
    }
}
