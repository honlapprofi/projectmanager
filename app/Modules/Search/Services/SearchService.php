<?php

declare(strict_types=1);

namespace App\Modules\Search\Services;

use App\Modules\Projects\Models\Project;
use App\Modules\Projects\Resources\ProjectResource;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Resources\TaskResource;
use App\Modules\Users\Models\User;

/**
 * Projektek és feladatok keresése, kizárólag a felhasználó által látható tételek között.
 */
final readonly class SearchService
{
    public const int MIN_LENGTH = 2;

    /**
     * @return array{projects: list<mixed>, tasks: list<mixed>}
     */
    public function search(User $user, string $term): array
    {
        if (mb_strlen($term) < self::MIN_LENGTH) {
            return ['projects' => [], 'tasks' => []];
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        $projects = Project::query()
            ->visibleTo($user)
            ->with('workspace')
            ->where(static fn ($q) => $q->where('name', 'like', $like)->orWhere('description', 'like', $like))
            ->orderByRaw('archived_at IS NOT NULL')
            ->orderBy('name')
            ->limit(10)
            ->get();

        $tasks = Task::query()
            ->visibleTo($user)
            ->with(['project', 'status', 'assignees'])
            ->where(static fn ($q) => $q->where('title', 'like', $like)->orWhere('description', 'like', $like))
            ->orderByRaw('completed_at IS NOT NULL')
            ->latest('updated_at')
            ->limit(25)
            ->get();

        return [
            'projects' => array_values(ProjectResource::collection($projects)->resolve()),
            'tasks' => array_values(TaskResource::collection($tasks)->resolve()),
        ];
    }

    /**
     * Rövid találati lista a parancspalettához.
     *
     * @return array{projects: list<array{id: int, name: string, archived: bool}>, tasks: list<array{id: int, title: string, project: string|null, completed: bool}>}
     */
    public function quick(User $user, string $term): array
    {
        if (mb_strlen($term) < self::MIN_LENGTH) {
            return ['projects' => [], 'tasks' => []];
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        $projects = [];
        foreach (Project::query()->visibleTo($user)->where('name', 'like', $like)
            ->orderByRaw('archived_at IS NOT NULL')->orderBy('name')->limit(5)->get() as $project) {
            $projects[] = ['id' => $project->id, 'name' => $project->name, 'archived' => $project->isArchived()];
        }

        $tasks = [];
        foreach (Task::query()->visibleTo($user)->with('project:id,name')->where('title', 'like', $like)
            ->orderByRaw('completed_at IS NOT NULL')->latest('updated_at')->limit(8)->get() as $task) {
            $tasks[] = [
                'id' => $task->id,
                'title' => $task->title,
                'project' => $task->project->name,
                'completed' => $task->completed_at !== null,
            ];
        }

        return ['projects' => $projects, 'tasks' => $tasks];
    }
}
