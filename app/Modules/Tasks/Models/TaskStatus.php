<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Models;

use App\Modules\Tasks\Policies\TaskStatusPolicy;
use Database\Factories\TaskStatusFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Szerkeszthető feladatállapot (pl. Új, Folyamatban, Kész).
 *
 * @property int $id
 * @property string $name
 * @property string $color
 * @property int $position
 * @property bool $is_default
 * @property bool $is_completed
 */
#[Fillable(['name', 'color', 'position', 'is_default', 'is_completed'])]
#[UseFactory(TaskStatusFactory::class)]
#[UsePolicy(TaskStatusPolicy::class)]
final class TaskStatus extends Model
{
    /** @use HasFactory<TaskStatusFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_default' => 'boolean',
            'is_completed' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'status_id');
    }

    /**
     * @param  Builder<TaskStatus>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }

    public static function defaultStatus(): self
    {
        return self::query()->where('is_default', true)->first()
            ?? self::query()->ordered()->firstOrFail();
    }
}
