<?php

declare(strict_types=1);

namespace App\Modules\Users\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Users\Enums\RoleSlug;
use App\Modules\Users\Models\Role;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class UpdateUser
{
    public function __construct(
        private ActivityLogger $activity,
        private SetUserSuspension $suspension,
    ) {}

    /**
     * @param  array{name: string, email: string, role: string, is_active: bool, password?: string|null}  $data
     */
    public function handle(User $actor, User $user, array $data): User
    {
        return DB::transaction(function () use ($actor, $user, $data): User {
            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
            ]);

            // Saját szerepkör és állapot nem módosítható (kizárás elleni védelem).
            $changeStatus = $actor->can('changeRoleOrStatus', $user) && $user->is_active !== $data['is_active'];

            if ($actor->can('changeRoleOrStatus', $user)) {
                $user->role_id = Role::idFor(RoleSlug::from($data['role']));
            }

            $passwordChanged = filled($data['password'] ?? null);

            if ($passwordChanged) {
                $user->password = (string) $data['password'];
                $user->setRememberToken(Str::random(60));
            }

            $changes = array_keys($user->getDirty());
            $user->save();

            if ($passwordChanged) {
                $this->terminateSessions($user);
            }

            $this->activity->log('user.updated', $user, ['changes' => array_values(array_diff($changes, ['password', 'remember_token']))]);

            // Az aktív állapot váltása ugyanazon az úton megy, mint a Felfüggesztés gomb.
            if ($changeStatus) {
                $data['is_active'] ? $this->suspension->unsuspend($user) : $this->suspension->suspend($user);
            }

            return $user->refresh();
        });
    }

    private function terminateSessions(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
    }
}
