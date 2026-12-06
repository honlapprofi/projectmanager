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
    public function __construct(private ActivityLogger $activity) {}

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
            if ($actor->can('changeRoleOrStatus', $user)) {
                $user->role_id = Role::idFor(RoleSlug::from($data['role']));
                $user->is_active = $data['is_active'];
            }

            $passwordChanged = filled($data['password'] ?? null);

            if ($passwordChanged) {
                $user->password = (string) $data['password'];
                $user->setRememberToken(Str::random(60));
            }

            $changes = array_keys($user->getDirty());
            $user->save();

            if ($passwordChanged || ! $user->is_active) {
                $this->terminateSessions($user);
            }

            $this->activity->log('user.updated', $user, ['changes' => array_values(array_diff($changes, ['password', 'remember_token']))]);

            return $user->refresh();
        });
    }

    private function terminateSessions(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
    }
}
