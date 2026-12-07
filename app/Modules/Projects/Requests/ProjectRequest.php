<?php

declare(strict_types=1);

namespace App\Modules\Projects\Requests;

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Users\Enums\RoleSlug;
use App\Support\Cast;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            ? ($this->user()?->can('update', $project) ?? false)
            : ($this->user()?->can('create', Project::class) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim($this->string('name')->toString()),
            'member_ids' => Cast::idList($this->input('member_ids', [])),
        ]);

        if ($this->has('status_names')) {
            $this->merge(['status_names' => $this->normalizedStatusNames()]);
        }
    }

    /**
     * Csak létező státuszok, levágott szóközökkel; az üres név törlődik,
     * vagyis az a státusz ismét a globális nevét mutatja.
     *
     * @return array<int, mixed>
     */
    private function normalizedStatusNames(): array
    {
        $input = $this->input('status_names');

        if (! is_array($input)) {
            return [];
        }

        $known = TaskStatus::query()->pluck('id')->all();
        $names = [];

        foreach ($input as $id => $name) {
            if (! is_numeric($id) || ! in_array((int) $id, $known, true)) {
                continue;
            }

            $name = is_string($name) ? trim($name) : $name;

            if ($name === '' || $name === null) {
                continue;
            }

            $names[(int) $id] = $name;
        }

        return $names;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $activeUser = Rule::exists('users', 'id')
            ->where(static fn (Builder $query) => $query->where('is_active', true)->whereNull('deleted_at'));

        return [
            'workspace_id' => ['required', 'integer', Rule::exists('workspaces', 'id')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:10000'],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'due_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'owner_id' => [
                'nullable', 'integer',
                Rule::exists('users', 'id')->where(static fn (Builder $query) => $query
                    ->where('is_active', true)
                    ->whereNull('deleted_at')
                    ->whereIn('role_id', static fn (Builder $roles) => $roles
                        ->select('id')->from('roles')
                        ->whereIn('slug', [RoleSlug::Admin->value, RoleSlug::Staff->value]))),
            ],
            'member_ids' => ['array', 'max:200'],
            'member_ids.*' => ['integer', $activeUser],
            'status_names' => ['sometimes', 'array', 'max:100'],
            'status_names.*' => ['string', 'max:60'],
        ];
    }
}
