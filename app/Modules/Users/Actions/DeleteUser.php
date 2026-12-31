<?php

declare(strict_types=1);

namespace App\Modules\Users\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Felhasználó törlése (soft delete): a korábbi munkája és naplói megmaradnak.
 */
final readonly class DeleteUser
{
    public function __construct(private ActivityLogger $activity) {}

    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->forceFill(['is_active' => false])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            // A cim ujra kioszthato, egy regi link ne nyithassa az uj fiokot.
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            DB::table('account_setup_tokens')->where('email', $user->email)->delete();
            $user->delete();

            $this->activity->log('user.deleted', $user);
        });
    }
}
