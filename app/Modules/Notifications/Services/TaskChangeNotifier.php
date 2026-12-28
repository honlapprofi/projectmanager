<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Comments\Models\TaskComment;
use App\Modules\Notifications\Enums\NotificationCategory;
use App\Modules\Notifications\Models\TaskChangeDigest;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Users\Enums\RoleSlug;
use App\Modules\Users\Models\User;
use App\Support\Cast;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Feladatváltozások értesítője: a felületen (harang) és e-mailben.
 * E-mailt csak az kap, aki az adott fajtát nem kapcsolta ki magának.
 *
 * Kit értesítünk (a módosító adminisztrátor a saját változásairól is kap
 * levelet (kikapcsolható), más módosító nem; felfüggesztett felhasználó
 * pedig semmilyet):
 *  - a feladat felelőseit, létrehozóját és a projekt felelősét,
 *  - ha munkatárs vagy admin módosít: a projekt ügyfél-tagjait (a másik fél),
 *  - ha ügyfél ír: a főadmint is.
 * Belső hozzászólásról ügyfél nem kap értesítést.
 *
 * Terhelés és spam ellen: címzettenként és projektenként az első változásról
 * azonnal megy levél (a válasz elküldése után, sor és cron nélkül), az ezt
 * követő néhány percben érkező változások összegyűlnek, és egy összefoglaló
 * levélben mennek ki. A gyűjtőt minden kérés végén (és cronból is) ürítjük.
 */
#[Scoped]
final class TaskChangeNotifier
{
    private const int MAX_STORED_ENTRIES = 200;

    private bool $flushScheduled = false;

    public function __construct(
        private readonly AuthFactory $auth,
        private readonly Application $app,
        private readonly TaskChangeDigestSender $sender,
        private readonly InAppNotifier $inApp,
    ) {}

    public function created(Task $task, ?User $actor = null): void
    {
        $this->record($task, [['type' => $task->isClientReport() ? 'reported' : 'created']], $actor);
    }

    public function deleted(Task $task, ?User $actor = null): void
    {
        $this->record($task, [['type' => 'deleted']], $actor);
    }

    public function statusChanged(Task $task, int $fromStatusId, int $toStatusId, ?User $actor = null): void
    {
        if ($fromStatusId === $toStatusId) {
            return;
        }

        $this->record($task, [[
            'type' => 'status',
            'from' => $this->statusName($task->project, $fromStatusId),
            'to' => $this->statusName($task->project, $toStatusId),
        ]], $actor);
    }

    /**
     * Ügyfél jóváhagyás: kérés, visszavonás, elfogadás vagy javításkérés.
     *
     * @param  'approval_requested'|'approval_cancelled'|'approved'|'changes_requested'  $type
     */
    public function approval(Task $task, string $type, ?User $actor = null): void
    {
        $this->record($task, [['type' => $type]], $actor);
    }

    /**
     * @param  list<int>  $skipUserIds  akik erről már külön levelet kaptak (pl. @említés)
     */
    public function commented(Task $task, TaskComment $comment, User $actor, array $skipUserIds = []): void
    {
        $this->record($task, [[
            'type' => 'comment',
            'to' => Str::limit(trim((string) preg_replace('/\s+/u', ' ', strip_tags($comment->body))), 160),
        ]], $actor, $comment->is_internal, $skipUserIds);
    }

    /**
     * Mentés előtti és utáni állapot összevetése (feladat szerkesztése).
     *
     * @param  array{title: string, priority: string, due_date: string|null, status_id: int, assignees: list<string>, assignee_ids: list<int>}  $before
     */
    public function updated(Task $task, array $before, ?User $actor = null): void
    {
        $after = $this->snapshot($task);
        $changes = [];

        if ($before['status_id'] !== $after['status_id']) {
            $changes[] = [
                'type' => 'status',
                'from' => $this->statusName($task->project, $before['status_id']),
                'to' => $this->statusName($task->project, $after['status_id']),
            ];
        }

        if ($before['assignees'] !== $after['assignees']) {
            $changes[] = ['type' => 'assignees', 'from' => implode(', ', $before['assignees']), 'to' => implode(', ', $after['assignees'])];
        }

        if ($before['due_date'] !== $after['due_date']) {
            $changes[] = ['type' => 'due_date', 'from' => $before['due_date'], 'to' => $after['due_date']];
        }

        if ($before['priority'] !== $after['priority']) {
            $changes[] = ['type' => 'priority', 'from' => __('tasks.priority.'.$before['priority']), 'to' => __('tasks.priority.'.$after['priority'])];
        }

        if ($before['title'] !== $after['title']) {
            $changes[] = ['type' => 'title', 'from' => $before['title'], 'to' => $after['title']];
        }

        // A levett felelős is megtudja, hogy már nem az övé a feladat.
        $removed = array_values(array_diff($before['assignee_ids'], $after['assignee_ids']));

        $this->record($task, $changes, $actor, extraRecipientIds: $removed);
    }

    /**
     * A feladat értesítés szempontjából figyelt mezői (a szerkesztés előtt hívandó).
     *
     * @return array{title: string, priority: string, due_date: string|null, status_id: int, assignees: list<string>, assignee_ids: list<int>}
     */
    public function snapshot(Task $task): array
    {
        $users = $task->exists ? $task->assignees()->orderBy('name')->get() : new Collection;

        return [
            'title' => $task->title,
            'priority' => $task->priority->value,
            'due_date' => $this->formatDate($task->due_date),
            'status_id' => $task->status_id,
            'assignees' => array_values($users->map(static fn (User $user): string => $user->name)->all()),
            'assignee_ids' => array_values($users->map(static fn (User $user): int => $user->id)->all()),
        ];
    }

