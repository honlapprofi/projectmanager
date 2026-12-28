<?php

declare(strict_types=1);

namespace App\Modules\Trash\Services;

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Trash\Enums\TrashType;
use App\Modules\Users\Models\User;
use App\Modules\Workspaces\Models\Workspace;
use Illuminate\Database\Eloquent\Builder;

/**
 * Mi lathato a lomtarban. Ami egy torolt projekttel vagy szulo feladattal
 * egyutt kerult ide, az nem kulon sor: azzal egyutt allithato vissza.
 */
final class TrashQuery
{
    /**
     * @return Builder<Task>
     */
    public function tasks(User $actor): Builder
    {
        return Task::onlyTrashed()
            ->whereHas('project', static function (Builder $projects) use ($actor): void {
                /** @var Builder<Project> $projects */
                if (! $actor->isAdmin()) {
                    $projects->visibleTo($actor)->whereNull('archived_at');
                }
            })
            ->where(static fn (Builder $q) => $q->whereNull('parent_id')->orWhereHas('parent'))
            // Ugyanaz a kor, mint a torlesnel (TaskPolicy::delete).
            ->when(! $actor->isAdmin(), static fn (Builder $q) => $q->where(
                static fn (Builder $own) => $own->where('created_by', $actor->id)
                    ->orWhereHas('project', static fn (Builder $p) => $p->where('owner_id', $actor->id)),
            ));
    }

    /**
     * @return Builder<Project>
     */
    public function projects(): Builder
    {
        return Project::onlyTrashed();
    }

    /**
     * @return Builder<Workspace>
     */
    public function workspaces(): Builder
    {
        return Workspace::onlyTrashed();
    }

    /**
     * @return Builder<User>
     */
    public function users(): Builder
    {
        return User::onlyTrashed();
    }

    public function count(TrashType $type, User $actor): int
    {
        return match ($type) {
            TrashType::Tasks => $this->tasks($actor)->count(),
            TrashType::Projects => $this->projects()->count(),
            TrashType::Workspaces => $this->workspaces()->count(),
            TrashType::Users => $this->users()->count(),
        };
    }
}
