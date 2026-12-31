<?php

declare(strict_types=1);

namespace App\Modules\Workload\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Users\Models\User;
use App\Modules\Workload\Services\WeeklyWorkload;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class WorkloadController extends Controller
{
    public function __invoke(Request $request, WeeklyWorkload $workload, #[CurrentUser] User $user): Response
    {
        abort_if($user->isClient(), 403);

        $now = CarbonImmutable::now(config()->string('projectmanager.display_timezone'));
        $current = $now->startOfWeek(CarbonInterface::MONDAY);
        $week = $request->string('week')->toString();
        $monday = CarbonImmutable::hasFormat($week, 'Y-m-d')
            ? CarbonImmutable::parse($week)->startOfWeek(CarbonInterface::MONDAY)
            : $current;

        return Inertia::render('Workload', [
            'week' => $monday->toDateString(),
            'currentWeek' => $current->toDateString(),
            'today' => $now->toDateString(),
            'people' => $workload->for($user, $monday, $monday->isSameDay($current)),
            'scope' => $user->isAdmin() ? 'all' : 'projects',
        ]);
    }
}
