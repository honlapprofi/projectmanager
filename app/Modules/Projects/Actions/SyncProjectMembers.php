<?php

declare(strict_types=1);

namespace App\Modules\Projects\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Projects\Models\Project;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Projekttagság beállítása. A projekt felelőse mindig tag marad; a
 * kikerülő tagok feladatfelelősségei is megszűnnek ebben a projektben.
 */
final readonly class SyncProjectMembers
{
    public function __construct(private ActivityLogger $activity) {}

    /**
     * @param  list<int>  $memberIds
     */
    public function handle(User $actor, Project $project, array $memberIds, bool $log = true): void
    {
        DB::transaction(function () use ($actor, $project, $memberIds, $log): void {
            if ($project->owner_id !== null) {
                $memberIds[] = $project->owner_id;
            }

            $memberIds = array_values(array_unique($memberIds));

            $result = $project->members()->syncWithPivotValues($memberIds, ['added_by' => $actor->id], detaching: true);

            /** @var list<int> $detached */
            $detached = $result['detached'];

            if ($detached !== []) {
                DB::table('task_user')
                    ->whereIn('user_id', $detached)
                    ->whereIn('task_id', $project->tasks()->withTrashed()->select('id'))
                    ->delete();
            }

            if ($log && ($result['attached'] !== [] || $detached !== [])) {
                $this->activity->log('project.members_changed', $project, [
                    'attached' => $result['attached'],
                    'detached' => $detached,
                ]);
            }
        });
    }
}
