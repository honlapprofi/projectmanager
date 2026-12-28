<?php

declare(strict_types=1);

namespace App\Modules\Retainers\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Projects\Models\Project;
use App\Modules\Retainers\Actions\SaveRetainer;
use App\Modules\Retainers\Models\Retainer;
use App\Modules\Retainers\Requests\RetainerRequest;
use App\Modules\Retainers\Services\RetainerAlerts;
use App\Modules\Retainers\Services\RetainerUsage;
use App\Support\Cast;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class RetainerController extends Controller
{
    private const int HISTORY_MONTHS = 6;

    public function index(RetainerUsage $usage): Response
    {
        $history = $usage->history(self::HISTORY_MONTHS);

        $retainers = Retainer::query()
            ->with(['projects' => static fn ($q) => $q->orderBy('name')])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(static function (Retainer $retainer) use ($history): array {
                $months = array_map(static fn (array $month): array => [
                    'month' => $month['month'],
                    'seconds' => $month['seconds'][$retainer->id] ?? 0,
                    'percent' => $retainer->percentOf($month['seconds'][$retainer->id] ?? 0),
                ], $history);
                $current = $months[count($months) - 1];

                return [
                    'id' => $retainer->id,
                    'name' => $retainer->name,
                    'monthly_minutes' => $retainer->monthly_minutes,
                    'warning_percent' => $retainer->warning_percent,
                    'is_active' => $retainer->is_active,
                    'note' => $retainer->note,
                    'used_seconds' => $current['seconds'],
                    'percent' => $current['percent'],
                    'months' => $months,
                    'projects' => $retainer->projects->map(static fn (Project $p): array => ['id' => $p->id, 'name' => $p->name])->values()->all(),
                ];
            })
            ->all();

        return Inertia::render('admin/Retainers', [
            'retainers' => $retainers,
            'projects' => Project::query()->active()->orderBy('name')->get(['id', 'name', 'retainer_id'])
                ->map(static fn (Project $p): array => ['id' => $p->id, 'name' => $p->name, 'retainer_id' => $p->retainer_id])
                ->all(),
        ]);
    }

    public function store(RetainerRequest $request, SaveRetainer $save, RetainerAlerts $alerts): RedirectResponse
    {
        $save->handle($request->retainerAttributes(), Cast::idList($request->validated('project_ids')));
        $alerts->checkAfterResponse();
        $this->toast(__('retainers.created'));

        return back();
    }

    public function update(RetainerRequest $request, Retainer $retainer, SaveRetainer $save, RetainerAlerts $alerts): RedirectResponse
    {
        $save->handle($request->retainerAttributes(), Cast::idList($request->validated('project_ids')), $retainer);
        $alerts->checkAfterResponse();
        $this->toast(__('retainers.updated'));

        return back();
    }

    public function destroy(Retainer $retainer, ActivityLogger $activity): RedirectResponse
    {
        $retainer->delete();
        $activity->log('retainer.deleted', properties: ['name' => $retainer->name]);
        $this->toast(__('retainers.deleted'));

        return back();
    }
}
