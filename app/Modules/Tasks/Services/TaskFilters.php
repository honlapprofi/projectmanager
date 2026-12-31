<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Services;

use App\Modules\Tasks\Enums\TaskPriority;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Feladatlisták egységes szűrése és rendezése (projekt- és saját nézetek).
 */
final readonly class TaskFilters
{
    /** @var list<string> */
    public const array SORTS = ['position', 'due_date', 'priority', 'title', 'created_at'];

    /** @var list<string> */
    public const array VIEWS = ['board', 'calendar', 'timeline', 'list'];

    /**
     * @return 'list'|'board'|'calendar'|'timeline'
     */
    public function view(Request $request): string
    {
        return match ($request->string('view')->toString()) {
            'list' => 'list',
            'calendar' => 'calendar',
            'timeline' => 'timeline',
            default => 'board',
        };
    }

    /**
     * A naptár hónapja (ÉÉÉÉ-HH), alapból az aktuális hónap.
     */
    public function month(Request $request): string
    {
        $month = $request->string('month')->toString();

        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $month) === 1) {
            return $month;
        }

        return now(config()->string('projectmanager.display_timezone'))->format('Y-m');
    }

    /**
     * A havi naptárrács első és utolsó napja (hétfőtől vasárnapig).
     *
     * @return array{0: string, 1: string}
     */
    public function calendarRange(string $month): array
    {
        $first = CarbonImmutable::createFromFormat('Y-m-d', $month.'-01') ?: CarbonImmutable::now()->startOfMonth();

        return [
            $first->startOfMonth()->startOfWeek(CarbonInterface::MONDAY)->toDateString(),
            $first->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY)->toDateString(),
        ];
    }

    /**
     * @return array{search: string, status: int|null, priority: string|null, assignee: string|null, due: string|null, label: int|null, sort: string, direction: string, completed: bool}
     */
    public function fromRequest(Request $request): array
    {
        $sort = $request->string('sort')->toString();
        $direction = $request->string('direction')->toString();
        $due = $request->string('due')->toString();
        $assignee = $request->string('assignee')->toString();

        return [
            'search' => mb_substr(trim($request->string('search')->toString()), 0, 100),
            'status' => $request->integer('status') ?: null,
            'priority' => TaskPriority::tryFrom($request->string('priority')->toString())?->value,
            'assignee' => ($assignee === 'me' || ctype_digit($assignee)) ? $assignee : null,
            'due' => in_array($due, ['overdue', 'today', 'week', 'none'], true) ? $due : null,
            // Ugyfel nem lat cimket, ezert szurni sem tud ra.
            'label' => $request->user()?->isClient() ? null : ($request->integer('label') ?: null),
            'sort' => in_array($sort, self::SORTS, true) ? $sort : 'position',
            'direction' => $direction === 'desc' ? 'desc' : 'asc',
            'completed' => $request->boolean('completed', true),
        ];
    }

    /**
     * @param  Builder<Task>  $query
     * @param  array{search: string, status: int|null, priority: string|null, assignee: string|null, due: string|null, label: int|null, sort: string, direction: string, completed: bool}  $filters
     * @return Builder<Task>
     */
    public function apply(Builder $query, array $filters, User $viewer): Builder
    {
        $today = now(config()->string('projectmanager.display_timezone'))->toDateString();

        $query
            ->when($filters['search'] !== '', static fn (Builder $q) => $q->where('tasks.title', 'like', '%'.addcslashes($filters['search'], '%_\\').'%'))
            ->when($filters['status'] !== null, static fn (Builder $q) => $q->where('tasks.status_id', $filters['status']))
            ->when($filters['priority'] !== null, static fn (Builder $q) => $q->where('tasks.priority', $filters['priority']))
            ->when(! $filters['completed'], static fn (Builder $q) => $q->whereNull('tasks.completed_at'))
            ->when($filters['assignee'] !== null, static function (Builder $q) use ($filters, $viewer): void {
                $userId = $filters['assignee'] === 'me' ? $viewer->id : (int) $filters['assignee'];
                $q->whereHas('assignees', static fn (Builder $u) => $u->whereKey($userId));
            })
            ->when($filters['label'] !== null, static fn (Builder $q) => $q->whereHas('labels', static fn (Builder $l) => $l->whereKey($filters['label'])))
            ->when($filters['due'] !== null, static function (Builder $q) use ($filters, $today): void {
                match ($filters['due']) {
                    'overdue' => $q->whereNull('tasks.completed_at')->where('tasks.due_date', '<', $today),
                    'today' => $q->where('tasks.due_date', $today),
                    'week' => $q->whereBetween('tasks.due_date', [$today, now()->addDays(7)->toDateString()]),
                    'none' => $q->whereNull('tasks.due_date'),
                    default => null,
                };
            });

        return $this->sort($query, $filters['sort'], $filters['direction']);
    }

    /**
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    private function sort(Builder $query, string $sort, string $direction): Builder
    {
        $direction = $direction === 'desc' ? 'desc' : 'asc';

        $query = match ($sort) {
            // A határidő nélküli feladatok mindig a lista végére kerülnek.
            'due_date' => $query->orderByRaw('tasks.due_date IS NULL')->orderBy('tasks.due_date', $direction),
            'priority' => $query->orderByRaw(
                "CASE tasks.priority WHEN 'urgent' THEN 4 WHEN 'high' THEN 3 WHEN 'normal' THEN 2 ELSE 1 END ".($direction === 'asc' ? 'DESC' : 'ASC'),
            ),
            'title' => $query->orderBy('tasks.title', $direction),
            'created_at' => $query->orderBy('tasks.created_at', $direction),
            default => $query->orderBy('tasks.position'),
        };

        return $query->orderBy('tasks.id');
    }
}