    /**
     * @param  list<array{type: string, from?: string|null, to?: string|null}>  $changes
     * @param  list<int>  $skipUserIds
     * @param  list<int>  $extraRecipientIds
     */
    private function record(Task $task, array $changes, ?User $actor, bool $internal = false, array $skipUserIds = [], array $extraRecipientIds = []): void
    {
        if ($changes === []) {
            return;
        }

        $actor ??= $this->currentUser();

        if ($actor === null) {
            return;
        }

        // Az értesítés hibája soha nem törheti el a feladat mentését.
        try {
            $project = $task->project;
            $now = CarbonImmutable::now();

            $entries = array_map(static fn (array $change): array => [
                'task_id' => $task->id,
                'task_title' => $task->title,
                'type' => $change['type'],
                'from' => $change['from'] ?? null,
                'to' => $change['to'] ?? null,
                'actor' => $actor->name,
                'internal' => $internal,
                'at' => $now->toIso8601String(),
            ], $changes);

            $recipients = $this->recipients($task, $project, $actor, $internal, $skipUserIds, $extraRecipientIds);

            // A feluleten a sajat modositasarol senki nem kap ertesitest.
            $this->inApp->send(
                $recipients->reject(static fn (User $user): bool => $user->id === $actor->id),
                NotificationCategory::fromChangeType($changes[0]['type']),
                [
                    'task_id' => $task->id,
                    'task_title' => $task->title,
                    'project' => $project->name,
                    'actor' => $actor->name,
                    'internal' => $internal,
                    'changes' => $changes,
                ],
            );

            if (! config()->boolean('projectmanager.task_change_mail.enabled')) {
                return;
            }

            foreach ($recipients as $recipient) {
                $wanted = array_values(array_filter(
                    $entries,
                    static fn (array $entry): bool => $recipient->wantsMail(NotificationCategory::fromChangeType($entry['type'])),
                ));

                if ($wanted !== []) {
                    $this->append($recipient, $project, $wanted, $now);
                }
            }

            $this->scheduleFlush();
        } catch (Throwable $exception) {
            Log::warning('Feladatváltozás-értesítő rögzítése sikertelen.', [
                'task_id' => $task->id,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param  list<int>  $skipUserIds
     * @param  list<int>  $extraRecipientIds
     * @return Collection<int, User>
     */
    private function recipients(Task $task, Project $project, User $actor, bool $internal, array $skipUserIds, array $extraRecipientIds): Collection
    {
        $ids = collect([$task->owner_id, $task->created_by, $project->owner_id, ...$extraRecipientIds])
            ->merge($task->assignees()->pluck('users.id'));

        if ($actor->isClient()) {
            $ids = $ids->merge(User::query()->where('is_owner', true)->pluck('id'));
        } else {
            $ids = $ids->merge(
                $project->members()
                    ->whereHas('role', static fn (Builder $role) => $role->where('slug', RoleSlug::Client->value))
                    ->pluck('users.id'),
            );
        }

        // Az admin a saját módosításairól is kap levelet (kikapcsolható), más módosító nem.
        if ($actor->isAdmin() && config()->boolean('projectmanager.task_change_mail.notify_admin_actor')) {
            $ids = $ids->push($actor->id);
            $excluded = $skipUserIds;
        } else {
            $excluded = [$actor->id, ...$skipUserIds];
        }

        $ids = array_values(array_diff(Cast::idList($ids->all()), $excluded));

        if ($ids === []) {
            return new Collection;
        }

        return User::query()
            ->active()
            ->whereKey($ids)
            ->get()
            ->filter(static fn (User $user): bool => ($user->isAdmin() || $project->hasMember($user))
                && ! ($internal && $user->isClient()))
            ->values();
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     */
    private function append(User $recipient, Project $project, array $entries, CarbonImmutable $now): void
    {
        $digest = TaskChangeDigest::query()->firstOrCreate(['user_id' => $recipient->id, 'project_id' => $project->id]);
        $digest = TaskChangeDigest::query()->whereKey($digest->id)->lockForUpdate()->firstOrFail();

        $digest->entries = array_slice([...($digest->entries ?? []), ...$entries], -self::MAX_STORED_ENTRIES);

        if ($digest->send_after === null) {
            $window = config()->integer('projectmanager.task_change_mail.window_minutes');
            $quietSince = $now->subMinutes($window);

            // Ha mostanában nem ment levél, azonnal megy; különben a várakozási idő végén, összefoglalva.
            $digest->send_after = $digest->last_sent_at === null || $digest->last_sent_at->lessThanOrEqualTo($quietSince)
                ? $now
                : $digest->last_sent_at->addMinutes($window);
        }

        $digest->save();
    }

    /**
     * A kérés végén (a válasz elküldése után) kimennek az esedékes levelek.
     */
    private function scheduleFlush(): void
    {
        if ($this->flushScheduled) {
            return;
        }

        $this->flushScheduled = true;
        $this->app->terminating(function (): void {
            $this->flushScheduled = false;
            $this->sender->flushDue();
        });
    }

    private function statusName(Project $project, int $statusId): string
    {
        $status = TaskStatus::query()->find($statusId);

        return $status === null ? '' : $project->statusName($status);
    }

    private function formatDate(?DateTimeInterface $date): ?string
    {
        return $date?->format('Y. m. d.');
    }

    private function currentUser(): ?User
    {
        $user = $this->auth->guard()->user();

        return $user instanceof User ? $user : null;
    }
}
