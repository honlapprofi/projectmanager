<?php

declare(strict_types=1);

namespace App\Modules\Templates\Models;

use App\Modules\Tasks\Enums\TaskPriority;
use App\Modules\Templates\Policies\TaskTemplatePolicy;
use App\Modules\Users\Models\User;
use App\Support\Concerns\TracksAuthors;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Újrahasználható feladatminta (cím, leírás, prioritás, határidő-eltolás,
 * alfeladatok). Bármely projektben használható.
 *
 * @property int $id
 * @property string $name
 * @property string $title
 * @property string|null $description
 * @property TaskPriority $priority
 * @property int|null $due_in_days
 * @property list<string>|null $subtasks
 * @property int|null $created_by
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $creator
 */
#[Fillable(['name', 'title', 'description', 'priority', 'due_in_days', 'subtasks'])]
#[UsePolicy(TaskTemplatePolicy::class)]
final class TaskTemplate extends Model
{
    use TracksAuthors;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => TaskPriority::class,
            'due_in_days' => 'integer',
            'subtasks' => 'array',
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
     * @return list<string>
     */
    public function subtaskTitles(): array
    {
        $titles = [];

        foreach ($this->subtasks ?? [] as $title) {
            $title = trim($title);

            if ($title !== '') {
                $titles[] = $title;
            }
        }

        return $titles;
    }

    /**
     * @return array{id: int, name: string, title: string, description: string|null, priority: string, due_in_days: int|null, subtasks: list<string>}
     */
    public function toOption(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'title' => $this->title,
            'description' => $this->description,
            'priority' => $this->priority->value,
            'due_in_days' => $this->due_in_days,
            'subtasks' => $this->subtaskTitles(),
        ];
    }

    /**
     * A feladat űrlap sablonválasztójához.
     *
     * @return list<array{id: int, name: string, title: string, description: string|null, priority: string, due_in_days: int|null, subtasks: list<string>}>
     */
    public static function options(User $user): array
    {
        if ($user->isClient()) {
            return [];
        }

        $options = [];

        foreach (self::query()->orderBy('name')->limit(200)->get() as $template) {
            $options[] = $template->toOption();
        }

        return $options;
    }
}
