<?php

declare(strict_types=1);

namespace App\Modules\Auth\Middleware;

use App\Modules\Users\Models\User;
use App\Modules\Users\Services\ViewAs;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kikényszeríti a kétlépcsős azonosítás beállítását a konfiguráció szerint
 * (none | admins | all). Amíg nincs beállítva, csak a biztonsági oldal érhető el.
 */
final class EnsureTwoFactorIsEnabled
{
    /**
     * Útvonalak, amelyek 2FA nélkül is elérhetők (beállításhoz kellenek).
     *
     * @var list<string>
     */
    private const array ALLOWED_ROUTES = [
        'security.edit',
        'user-password.update',
        'password.confirm',
        'password.confirm.store',
        'password.confirmation',
        'two-factor.enable',
        'two-factor.confirm',
        'two-factor.disable',
        'two-factor.qr-code',
        'two-factor.secret-key',
        'two-factor.recovery-codes',
        'two-factor.regenerate-recovery-codes',
        'logout',
    ];

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! self::isRequiredFor($user) || $user->hasTwoFactorEnabled()) {
            return $next($request);
        }

        // A foadmin nezi mas szemevel: a sajat azonositasa mar megtortent.
        if (ViewAs::target($request) !== null || $request->routeIs(...self::ALLOWED_ROUTES)) {
            return $next($request);
        }

        Inertia::flash('toast', ['type' => 'warning', 'message' => __('auth.two_factor_required')]);

        return redirect()->route('security.edit');
    }

    public static function isRequiredFor(User $user): bool
    {
        return match (config('projectmanager.require_two_factor')) {
            'all' => true,
            'admins' => $user->isAdmin(),
            default => false,
        };
    }
}
