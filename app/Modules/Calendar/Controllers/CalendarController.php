<?php

declare(strict_types=1);

namespace App\Modules\Calendar\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Calendar\Services\CalendarEvents;
use App\Modules\Tasks\Services\TaskFilters;
use App\Modules\Users\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class CalendarController extends Controller
{
    public function __invoke(Request $request, TaskFilters $filters, CalendarEvents $events): Response
    {
        /** @var User $user */
        $user = $request->user();

        $month = $filters->month($request);
        [$from, $to] = $filters->calendarRange($month);

        return Inertia::render('Calendar', [
            'month' => $month,
            ...$events->between($user, $from, $to),
        ]);
    }
}
