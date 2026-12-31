<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Notifications\Services\TaskChangeNotifier;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Templates\Models\TaskTemplate;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Feladat létrehozása / módosítása felelősökkel együtt, egy tranzakcióban.
 */
final readonly class SaveTask
{
    public function __construct(
        private ActivityLogger $activity,
        private CreateNextOccurrence $nextOccurrence,
        private TaskChangeNotifier $notifier,
    ) {}

    /**
     * @param  array{title: string, description?: string|null, status_id: int, priority: string, recurrence?: string|null, start_date?: string|null, due_date?: string|null, assignee_ids?: list<int>, label_ids?: list<int>, parent_id?: int|null, template_id?: int|null, owner_id?: int, source?: string}  $data
     */
    public function handle(User $actor, Project $project, array $data, ?Task $task = null): Task
    {
        return DB::transaction(function () use ($actor, $project, $data, $task): Task {
            $isNew = $task === null;
            $task ??= new Task(['project_id' => $project->id, 'owner_id' => $actor->id]);
            $before = $isNew ? null : $this->notifier->snapshot($task);

            $attributes = $data;
            unset($attributes['assignee_ids'], $attributes['label_ids'], $attributes['template_id']);

            // Alfeladat nem ismétlődhet.
            if (($attributes['parent_id'] ?? $task->parent_id) !== null) {
                $attributes['recurrence'] = null;
            }

            $statusChanged = $isNew || $task->status_id !== (int) $data['status_id'];
            $task->fill($attributes);

            if ($statusChanged) {
                $this->applyStatus($task, (int) $data['status_id'], $isNew);
            }

            $changes = array_keys($task->getDirty());
            $task->save();

            // Fuggosege csak fofeladatnak lehet.
            if (! $isNew && $task->parent_id !== null && in_array('parent_id', $changes, true)) {
                $task->predecessors()->detach();
                $task->successors()->detach();
            }

            $task->assignees()->syncWithPivotValues($data['assignee_ids'] ?? [], ['assigned_by' => $actor->id]);

            // Ha a hivo nem kuld cimkeket, a meglevok maradnak.
            if (isset($data['label_ids']) && array_filter($task->labels()->sync($data['label_ids'])) !== []) {
                $changes[] = 'labels';
            }

            if ($isNew && ($data['template_id'] ?? null) !== null) {
                $this->createTemplateSubtasks($task, (int) $data['template_id']);
            }

            if ($statusChanged) {
                $this->nextOccurrence->handle($task);
            }

            $this->activity->log(
                $isNew ? 'task.created' : 'task.updated',
                $task,
                $isNew ? ['title' => $task->title] : ['changes' => $changes],
            );

            if ($before === null) {
                $this->notifier->created($task, $actor);
            } else {
                $this->notifier->updated($task, $before, $actor);
            }

            return $task;
        });
    }

    /**
     * A sablon alfeladatai a feladat alá, alapállapotban.
     */
    private function createTemplateSubtasks(Task $task, int $templateId): void
    {
        $template = TaskTemplate::query()->find($templateId);

        if ($template === null || $task->parent_id !== null) {
            return;
        }

        $status = $task->project->defaultStatus();

        foreach ($template->subtaskTitles() as $position => $title) {
            Task::query()->create([
                'project_id' => $task->project_id,
                'parent_id' => $task->id,
                'status_id' => $status->id,
                'title' => $title,
                'priority' => $task->priority,
                'position' => $position + 1,
                'owner_id' => $task->owner_id,
            ]);
        }
    }

    /**
     * Állapotváltáskor a befejezési időpont és a lista-pozíció is igazodik.
     */
    public function applyStatus(Task $task, int $statusId, bool $isNew = false): void
    {
        $status = TaskStatus::query()->findOrFail($statusId);

        $task->status_id = $status->id;
        $task->completed_at = $status->is_completed ? ($task->completed_at ?? now()) : null;

        $maxPosition = Task::query()
            ->where('project_id', $task->project_id)
            ->where('status_id', $status->id)
            ->when(! $isNew, static fn ($q) => $q->whereKeyNot($task->id))
            ->max('position');

        $task->position = (is_numeric($maxPosition) ? (int) $maxPosition : 0) + 1;
    }
}
