<?php

declare(strict_types=1);

namespace App\Modules\Templates\Requests;

use App\Modules\Tasks\Enums\TaskPriority;
use App\Modules\Tasks\Enums\TaskRecurrence;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Tasks\Services\StatusNames;
use App\Modules\Templates\Models\ProjectTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class ProjectTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $template = $this->route('projectTemplate');

        if ($template instanceof ProjectTemplate) {
            return $this->user()?->can('update', $template) ?? false;
        }

        return $this->user()?->can('create', ProjectTemplate::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $tasks = [];

        foreach ((array) $this->input('tasks', []) as $task) {
            if (! is_array($task)) {
                continue;
            }

            $subtasks = [];

            foreach ((array) ($task['subtasks'] ?? []) as $title) {
                $title = is_string($title) ? trim($title) : '';

                if ($title !== '') {
                    $subtasks[] = $title;
                }
            }

            $tasks[] = [
                ...$task,
                'title' => is_string($task['title'] ?? null) ? trim($task['title']) : ($task['title'] ?? null),
                'subtasks' => $subtasks,
            ];
        }

        $this->merge([
            'name' => trim($this->string('name')->toString()),
            'status_names' => StatusNames::normalize($this->input('status_names')),
            'hidden_status_ids' => StatusNames::hiddenIds($this->input('hidden_status_ids')),
            'tasks' => $tasks,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $offset = ['nullable', 'integer', 'min:0', 'max:3650'];

        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:10000'],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'status_names' => ['array', 'max:100'],
            'status_names.*' => ['string', 'max:60'],
            'hidden_status_ids' => ['array', 'max:100'],
            'hidden_status_ids.*' => ['integer'],
            'tasks' => ['array', 'max:'.ProjectTemplate::MAX_TASKS],
            'tasks.*.title' => ['required', 'string', 'max:255'],
            'tasks.*.description' => ['nullable', 'string', 'max:20000'],
            'tasks.*.status_id' => ['nullable', 'integer', Rule::exists('task_statuses', 'id')],
            'tasks.*.priority' => ['required', Rule::enum(TaskPriority::class)],
            'tasks.*.recurrence' => ['nullable', Rule::enum(TaskRecurrence::class)],
            'tasks.*.start_offset_days' => $offset,
            // Ismétlődő feladatnak határidő kell (mint a sima feladatnál).
            'tasks.*.due_offset_days' => [...$offset, 'required_with:tasks.*.recurrence'],
            'tasks.*.subtasks' => ['array', 'max:50'],
            'tasks.*.subtasks.*' => ['string', 'max:255'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $hidden = (array) $this->input('hidden_status_ids', []);

                if ($hidden !== [] && TaskStatus::query()->whereNotIn('id', $hidden)->doesntExist()) {
                    $validator->errors()->add('hidden_status_ids', __('projects.columns.last_column'));
                }

                foreach ((array) $this->input('tasks', []) as $i => $task) {
                    $start = is_array($task) ? ($task['start_offset_days'] ?? null) : null;
                    $due = is_array($task) ? ($task['due_offset_days'] ?? null) : null;

                    if (is_numeric($start) && is_numeric($due) && (int) $due < (int) $start) {
                        $validator->errors()->add("tasks.$i.due_offset_days", __('templates.due_before_start'));
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tasks.*.title' => __('validation.attributes.title'),
            'tasks.*.due_offset_days' => __('templates.attributes.due_offset_days'),
            'tasks.*.start_offset_days' => __('templates.attributes.start_offset_days'),
        ];
    }
}
