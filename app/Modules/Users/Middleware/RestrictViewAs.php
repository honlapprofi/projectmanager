<?php

declare(strict_types=1);

namespace App\Modules\Users\Middleware;

use App\Modules\Users\Services\ViewAs;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mas felhasznalo nezeteben csak olvasni lehet, es a szemelyes titkai
 * (sajat kodok, ketlepcsos azonositas) rejtve maradnak.
 */
final class RestrictViewAs
{
    /**
     * Helyettuk magyarazo oldal jelenik meg.
     */
    private const array PRIVATE_PAGES = ['snippets.index', 'security.edit'];

    /**
     * Olyan GET utvonalak, amelyek titkot adnak ki vagy muveletet inditanak.
     */
    private const array BLOCKED_ROUTES = [
        'two-factor.*',
        'password.*',
        'admin.backups.download',
        'admin.backups.drive.*',
    ];

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (ViewAs::target($request) === null) {
            return $next($request);
        }

        $readOnly = $request->isMethod('GET') || $request->isMethod('HEAD');

        if ($readOnly && $request->routeIs(...self::PRIVATE_PAGES)) {
            return Inertia::render('ViewAsHidden')->toResponse($request);
        }

        if ($readOnly && ! $request->routeIs(...self::BLOCKED_ROUTES)) {
            return $next($request);
        }

        if ($request->expectsJson() && ! $request->hasHeader('X-Inertia')) {
            return response()->json(['message' => __('users.view_as_read_only')], 403);
        }

        Inertia::flash('toast', ['type' => 'warning', 'message' => __('users.view_as_read_only')]);

        return $readOnly ? redirect()->route('dashboard') : redirect()->back(303);
    }
}
