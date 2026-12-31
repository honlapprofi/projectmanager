<?php

declare(strict_types=1);

namespace App\Modules\TimeTracking\Services;

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\TimeTracking\Models\TimeEntry;
use App\Modules\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Időmérés indítása, leállítása és kézi rögzítése. Új mérés indításakor a
 * felhasználó éppen futó mérése automatikusan leáll.
 */
final readonly class TimeTracker
{
    public function running(User $user): ?TimeEntry
    {
        return TimeEntry::query()
            ->running()
            ->where('user_id', $user->id)
            ->whereHas('task')
            ->with('task:id,title,project_id')
            ->latest('started_at')
            ->first();
    }

    public function start(User $user, Task $task): TimeEntry
    {
        return DB::transaction(function () use ($user, $task): TimeEntry {
            // Zárolás: két párhuzamos kérés se indíthasson két mérést.
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $running = TimeEntry::query()->running()->where('user_id', $user->id)->get();

            foreach ($running as $entry) {
                if ($entry->task_id === $task->id) {
                    return $entry;
                }

                $this->close($entry);
            }

            return TimeEntry::query()->create([
                'task_id' => $task->id,
                'user_id' => $user->id,
                'started_at' => now(),
            ]);
        });
    }

    public function stop(User $user): ?TimeEntry
    {
        return DB::transaction(function () use ($user): ?TimeEntry {
            $stopped = null;

            foreach (TimeEntry::query()->running()->where('user_id', $user->id)->lockForUpdate()->get() as $entry) {
                $stopped = $this->close($entry);
            }

            return $stopped;
        });
    }

    /**
     * A lomtarba kerulo vagy archivalt feladatokon futo meresek lezarasa.
     *
     * @param  list<int>  $taskIds
     */
    public function stopForTasks(array $taskIds): void
    {
        foreach (TimeEntry::query()->running()->whereIn('task_id', $taskIds)->lockForUpdate()->get() as $entry) {
            $this->close($entry);
        }
    }

    public function addManual(User $user, Task $task, int $minutes, CarbonImmutable $date, ?string $note): TimeEntry
    {
        $end = $date->setTime(12, 0)->utc();

        return TimeEntry::query()->create([
            'task_id' => $task->id,
            'user_id' => $user->id,
            'started_at' => $end->subMinutes($minutes),
            'ended_at' => $end,
            'duration_seconds' => $minutes * 60,
            'note' => $note,
        ]);
    }

    /**
     * Összesítés egy feladatra: teljes idő és a felhasználó saját ideje.
     *
     * @return array{total_seconds: int, mine_seconds: int}
     */
    public function totals(Task $task, User $user): array
    {
        $total = 0;
        $mine = 0;

        foreach (TimeEntry::query()->where('task_id', $task->id)->get(['user_id', 'started_at', 'ended_at', 'duration_seconds']) as $entry) {
            $seconds = $entry->seconds($task->project->archived_at);
            $total += $seconds;

            if ($entry->user_id === $user->id) {
                $mine += $seconds;
            }
        }

        return ['total_seconds' => $total, 'mine_seconds' => $mine];
    }

    private function close(TimeEntry $entry): TimeEntry
    {
        // Archivalt projektben az ido csak az archivalasig szamit.
        $project = Project::withTrashed()
            ->whereIn('id', Task::withTrashed()->whereKey($entry->task_id)->select('project_id'))
            ->first();
        $end = ($project->archived_at ?? CarbonImmutable::now())->max($entry->started_at);
        $entry->ended_at = $end;
        $entry->duration_seconds = (int) $entry->started_at->diffInSeconds($end);
        $entry->save();

        return $entry;
    }
}
