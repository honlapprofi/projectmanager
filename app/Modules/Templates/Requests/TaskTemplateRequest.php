<?php

declare(strict_types=1);

namespace App\Modules\Templates\Requests;

use App\Modules\Tasks\Enums\TaskPriority;
use App\Modules\Templates\Models\TaskTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class TaskTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $template = $this->route('template');

        if ($template instanceof TaskTemplate) {
            return $this->user()?->can('update', $template) ?? false;
        }

        return $this->user()?->can('create', TaskTemplate::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $subtasks = [];

        foreach ((array) $this->input('subtasks', []) as $title) {
            $title = is_string($title) ? trim($title) : '';

            if ($title !== '') {
                $subtasks[] = $title;
            }
        }

        $this->merge([
            'name' => trim($this->string('name')->toString()),
            'title' => trim($this->string('title')->toString()),
            'subtasks' => $subtasks,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'due_in_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'subtasks' => ['array', 'max:50'],
            'subtasks.*' => ['string', 'max:255'],
        ];
    }
}
