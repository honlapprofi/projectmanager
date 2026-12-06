<?php

declare(strict_types=1);

namespace App\Modules\Users\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Elveszett hitelesítő eszköz esetén az admin visszaállíthatja a felhasználó
 * kétlépcsős azonosítását; a felhasználó a következő belépéskor újra beállítja.
 */
final readonly class ResetTwoFactor
{
    public function __construct(private ActivityLogger $activity) {}

    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->forceFill([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ])->save();

            DB::table('sessions')->where('user_id', $user->id)->delete();

            $this->activity->log('user.two_factor_reset', $user);
        });
    }
}
