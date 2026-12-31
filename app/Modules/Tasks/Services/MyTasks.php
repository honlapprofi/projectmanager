<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Services;

use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * „Saját feladataim”: a nyitott, rám osztott feladatok (részfeladatok is)
 * határidő szerint csoportosítva. Ügyfélnél a látható projektek feladatai.
 */
final readonly class MyTasks
{
    public const int LIMIT = 500;

    /** @var list<string> */
    public const array GROUPS = ['overdue', 'today', 'this_week', 'later', 'no_date'];

    /**
     * @return array<string, Collection<int, Task>>
     */
    public function grouped(User $user): array
    {
        $now = now(config()->string('projectmanager.display_timezone'));
        $today = $now->toDateString();
        $weekEnd = $now->endOfWeek(CarbonInterface::SUNDAY)->toDateString();

        $tasks = $this->query($user)
            ->with(['status', 'project', 'assignees', 'labels'])
            ->orderByRaw('due_date IS NULL')
            ->orderBy('due_date')
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'normal' THEN 3 ELSE 4 END")
            ->orderBy('id')
            ->limit(self::LIMIT)
            ->get();

        /** @var array<string, list<Task>> $buckets */
        $buckets = array_fill_keys(self::GROUPS, []);

        foreach ($tasks as $task) {
            $due = $task->due_date?->toDateString();

            $key = match (true) {
                $due === null => 'no_date',
                $due < $today => 'overdue',
                $due === $today => 'today',
                $due <= $weekEnd => 'this_week',
                default => 'later',
            };

            $buckets[$key][] = $task;
        }

        return array_map(static fn (array $tasks): Collection => new Collection($tasks), $buckets);
    }

    /**
     * @return Builder<Task>
     */
    private function query(User $user): Builder
    {
        $query = Task::query()
            ->visibleTo($user)
            ->open()
            ->whereHas('project', static fn (Builder $q) => $q->whereNull('archived_at'));

        return $user->isClient() ? $query : $query->assignedTo($user);
    }
}
