<?php

declare(strict_types=1);

namespace App\Modules\TimeTracking\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Tasks\Models\Task;
use App\Modules\TimeTracking\Models\TimeEntry;
use App\Modules\TimeTracking\Services\TimeTracker;
use App\Modules\Users\Models\User;
use App\Support\Cast;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class TimeEntryController extends Controller
{
    public function start(Request $request, Task $task, TimeTracker $tracker): RedirectResponse
    {
        $this->authorize('create', [TimeEntry::class, $task]);

        /** @var User $user */
        $user = $request->user();
        $tracker->start($user, $task);

        return back();
    }

    public function stop(Request $request, TimeTracker $tracker): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $tracker->stop($user);

        return back();
    }

    public function store(Request $request, Task $task, TimeTracker $tracker): RedirectResponse
    {
        $this->authorize('create', [TimeEntry::class, $task]);

        $validated = $request->validate([
            'minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:-1 year'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $date = CarbonImmutable::createFromFormat('Y-m-d', Cast::string($validated['date']), config()->string('projectmanager.display_timezone'))
            ?: CarbonImmutable::now();
        $note = trim(Cast::string($validated['note'] ?? ''));

        $tracker->addManual($user, $task, Cast::int($validated['minutes']), $date, $note !== '' ? $note : null);

        $this->toast(__('time.added'));

        return back();
    }

    public function destroy(TimeEntry $entry): RedirectResponse
    {
        $this->authorize('delete', $entry);

        $entry->delete();
        $this->toast(__('time.deleted'));

        return back();
    }
}
