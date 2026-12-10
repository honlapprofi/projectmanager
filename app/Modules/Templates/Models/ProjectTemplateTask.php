<?php

declare(strict_types=1);

namespace App\Modules\Templates\Models;

use App\Modules\Tasks\Enums\TaskPriority;
use App\Modules\Tasks\Enums\TaskRecurrence;
use App\Modules\Tasks\Models\TaskStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A projekt sablon egy feladata. A dátumok relatívak: nap a projekt
 * kezdőnapjától (ennek hiányában a létrehozás napjától).
 *
 * @property int $id
 * @property int $project_template_id
 * @property int|null $status_id
 * @property string $title
 * @property string|null $description
 * @property TaskPriority $priority
 * @property TaskRecurrence|null $recurrence
 * @property int|null $start_offset_days
 * @property int|null $due_offset_days
 * @property list<string>|null $subtasks
 * @property int $position
 * @property-read TaskStatus|null $status
 */
#[Fillable(['status_id', 'title', 'description', 'priority', 'recurrence', 'start_offset_days', 'due_offset_days', 'subtasks', 'position'])]
final class ProjectTemplateTask extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => TaskPriority::class,
            'recurrence' => TaskRecurrence::class,
            'start_offset_days' => 'integer',
            'due_offset_days' => 'integer',
            'subtasks' => 'array',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ProjectTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(ProjectTemplate::class, 'project_template_id');
    }

    /**
     * @return BelongsTo<TaskStatus, $this>
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(TaskStatus::class);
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
}
