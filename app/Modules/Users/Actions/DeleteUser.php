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
            $user->delete();

            $this->activity->log('user.deleted', $user);
        });
    }
}
