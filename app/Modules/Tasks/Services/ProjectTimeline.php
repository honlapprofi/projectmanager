<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Services;

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Support\Cast;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Idovonal: a beallitott datumok es a fuggosegek alapjan varhato kezdes es
 * befejezes. Csak szamol, a feladatok datumait soha nem irja at.
 *
 * Szabalyok (naptari napokban):
 *  - a nyitott feladat legkorabban ma keszulhet el,
 *  - a varakozo feladat nem kezdodhet a megelozoje varhato befejezese elott,
 *    es a tervezett hossza megmarad,
 *  - a kesz feladat mar nem tol el semmit.
 */
final class ProjectTimeline
{
    private const int MAX_TASKS = 500;

    /** Ennel regebben elkeszult feladat mar nem jelenik meg. */
    private const int COMPLETED_DAYS = 30;

    /** @var array<int, Task> */
    private array $tasks = [];

    /** @var array<int, list<int>> */
    private array $dependsOn = [];

    /** @var array<int, array{start: CarbonImmutable|null, end: CarbonImmutable|null, delay: int, pushed_by: int|null}> */
    private array $computed = [];

    /** @var array<int, true> */
    private array $visiting = [];

    private CarbonImmutable $today;

    /**
     * @param  list<int>  $visibleIds  a szuroknek megfelelo feladatok
     * @return array{today: string, items: list<array<string, mixed>>, unscheduled: list<array{id: int, title: string}>, delays: list<array{id: int, title: string, days: int, affected: list<array{id: int, title: string, days: int}>}>}
     */
    public function build(Project $project, array $visibleIds): array
    {
        $this->load($project);
        $visible = array_flip($visibleIds);
        $items = [];
        $unscheduled = [];

        foreach ($this->tasks as $id => $task) {
            $row = $this->compute($id);

            if (! isset($visible[$id])) {
                continue;
            }

            if ($row['start'] === null || $row['end'] === null) {
                if (! $task->isCompleted()) {
                    $unscheduled[] = ['id' => $id, 'title' => $task->title];
                }

                continue;
            }

            if ($task->isCompleted() && $row['end']->lt($this->today->subDays(self::COMPLETED_DAYS))) {
                continue;
            }

            $items[] = [
                'id' => $id,
                'title' => $task->title,
                'color' => $task->status->color,
                'is_completed' => $task->isCompleted(),
                'start' => $row['start']->toDateString(),
                'end' => $row['end']->toDateString(),
                'planned_start' => $this->plannedStart($task)?->toDateString(),
                'planned_end' => $this->plannedEnd($task)?->toDateString(),
                'delay_days' => $row['delay'],
                'pushed_by' => $row['pushed_by'],
                'depends_on' => $this->dependsOn[$id] ?? [],
            ];
        }

        usort($items, static fn (array $a, array $b): int => [$a['start'], $a['end'], $a['id']] <=> [$b['start'], $b['end'], $b['id']]);

        return [
            'today' => $this->today->toDateString(),
            'items' => $items,
            'unscheduled' => $unscheduled,
            'delays' => $this->delays(),
        ];
    }

    private function load(Project $project): void
    {
        $local = now(config()->string('projectmanager.display_timezone'))->toDateString();
        $this->today = CarbonImmutable::parse($local, 'UTC');
        $this->tasks = [];
        $this->dependsOn = [];
        $this->computed = [];
        $this->visiting = [];

        $tasks = $project->tasks()->getQuery()->whereNull('parent_id')->with('status')
            // Ha nagyon sok a feladat, a nyitottak az elsok.
            ->orderByRaw('completed_at IS NOT NULL')->latest('id')
            ->limit(self::MAX_TASKS)->get();

        foreach ($tasks as $task) {
            $this->tasks[$task->id] = $task;
        }

        $rows = DB::table('task_dependencies')->whereIn('task_id', array_keys($this->tasks))->orderBy('id')->get(['task_id', 'depends_on_id']);

        foreach ($rows as $row) {
            $predecessor = Cast::int($row->depends_on_id);

            if (isset($this->tasks[$predecessor])) {
                $this->dependsOn[Cast::int($row->task_id)][] = $predecessor;
            }
        }
    }

