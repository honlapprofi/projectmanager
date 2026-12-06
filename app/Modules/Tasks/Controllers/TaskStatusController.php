<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Tasks\Actions\DeleteTaskStatus;
use App\Modules\Tasks\Actions\SaveTaskStatus;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Tasks\Requests\TaskStatusRequest;
use App\Modules\Tasks\Resources\TaskStatusResource;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class TaskStatusController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', TaskStatus::class);

        return Inertia::render('admin/TaskStatuses', [
            'statuses' => TaskStatusResource::collection(
                TaskStatus::query()->withCount('tasks')->ordered()->get(),
            )->resolve(),
        ]);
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
