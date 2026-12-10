<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Requests;

use App\Modules\Tasks\Models\Task;
use Illuminate\Foundation\Http\FormRequest;

final class DecideTaskApprovalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task instanceof Task && ($this->user()?->can('decideApproval', $task) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['reason' => trim($this->string('reason')->toString())]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', 'in:approve,changes'],
            // Javításkérésnél kötelező leírni, mit kell javítani.
            'reason' => ['nullable', 'required_if:decision,changes', 'string', 'min:3', 'max:5000'],
        ];
    }

    public function approved(): bool
    {
        return $this->string('decision')->toString() === 'approve';
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['reason' => __('tasks.approval.reason')];
    }
}
