<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Activity\Models\ActivityLog;
use App\Modules\Attachments\Models\TaskAttachment;
use App\Modules\Attachments\Requests\AttachmentRequest;
use App\Modules\Attachments\Resources\AttachmentResource;
use App\Modules\Comments\Models\TaskComment;
use App\Modules\Comments\Resources\CommentResource;
use App\Modules\Labels\Models\Label;
use App\Modules\Notifications\Services\NotificationCenter;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Actions\ChangeTaskStatus;
use App\Modules\Tasks\Actions\DeleteTask;
use App\Modules\Tasks\Actions\MoveTask;
use App\Modules\Tasks\Actions\SaveTask;
use App\Modules\Tasks\Enums\TaskPriority;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Requests\TaskRequest;
use App\Modules\Tasks\Resources\TaskResource;
use App\Modules\Tasks\Resources\TaskStatusResource;
use App\Modules\Tasks\Services\TaskDependencies;
use App\Modules\TimeTracking\Models\TimeEntry;
use App\Modules\TimeTracking\Resources\TimeEntryResource;
use App\Modules\TimeTracking\Services\TimeTracker;
use App\Modules\Users\Models\User;
use App\Modules\Users\Resources\UserSummaryResource;
use App\Support\Cast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class TaskController extends Controller
{
    public function store(TaskRequest $request, Project $project, SaveTask $save): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{title: string, description?: string|null, status_id: int, priority: string, recurrence?: string|null, start_date?: string|null, due_date?: string|null, assignee_ids?: list<int>, label_ids?: list<int>, parent_id?: int|null, template_id?: int|null} $data */
        $data = $request->validated();

        $save->handle($user, $project, $data);

        $this->toast(__('tasks.created'));

        return back();
    }

    public function show(Request $request, Task $task, TimeTracker $tracker, NotificationCenter $notifications, TaskDependencies $dependencies): Response
    {
        $task->load(['project.workspace', 'project.members', 'status', 'assignees', 'labels', 'creator', 'editor', 'parent']);
        $this->authorize('view', $task);

        /** @var User $user */
        $user = $request->user();

        $notifications->markTaskRead($user, $task->id);

        $subtasks = $task->subtasks()->with(['status', 'assignees'])->orderBy('position')->get();
        $subtasks->each->setRelation('project', $task->project);

        $activity = $user->isClient() ? [] : ActivityLog::query()
            ->with('user')
            ->where('subject_type', $task->getMorphClass())
            ->where('subject_id', $task->id)
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(static fn (ActivityLog $log): array => [
                'id' => $log->id,
                'event' => $log->event,
                'user' => $log->user?->name,
                'created_at' => $log->created_at->toIso8601String(),
            ])->all();

        $comments = $task->comments()
            ->visibleTo($user)
            ->with('author')
            ->latest('id')
            ->limit(300)
            ->get()
            ->reverse()
            ->values();
        $comments->each->setRelation('task', $task);

        $attachments = $task->attachments()->visibleTo($user)->with('uploader')->latest('id')->get();
        $attachments->each->setRelation('task', $task);

        $time = null;

        if ($user->can('viewAny', [TimeEntry::class, $task])) {
            $entries = $task->timeEntries()->with('user')->latest('started_at')->limit(50)->get();
            $entries->each->setRelation('task', $task);

            $time = [
                ...$tracker->totals($task, $user),
                'entries' => TimeEntryResource::collection($entries)->resolve(),
                'can_track' => $user->can('create', [TimeEntry::class, $task]),
            ];
        }

        return Inertia::render('tasks/Show', [
            'task' => TaskResource::make($task)->resolve(),
            'parent' => $task->parent ? ['id' => $task->parent->id, 'title' => $task->parent->title] : null,
            'subtasks' => TaskResource::collection($subtasks)->resolve(),
            'members' => UserSummaryResource::collection($task->project->members)->resolve(),
            'statuses' => TaskStatusResource::listFor($task->project, $request),
            'priorities' => TaskPriority::options(),
            'labels' => Label::options($user),
            'activity' => $activity,
            'comments' => CommentResource::collection($comments)->resolve(),
            'can_comment' => $user->can('create', [TaskComment::class, $task]),
            'attachments' => AttachmentResource::collection($attachments)->resolve(),
            'can_attach' => $user->can('create', [TaskAttachment::class, $task]),
            'time' => $time,
            'approval' => [
                'requested_at' => $task->approval_requested_at?->toIso8601String(),
                'decided_at' => $task->approval_decided_at?->toIso8601String(),
                'can_request' => $user->can('requestApproval', $task),
                'can_decide' => $user->can('decideApproval', $task),
            ],
            'attachment_rules' => AttachmentRequest::clientRules(),
            'dependencies' => $dependencies->forTask($task, $user->can('update', $task)),
        ]);
    }

    public function update(TaskRequest $request, Task $task, SaveTask $save): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{title: string, description?: string|null, status_id: int, priority: string, recurrence?: string|null, start_date?: string|null, due_date?: string|null, assignee_ids?: list<int>, label_ids?: list<int>, parent_id?: int|null, template_id?: int|null} $data */
        $data = $request->validated();

        $save->handle($user, $task->project, $data, $task);

        $this->toast(__('tasks.updated'));

        return back();
    }

    public function updateStatus(Request $request, Task $task, ChangeTaskStatus $changeStatus): RedirectResponse
    {
        $this->authorize('update', $task);

        $validated = $request->validate([
            'status_id' => ['required', 'integer', Rule::in($task->project->visibleStatusIds())],
        ]);

        $changeStatus->handle($task, Cast::int($validated['status_id']));

        return back();
    }

    /**
     * Kanban: áthelyezés másik oszlopba és/vagy az oszlopon belül.
     */
    public function move(Request $request, Task $task, MoveTask $move): RedirectResponse
    {
        $this->authorize('update', $task);

        $validated = $request->validate([
            'status_id' => ['required', 'integer', Rule::in($task->project->visibleStatusIds())],
            'index' => ['required', 'integer', 'min:0', 'max:10000'],
        ]);

        $move->handle($task, Cast::int($validated['status_id']), Cast::int($validated['index']));

        return back();
    }

    public function destroy(Task $task, DeleteTask $delete): RedirectResponse
    {
        $this->authorize('delete', $task);

        $projectId = $task->project_id;
        $delete->handle($task);

        $this->toast(__('tasks.deleted'));

        return to_route('projects.show', $projectId);
    }
}
