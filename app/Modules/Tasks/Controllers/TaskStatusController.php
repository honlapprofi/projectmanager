<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Tasks\Actions\DeleteTaskStatus;
use App\Modules\Tasks\Actions\SaveTaskStatus;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Tasks\Requests\TaskStatusRequest;
use App\Modules\Tasks\Resources\TaskStatusResource;
use App\Modules\Tasks\Services\ApprovalTargets;
use App\Support\Cast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class TaskStatusController extends Controller
{
    public function index(ApprovalTargets $approvalTargets): Response
    {
        $this->authorize('viewAny', TaskStatus::class);

        return Inertia::render('admin/TaskStatuses', [
            'statuses' => TaskStatusResource::collection(
                TaskStatus::query()->withCount('tasks')->ordered()->get(),
            )->resolve(),
            'approvalTargets' => $approvalTargets->toArray(),
        ]);
    }

    /**
     * Ügyfél jóváhagyás: melyik oszlopba kerül a feladat elfogadás, illetve
     * javításkérés után (minden projektre).
     */
    public function updateApprovalTargets(Request $request, ApprovalTargets $approvalTargets, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('create', TaskStatus::class);

        $validated = $request->validate([
            'approved_status_id' => ['required', 'integer', Rule::exists('task_statuses', 'id')],
            'changes_status_id' => ['required', 'integer', Rule::exists('task_statuses', 'id')],
        ]);

        $approvedId = Cast::int($validated['approved_status_id']);
        $changesId = Cast::int($validated['changes_status_id']);

        $approvalTargets->save($approvedId, $changesId);
        $logger->log('task_status.approval_targets_updated', null, [
            'approved_status_id' => $approvedId,
            'changes_status_id' => $changesId,
        ]);

        $this->toast(__('task_statuses.approval_targets_saved'));

        return back();
    }

    public function store(TaskStatusRequest $request, SaveTaskStatus $save): RedirectResponse
    {
        /** @var array{name: string, color: string, position: int, is_default?: bool, is_completed?: bool} $data */
        $data = $request->validated();
        $save->handle($data);

        $this->toast(__('task_statuses.saved'));

        return back();
    }

    public function update(TaskStatusRequest $request, TaskStatus $taskStatus, SaveTaskStatus $save): RedirectResponse
    {
        /** @var array{name: string, color: string, position: int, is_default?: bool, is_completed?: bool} $data */
        $data = $request->validated();
        $save->handle($data, $taskStatus);

        $this->toast(__('task_statuses.saved'));

        return back();
    }

    public function destroy(TaskStatus $taskStatus, DeleteTaskStatus $delete): RedirectResponse
    {
        $this->authorize('delete', $taskStatus);

        $delete->handle($taskStatus);
        $this->toast(__('task_statuses.deleted'));

        return back();
    }
}
