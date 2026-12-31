<?php

declare(strict_types=1);

namespace App\Modules\Users\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Users\Models\User;
use App\Modules\Users\Services\ViewAs;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Megtekintes mas felhasznalo szemevel: inditas es visszalepes. Mindketto teljes
 * oldalbetoltessel jar, hogy a bongeszoben ne maradjon adat a masik nezetbol.
 */
final class ViewAsController extends Controller
{
    public function start(Request $request, User $user, ActivityLogger $activity): Response
    {
        $this->authorize('viewAs', $user);

        ViewAs::start($request, $user);
        $activity->log('user.view_as', $user);

        return Inertia::location(route('dashboard'));
    }

    public function stop(Request $request): Response
    {
        ViewAs::stop($request);

        return Inertia::location(route($request->user()?->can('admin') === true ? 'admin.users.index' : 'dashboard'));
    }
}
