<?php

declare(strict_types=1);

namespace App\Modules\Projects\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Projects\Models\Project;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Projekt létrehozása / módosítása a tagsággal együtt, egy tranzakcióban.
 */
final readonly class SaveProject
{
    public function __construct(
        private SyncProjectMembers $syncMembers,
        private ActivityLogger $activity,
    ) {}

    /**
     * @param  array{workspace_id: int, name: string, description?: string|null, color: string, start_date?: string|null, due_date?: string|null, owner_id?: int|null, member_ids?: list<int>, status_names?: array<int, string>}  $data
     */
    public function handle(User $actor, array $data, ?Project $project = null): Project
    {
        return DB::transaction(function () use ($actor, $data, $project): Project {
            $isNew = $project === null;
            $project ??= new Project;

            $attributes = $data;
            unset($attributes['member_ids']);

            if (array_key_exists('status_names', $data)) {
                $attributes['status_names'] = $data['status_names'] === [] ? null : $data['status_names'];
            }
            $attributes['owner_id'] = $data['owner_id'] ?? ($isNew ? $actor->id : $project->owner_id);

            $project->fill($attributes);
            $changes = array_keys($project->getDirty());
            $project->save();

            $this->syncMembers->handle($actor, $project, $data['member_ids'] ?? [], log: ! $isNew);

            $this->activity->log(
                $isNew ? 'project.created' : 'project.updated',
                $project,
                $isNew ? ['name' => $project->name] : ['changes' => $changes],
            );

            return $project;
        });
    }
}
