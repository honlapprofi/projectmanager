<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Services;

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Enums\TaskApprovalState;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Users\Models\User;
use App\Support\Cast;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Az ugyfel kezdolapja: mi var ra, mi keszul, es mi lett kesz mostanaban.
 * Csak a felsorolt mezok mennek ki, igy belso adat (felelos, munkaido, cimke)
 * veletlenul sem kerulhet az oldalra.
 */
final readonly class ClientHome
{
    private const int LIMIT = 10;

    private const int COMPLETED_DAYS = 30;

    /**
     * @return array<string, mixed>
     */
    public function for(User $client): array
    {
        $inProgress = $this->tasks($client)
            ->open()
            ->whereNull('parent_id')
            ->where(static fn (Builder $q) => $q->whereNull('approval_state')->orWhere('approval_state', '!=', TaskApprovalState::Requested->value));

        $projects = Project::query()
            ->visibleTo($client)
            ->active()
            ->withCount(['tasks', 'tasks as done_count' => static fn (Builder $q) => $q->whereNotNull('completed_at')])
            ->orderBy('name')
            ->get();

        return [
            'waiting' => $this->present($this->tasks($client)
                ->where('approval_state', TaskApprovalState::Requested->value)
                ->orderBy('approval_requested_at')
                ->orderBy('id')
                ->get()),
            'inProgress' => $this->present((clone $inProgress)
                // Elore az kerul, amin mar dolgozunk, utana a sorban allok.
                ->orderByDesc(TaskStatus::query()->select('position')->whereColumn('task_statuses.id', 'tasks.status_id'))
                ->orderByRaw('due_date IS NULL')
                ->orderBy('due_date')
                ->orderBy('id')
                ->limit(self::LIMIT)
                ->get()),
            'inProgressCount' => $inProgress->count(),
            'completed' => $this->present($this->tasks($client)
                ->whereNull('parent_id')
                ->where('completed_at', '>=', now()->subDays(self::COMPLETED_DAYS))
                // Ami keszen is a dontesere var, az csak a felso listaban szerepel.
                ->where(static fn (Builder $q) => $q->whereNull('approval_state')->orWhere('approval_state', '!=', TaskApprovalState::Requested->value))
                ->latest('completed_at')
                ->limit(self::LIMIT)
                ->get()),
            'projects' => $projects->map(static fn (Project $project): array => [
                'id' => $project->id,
                'name' => $project->name,
                'color' => $project->color,
                'tasks_count' => Cast::int($project->getAttribute('tasks_count')),
                'done_count' => Cast::int($project->getAttribute('done_count')),
            ])->all(),
            'canReportBug' => $projects->isNotEmpty(),
        ];
    }

    /**
     * @return Builder<Task>
     */
    private function tasks(User $client): Builder
    {
        return Task::query()
            ->visibleTo($client)
            ->whereHas('project', static fn (Builder $q) => $q->whereNull('archived_at'))
            ->with(['status', 'project']);
    }

    /**
     * @param  Collection<int, Task>  $tasks
     * @return list<array<string, mixed>>
     */
    private function present(Collection $tasks): array
    {
        $timezone = config()->string('projectmanager.display_timezone');

        return array_values($tasks->map(static fn (Task $task): array => [
            'id' => $task->id,
            'title' => $task->title,
            'project' => ['name' => $task->project->name, 'color' => $task->project->color],
            'status' => ['name' => $task->project->statusName($task->status), 'color' => $task->status->color],
            'due_date' => $task->due_date?->toDateString(),
            // Helyi nap: ejfel korul az UTC datum mar masik napra esne.
            'requested_at' => $task->approval_requested_at?->setTimezone($timezone)->toDateString(),
            'completed_at' => $task->completed_at?->setTimezone($timezone)->toDateString(),
        ])->all());
    }
}
