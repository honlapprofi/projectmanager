<?php

declare(strict_types=1);

namespace App\Modules\Comments\Models;

use App\Modules\Comments\Policies\TaskCommentPolicy;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Feladat-hozzászólás. A belső (is_internal) megjegyzést ügyfél nem látja.
 *
 * @property int $id
 * @property int $task_id
 * @property int|null $user_id
 * @property string $body
 * @property bool $is_internal
 * @property list<int>|null $mentions
 * @property-read Task $task
 * @property-read User|null $author
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['task_id', 'user_id', 'body', 'is_internal', 'mentions'])]
#[UsePolicy(TaskCommentPolicy::class)]
final class TaskComment extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_internal' => 'boolean',
            'mentions' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    /**
     * @param  Builder<TaskComment>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isClient()) {
            $query->where('is_internal', false);
        }
    }
}
