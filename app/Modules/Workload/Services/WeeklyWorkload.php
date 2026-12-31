<?php

declare(strict_types=1);

namespace App\Modules\Workload\Services;

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Enums\RoleSlug;
use App\Modules\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Heti terheltseg szemelyenkent. A het napjain a hatarido szamit, kulon latszik
 * a korabbrol lejart (csak az aktualis heten) es az, ami mar elkezdodott, de
 * kesobb jar le. Tobb felelosnel a feladat mindenkinel szamit.
 *
 * @phpstan-type WorkloadTask array{id: int, title: string, project: string, color: string, due_date: string, bucket: string}
 * @phpstan-type Person array{id: int|null, name: string|null, initials: string|null, overdue: int, days: list<int>, ongoing: int, total: int, done: int, tasks: list<WorkloadTask>}
 */
final readonly class WeeklyWorkload
{
    /**
     * @return list<Person>
     */
    public function for(User $viewer, CarbonImmutable $monday, bool $withOverdue): array
    {
        $from = $monday->toDateString();
        $to = $monday->addDays(6)->toDateString();

        /** @var array<int, Person> $people a 0 kulcs a felelos nelkuli feladatoke */
        $people = [];

        foreach ($this->team($viewer) as $user) {
            $people[$user->id] = $this->person($user);
        }

        foreach ($this->tasks($viewer, $from, $to, $withOverdue) as $task) {
            $users = $task->assignees->isEmpty() ? [null] : $task->assignees->all();

            foreach ($users as $user) {
                $key = $user->id ?? 0;
                $people[$key] = $this->add($people[$key] ?? $this->person($user), $task, $monday, $from, $to);
            }
        }

        // A legterheltebb elol, a felelos nelkuliek a vegen.
        usort($people, static fn (array $a, array $b): int => [$a['id'] === null, -$a['total'], (string) $a['name']]
            <=> [$b['id'] === null, -$b['total'], (string) $b['name']]);

        return $people;
    }

    /**
     * @param  Person  $person
     * @return Person
     */
    private function add(array $person, Task $task, CarbonImmutable $monday, string $from, string $to): array
    {
        if ($task->completed_at !== null) {
            $person['done']++;

            return $person;
        }

        $due = (string) $task->due_date?->toDateString();
        $bucket = match (true) {
            $due < $from => 'overdue',
            $due > $to => 'ongoing',
            default => 'week',
        };

        if ($bucket === 'week') {
            $day = (int) $monday->startOfDay()->diffInDays(CarbonImmutable::parse($due, $monday->getTimezone()));
            $days = $person['days'];
            $days[$day] = ($days[$day] ?? 0) + 1;
            $person['days'] = array_values($days);
        } else {
            $person[$bucket]++;
        }

        $person['total']++;
        $person['tasks'][] = [
            'id' => $task->id,
            'title' => $task->title,
            'project' => $task->project->name,
            'color' => $task->project->color,
            'due_date' => $due,
            'bucket' => $bucket,
        ];

        return $person;
    }

    /**
     * @return Person
     */
    private function person(?User $user): array
    {
        return [
            'id' => $user?->id,
            'name' => $user?->name,
            'initials' => $user?->initials(),
            'overdue' => 0,
            'days' => [0, 0, 0, 0, 0, 0, 0],
            'ongoing' => 0,
            'total' => 0,
            'done' => 0,
            'tasks' => [],
        ];
    }

    /**
     * Az admin az egesz csapatot latja, a munkatars a sajat projektjei tagjait.
     *
     * @return Collection<int, User>
     */
    private function team(User $viewer): Collection
    {
        return User::query()
            ->active()
            ->whereHas('role', static fn (Builder $q) => $q->where('slug', '!=', RoleSlug::Client->value))
            ->when(! $viewer->isAdmin(), static fn (Builder $q) => $q->where(static fn (Builder $q) => $q
                ->whereKey($viewer->id)
                ->orWhereHas('projects', static function (Builder $projects) use ($viewer): void {
                    /** @var Builder<Project> $projects */
                    $projects->visibleTo($viewer)->active();
                })))
            ->get();
    }

    /**
     * @return Collection<int, Task>
     */
    private function tasks(User $viewer, string $from, string $to, bool $withOverdue): Collection
    {
        return Task::query()
            ->visibleTo($viewer)
            ->whereHas('project', static fn (Builder $q) => $q->whereNull('archived_at'))
            ->where(static fn (Builder $q) => $q
                ->whereBetween('due_date', [$from, $to])
                ->orWhere(static fn (Builder $q) => $q->whereNull('completed_at')->where('start_date', '<=', $to)->where('due_date', '>', $to))
                ->when($withOverdue, static fn (Builder $q) => $q->orWhere(static fn (Builder $q) => $q->whereNull('completed_at')->where('due_date', '<', $from))))
            ->with(['assignees', 'project'])
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();
    }
}
