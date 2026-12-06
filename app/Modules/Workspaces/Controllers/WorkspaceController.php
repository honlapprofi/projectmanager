<?php

declare(strict_types=1);

namespace App\Modules\Workspaces\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Projects\Models\Project;
use App\Modules\Users\Models\User;
use App\Modules\Workspaces\Actions\DeleteWorkspace;
use App\Modules\Workspaces\Actions\SaveWorkspace;
use App\Modules\Workspaces\Models\Workspace;
use App\Modules\Workspaces\Requests\WorkspaceRequest;
use App\Modules\Workspaces\Resources\WorkspaceResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class WorkspaceController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $workspaces = Workspace::query()
            ->visibleTo($user)
            ->withCount(['projects' => static function (Builder $query) use ($user): void {
                /** @var Builder<Project> $query */
                $query->visibleTo($user);
            }])
            ->orderBy('name')
            ->get();

        return Inertia::render('workspaces/Index', [
            'workspaces' => WorkspaceResource::collection($workspaces)->resolve(),
            'can' => [
                'create' => $user->can('create', Workspace::class),
                'manage' => $user->isAdmin(),
            ],
        ]);
    }

    public function store(WorkspaceRequest $request, SaveWorkspace $save): RedirectResponse
    {
        /** @var array{name: string, description?: string|null, color: string} $data */
        $data = $request->validated();
        $save->handle($data);

        $this->toast(__('workspaces.created'));

        return to_route('workspaces.index');
    }

    public function update(WorkspaceRequest $request, Workspace $workspace, SaveWorkspace $save): RedirectResponse
    {
        /** @var array{name: string, description?: string|null, color: string} $data */
        $data = $request->validated();
        $save->handle($data, $workspace);

        $this->toast(__('workspaces.updated'));

        return to_route('workspaces.index');
    }

    public function destroy(Workspace $workspace, DeleteWorkspace $delete): RedirectResponse
    {
        $this->authorize('delete', $workspace);

        $delete->handle($workspace);

        $this->toast(__('workspaces.deleted'));

        return to_route('workspaces.index');
    }
}
