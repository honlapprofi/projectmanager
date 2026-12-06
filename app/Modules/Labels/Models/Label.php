<?php

declare(strict_types=1);

namespace App\Modules\Labels\Models;

use App\Modules\Tasks\Models\Task;
use App\Modules\Workspaces\Models\Workspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Feladatcímke. (Felület: 3. fázis.)
 *
 * @property int $id
 * @property int|null $workspace_id
 * @property string $name
 * @property string $color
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
}
