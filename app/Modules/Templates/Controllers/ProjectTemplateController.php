<?php

declare(strict_types=1);

namespace App\Modules\Templates\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Enums\TaskPriority;
use App\Modules\Tasks\Enums\TaskRecurrence;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Templates\Actions\CreateTemplateFromProject;
use App\Modules\Templates\Actions\SaveProjectTemplate;
use App\Modules\Templates\Models\ProjectTemplate;
use App\Modules\Templates\Requests\ProjectTemplateRequest;
use App\Modules\Templates\Resources\ProjectTemplateResource;
use App\Modules\Users\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ProjectTemplateController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', ProjectTemplate::class);

        return Inertia::render('templates/projects/Index', [
            'templates' => ProjectTemplateResource::collection(
                ProjectTemplate::query()->with('creator')->withCount('tasks')->orderBy('name')->get(),
            )->resolve(),
            'canCreateProject' => $request->user()?->can('create', Project::class) ?? false,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', ProjectTemplate::class);

        return Inertia::render('templates/projects/Form', [
            'template' => null,
            ...$this->formOptions(),
        ]);
    }

    public function store(ProjectTemplateRequest $request, SaveProjectTemplate $save): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{name: string, description?: string|null, color: string, status_names?: array<int, string>, hidden_status_ids?: list<int>, tasks?: list<array{title: string, description?: string|null, status_id?: int|null, priority: string, recurrence?: string|null, start_offset_days?: int|null, due_offset_days?: int|null, subtasks?: list<string>}>} $data */
        $data = $request->validated();

        $save->handle($user, $data);
        $this->toast(__('templates.saved'));

        return to_route('project-templates.index');
    }

    public function edit(ProjectTemplate $projectTemplate): Response
    {
        $this->authorize('update', $projectTemplate);

        return Inertia::render('templates/projects/Form', [
            'template' => ProjectTemplateResource::make($projectTemplate->load('tasks'))->resolve(),
            ...$this->formOptions(),
        ]);
    }

    public function update(ProjectTemplateRequest $request, ProjectTemplate $projectTemplate, SaveProjectTemplate $save): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{name: string, description?: string|null, color: string, status_names?: array<int, string>, hidden_status_ids?: list<int>, tasks?: list<array{title: string, description?: string|null, status_id?: int|null, priority: string, recurrence?: string|null, start_offset_days?: int|null, due_offset_days?: int|null, subtasks?: list<string>}>} $data */
        $data = $request->validated();

        $save->handle($user, $data, $projectTemplate);
        $this->toast(__('templates.saved'));

        return to_route('project-templates.index');
    }

    public function destroy(ProjectTemplate $projectTemplate, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('delete', $projectTemplate);

        $projectTemplate->delete();
        $logger->log('template.project_deleted', null, ['name' => $projectTemplate->name]);

        $this->toast(__('templates.deleted'));

        return to_route('project-templates.index');
    }

    /**
     * Meglévő projekt mentése új sablonként, majd a sablon szerkesztője.
     */
    public function fromProject(Request $request, Project $project, CreateTemplateFromProject $create): RedirectResponse
    {
        $this->authorize('update', $project);
        $this->authorize('create', ProjectTemplate::class);

        /** @var User $user */
        $user = $request->user();

        $template = $create->handle($user, $project, __('templates.copy_name', ['name' => $project->name]));
        $this->toast(__('templates.created_from_project'));

        return to_route('project-templates.edit', $template);
    }

    /**
     * @return array{statuses: list<array{id: int, name: string, color: string, is_default: bool, is_completed: bool}>, priorities: list<array{value: string, label: string}>, recurrences: list<array{value: string, label: string}>}
     */
    private function formOptions(): array
    {
        $statuses = array_values(TaskStatus::query()->ordered()->get()
            ->map(static fn (TaskStatus $s): array => [
                'id' => $s->id, 'name' => $s->name, 'color' => $s->color, 'is_default' => $s->is_default, 'is_completed' => $s->is_completed,
            ])
            ->all());

        return [
            'statuses' => $statuses,
            'priorities' => TaskPriority::options(),
            'recurrences' => TaskRecurrence::options(),
        ];
    }
}
