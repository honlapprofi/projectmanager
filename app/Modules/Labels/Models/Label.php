<?php

declare(strict_types=1);

namespace App\Modules\Labels\Models;

use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use App\Modules\Workspaces\Models\Workspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Feladatcímke, minden projektben használható. Ügyfél nem látja.
 *
 * @property int $id
 * @property int|null $workspace_id
 * @property string $name
 * @property string $color
 * @property int|null $created_by
 * @property-read int|null $tasks_count
 */
#[Fillable(['workspace_id', 'name', 'color', 'created_by'])]
final class Label extends Model
{
    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsToMany<Task, $this>
     */
    public function tasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class, 'task_labels');
    }

    /**
     * @return array{id: int, name: string, color: string}
     */
    public function summary(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'color' => $this->color];
    }

    /**
     * A valaszthato cimkek; ugyfelnek ures, mert a cimkek belsok.
     *
     * @return list<array{id: int, name: string, color: string}>
     */
    public static function options(User $user): array
    {
        if ($user->isClient()) {
            return [];
        }

        return array_values(self::query()->orderBy('name')->get()->map(static fn (self $label): array => $label->summary())->all());
    }
}
