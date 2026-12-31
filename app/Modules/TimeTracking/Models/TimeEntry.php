<?php

declare(strict_types=1);

namespace App\Modules\TimeTracking\Models;

use App\Modules\Tasks\Models\Task;
use App\Modules\TimeTracking\Policies\TimeEntryPolicy;
use App\Modules\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Feladaton töltött idő. Felhasználónként egyszerre legfeljebb egy fut.
 *
 * @property int $id
 * @property int $task_id
 * @property int $user_id
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable|null $ended_at
 * @property int|null $duration_seconds
 * @property string|null $note
 * @property-read Task $task
 * @property-read User $user
 */
#[Fillable(['task_id', 'user_id', 'started_at', 'ended_at', 'duration_seconds', 'note'])]
#[UsePolicy(TimeEntryPolicy::class)]
final class TimeEntry extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'immutable_datetime',
            'ended_at' => 'immutable_datetime',
            'duration_seconds' => 'integer',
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function isRunning(): bool
    {
        return $this->ended_at === null;
    }

    /**
     * Eltelt idő másodpercben (futó mérésnél a mostani pillanatig, archivalt
     * projektben legfeljebb az archivalasig).
     */
    public function seconds(?CarbonImmutable $archivedAt): int
    {
        if ($this->duration_seconds !== null) {
            return $this->duration_seconds;
        }

        return max(0, (int) $this->started_at->diffInSeconds($this->ended_at ?? $archivedAt ?? now()));
    }

    /**
     * @param  Builder<TimeEntry>  $query
     */
    public function scopeRunning(Builder $query): void
    {
        $query->whereNull('ended_at');
    }
}
