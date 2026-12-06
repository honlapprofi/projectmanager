<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Requests;

use App\Modules\Tasks\Models\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;

final class TaskStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $status = $this->route('taskStatus');

        return $status instanceof TaskStatus
            ? ($this->user()?->can('update', $status) ?? false)
            : ($this->user()?->can('create', TaskStatus::class) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:64'],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'position' => ['required', 'integer', 'min:0', 'max:1000'],
            'is_default' => ['boolean'],
            'is_completed' => ['boolean'],
        ];
    }
}
