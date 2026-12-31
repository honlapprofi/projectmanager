<?php

declare(strict_types=1);

namespace App\Modules\Trash\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Actions\SaveTask;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use App\Modules\Workspaces\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Visszaallitas a lomtarbol, azzal egyutt, ami vele egyutt torlodott.
 */
final readonly class RestoreFromTrash
{
    public function __construct(
        private SaveTask $saveTask,
        private ActivityLogger $activity,
    ) {}

    public function task(Task $task): void
    {
        DB::transaction(function () use ($task): void {
            $this->restoreTask($task);

            $children = Task::onlyTrashed()
                ->where('parent_id', $task->id)
                ->where('trashed_via', Task::TRASHED_WITH_PARENT)
                ->with('status')
                ->orderBy('position')
                ->get();

            foreach ($children as $child) {
                // A projekt kozos, nem kell alfeladatonkent ujra betolteni.
                $child->setRelation('project', $task->project);
                $this->restoreTask($child);
            }

            $this->activity->log('task.restored', $task, ['title' => $task->title]);
        });
    }

    public function project(Project $project): void
    {
        DB::transaction(function () use ($project): void {
            Workspace::onlyTrashed()->whereKey($project->workspace_id)->restore();
            $project->restore();

            // Egyutt torlodtek, a helyuk es az allapotuk nem valtozott.
            Task::onlyTrashed()
                ->where('project_id', $project->id)
                ->where('trashed_via', Task::TRASHED_WITH_PROJECT)
                ->update(['trashed_via' => null, 'deleted_at' => null]);

            $this->activity->log('project.untrashed', $project, ['name' => $project->name]);
        });
    }

    public function workspace(Workspace $workspace): void
    {
        $workspace->restore();
        $this->activity->log('workspace.restored', $workspace, ['name' => $workspace->name]);
    }

    /**
     * A fiok felfuggesztve jon vissza: belepni csak kulon feloldas utan lehet vele.
     * Ha a cimet kozben masik fiok kapta meg, nem allithato vissza.
     */
    public function user(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $holder = User::query()->where('email', $user->email)->lockForUpdate()->first();

            if ($holder !== null) {
                throw ValidationException::withMessages(['trash' => __('trash.email_taken', ['email' => $user->email, 'name' => $holder->name])]);
            }

            $user->restore();
            $this->activity->log('user.restored', $user);
        });
    }

    private function restoreTask(Task $task): void
    {
        // Az oszlopot kozben elrejthettek a projektben.
        $status = $task->project->closestVisibleStatus($task->status);

        $task->trashed_via = null;
        $task->restore();
        $this->saveTask->applyStatus($task, $status->id);
        $task->save();
    }
}
