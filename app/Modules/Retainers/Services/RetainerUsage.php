<?php

declare(strict_types=1);

namespace App\Modules\Retainers\Services;

use App\Modules\Projects\Models\Project;
use App\Modules\Retainers\Models\Retainer;
use App\Support\Cast;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * A keretekbol felhasznalt ido. A honap a megjelenitesi idozona szerinti
 * naptari honap, a bejegyzes ahhoz tartozik, amelyikben elkezdodott. A lomtarba
 * tett feladatok ideje is szamit (a munka megtortent), a futo meres mostanaig,
 * archivalt projektben az archivalasig.
 */
final class RetainerUsage
{
    /**
     * @return array<int, int> keret azonosito => masodperc
     */
    public function secondsByRetainer(CarbonImmutable $month): array
    {
        $local = $month->setTimezone(config()->string('projectmanager.display_timezone'));
        $now = now()->toDateTimeString();

        $rows = DB::table('time_entries')
            ->join('tasks', 'tasks.id', '=', 'time_entries.task_id')
            ->join('projects', 'projects.id', '=', 'tasks.project_id')
            ->whereNotNull('projects.retainer_id')
            ->where('time_entries.started_at', '>=', $local->startOfMonth()->utc()->toDateTimeString())
            ->where('time_entries.started_at', '<', $local->startOfMonth()->addMonth()->utc()->toDateTimeString())
            ->groupBy('projects.retainer_id')
            ->selectRaw('projects.retainer_id, SUM(COALESCE(time_entries.duration_seconds, GREATEST(0, TIMESTAMPDIFF(SECOND, time_entries.started_at, COALESCE(projects.archived_at, ?))))) as seconds', [$now])
            ->pluck('seconds', 'retainer_id');

        $seconds = [];

        foreach ($rows as $id => $value) {
            $seconds[(int) $id] = Cast::int($value);
        }

        return $seconds;
    }

    /**
     * Az utobbi honapok, a legregebbitol a mostaniig.
     *
     * @return list<array{month: string, seconds: array<int, int>}>
     */
    public function history(int $months): array
    {
        $current = now(config()->string('projectmanager.display_timezone'))->startOfMonth();
        $history = [];

        for ($back = $months - 1; $back >= 0; $back--) {
            $month = $current->subMonths($back);
            $history[] = ['month' => $month->format('Y-m'), 'seconds' => $this->secondsByRetainer($month)];
        }

        return $history;
    }

    /**
     * A projekt oldalan lathato allapot; aktiv keret nelkul null.
     *
     * @return array{name: string, used_seconds: int, monthly_minutes: int, percent: int, warning_percent: int}|null
     */
    public function forProject(Project $project): ?array
    {
        $retainer = $project->retainer_id === null ? null : Retainer::query()->where('is_active', true)->find($project->retainer_id);

        if ($retainer === null) {
            return null;
        }

        $used = $this->secondsByRetainer(now())[$retainer->id] ?? 0;

        return [
            'name' => $retainer->name,
            'used_seconds' => $used,
            'monthly_minutes' => $retainer->monthly_minutes,
            'percent' => $retainer->percentOf($used),
            'warning_percent' => $retainer->warning_percent,
        ];
    }
}
