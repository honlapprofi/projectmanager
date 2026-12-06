<?php

declare(strict_types=1);

namespace App\Modules\Workspaces\Requests;

use App\Modules\Workspaces\Models\Workspace;
use Illuminate\Foundation\Http\FormRequest;

final class WorkspaceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $workspace = $this->route('workspace');

        return $workspace instanceof Workspace
            ? ($this->user()?->can('update', $workspace) ?? false)
            : ($this->user()?->can('create', Workspace::class) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim($this->string('name')->toString())]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }
}
