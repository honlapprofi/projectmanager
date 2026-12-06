<?php

declare(strict_types=1);

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Auth\Concerns\PasswordValidationRules;
use App\Modules\Auth\Services\Honeypot;
use App\Modules\Users\Actions\SendAccountSetupLink;
use App\Modules\Users\Models\User;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin által létrehozott fiók első jelszavának beállítása meghívó linkkel.
 */
final class AccountSetupController extends Controller
{
    use PasswordValidationRules;

    public function show(Request $request, string $token, Honeypot $honeypot): Response
    {
        return Inertia::render('auth/AccountSetup', [
            'email' => $request->string('email')->toString(),
            'token' => $token,
            'passwordRules' => PasswordRule::defaults()->toPasswordRulesString(),
            'honeypot' => $honeypot->formData(),
        ]);
    }

    public function store(Request $request, ActivityLogger $activity): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => $this->passwordRules(),
        ]);

        $status = Password::broker(SendAccountSetupLink::BROKER)->reset(
            [
                'email' => Str::lower($request->string('email')->toString()),
                'password' => $request->string('password')->toString(),
                'password_confirmation' => $request->string('password_confirmation')->toString(),
                'token' => $request->string('token')->toString(),
            ],
            static function (CanResetPassword $user, string $password) use ($activity): void {
                /** @var User $user */
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                $activity->log('auth.account_setup_completed', $user, actor: $user);
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __(is_string($status) ? $status : Password::INVALID_TOKEN)]);
        }

        return to_route('login')->with('status', __('auth.account_setup_done'));
    }
}
