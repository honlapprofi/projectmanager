<?php

declare(strict_types=1);

namespace App\Modules\Users\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Users\Enums\RoleSlug;
use App\Modules\Users\Exceptions\InvitationDeliveryFailed;
use App\Modules\Users\Models\Role;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class CreateUser
{
    public function __construct(
        private SendAccountSetupLink $sendSetupLink,
        private ActivityLogger $activity,
    ) {}

    /**
     * A felhasználó a levélküldés hibája esetén is létrejön; ilyenkor a
     * meghívó a felhasználók listájából újraküldhető.
     *
     * @param  array{name: string, email: string, role: string, password?: string|null, send_invitation?: bool}  $data
     *
     * @throws InvitationDeliveryFailed
     */
    public function handle(array $data): User
    {
        $user = DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'role_id' => Role::idFor(RoleSlug::from($data['role'])),
                // Ha nincs megadott jelszó, egy erős véletlen jelszót kap, amit
                // a meghívó linken keresztül cserél le.
                'password' => ($data['password'] ?? null) ?: Str::password(48),
                'is_active' => true,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();

            $this->activity->log('user.created', $user, ['role' => $data['role']]);

            return $user;
        });

        $mustInvite = ($data['send_invitation'] ?? false) || blank($data['password'] ?? null);

        if ($mustInvite) {
            $this->sendSetupLink->handle($user);
        }

        return $user;
    }
}
