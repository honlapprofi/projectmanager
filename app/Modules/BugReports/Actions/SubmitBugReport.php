<?php

declare(strict_types=1);

namespace App\Modules\BugReports\Actions;

use App\Modules\Attachments\Actions\StoreAttachments;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Actions\SaveTask;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Az ugyfel hibabejelentesebol azonnal feladat lesz a projekt alap oszlopaban,
 * a projekt felelosehez rendelve. A csapat a szokasos modon ertesul rola.
 */
final readonly class SubmitBugReport
{
    public function __construct(
        private SaveTask $saveTask,
        private StoreAttachments $storeAttachments,
    ) {}

    /**
     * @param  array{title: string, description: string, page_url: string|null, priority: string}  $data
     * @param  list<UploadedFile>  $files
     */
    public function handle(User $client, Project $project, array $data, array $files): Task
    {
        return DB::transaction(function () use ($client, $project, $data, $files): Task {
            $owner = $project->owner;
            $assignee = $owner !== null && $owner->is_active && ! $owner->trashed() && ! $owner->isClient() ? $owner : null;
            $description = $data['page_url'] === null
                ? $data['description']
                : __('bug_reports.page', ['url' => $data['page_url']])."\n\n".$data['description'];

            $task = $this->saveTask->handle($client, $project, [
                'title' => $data['title'],
                'description' => $description,
                'status_id' => $project->defaultStatus()->id,
                'priority' => $data['priority'],
                'assignee_ids' => $assignee !== null ? [$assignee->id] : [],
                'owner_id' => $assignee !== null ? $assignee->id : $client->id,
                'source' => Task::SOURCE_CLIENT_REPORT,
            ]);

            if ($files !== []) {
                $this->storeAttachments->handle($client, $task, $files, false);
            }

            return $task;
        });
    }
}
