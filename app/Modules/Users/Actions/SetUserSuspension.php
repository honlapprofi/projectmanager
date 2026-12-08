<?php

declare(strict_types=1);

namespace App\Modules\Users\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Felhasználó felfüggesztése és feloldása. Semmit nem töröl: a felfüggesztett
 * fiók nem tud belépni, a meglévő munkamenetei és a "maradjak bejelentkezve"
 * sütije azonnal érvényét veszti, és nem kap értesítő leveleket. Feloldás
 * után minden adata és hozzárendelése változatlanul megvan.
 */
final readonly class SetUserSuspension
{
    public function __construct(private ActivityLogger $activity) {}

    public function suspend(User $user): void
    {
        if (! $user->is_active) {
            return;
        }

        DB::transaction(function () use ($user): void {
            $user->forceFill([
                'is_active' => false,
                'remember_token' => Str::random(60),
            ])->save();

            DB::table('sessions')->where('user_id', $user->id)->delete();

            $this->activity->log('user.suspended', $user);
        });
    }

    public function unsuspend(User $user): void
    {
        if ($user->is_active) {
            return;
        }

        $user->forceFill(['is_active' => true])->save();

        $this->activity->log('user.unsuspended', $user);
    }
}
