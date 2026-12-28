<?php

declare(strict_types=1);

namespace App\Modules\Retainers\Requests;

use App\Modules\Retainers\Models\Retainer;
use App\Support\Cast;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RetainerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim($this->string('name')->toString()),
            // Tizedesvesszovel is beirhato: 2,5
            'monthly_hours' => str_replace(',', '.', trim($this->string('monthly_hours')->toString())),
            'project_ids' => Cast::idList($this->input('project_ids', [])),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $retainer = $this->route('retainer');
        $ownId = $retainer instanceof Retainer ? $retainer->id : null;

        return [
            'name' => ['required', 'string', 'max:120'],
            'monthly_hours' => ['required', 'numeric', 'min:0.25', 'max:1000'],
            'warning_percent' => ['required', 'integer', 'min:1', 'max:100'],
            'is_active' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:2000'],
            'project_ids' => ['array', 'max:200'],
            // Egy projekt egyszerre csak egy kerethez tartozhat.
            'project_ids.*' => ['integer', Rule::exists('projects', 'id')->where(
                static fn (Builder $q) => $q->whereNull('deleted_at')->where(
                    static fn (Builder $free) => $free->whereNull('retainer_id')->orWhere('retainer_id', $ownId),
                ),
            )],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['project_ids.*.exists' => __('retainers.project_taken')];
    }

    /**
     * @return array{name: string, monthly_minutes: int, warning_percent: int, is_active: bool, note: string|null}
     */
    public function retainerAttributes(): array
    {
        $note = trim($this->string('note')->toString());

        return [
            'name' => $this->string('name')->toString(),
            'monthly_minutes' => (int) round($this->float('monthly_hours') * 60),
            'warning_percent' => $this->integer('warning_percent'),
            'is_active' => $this->boolean('is_active'),
            'note' => $note !== '' ? $note : null,
        ];
    }
}
