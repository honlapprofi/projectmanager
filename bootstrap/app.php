<?php

declare(strict_types=1);

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Modules\Auth\Middleware\EnsureTwoFactorIsEnabled;
use App\Modules\Auth\Middleware\EnsureUserIsActive;
use App\Modules\Auth\Middleware\HoneypotProtection;
use App\Modules\Auth\Middleware\ThrottleAuthEndpoints;
use App\Modules\Notifications\Middleware\FlushTaskChangeDigests;
use App\Modules\Users\Middleware\RestrictViewAs;
use App\Modules\Users\Middleware\ViewAsUser;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        __DIR__.'/../app/Modules/Backups/Commands',
        __DIR__.'/../app/Modules/Users/Commands',
        __DIR__.'/../app/Modules/Transfer/Commands',
        __DIR__.'/../app/Modules/Notifications/Commands',
        __DIR__.'/../app/Modules/Retainers/Commands',
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(prepend: [
            SecurityHeaders::class,
        ], append: [
            // Általános korlát minden webes kérésre (AppServiceProvider: "web").
            'throttle:web',
            ThrottleAuthEndpoints::class,
            HandleAppearance::class,
            // Foadmin mas felhasznalo nezeteben: csere a kozos adatok elott, tiltas utana.
            ViewAsUser::class,
            HandleInertiaRequests::class,
            RestrictViewAs::class,
            // AddLinkHeadersForPreloadedAssets szandekosan nincs itt: a Link fejlec a projekt
            // oldalon 8 KB fole nott, amire a LiteSpeed 503-at ad. A HTML-ben ott az elotoltes.
            // Esedékes e-mail értesítők a válasz után (cron nélkül is).
            FlushTaskChangeDigests::class,
        ]);

        $middleware->alias([
            'honeypot' => HoneypotProtection::class,
            'active' => EnsureUserIsActive::class,
            'two-factor.required' => EnsureTwoFactorIsEnabled::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
