<?php

declare(strict_types=1);

namespace App\Modules\Retainers\Models;

use App\Modules\Projects\Models\Project;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Havi karbantartasi keret. A fel nem hasznalt ido nem viheto at a kovetkezo honapra.
 *
 * @property int $id
 * @property string $name
 * @property int $monthly_minutes
 * @property int $warning_percent
 * @property bool $is_active
 * @property string|null $note
 */
#[Fillable(['name', 'monthly_minutes', 'warning_percent', 'is_active', 'note'])]
final class Retainer extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'monthly_minutes' => 'integer',
            'warning_percent' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function percentOf(int $usedSeconds): int
    {
        return (int) floor($usedSeconds / ($this->monthly_minutes * 60) * 100);
    }
}
