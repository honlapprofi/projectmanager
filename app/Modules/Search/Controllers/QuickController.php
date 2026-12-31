<?php

declare(strict_types=1);

namespace App\Modules\Search\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Labels\Models\Label;
use App\Modules\Projects\Models\Project;
use App\Modules\Search\Services\SearchService;
use App\Modules\Tasks\Enums\TaskPriority;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Resources\TaskStatusResource;
use App\Modules\Templates\Models\TaskTemplate;
use App\Modules\Users\Models\User;
use App\Modules\Users\Resources\UserSummaryResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Kis JSON végpontok a gyors feladatlétrehozáshoz (N) és a
 * parancspalettához (Ctrl+K). Csak a felhasználó számára látható adatot adnak.
 */
final class QuickController extends Controller
{
    /**
     * Projektek, amelyekben a felhasználó feladatot hozhat létre.
     */
    public function projects(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->isClient()) {
            return response()->json(['data' => []]);
        }

        $projects = Project::query()
            ->visibleTo($user)
            ->active()
            ->with('workspace:id,name')
            ->orderBy('name')
            ->limit(300)
            ->get(['id', 'name', 'workspace_id'])
            ->map(static fn (Project $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'workspace' => $p->workspace->name,
            ])
            ->values();

        return response()->json(['data' => $projects]);
    }

    public function taskOptions(Request $request, Project $project): JsonResponse
    {
        $this->authorize('create', [Task::class, $project]);

        /** @var User $user */
        $user = $request->user();

        $project->load('members');

        return response()->json([
            'members' => UserSummaryResource::collection($project->members)->resolve($request),
            'statuses' => TaskStatusResource::listFor($project, $request),
            'priorities' => TaskPriority::options(),
            'labels' => Label::options($user),
            'templates' => TaskTemplate::options($user),
        ]);
    }

    public function search(Request $request, SearchService $search): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $term = mb_substr(trim($request->string('q')->toString()), 0, 100);

        return response()->json($search->quick($user, $term));
    }
}
