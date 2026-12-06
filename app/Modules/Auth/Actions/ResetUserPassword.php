<?php

declare(strict_types=1);

namespace App\Modules\Auth\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Auth\Concerns\PasswordValidationRules;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

final readonly class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    public function __construct(private ActivityLogger $activity) {}

    /**
     * @param  array<string, string>  $input
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        DB::transaction(function () use ($user, $input): void {
            $user->forceFill([
                'password' => $input['password'],
                'remember_token' => Str::random(60),
            ])->save();

            // Minden más munkamenet érvénytelenítése jelszócsere után.
            DB::table('sessions')->where('user_id', $user->id)->delete();

            $this->activity->log('auth.password_reset', $user, actor: $user);
        });
    }
}