    /**
     * @return array{start: CarbonImmutable|null, end: CarbonImmutable|null, delay: int, pushed_by: int|null}
     */
    private function compute(int $id): array
    {
        if (isset($this->computed[$id])) {
            return $this->computed[$id];
        }

        $task = $this->tasks[$id];
        $start = $this->plannedStart($task);
        $end = $this->plannedEnd($task);

        if ($task->completed_at !== null) {
            $done = $this->localDate($task->completed_at);

            return $this->computed[$id] = [
                'start' => $start !== null && $start->lt($done) ? $start : $done,
                'end' => $done,
                'delay' => 0,
                'pushed_by' => null,
            ];
        }

        // Kor nem johet letre (a felvetel tiltja), de hibas adat se okozzon vegtelen ciklust.
        $this->visiting[$id] = true;
        $length = $start !== null && $end !== null ? $this->days($start, $end) : 0;
        $pushedBy = null;

        foreach ($this->dependsOn[$id] ?? [] as $predecessorId) {
            if (isset($this->visiting[$predecessorId]) || $this->tasks[$predecessorId]->isCompleted()) {
                continue;
            }

            $ready = $this->compute($predecessorId)['end'];

            if ($ready !== null && ($start === null || $ready->gt($start))) {
                $start = $ready;
                $pushedBy = $predecessorId;
            }
        }

        unset($this->visiting[$id]);
        $projected = $start?->addDays($length);

        if ($projected !== null && $projected->lt($this->today)) {
            $projected = $this->today;
            // A sajat kesese a nagyobb, nem az elozo feladat tolja.
            $pushedBy = null;
        }

        return $this->computed[$id] = [
            'start' => $start,
            'end' => $projected,
            'delay' => $projected !== null && $task->due_date !== null && $end !== null ? max(0, $this->days($end, $projected)) : 0,
            'pushed_by' => $pushedBy,
        ];
    }

    /**
     * Melyik csuszas mit tol el: a kivalto feladat es minden, ami emiatt kesik.
     *
     * @return list<array{id: int, title: string, days: int, affected: list<array{id: int, title: string, days: int}>}>
     */
    private function delays(): array
    {
        $affected = [];

        foreach ($this->computed as $id => $row) {
            if ($row['delay'] === 0 || $row['pushed_by'] === null) {
                continue;
            }

            $root = $row['pushed_by'];

            while (($next = $this->computed[$root]['pushed_by']) !== null) {
                $root = $next;
            }

            $affected[$root][] = ['id' => $id, 'title' => $this->tasks[$id]->title, 'days' => $row['delay']];
        }

        $delays = [];

        foreach ($this->computed as $id => $row) {
            if (isset($affected[$id]) || ($row['delay'] > 0 && $row['pushed_by'] === null)) {
                $delays[] = [
                    'id' => $id,
                    'title' => $this->tasks[$id]->title,
                    'days' => $row['delay'],
                    'affected' => $affected[$id] ?? [],
                ];
            }
        }

        usort($delays, static fn (array $a, array $b): int => [count($b['affected']), $b['days']] <=> [count($a['affected']), $a['days']]);

        return $delays;
    }

    private function plannedStart(Task $task): ?CarbonImmutable
    {
        return $this->date($task->start_date ?? $task->due_date);
    }

    private function plannedEnd(Task $task): ?CarbonImmutable
    {
        return $this->date($task->due_date ?? $task->start_date);
    }

    private function date(?CarbonImmutable $date): ?CarbonImmutable
    {
        return $date === null ? null : CarbonImmutable::parse($date->toDateString(), 'UTC');
    }

    private function localDate(CarbonImmutable $moment): CarbonImmutable
    {
        return CarbonImmutable::parse($moment->setTimezone(config()->string('projectmanager.display_timezone'))->toDateString(), 'UTC');
    }

    private function days(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) $from->diffInDays($to);
    }
}
