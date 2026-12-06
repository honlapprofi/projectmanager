<?php

declare(strict_types=1);

namespace App\Modules\Attachments\Models;

use App\Modules\Attachments\Policies\TaskAttachmentPolicy;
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
 * Feladathoz csatolt fájl a privát files/ tárhelyen.
 *
 * @property int $id
 * @property int $task_id
 * @property int|null $comment_id
 * @property int|null $user_id
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string $mime_type
 * @property int $size
 * @property string $checksum
 * @property bool $is_internal
 * @property CarbonImmutable|null $created_at
 * @property-read Task $task
 * @property-read User|null $uploader
 */
#[Fillable(['task_id', 'comment_id', 'user_id', 'disk', 'path', 'original_name', 'mime_type', 'size', 'checksum', 'is_internal'])]
#[UsePolicy(TaskAttachmentPolicy::class)]
final class TaskAttachment extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'is_internal' => 'boolean',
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
     * @param  Builder<TaskAttachment>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isClient()) {
            $query->where('is_internal', false);
        }
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }
}
