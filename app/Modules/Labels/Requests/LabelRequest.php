<?php

declare(strict_types=1);

namespace App\Modules\Labels\Requests;

use App\Modules\Labels\Models\Label;
use App\Support\Cast;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class LabelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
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
        $label = $this->route('label');

        return [
            // A NULL munkateru sorokra az adatbazis egyedi indexe nem ved, ezert itt kell.
            'name' => ['required', 'string', 'max:64', Rule::unique('labels', 'name')
                ->whereNull('workspace_id')
                ->ignore($label instanceof Label ? $label->id : null)],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    /**
     * @return array{name: string, color: string}
     */
    public function labelAttributes(): array
    {
        return [
            'name' => Cast::string($this->validated('name')),
            'color' => Cast::string($this->validated('color')),
        ];
    }
}
