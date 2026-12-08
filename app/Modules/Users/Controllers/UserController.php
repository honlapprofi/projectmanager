<?php

declare(strict_types=1);

namespace App\Modules\Users\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Users\Actions\CreateUser;
use App\Modules\Users\Actions\DeleteUser;
use App\Modules\Users\Actions\ResetTwoFactor;
use App\Modules\Users\Actions\SendAccountSetupLink;
use App\Modules\Users\Actions\SetUserSuspension;
use App\Modules\Users\Actions\UpdateUser;
use App\Modules\Users\Enums\RoleSlug;
use App\Modules\Users\Exceptions\InvitationDeliveryFailed;
use App\Modules\Users\Models\User;
use App\Modules\Users\Requests\StoreUserRequest;
use App\Modules\Users\Requests\UpdateUserRequest;
use App\Modules\Users\Resources\AdminUserResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', User::class);

        $search = trim($request->string('search')->toString());
        $role = RoleSlug::tryFrom($request->string('role')->toString());

        $users = User::query()
            ->withCount('projects')
            ->when($search !== '', static function (Builder $query) use ($search): void {
                $query->where(static function (Builder $inner) use ($search): void {
                    $inner->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->when($role !== null, static function (Builder $query) use ($role): void {
                $query->whereHas('role', static fn (Builder $r) => $r->where('slug', $role?->value));
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(config()->integer('projectmanager.pagination.per_page'))
            ->withQueryString();

        return Inertia::render('admin/users/Index', [
            'users' => AdminUserResource::collection($users),
            'filters' => ['search' => $search, 'role' => $role?->value],
            'roles' => RoleSlug::options(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', User::class);

        return Inertia::render('admin/users/Form', [
            'user' => null,
            'roles' => RoleSlug::options(),
        ]);
    }

    public function store(StoreUserRequest $request, CreateUser $createUser): RedirectResponse
    {
        /** @var array{name: string, email: string, role: string, password?: string|null, send_invitation?: bool} $data */
        $data = $request->validated();

        try {
            $user = $createUser->handle($data);
            $this->toast(__('users.created', ['name' => $user->name]));
        } catch (InvitationDeliveryFailed $exception) {
            $this->toast(__('users.created_invitation_failed', [
                'name' => $exception->user->name,
                'error' => $exception->getMessage(),
            ]), 'error');
        }

        return to_route('admin.users.index');
    }

    public function edit(User $user): Response
    {
        $this->authorize('update', $user);

        $user->loadCount(['assignedTasks as open_tasks_count' => static function (Builder $query): void {
            $query->whereNull('tasks.completed_at');
        }]);

        return Inertia::render('admin/users/Form', [
            'user' => AdminUserResource::make($user)->resolve(),
            'roles' => RoleSlug::options(),
            'canChangeRoleOrStatus' => request()->user()?->can('changeRoleOrStatus', $user) ?? false,
        ]);
    }

    public function update(UpdateUserRequest $request, User $user, UpdateUser $updateUser): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var array{name: string, email: string, role: string, is_active: bool, password?: string|null} $data */
        $data = $request->validated();

        $updateUser->handle($actor, $user, $data);

        $this->toast(__('users.updated'));

        return to_route('admin.users.index');
    }

    public function destroy(User $user, DeleteUser $deleteUser): RedirectResponse
    {
        $this->authorize('delete', $user);

        $deleteUser->handle($user);

        $this->toast(__('users.deleted'));

        return to_route('admin.users.index');
    }

    public function suspend(User $user, SetUserSuspension $suspension): RedirectResponse
    {
        $this->authorize('suspend', $user);

        $suspension->suspend($user);

        $this->toast(__('users.suspended', ['name' => $user->name]));

        return back();
    }

    public function unsuspend(User $user, SetUserSuspension $suspension): RedirectResponse
    {
        $this->authorize('suspend', $user);

        $suspension->unsuspend($user);

        $this->toast(__('users.unsuspended', ['name' => $user->name]));

        return back();
    }

    public function sendInvitation(User $user, SendAccountSetupLink $sendSetupLink): RedirectResponse
    {
        $this->authorize('update', $user);

        try {
            $sendSetupLink->handle($user);
            $this->toast(__('users.invitation_sent', ['email' => $user->email]));
        } catch (InvitationDeliveryFailed $exception) {
            $this->toast(__('users.invitation_failed', [
                'email' => $user->email,
                'error' => $exception->getMessage(),
            ]), 'error');
        }

        return back();
    }

    public function resetTwoFactor(User $user, ResetTwoFactor $resetTwoFactor): RedirectResponse
    {
        $this->authorize('resetTwoFactor', $user);

        $resetTwoFactor->handle($user);

        $this->toast(__('users.two_factor_reset'));

        return back();
    }
}
