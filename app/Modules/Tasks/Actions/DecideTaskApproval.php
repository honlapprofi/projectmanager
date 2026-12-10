<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Comments\Actions\PostComment;
use App\Modules\Notifications\Services\TaskChangeNotifier;
use App\Modules\Tasks\Enums\TaskApprovalState;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Services\ApprovalTargets;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Az ügyfél döntése egy jóváhagyásra kért feladatról.
 *
 * Elfogadás: a feladat az elfogadás oszlopába kerül (alapból Kész).
 * Javításkérés: az indoklás ügyfél által is látható hozzászólásként
 * rögzül, a feladat a javítás oszlopába kerül (alapból Folyamatban).
 * Az oszlopváltás a meglévő állapotváltón megy át (értesítés, ismétlődés).
 */
final readonly class DecideTaskApproval
{
    public function __construct(
        private ChangeTaskStatus $changeStatus,
        private PostComment $postComment,
        private ApprovalTargets $targets,
        private ActivityLogger $activity,
        private TaskChangeNotifier $notifier,
    ) {}

    public function handle(User $client, Task $task, bool $approved, ?string $reason = null): Task
    {
        return DB::transaction(function () use ($client, $task, $approved, $reason): Task {
            // Párhuzamos döntés ellen: zárolva újraolvassuk, és csak nyitott kérésre döntünk.
            $locked = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();

            if (! $locked->awaitsApproval()) {
                throw ValidationException::withMessages(['decision' => __('tasks.approval.already_decided')]);
            }

            $state = $approved ? TaskApprovalState::Approved : TaskApprovalState::ChangesRequested;

            $task->forceFill([
                'approval_state' => $state,
                'approval_decided_at' => now(),
                'approval_decided_by' => $client->id,
            ])->save();

            $this->activity->log($approved ? 'task.approved' : 'task.changes_requested', $task, [], $client);
            $this->notifier->approval($task, $approved ? 'approved' : 'changes_requested', $client);

            $target = $approved ? $this->targets->approved() : $this->targets->changes();

            if ($target !== null) {
                // Ha a projektben ez az oszlop el van rejtve, a legközelebbi láthatóba megy.
                $this->changeStatus->handle($task, $task->project->closestVisibleStatus($target)->id);
            }

            if (! $approved && $reason !== null && trim($reason) !== '') {
                $this->postComment->handle(
                    $client,
                    $task,
                    __('tasks.approval.changes_comment', ['reason' => trim($reason)]),
                    isInternal: false,
                    mentionIds: [],
                );
            }

            return $task;
        });
    }
}
