<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Services;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use App\Support\Cast;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * "Mi mire var" kapcsolatok egy projekt fofeladatai kozott. Csak jelzes:
 * a varakozo feladat allapotat a rendszer nem zarolja.
 */
final readonly class TaskDependencies
{
    private const int MAX_CANDIDATES = 500;

    public function __construct(private ActivityLogger $activity) {}

    public function add(Task $task, int $predecessorId, User $actor): void
    {
        DB::transaction(function () use ($task, $predecessorId, $actor): void {
            // Zarolas: ket parhuzamos keres se hozhasson letre kort.
            Project::query()->whereKey($task->project_id)->lockForUpdate()->first();

            $predecessor = Task::query()
                ->where('project_id', $task->project_id)
                ->whereNull('parent_id')
                ->find($predecessorId);

            if ($task->parent_id !== null || $predecessor === null || $predecessor->id === $task->id) {
                $this->fail('invalid');
            }

            if ($this->dependsOn($predecessor->id, $task->id)) {
                $this->fail('cycle');
            }

            $added = DB::table('task_dependencies')->insertOrIgnore([
                'task_id' => $task->id,
                'depends_on_id' => $predecessor->id,
                'created_by' => $actor->id,
                'created_at' => now(),
            ]);

            if ($added === 1) {
                $this->activity->log('task.dependency_added', $task, ['depends_on' => $predecessor->title], $actor);
            }
        });
    }

    public function remove(Task $task, int $predecessorId): void
    {
        if ($task->predecessors()->detach($predecessorId) > 0) {
            $this->activity->log('task.dependency_removed', $task, ['depends_on_id' => $predecessorId]);
        }
    }

    /**
     * A feladat oldalan lathato adatok; alfeladatnal nincs.
     *
     * @return array{predecessors: list<array{id: int, title: string, is_completed: bool, due_date: string|null}>, successors: list<array{id: int, title: string, is_completed: bool, due_date: string|null}>, candidates: list<array{id: int, title: string}>, can_manage: bool}|null
     */
    public function forTask(Task $task, bool $canManage): ?array
    {
        if ($task->parent_id !== null) {
            return null;
        }

        $row = static fn (Task $t): array => [
            'id' => $t->id,
            'title' => $t->title,
            'is_completed' => $t->isCompleted(),
            'due_date' => $t->due_date?->toDateString(),
        ];
        $predecessors = $task->predecessors()->orderBy('title')->get();
        $successors = $task->successors()->orderBy('title')->get();

        $candidates = $canManage
            ? Task::query()
                ->where('project_id', $task->project_id)
                ->whereNull('parent_id')
                ->whereNull('completed_at')
                ->whereKeyNot($task->id)
                ->whereNotIn('id', [...$predecessors->modelKeys(), ...$successors->modelKeys()])
                ->orderBy('title')
                ->limit(self::MAX_CANDIDATES)
                ->get(['id', 'title'])
                ->map(static fn (Task $t): array => ['id' => $t->id, 'title' => $t->title])
                ->all()
            : [];

        return [
            'predecessors' => array_values($predecessors->map($row)->all()),
            'successors' => array_values($successors->map($row)->all()),
            'candidates' => array_values($candidates),
            'can_manage' => $canManage,
        ];
    }

    /**
     * Var-e a feladat (kozvetve is) a masikra. A lomtarban levo feladatokon at
     * is keres, kulonben egy visszaallitas utan kor keletkezhetne.
     */
    private function dependsOn(int $taskId, int $targetId): bool
    {
        $seen = [];
        $level = [$taskId];

        while ($level !== []) {
            if (in_array($targetId, $level, true)) {
                return true;
            }

            $seen = [...$seen, ...$level];
            $level = Cast::idList(DB::table('task_dependencies')
                ->whereIn('task_id', $level)
                ->whereNotIn('depends_on_id', $seen)
                ->pluck('depends_on_id')
                ->all());
        }

        return false;
    }

    private function fail(string $reason): never
    {
        throw ValidationException::withMessages(['depends_on_id' => __('tasks.dependencies.'.$reason)]);
    }
}
