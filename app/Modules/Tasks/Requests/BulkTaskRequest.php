<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Requests;

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Support\Cast;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Egy projekt tobb feladatanak egyszerre modositasa. Ami nincs megadva, az nem valtozik.
 */
final class BulkTaskRequest extends FormRequest
{
    public const int MAX_TASKS = 100;

    public function authorize(): bool
    {
        return $this->user()?->can('create', [Task::class, $this->project()]) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['task_ids' => Cast::idList($this->input('task_ids', []))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $project = $this->project();

        return [
            'task_ids' => ['required', 'array', 'max:'.self::MAX_TASKS],
            'task_ids.*' => ['integer', Rule::exists('tasks', 'id')->where(static fn (Builder $q) => $q
                ->where('project_id', $project->id)
                ->whereNull('deleted_at'))],
            'status_id' => ['nullable', 'integer', Rule::in($project->visibleStatusIds())],
            'assignee_mode' => ['nullable', Rule::in(['replace', 'add', 'clear'])],
            'assignee_id' => ['nullable', 'required_if:assignee_mode,replace,add', 'integer',
                Rule::exists('project_user', 'user_id')->where('project_id', $project->id)],
            'due_mode' => ['nullable', Rule::in(['set', 'clear'])],
            'due_date' => ['nullable', 'required_if:due_mode,set', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $this->filled('status_id') && ! $this->filled('assignee_mode') && ! $this->filled('due_mode')) {
                $validator->errors()->add('changes', __('tasks.bulk.nothing'));
            }
        }];
    }

    /**
     * @return array{status_id: int|null, assignee_mode: string|null, assignee_id: int, due_mode: string|null, due_date: string|null}
     */
    public function changes(): array
    {
        return [
            'status_id' => Cast::int($this->validated('status_id')) ?: null,
            'assignee_mode' => Cast::string($this->validated('assignee_mode')) ?: null,
            'assignee_id' => Cast::int($this->validated('assignee_id')),
            'due_mode' => Cast::string($this->validated('due_mode')) ?: null,
            'due_date' => Cast::string($this->validated('due_date')) ?: null,
        ];
    }

    private function project(): Project
    {
        $project = $this->route('project');
        abort_unless($project instanceof Project, 404);

        return $project;
    }
}
