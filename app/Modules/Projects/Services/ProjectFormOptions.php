<?php

declare(strict_types=1);

namespace App\Modules\Projects\Services;

use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Users\Enums\RoleSlug;
use App\Modules\Users\Models\User;
use App\Modules\Workspaces\Models\Workspace;

/**
 * A projekt űrlap választólistái.
 */
final readonly class ProjectFormOptions
{
    /**
     * @return array{workspaces: list<array{id: int, name: string}>, users: list<array{id: int, name: string, role: string}>, ownerRoles: list<string>, statuses: list<array{id: int, name: string, color: string}>}
     */
    public function get(): array
    {
        $workspaces = array_values(Workspace::query()->orderBy('name')->get(['id', 'name'])
            ->map(static fn (Workspace $w): array => ['id' => $w->id, 'name' => $w->name])
            ->all());

        $users = array_values(User::query()->active()->orderBy('name')->get()
            ->map(static fn (User $u): array => ['id' => $u->id, 'name' => $u->name, 'role' => $u->roleSlug()->value])
            ->all());

        $statuses = array_values(TaskStatus::query()->ordered()->get()
            ->map(static fn (TaskStatus $s): array => ['id' => $s->id, 'name' => $s->name, 'color' => $s->color])
            ->all());

        return [
            'statuses' => $statuses,
            'workspaces' => $workspaces,
            'users' => $users,
            'ownerRoles' => [RoleSlug::Admin->value, RoleSlug::Staff->value],
        ];
    }
}
