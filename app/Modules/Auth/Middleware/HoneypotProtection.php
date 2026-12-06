<?php

declare(strict_types=1);

namespace App\Modules\Auth\Middleware;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Auth\Services\Honeypot;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Robotszűrés a nyilvános (vendég) POST űrlapokon.
 */
final readonly class HoneypotProtection
{
    public function __construct(
        private Honeypot $honeypot,
        private ActivityLogger $activity,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var list<string> $routes */
        $routes = config('projectmanager.honeypot.routes', []);

        if (! $request->isMethod('POST') || ! $this->honeypot->enabled() || ! $request->routeIs(...$routes)) {
            return $next($request);
        }

        $violation = $this->honeypot->violation($request);

        if ($violation !== null) {
            $this->activity->log('security.honeypot_triggered', properties: [
                'path' => $request->path(),
                'reason' => $violation,
            ]);

            throw ValidationException::withMessages([
                'email' => __('auth.bot_detected'),
            ]);
        }

        return $next($request);
    }
}
