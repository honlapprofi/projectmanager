<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dashboard\Services\ClientHome;
use App\Modules\Dashboard\Services\DashboardService;
use App\Modules\Users\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard, ClientHome $clientHome): Response
    {
        /** @var User $user */
        $user = $request->user();

        return $user->isClient()
            ? Inertia::render('ClientHome', $clientHome->for($user))
            : Inertia::render('Dashboard', $dashboard->for($user));
    }
}
