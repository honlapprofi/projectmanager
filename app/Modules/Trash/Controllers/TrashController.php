<?php

declare(strict_types=1);

namespace App\Modules\Trash\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Trash\Actions\PurgeFromTrash;
use App\Modules\Trash\Actions\RestoreFromTrash;
use App\Modules\Trash\Enums\TrashType;
use App\Modules\Trash\Services\TrashQuery;
use App\Modules\Users\Models\User;
use App\Modules\Workspaces\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class TrashController extends Controller
{
    private const int PER_PAGE = 25;

    public function __construct(private readonly TrashQuery $trash) {}

    public function index(Request $request, #[CurrentUser] User $user): Response
    {
        abort_if($user->isClient(), 403);

        $types = TrashType::visibleTo($user);
        $type = TrashType::tryFrom($request->string('type')->toString()) ?? TrashType::Tasks;
        abort_unless(in_array($type, $types, true), 403);

        return Inertia::render('Trash', [
            'type' => $type->value,
            'tabs' => array_map(fn (TrashType $t): array => [
                'value' => $t->value,
                'count' => $this->trash->count($t, $user),
            ], $types),
            'items' => $this->items($type, $user),
            'canPurge' => $user->isAdmin() && $type->canBePurged(),
        ]);
    }

    public function restore(TrashType $type, int $id, RestoreFromTrash $restore, #[CurrentUser] User $user): RedirectResponse
    {
        $this->authorizeType($type, $user);

        try {
            match ($type) {
                TrashType::Tasks => $restore->task($this->trash->tasks($user)->findOrFail($id)),
                TrashType::Projects => $restore->project($this->trash->projects()->findOrFail($id)),
                TrashType::Workspaces => $restore->workspace($this->trash->workspaces()->findOrFail($id)),
                TrashType::Users => $restore->user($this->trash->users()->findOrFail($id)),
            };
        } catch (ValidationException $exception) {
            $this->toast($exception->getMessage(), 'error');

            return back();
        }

        $this->toast(__('trash.restored.'.$type->value));

        return back();
    }

    public function destroy(TrashType $type, int $id, PurgeFromTrash $purge, #[CurrentUser] User $user): RedirectResponse
    {
        $this->authorizeType($type, $user);
        abort_unless($user->isAdmin() && $type->canBePurged(), 403);

        try {
            match ($type) {
                TrashType::Tasks => $purge->task($this->trash->tasks($user)->findOrFail($id)),
                TrashType::Projects => $purge->project($this->trash->projects()->findOrFail($id)),
                TrashType::Workspaces => $purge->workspace($this->trash->workspaces()->findOrFail($id)),
                TrashType::Users => null,
            };
        } catch (ValidationException $exception) {
            $this->toast($exception->getMessage(), 'error');

            return back();
        }

        $this->toast(__('trash.purged'));

        return back();
    }

    private function authorizeType(TrashType $type, User $user): void
    {
        abort_if($user->isClient(), 403);
        abort_unless(in_array($type, TrashType::visibleTo($user), true), 403);
    }

    /**
     * @return LengthAwarePaginator<int, array{id: int, title: string, context: string|null, deleted_at: string|null}>
     */
    private function items(TrashType $type, User $user): LengthAwarePaginator
    {
        return match ($type) {
            TrashType::Tasks => $this->trash->tasks($user)->with('project')->latest('deleted_at')->latest('id')
                ->paginate(self::PER_PAGE)->withQueryString()
                ->through(fn (Task $task): array => $this->row($task->id, $task->title, $task->project->name, $task->deleted_at)),
            TrashType::Projects => $this->trash->projects()
                ->with(['workspace' => static fn ($q) => $q->withoutGlobalScopes()])->latest('deleted_at')->latest('id')
                ->paginate(self::PER_PAGE)->withQueryString()
                ->through(fn (Project $project): array => $this->row($project->id, $project->name, $project->workspace->name, $project->deleted_at)),
            TrashType::Workspaces => $this->trash->workspaces()->latest('deleted_at')->latest('id')
                ->paginate(self::PER_PAGE)->withQueryString()
                ->through(fn (Workspace $workspace): array => $this->row($workspace->id, $workspace->name, null, $workspace->deleted_at)),
            TrashType::Users => $this->trash->users()->latest('deleted_at')->latest('id')
                ->paginate(self::PER_PAGE)->withQueryString()
                ->through(fn (User $deleted): array => $this->row($deleted->id, $deleted->name, $deleted->email, $deleted->deleted_at)),
        };
    }

    /**
     * @return array{id: int, title: string, context: string|null, deleted_at: string|null}
     */
    private function row(int $id, string $title, ?string $context, ?CarbonImmutable $deletedAt): array
    {
        return ['id' => $id, 'title' => $title, 'context' => $context, 'deleted_at' => $deletedAt?->toIso8601String()];
    }
}
