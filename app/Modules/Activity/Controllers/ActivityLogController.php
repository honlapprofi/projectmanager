<?php

declare(strict_types=1);

namespace App\Modules\Activity\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Activity\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        $event = $request->string('event')->toString();
        $userId = $request->integer('user') ?: null;

        $logs = ActivityLog::query()
            ->with('user')
            ->when($event !== '', static fn (Builder $q) => $q->where('event', 'like', addcslashes($event, '%_\\').'%'))
            ->when($userId !== null, static fn (Builder $q) => $q->where('user_id', $userId))
            ->latest('id')
            ->paginate(50)
            ->withQueryString()
            ->through(static fn (ActivityLog $log): array => [
                'id' => $log->id,
                'event' => $log->event,
                'user' => $log->user?->name,
                'subject_type' => $log->subject_type,
                'subject_id' => $log->subject_id,
                'properties' => $log->properties,
                'ip_address' => $log->ip_address,
                'created_at' => $log->created_at->toIso8601String(),
            ]);

        return Inertia::render('admin/ActivityLog', [
            'logs' => $logs,
            'filters' => ['event' => $event, 'user' => $userId],
        ]);
    }
}
