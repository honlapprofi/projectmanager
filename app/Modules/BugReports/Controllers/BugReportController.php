<?php

declare(strict_types=1);

namespace App\Modules\BugReports\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attachments\Requests\AttachmentRequest;
use App\Modules\BugReports\Actions\SubmitBugReport;
use App\Modules\BugReports\Requests\BugReportRequest;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Enums\TaskPriority;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class BugReportController extends Controller
{
    private const int RECENT = 10;

    public function create(Request $request, #[CurrentUser] User $user): Response
    {
        abort_unless($user->isClient(), 403);

        $projects = Project::query()->visibleTo($user)->active()->orderBy('name')->get(['id', 'name']);
        $requested = $request->integer('project');

        $recent = Task::query()
            ->visibleTo($user)
            ->where('source', Task::SOURCE_CLIENT_REPORT)
            ->where('created_by', $user->id)
            ->with(['status', 'project'])
            ->latest('id')
            ->limit(self::RECENT)
            ->get();

        return Inertia::render('BugReport', [
            'projects' => $projects->map(static fn (Project $p): array => ['id' => $p->id, 'name' => $p->name])->all(),
            'projectId' => $projects->contains('id', $requested) ? $requested : ($projects->count() === 1 ? $projects->first()?->id : null),
            'priorities' => array_map(static fn (TaskPriority $p): string => $p->value, TaskPriority::cases()),
            'rules' => AttachmentRequest::clientRules(),
            'recent' => $recent->map(static fn (Task $task): array => [
                'id' => $task->id,
                'title' => $task->title,
                'project' => $task->project->name,
                'status' => $task->project->statusName($task->status),
                'status_color' => $task->status->color,
                'created_at' => $task->created_at?->toIso8601String(),
            ])->all(),
        ]);
    }

    public function store(BugReportRequest $request, SubmitBugReport $submit, #[CurrentUser] User $user): RedirectResponse
    {
        $project = Project::query()->findOrFail($request->integer('project_id'));
        /** @var array{title: string, description: string, page_url: string|null, priority: string} $data */
        $data = $request->safe(['title', 'description', 'page_url', 'priority']);

        $task = $submit->handle($user, $project, $data, $request->uploadedFiles());
        $this->toast(__('bug_reports.submitted'));

        return to_route('tasks.show', $task);
    }
}
