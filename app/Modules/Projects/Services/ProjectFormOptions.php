<?php

declare(strict_types=1);

namespace App\Modules\Projects\Services;

use App\Modules\Users\Enums\RoleSlug;
use App\Modules\Users\Models\User;
use App\Modules\Workspaces\Models\Workspace;

/**
 * A projekt űrlap választólistái.
 */
final readonly class ProjectFormOptions
{
    /**
     * @return array{workspaces: list<array{id: int, name: string}>, users: list<array{id: int, name: string, role: string}>, ownerRoles: list<string>}
     */
    public function get(): array
    {
        $workspaces = array_values(Workspace::query()->orderBy('name')->get(['id', 'name'])
            ->map(static fn (Workspace $w): array => ['id' => $w->id, 'name' => $w->name])
            ->all());

        $users = array_values(User::query()->active()->orderBy('name')->get()
            ->map(static fn (User $u): array => ['id' => $u->id, 'name' => $u->name, 'role' => $u->roleSlug()->value])
            ->all());

        return [
            'workspaces' => $workspaces,
            'users' => $users,
            'ownerRoles' => [RoleSlug::Admin->value, RoleSlug::Staff->value],
        ];
    }
}
