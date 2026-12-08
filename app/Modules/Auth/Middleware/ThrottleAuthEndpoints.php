<?php

declare(strict_types=1);

namespace App\Modules\Auth\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

/**
 * A Fortify saját útvonalai közül néhányon gyári állapotban nincs
 * próbálkozási korlát: elfelejtett jelszó, jelszó-visszaállítás,
 * jelszó-megerősítés és a kétlépcsős azonosítás kezelése. Ezekre a
 * "sensitive" korlát vonatkozik (felhasználónként, vendégnél IP-nként).
 */
final readonly class ThrottleAuthEndpoints
{
    /**
     * @var list<string>
     */
    private const array ROUTES = [
        'password.email',
        'password.update',
        'password.confirm.store',
        'two-factor.enable',
        'two-factor.confirm',
        'two-factor.disable',
        'two-factor.regenerate-recovery-codes',
    ];

    public function __construct(private ThrottleRequests $throttle) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe() || ! $request->routeIs(...self::ROUTES)) {
            return $next($request);
        }

        return $this->throttle->handle($request, $next, 'sensitive');
    }
}
