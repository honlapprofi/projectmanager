<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Services;

use App\Modules\Projects\Models\Project;
use App\Modules\Projects\Resources\ProjectResource;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Resources\TaskResource;
use App\Modules\Users\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * A kezdőlap adatai: aktív projektek, saját feladatok, határidők.
 * Ügyfélnél a „saját” feladatok helyett a látható projektek feladatai jelennek meg.
 */
final readonly class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function for(User $user): array
    {
        $today = now(config()->string('projectmanager.display_timezone'))->toDateString();
        $weekEnd = now(config()->string('projectmanager.display_timezone'))->addDays(7)->toDateString();

        $myTasks = $this->myTasksQuery($user);

        $stats = [
            'active_projects' => Project::query()->visibleTo($user)->active()->count(),
            'open_tasks' => (clone $myTasks)->count(),
            'overdue_tasks' => (clone $myTasks)->where('due_date', '<', $today)->count(),
            'due_this_week' => (clone $myTasks)->whereBetween('due_date', [$today, $weekEnd])->count(),
        ];

        $upcoming = (clone $myTasks)
            ->with(['status', 'project', 'assignees'])
            ->whereNotNull('due_date')
            ->orderBy('due_date')
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'normal' THEN 3 ELSE 4 END")
            ->limit(10)
            ->get();

        $recent = (clone $myTasks)
            ->with(['status', 'project', 'assignees'])
            ->latest('updated_at')
            ->limit(8)
            ->get();

        $projects = Project::query()
            ->visibleTo($user)
            ->active()
            ->with('workspace')
            ->withCount([
                'tasks',
                'tasks as open_tasks_count' => static fn (Builder $q) => $q->whereNull('completed_at'),
            ])
            ->orderByRaw('due_date IS NULL')
            ->orderBy('due_date')
            ->limit(8)
            ->get();

        return [
            'stats' => $stats,
            'upcomingTasks' => TaskResource::collection($upcoming)->resolve(),
            'recentTasks' => TaskResource::collection($recent)->resolve(),
            'projects' => ProjectResource::collection($projects)->resolve(),
            'scope' => $user->isClient() ? 'projects' : 'assigned',
        ];
    }

    /**
     * @return Builder<Task>
     */
    private function myTasksQuery(User $user): Builder
    {
        $query = Task::query()
            ->visibleTo($user)
            ->open()
            ->whereHas('project', static fn (Builder $q) => $q->whereNull('archived_at'));

        return $user->isClient() ? $query : $query->assignedTo($user);
    }
}
