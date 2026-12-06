<?php

declare(strict_types=1);

namespace App\Modules\Activity\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Activity\Actions\PurgeActivityLog;
use App\Modules\Activity\Enums\PurgePeriod;
use App\Modules\Activity\Models\ActivityLog;
use App\Support\Cast;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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

    public function destroy(Request $request, PurgeActivityLog $purge): RedirectResponse
    {
        $validated = $request->validate([
            'period' => ['required', Rule::enum(PurgePeriod::class)],
        ]);

        $deleted = $purge->handle(PurgePeriod::from(Cast::string($validated['period'])));

        $this->toast(trans_choice('activity.purged', $deleted, ['count' => $deleted]));

        return to_route('admin.activity.index');
    }
}
