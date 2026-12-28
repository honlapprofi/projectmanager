<?php

declare(strict_types=1);

namespace App\Modules\Projects\Models;

use App\Modules\Projects\Policies\ProjectPolicy;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Users\Enums\RoleSlug;
use App\Modules\Users\Models\User;
use App\Modules\Workspaces\Models\Workspace;
use App\Support\Concerns\TracksAuthors;
use Carbon\CarbonImmutable;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * @property int $id
 * @property int $workspace_id
 * @property int|null $retainer_id
 * @property string $name
 * @property string|null $description
 * @property string $color
 * @property array<int, string>|null $status_names
 * @property array<array-key, mixed>|null $hidden_status_ids
 * @property CarbonImmutable|null $start_date
 * @property CarbonImmutable|null $due_date
 * @property CarbonImmutable|null $archived_at
 * @property int|null $owner_id
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read Workspace $workspace
 * @property-read User|null $owner
 */
#[Fillable(['workspace_id', 'name', 'description', 'color', 'status_names', 'hidden_status_ids', 'start_date', 'due_date', 'owner_id'])]
#[UseFactory(ProjectFactory::class)]
#[UsePolicy(ProjectPolicy::class)]
final class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    use SoftDeletes;
    use TracksAuthors;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date',
            'due_date' => 'immutable_date',
            'archived_at' => 'immutable_datetime',
            'status_names' => 'array',
            'hidden_status_ids' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id')->withTrashed();
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('added_by')
            ->withTimestamps();
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * A státusz ebben a projektben látható neve: a projekt egyedi neve,
     * ha van, különben a globális név. A státusz működése nem változik.
     */
    public function statusName(TaskStatus $status): string
    {
        $name = ($this->status_names ?? [])[$status->id] ?? null;

        return is_string($name) && $name !== '' ? $name : $status->name;
    }

    /**
     * A projektben elrejtett (törölt) oszlopok azonosítói.
     *
     * @return list<int>
     */
    public function hiddenStatusIds(): array
    {
        $ids = [];

        foreach ($this->hidden_status_ids ?? [] as $id) {
            if (is_numeric($id)) {
                $ids[] = (int) $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * A projektben látható oszlopok sorrendben. Ha minden el lenne rejtve
     * (pl. közben törölték a látható státuszt), mindet mutatjuk.
     *
     * @return Collection<int, TaskStatus>
     */
    public function visibleStatuses(): Collection
    {
        $all = TaskStatus::query()->ordered()->get();
        $hidden = $this->hiddenStatusIds();
        $visible = $all->reject(static fn (TaskStatus $s): bool => in_array($s->id, $hidden, true))->values();

        return $visible->isEmpty() ? $all : $visible;
    }

    /**
     * @return list<int>
     */
    public function visibleStatusIds(): array
    {
        return array_values($this->visibleStatuses()->pluck('id')->map(static fn (mixed $id): int => (int) (is_numeric($id) ? $id : 0))->all());
    }

    public function isStatusVisible(int $statusId): bool
    {
        return in_array($statusId, $this->visibleStatusIds(), true);
    }

    /**
     * Új feladatok oszlopa ebben a projektben: a globális alapállapot, ha
     * látható, különben az első látható, nem „kész” oszlop.
     */
    public function defaultStatus(): TaskStatus
    {
        $visible = $this->visibleStatuses();

        return $visible->first(static fn (TaskStatus $s): bool => $s->is_default)
            ?? $visible->first(static fn (TaskStatus $s): bool => ! $s->is_completed)
            ?? $visible->firstOrFail();
    }

    /**
     * Ha a kért oszlop ebben a projektben el van rejtve, a hozzá legközelebb
     * álló látható oszlop: „kész” helyett az első látható „kész”, egyébként
     * az első látható munka-oszlop (se nem alap, se nem kész), végül az alap.
     */
    public function closestVisibleStatus(TaskStatus $status): TaskStatus
    {
        $visible = $this->visibleStatuses();

        if ($visible->contains('id', $status->id)) {
            return $status;
        }

        if ($status->is_completed) {
            return $visible->first(static fn (TaskStatus $s): bool => $s->is_completed) ?? $visible->last() ?? $status;
        }

        if ($status->is_default) {
            return $this->defaultStatus();
        }

        return $visible->first(static fn (TaskStatus $s): bool => ! $s->is_completed && ! $s->is_default)
            ?? $this->defaultStatus();
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /**
     * Van-e aktív ügyfél tag (ügyfél jóváhagyáshoz).
     */
    public function hasActiveClientMember(): bool
    {
        return $this->members()
            ->where('users.is_active', true)
            ->whereHas('role', static fn (Builder $role) => $role->where('slug', RoleSlug::Client->value))
            ->exists();
    }

    public function hasMember(User $user): bool
    {
        if ($this->relationLoaded('members')) {
            return $this->members->contains('id', $user->id);
        }

        return $this->members()->whereKey($user->id)->exists();
    }

    /**
     * Csak azok a projektek, amelyekhez a felhasználónak hozzáférése van.
     * Adminisztrátor mindent lát, más csak a tagságai szerint.
     *
     * @param  Builder<Project>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        $query->whereExists(static function (QueryBuilder $sub) use ($user): void {
            $sub->selectRaw('1')
                ->from('project_user')
                ->whereColumn('project_user.project_id', 'projects.id')
                ->where('project_user.user_id', $user->id);
        });
    }

    /**
     * @param  Builder<Project>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /**
     * @param  Builder<Project>  $query
     */
    public function scopeArchived(Builder $query): void
    {
        $query->whereNotNull('archived_at');
    }
}
