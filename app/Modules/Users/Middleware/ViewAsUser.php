<?php

declare(strict_types=1);

namespace App\Modules\Users\Middleware;

use App\Modules\Users\Models\User;
use App\Modules\Users\Services\ViewAs;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Megtekintes mas felhasznalo szemevel: a keres idejere kicsereli a felhasznalot,
 * igy minden jogosultsag es lista pontosan ugy mukodik, mint nala. Belepes nem
 * tortenik. A keres vegen minden adatbazis-iras visszagordul, ezert a megnyitas
 * semmit nem valtoztat (peldaul az olvasatlan ertesiteseken sem).
 *
 * A HandleInertiaRequests elott kell futnia, hogy a kozos adatok is az ovei legyenek.
 */
final class ViewAsUser
{
    /**
     * Ezek mindig a foadmin sajat muveletei. A kilepes a megtekintett
     * felhasznalo "emlekezz ram" tokenjet is lecserelne.
     */
    private const array OWN_ROUTES = ['view-as.stop', 'logout'];

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $targetId = ViewAs::requestedId($request);

        if ($targetId === null || $request->routeIs(...self::OWN_ROUTES)) {
            return $next($request);
        }

        $owner = $request->user();

        if (! $owner instanceof User || ! $owner->is_active || ! $owner->isOwner()) {
            ViewAs::stop($request);

            return $next($request);
        }

        $target = User::query()->find($targetId);

        // Kozben felfuggesztettek vagy toroltek.
        if ($target === null || ! $owner->can('viewAs', $target)) {
            ViewAs::stop($request);
            Inertia::flash('toast', ['type' => 'warning', 'message' => __('users.view_as_ended')]);

            return redirect()->route('admin.users.index', status: 303);
        }

        $level = DB::transactionLevel();
        DB::beginTransaction();
        ViewAs::activate($request, $target);
        Auth::setUser($target);

        try {
            return $next($request);
        } finally {
            // A munkamenet mentese ezutan jon, annak a foadminhoz kell tartoznia.
            Auth::setUser($owner);
            DB::rollBack($level);
        }
    }
}
