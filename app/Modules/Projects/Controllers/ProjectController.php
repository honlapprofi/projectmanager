<?php

declare(strict_types=1);

namespace App\Modules\Projects\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Labels\Models\Label;
use App\Modules\Projects\Actions\DeleteProject;
use App\Modules\Projects\Actions\SaveProject;
use App\Modules\Projects\Actions\SetProjectArchived;
use App\Modules\Projects\Models\Project;
use App\Modules\Projects\Requests\ProjectRequest;
use App\Modules\Projects\Resources\ProjectResource;
use App\Modules\Projects\Services\ProjectFormOptions;
use App\Modules\Retainers\Services\RetainerUsage;
use App\Modules\Tasks\Enums\TaskPriority;
use App\Modules\Tasks\Resources\TaskResource;
use App\Modules\Tasks\Resources\TaskStatusResource;
use App\Modules\Tasks\Services\ProjectTimeline;
use App\Modules\Tasks\Services\TaskFilters;
use App\Modules\Templates\Models\ProjectTemplate;
use App\Modules\Templates\Models\TaskTemplate;
use App\Modules\Users\Models\User;
use App\Modules\Workspaces\Models\Workspace;
use App\Modules\Workspaces\Resources\WorkspaceResource;
use App\Support\Cast;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $search = mb_substr(trim($request->string('search')->toString()), 0, 100);
        $workspaceId = $request->integer('workspace') ?: null;
        $status = $request->string('status')->toString() === 'archived' ? 'archived' : 'active';

        $projects = Project::query()
            ->visibleTo($user)
            ->with(['workspace', 'owner'])
            ->withCount([
                'members',
                'tasks',
                'tasks as open_tasks_count' => static fn (Builder $q) => $q->whereNull('completed_at'),
            ])
            ->when($status === 'archived', static fn (Builder $q) => $q->whereNotNull('archived_at'))
            ->when($status === 'active', static fn (Builder $q) => $q->whereNull('archived_at'))
            ->when($workspaceId !== null, static fn (Builder $q) => $q->where('workspace_id', $workspaceId))
            ->when($search !== '', static fn (Builder $q) => $q->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->paginate(config()->integer('projectmanager.pagination.per_page'))
            ->withQueryString();

        return Inertia::render('projects/Index', [
            'projects' => ProjectResource::collection($projects),
            'workspaces' => WorkspaceResource::collection(
                Workspace::query()->visibleTo($user)->orderBy('name')->get(),
            )->resolve(),
            'filters' => ['search' => $search, 'workspace' => $workspaceId, 'status' => $status],
            'can' => ['create' => $user->can('create', Project::class)],
        ]);
    }

    public function create(Request $request, ProjectFormOptions $options): Response
    {
        $this->authorize('create', Project::class);

        /** @var User $user */
        $user = $request->user();

        return Inertia::render('projects/Form', [
            'project' => null,
            'defaultWorkspaceId' => $request->integer('workspace') ?: null,
            'templates' => ProjectTemplate::options($user),
            'defaultTemplateId' => $request->integer('template') ?: null,
            'statusTaskCounts' => (object) [],
            ...$options->get(),
        ]);
    }

    public function store(ProjectRequest $request, SaveProject $save): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{workspace_id: int, name: string, description?: string|null, color: string, start_date?: string|null, due_date?: string|null, owner_id?: int|null, member_ids?: list<int>, status_names?: array<int, string>, hidden_status_ids?: list<int>, template_id?: int|null} $data */
        $data = $request->validated();

        $project = $save->handle($user, $data);

        $this->toast(__('projects.created'));

        return to_route('projects.show', $project);
    }

    public function show(Request $request, Project $project, TaskFilters $taskFilters, RetainerUsage $retainerUsage, ProjectTimeline $projectTimeline): Response
    {
        $this->authorize('view', $project);

        /** @var User $user */
        $user = $request->user();

        $project->load(['workspace', 'owner', 'members']);
        $filters = $taskFilters->fromRequest($request);
        $view = $taskFilters->view($request);
        $month = $taskFilters->month($request);

        $tasks = null;
        $items = null;
        $timeline = null;
        $waiting = ['predecessors as waiting_for_count' => static fn (Builder $q) => $q->whereNull('completed_at')];
        $base = $project->tasks()->getQuery()->whereNull('parent_id');

        if ($view === 'list') {
            $tasks = $taskFilters
                ->apply($base, $filters, $user)
                ->with(['status', 'assignees', 'labels'])
                ->withCount(['subtasks', ...$waiting])
                ->paginate(50)
                ->withQueryString();

            // A jogosultság-ellenőrzéshez a projekt már be van töltve.
            $tasks->getCollection()->each->setRelation('project', $project);
            $tasks = TaskResource::collection($tasks);
        } elseif ($view === 'timeline') {
            // A csuszas minden feladatbol szamolodik, a szuro csak a megjelenitest szukiti.
            $ids = $taskFilters->apply($base, ['status' => null, 'completed' => true] + $filters, $user)->pluck('tasks.id')->all();
            $timeline = $projectTimeline->build($project, Cast::idList($ids));
        } else {
            // Tábla és naptár: minden státusz látszik, egyéni sorrendben.
            $query = $taskFilters->apply($base, ['status' => null, 'completed' => true, 'sort' => 'position', 'direction' => 'asc'] + $filters, $user);

            if ($view === 'calendar') {
                [$from, $to] = $taskFilters->calendarRange($month);
                // Az is kell, ami csak atnyulik a honapon.
                $query
                    ->whereRaw('COALESCE(tasks.start_date, tasks.due_date) <= ?', [$to])
                    ->whereRaw('COALESCE(tasks.due_date, tasks.start_date) >= ?', [$from]);
            }

            $collection = $query->with(['status', 'assignees', 'labels'])->withCount(['subtasks', ...$waiting])->limit(500)->get();
            $collection->each->setRelation('project', $project);
            $items = TaskResource::collection($collection)->resolve();
        }

        return Inertia::render('projects/Show', [
            'project' => ProjectResource::make($project)->resolve(),
            'view' => $view,
            'month' => $month,
            'tasks' => $tasks,
            'items' => $items,
            'timeline' => $timeline,
            'canReportBug' => $user->can('reportBug', $project),
            'statuses' => TaskStatusResource::listFor($project, $request),
            'priorities' => TaskPriority::options(),
            'labels' => Label::options($user),
            'templates' => TaskTemplate::options($user),
            'filters' => $filters,
            // Munkaidot ugyfel nem lat.
            'retainer' => $user->isClient() ? null : $retainerUsage->forProject($project),
        ]);
    }

    public function edit(Project $project, ProjectFormOptions $options): Response
    {
        $this->authorize('update', $project);

        $project->load(['members', 'owner']);

        return Inertia::render('projects/Form', [
            'project' => [
                ...ProjectResource::make($project)->resolve(),
                'member_ids' => $project->members->pluck('id')->all(),
                'owner_id' => $project->owner_id,
            ],
            // Feladatos oszlop az űrlapon nem rejthető el (a táblán, áthelyezéssel lehet).
            'statusTaskCounts' => (object) $project->tasks()->getQuery()
                ->toBase()
                ->selectRaw('status_id, count(*) as aggregate')
                ->groupBy('status_id')
                ->pluck('aggregate', 'status_id')
                ->map(static fn (mixed $n): int => Cast::int($n))
                ->all(),
            'defaultWorkspaceId' => null,
            'templates' => [],
            'defaultTemplateId' => null,
            ...$options->get(),
        ]);
    }

    public function update(ProjectRequest $request, Project $project, SaveProject $save): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{workspace_id: int, name: string, description?: string|null, color: string, start_date?: string|null, due_date?: string|null, owner_id?: int|null, member_ids?: list<int>, status_names?: array<int, string>, hidden_status_ids?: list<int>, template_id?: int|null} $data */
        $data = $request->validated();

        $save->handle($user, $data, $project);

        $this->toast(__('projects.updated'));

        return to_route('projects.show', $project);
    }

    public function archive(Project $project, SetProjectArchived $setArchived): RedirectResponse
    {
        $this->authorize('archive', $project);

        $setArchived->handle($project, true);
        $this->toast(__('projects.archived'));

        return back();
    }

    public function restore(Project $project, SetProjectArchived $setArchived): RedirectResponse
    {
        $this->authorize('archive', $project);

        $setArchived->handle($project, false);
        $this->toast(__('projects.restored'));

        return back();
    }

    public function destroy(Project $project, DeleteProject $delete): RedirectResponse
    {
        $this->authorize('delete', $project);

        $delete->handle($project);
        $this->toast(__('projects.deleted'));

        return to_route('projects.index');
    }
}
