<?php

declare(strict_types=1);

namespace App\Modules\Templates\Models;

use App\Modules\Templates\Policies\ProjectTemplatePolicy;
use App\Modules\Users\Models\User;
use App\Support\Cast;
use App\Support\Concerns\TracksAuthors;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Projekt sablon (pl. „Új WordPress oldal”, „Havi karbantartás”): színnel,
 * leírással, oszlopnevekkel és előre felvett feladatlistával. Új projektnél
 * egy kattintással alkalmazható.
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property string $color
 * @property array<array-key, mixed>|null $status_names
 * @property array<array-key, mixed>|null $hidden_status_ids
 * @property int|null $created_by
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $creator
 * @property-read Collection<int, ProjectTemplateTask> $tasks
 */
#[Fillable(['name', 'description', 'color', 'status_names', 'hidden_status_ids'])]
#[UsePolicy(ProjectTemplatePolicy::class)]
final class ProjectTemplate extends Model
{
    use TracksAuthors;

    public const int MAX_TASKS = 200;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_names' => 'array',
            'hidden_status_ids' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /**
     * @return HasMany<ProjectTemplateTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTemplateTask::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Az oszlopnevek egész kulcsokkal (a JSON szöveges kulcsokat ad vissza).
     *
     * @return array<int, string>
     */
    public function statusNames(): array
    {
        $names = [];

        foreach ($this->status_names ?? [] as $id => $name) {
            if (is_numeric($id) && is_string($name) && trim($name) !== '') {
                $names[(int) $id] = trim($name);
            }
        }

        return $names;
    }

    /**
     * A sablonnal indított projektben elrejtett oszlopok.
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
     * Az új projekt űrlap sablonválasztójához.
     *
     * @return list<array{id: int, name: string, description: string|null, color: string, status_names: array<int, string>, hidden_status_ids: list<int>, tasks_count: int}>
     */
    public static function options(User $user): array
    {
        if (! $user->can('viewAny', self::class)) {
            return [];
        }

        $options = [];

        foreach (self::query()->withCount('tasks')->orderBy('name')->limit(200)->get() as $template) {
            $options[] = [
                'id' => $template->id,
                'name' => $template->name,
                'description' => $template->description,
                'color' => $template->color,
                'status_names' => $template->statusNames(),
                'hidden_status_ids' => $template->hiddenStatusIds(),
                'tasks_count' => Cast::int($template->getAttribute('tasks_count')),
            ];
        }

        return $options;
    }
}
