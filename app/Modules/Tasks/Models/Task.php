<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Models;

use App\Modules\Attachments\Models\TaskAttachment;
use App\Modules\Comments\Models\TaskComment;
use App\Modules\Labels\Models\Label;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Enums\TaskApprovalState;
use App\Modules\Tasks\Enums\TaskPriority;
use App\Modules\Tasks\Enums\TaskRecurrence;
use App\Modules\Tasks\Policies\TaskPolicy;
use App\Modules\TimeTracking\Models\TimeEntry;
use App\Modules\Users\Models\User;
use App\Support\Concerns\TracksAuthors;
use Carbon\CarbonImmutable;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $project_id
 * @property int|null $parent_id
 * @property int $status_id
 * @property string $title
 * @property string|null $description
 * @property TaskPriority $priority
 * @property string|null $source
 * @property TaskRecurrence|null $recurrence
 * @property int|null $recurred_task_id
 * @property CarbonImmutable|null $start_date
 * @property CarbonImmutable|null $due_date
 * @property int $position
 * @property CarbonImmutable|null $completed_at
 * @property TaskApprovalState|null $approval_state
 * @property CarbonImmutable|null $approval_requested_at
 * @property int|null $approval_requested_by
 * @property CarbonImmutable|null $approval_decided_at
 * @property int|null $approval_decided_by
 * @property int|null $owner_id
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property string|null $trashed_via
 * @property-read Project $project
 * @property-read TaskStatus $status
 * @property-read Task|null $parent
 */
#[Fillable(['project_id', 'parent_id', 'status_id', 'title', 'description', 'priority', 'source', 'recurrence', 'start_date', 'due_date', 'position', 'owner_id'])]
#[UseFactory(TaskFactory::class)]
#[UsePolicy(TaskPolicy::class)]
final class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    use SoftDeletes;
    use TracksAuthors;

    /** Ugyfel hibabejelentesebol lett feladat. */
    public const string SOURCE_CLIENT_REPORT = 'client_report';

    /** A projektjevel egyutt kerult a lomtarba. */
    public const string TRASHED_WITH_PROJECT = 'project';

    /** A szulo feladataval egyutt kerult a lomtarba. */
    public const string TRASHED_WITH_PARENT = 'parent';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => TaskPriority::class,
            'recurrence' => TaskRecurrence::class,
            'start_date' => 'immutable_date',
            'due_date' => 'immutable_date',
            'completed_at' => 'immutable_datetime',
            'approval_state' => TaskApprovalState::class,
            'approval_requested_at' => 'immutable_datetime',
            'approval_decided_at' => 'immutable_datetime',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<TaskStatus, $this>
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(TaskStatus::class, 'status_id');
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function subtasks(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by')->withTrashed();
    }

    /**
     * Feladatfelelősök.
     *
     * @return BelongsToMany<User, $this>
     */
    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('assigned_by')
            ->withTimestamps();
    }

    /**
     * Amikre ez a feladat var.
     *
     * @return BelongsToMany<Task, $this>
     */
    public function predecessors(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'task_dependencies', 'task_id', 'depends_on_id');
    }

    /**
     * Amik erre a feladatra varnak.
     *
     * @return BelongsToMany<Task, $this>
     */
    public function successors(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'task_dependencies', 'depends_on_id', 'task_id');
    }

    /**
     * @return BelongsToMany<Label, $this>
     */
    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class, 'task_labels')->withPivot('created_at');
    }

    /**
     * @return HasMany<TimeEntry, $this>
     */
    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class);
    }

    /**
     * @return HasMany<TaskComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class);
    }

    /**
     * @return HasMany<TaskAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(TaskAttachment::class);
    }

    public function isClientReport(): bool
    {
        return $this->source === self::SOURCE_CLIENT_REPORT;
    }

    public function awaitsApproval(): bool
    {
        return $this->approval_state === TaskApprovalState::Requested;
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    public function isOverdue(): bool
    {
        return ! $this->isCompleted()
            && $this->due_date !== null
            && $this->due_date->lt(now()->startOfDay());
    }

    /**
     * @param  Builder<Task>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        $query->whereHas('project', static function (Builder $projects) use ($user): void {
            /** @var Builder<Project> $projects */
            $projects->visibleTo($user);
        });
    }

    /**
     * @param  Builder<Task>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('completed_at');
    }

    /**
     * @param  Builder<Task>  $query
     */
    public function scopeAssignedTo(Builder $query, User $user): void
    {
        $query->whereHas('assignees', static function (Builder $users) use ($user): void {
            $users->whereKey($user->id);
        });
    }
}
