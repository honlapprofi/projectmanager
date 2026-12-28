<?php

declare(strict_types=1);

namespace App\Modules\Trash\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Attachments\Models\TaskAttachment;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Workspaces\Models\Workspace;
use App\Support\Cast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Vegleges torles: az adatbazissorok es a csatolt fajlok is eltunnek.
 */
final readonly class PurgeFromTrash
{
    public function __construct(private ActivityLogger $activity) {}

    public function task(Task $task): void
    {
        $ids = [$task->id, ...Cast::idList(Task::withTrashed()->where('parent_id', $task->id)->pluck('id')->all())];

        $this->purge($ids, static function () use ($task): void {
            $task->forceDelete();
        });
        $this->activity->log('task.purged', properties: ['title' => $task->title]);
    }

    public function project(Project $project): void
    {
        $ids = Cast::idList(Task::withTrashed()->where('project_id', $project->id)->pluck('id')->all());

        $this->purge($ids, static function () use ($project): void {
            $project->forceDelete();
        });
        $this->activity->log('project.purged', properties: ['name' => $project->name]);
    }

    public function workspace(Workspace $workspace): void
    {
        if (Project::withTrashed()->where('workspace_id', $workspace->id)->exists()) {
            throw ValidationException::withMessages(['trash' => __('trash.workspace_not_empty')]);
        }

        $workspace->forceDelete();
        $this->activity->log('workspace.purged', properties: ['name' => $workspace->name]);
    }

    /**
     * @param  list<int>  $taskIds
     * @param  callable(): void  $delete
     */
    private function purge(array $taskIds, callable $delete): void
    {
        $files = DB::transaction(static function () use ($taskIds, $delete): array {
            $files = TaskAttachment::withTrashed()->whereIn('task_id', $taskIds)->get(['disk', 'path']);
            $delete();

            return $files->all();
        });

        // A fajlok csak a sikeres adatbazis-torles utan mennek.
        foreach ($files as $file) {
            Storage::disk($file->disk)->delete($file->path);
        }
    }
}
