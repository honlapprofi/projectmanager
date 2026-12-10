<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Notifications\Services\TaskChangeNotifier;
use App\Modules\Tasks\Enums\TaskApprovalState;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Jóváhagyás kérése az ügyféltől, illetve a kérés visszavonása.
 * A kérésről a projekt ügyfél tagjai értesítést kapnak.
 */
final readonly class RequestTaskApproval
{
    public function __construct(
        private ActivityLogger $activity,
        private TaskChangeNotifier $notifier,
    ) {}

    public function request(User $actor, Task $task): void
    {
        if ($task->awaitsApproval()) {
            return;
        }

        DB::transaction(function () use ($actor, $task): void {
            $task->forceFill([
                'approval_state' => TaskApprovalState::Requested,
                'approval_requested_at' => now(),
                'approval_requested_by' => $actor->id,
                'approval_decided_at' => null,
                'approval_decided_by' => null,
            ])->save();

            $this->activity->log('task.approval_requested', $task, [], $actor);
            $this->notifier->approval($task, 'approval_requested', $actor);
        });
    }

    public function cancel(User $actor, Task $task): void
    {
        if (! $task->awaitsApproval()) {
            return;
        }

        DB::transaction(function () use ($actor, $task): void {
            $task->forceFill([
                'approval_state' => null,
                'approval_requested_at' => null,
                'approval_requested_by' => null,
            ])->save();

            $this->activity->log('task.approval_cancelled', $task, [], $actor);
            $this->notifier->approval($task, 'approval_cancelled', $actor);
        });
    }
}
