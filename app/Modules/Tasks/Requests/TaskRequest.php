<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Requests;

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Enums\TaskPriority;
use App\Modules\Tasks\Enums\TaskRecurrence;
use App\Modules\Tasks\Models\Task;
use App\Support\Cast;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Feladat létrehozása (projekt alatt) és módosítása.
 */
final class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        if ($task instanceof Task) {
            return $this->user()?->can('update', $task) ?? false;
        }

        return $this->user()?->can('create', [Task::class, $this->project()]) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim($this->string('title')->toString()),
            'assignee_ids' => Cast::idList($this->input('assignee_ids', [])),
            // Csak akkor nyulunk a cimkekhez, ha az urlap kuldte oket.
            ...($this->has('label_ids') ? ['label_ids' => Cast::idList($this->input('label_ids'))] : []),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $project = $this->project();

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            // Csak a projektben látható oszlop (meglévő feladatnál a jelenlegi is).
            'status_id' => ['required', 'integer', Rule::in($this->allowedStatusIds($project))],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            // Ismétlődő feladathoz határidő kell; alfeladat nem ismétlődhet.
            'recurrence' => ['nullable', Rule::enum(TaskRecurrence::class), 'prohibits:parent_id'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'due_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date', 'required_with:recurrence'],
            'template_id' => [Rule::excludeIf($this->route('task') instanceof Task), 'nullable', 'integer', Rule::exists('task_templates', 'id')],
            // Felelős csak a projekt tagja lehet.
            'assignee_ids' => ['array', 'max:50'],
            'assignee_ids.*' => [
                'integer',
                Rule::exists('project_user', 'user_id')->where('project_id', $project->id),
            ],
            'label_ids' => ['sometimes', 'array', 'max:20'],
            'label_ids.*' => ['integer', Rule::exists('labels', 'id')],
            // A szülő ugyanabban a projektben lévő főfeladat legyen (egyszintű
            // alfeladatok), és nem lehet maga a feladat: így nem jöhet létre
            // körkörös szülő-gyerek hivatkozás.
            'parent_id' => [
                'nullable', 'integer',
                Rule::notIn(array_filter([$this->routeTaskId()])),
                Rule::exists('tasks', 'id')->where(static fn (Builder $q) => $q
                    ->where('project_id', $project->id)
                    ->whereNull('parent_id')
                    ->whereNull('deleted_at')),
            ],
        ];
    }

    /**
     * @return list<int>
     */
    private function allowedStatusIds(Project $project): array
    {
        $ids = $project->visibleStatusIds();
        $task = $this->route('task');

        if ($task instanceof Task) {
            $ids[] = $task->status_id;
        }

        return $ids;
    }

    private function routeTaskId(): ?int
    {
        $task = $this->route('task');

        return $task instanceof Task ? $task->id : null;
    }

    public function project(): Project
    {
        $task = $this->route('task');

        if ($task instanceof Task) {
            return $task->project;
        }

        $project = $this->route('project');
        abort_unless($project instanceof Project, 404);

        return $project;
    }
}
