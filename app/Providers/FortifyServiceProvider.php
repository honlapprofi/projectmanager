<?php

declare(strict_types=1);

namespace App\Providers;

use App\Modules\Auth\Actions\AuthenticateUser;
use App\Modules\Auth\Actions\ResetUserPassword;
use App\Modules\Auth\Responses\UniformPasswordResetLinkResponse;
use App\Modules\Auth\Services\Honeypot;
use App\Support\Cast;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

final class FortifyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Fortify::authenticateUsing(fn (Request $request) => $this->app->make(AuthenticateUser::class)($request));
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        // A bootban kötjük, hogy biztosan felülírja a Fortify saját kötését.
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, UniformPasswordResetLinkResponse::class);

        $this->configureViews();
        $this->configureRateLimiting();
    }

    private function configureViews(): void
    {
        $honeypot = fn (): array => $this->app->make(Honeypot::class)->formData();

        Fortify::loginView(fn (Request $request) => Inertia::render('auth/Login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
            'honeypot' => $honeypot(),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/ResetPassword', [
            'email' => $request->string('email')->toString(),
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
            'honeypot' => $honeypot(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
            'honeypot' => $honeypot(),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/TwoFactorChallenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/ConfirmPassword'));
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', static fn (Request $request): Limit => Limit::perMinute(5)
            ->by(Cast::string($request->session()->get('login.id')).'|'.$request->ip()));

        RateLimiter::for('login', static function (Request $request): array {
            $email = Str::transliterate(Str::lower($request->string(Fortify::username())->toString()));

            return [
                // Fiók + IP alapú korlát (célzott próbálkozás ellen).
                Limit::perMinute(5)->by($email.'|'.$request->ip()),
                // IP alapú korlát (sok fiók végigpróbálása ellen).
                Limit::perMinute(20)->by('ip|'.$request->ip()),
            ];
        });
    }
}
