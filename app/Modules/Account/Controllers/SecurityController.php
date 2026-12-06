<?php

declare(strict_types=1);

namespace App\Modules\Account\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Account\Requests\PasswordUpdateRequest;
use App\Modules\Account\Requests\TwoFactorAuthenticationRequest;
use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Auth\Middleware\EnsureTwoFactorIsEnabled;
use App\Modules\Users\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;

final class SecurityController extends Controller
{
    public function edit(TwoFactorAuthenticationRequest $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $props = [
            'canManageTwoFactor' => Features::canManageTwoFactorAuthentication(),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
            'twoFactorRequired' => EnsureTwoFactorIsEnabled::isRequiredFor($user),
        ];

        if (Features::canManageTwoFactorAuthentication()) {
            $request->ensureStateIsValid();

            $props['twoFactorEnabled'] = $user->hasEnabledTwoFactorAuthentication();
            $props['requiresConfirmation'] = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
        }

        return Inertia::render('settings/Security', $props);
    }

    public function update(PasswordUpdateRequest $request, ActivityLogger $activity): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        DB::transaction(static function () use ($request, $user, $activity): void {
            $user->update(['password' => $request->string('password')->toString()]);
            $activity->log('auth.password_changed', $user);
        });

        // Minden más eszközön kijelentkeztetjük a felhasználót.
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        $this->toast(__('account.password_updated'));

        return back();
    }
}
