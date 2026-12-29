<?php

declare(strict_types=1);

namespace App\Modules\Calendar\Services;

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Kozos naptar: a felhasznalo altal lathato, nem archivalt projektek es
 * feladataik (reszfeladatok is) datumai. Ha csak a kezdes vagy csak a
 * hatarido van megadva, a bejegyzes egynapos.
 */
final readonly class CalendarEvents
{
    public const int LIMIT = 1000;

    /**
     * @return array{today: string, truncated: bool, events: list<array{key: string, type: 'project'|'task', id: int, title: string, project: array{id: int, name: string, color: string}, start: string, end: string, is_completed: bool, is_overdue: bool}>}
     */
    public function between(User $user, string $from, string $to): array
    {
        $today = now(config()->string('projectmanager.display_timezone'))->toDateString();

        $projects = $this->overlapping(Project::query()->visibleTo($user)->active(), $from, $to)->get();
        $tasks = $this->overlapping(
            Task::query()
                ->visibleTo($user)
                ->whereHas('project', static fn (Builder $q) => $q->whereNull('archived_at')),
            $from,
            $to,
        )->with('project')->get();

        $events = [];

        foreach ($projects->take(self::LIMIT) as $project) {
            $events[] = $this->event('project', $project->id, $project->name, $project, $project->start_date, $project->due_date, false, $today);
        }

        foreach ($tasks->take(self::LIMIT) as $task) {
            $events[] = $this->event('task', $task->id, $task->title, $task->project, $task->start_date, $task->due_date, $task->isCompleted(), $today);
        }

        return [
            'today' => $today,
            'truncated' => $projects->count() > self::LIMIT || $tasks->count() > self::LIMIT,
            'events' => $events,
        ];
    }

    /**
     * Azok a sorok, amelyek idoszaka belelog a megadott napokba. Eggyel tobbet
     * ker a korlatnal, hogy latszodjon, ha valami kimaradt.
     *
     * @template TModel of Project|Task
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    private function overlapping(Builder $query, string $from, string $to): Builder
    {
        return $query
            ->whereRaw('COALESCE(start_date, due_date) <= ?', [$to])
            ->whereRaw('COALESCE(due_date, start_date) >= ?', [$from])
            ->orderByRaw('COALESCE(start_date, due_date)')
            ->orderBy('id')
            ->limit(self::LIMIT + 1);
    }

    /**
     * @param  'project'|'task'  $type
     * @return array{key: string, type: 'project'|'task', id: int, title: string, project: array{id: int, name: string, color: string}, start: string, end: string, is_completed: bool, is_overdue: bool}
     */
    private function event(string $type, int $id, string $title, Project $project, ?CarbonImmutable $start, ?CarbonImmutable $due, bool $completed, string $today): array
    {
        return [
            'key' => $type.':'.$id,
            'type' => $type,
            'id' => $id,
            'title' => $title,
            'project' => ['id' => $project->id, 'name' => $project->name, 'color' => $project->color],
            'start' => ($start ?? $due)?->toDateString() ?? $today,
            'end' => ($due ?? $start)?->toDateString() ?? $today,
            'is_completed' => $completed,
            // A kezdonap onmagaban nem hatarido, abbol nem lesz lejart.
            'is_overdue' => ! $completed && $due !== null && $due->toDateString() < $today,
        ];
    }
}
