<?php

declare(strict_types=1);

namespace App\Modules\Projects\Requests;

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Tasks\Services\StatusNames;
use App\Modules\Users\Enums\RoleSlug;
use App\Support\Cast;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            $this->merge(['status_names' => StatusNames::normalize($this->input('status_names'))]);
        }

        if ($this->has('hidden_status_ids')) {
            $this->merge(['hidden_status_ids' => StatusNames::hiddenIds($this->input('hidden_status_ids'))]);
        }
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
            'hidden_status_ids' => ['sometimes', 'array', 'max:100'],
            'hidden_status_ids.*' => ['integer'],
            // Csak új projektnél: a sablon feladatai is létrejönnek.
            'template_id' => [
                Rule::prohibitedIf($this->route('project') instanceof Project),
                'nullable', 'integer', Rule::exists('project_templates', 'id'),
            ],
        ];
    }

    /**
     * Elrejtett oszlopok: legalább egy maradjon, és meglévő projektben csak
     * üres oszlop rejthető el innen (feladatokkal a táblán lehet, áthelyezéssel).
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || ! $this->has('hidden_status_ids')) {
                return;
            }

            $hidden = Cast::idList($this->input('hidden_status_ids', []));

            if ($hidden !== [] && TaskStatus::query()->whereNotIn('id', $hidden)->doesntExist()) {
                $validator->errors()->add('hidden_status_ids', __('projects.columns.last_column'));

                return;
            }

            $project = $this->route('project');

            if (! $project instanceof Project) {
                return;
            }

            $newlyHidden = array_diff($hidden, $project->hiddenStatusIds());
            $busy = $newlyHidden === [] ? null : TaskStatus::query()
                ->whereIn('id', $newlyHidden)
                ->whereHas('tasks', static fn ($q) => $q->where('project_id', $project->id))
                ->ordered()
                ->first();

            if ($busy !== null) {
                $validator->errors()->add('hidden_status_ids', __('projects.columns.has_tasks', ['name' => $project->statusName($busy)]));
            }
        }];
    }
}
