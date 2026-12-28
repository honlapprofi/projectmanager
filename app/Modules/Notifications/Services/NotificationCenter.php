<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Notifications\Enums\NotificationCategory;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use App\Support\Cast;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Egy felhasznalo ertesitesei a feluleten: lista, olvasatlanok, megjelenitendo szoveg.
 */
final class NotificationCenter
{
    /**
     * @return Builder<DatabaseNotification>
     */
    public function query(User $user): Builder
    {
        return DatabaseNotification::query()
            ->where('notifiable_type', $user->getMorphClass())
            ->where('notifiable_id', $user->id)
            // Akit kivettek a projektbol, a korabbi ertesiteseibol se olvashassa tovabb a feladatait.
            // Alapbol tilt: ami sem lathato feladathoz, sem sajat projekt keretehez nem kotheto, nem latszik.
            ->when(! $user->isAdmin(), static fn (Builder $q) => $q->where(
                static fn (Builder $allowed) => $allowed
                    ->whereExists(static fn (QueryBuilder $tasks) => $tasks->selectRaw('1')
                        ->from('tasks')
                        ->join('project_user', 'project_user.project_id', '=', 'tasks.project_id')
                        ->where('project_user.user_id', $user->id)
                        ->whereRaw("tasks.id = CAST(JSON_UNQUOTE(JSON_EXTRACT(notifications.data, '$.task_id')) AS UNSIGNED)"))
                    // A keretet csak a projekt mostani felelos munkatarsa lathatja, ugyfel soha.
                    ->when(! $user->isClient(), static fn (Builder $retainers) => $retainers->orWhere(
                        static fn (Builder $own) => $own
                            ->where('data->type', NotificationCategory::Retainer->value)
                            ->whereExists(static fn (QueryBuilder $projects) => $projects->selectRaw('1')
                                ->from('projects')
                                ->where('projects.owner_id', $user->id)
                                ->whereRaw("projects.id = CAST(JSON_UNQUOTE(JSON_EXTRACT(notifications.data, '$.project_id')) AS UNSIGNED)")),
                    )),
            ))
            // Ha valaki kozben ugyfel lett, a korabbi belso hozzaszolasokat mar nem lathatja.
            ->when($user->isClient(), static fn (Builder $q) => $q->where(
                static fn (Builder $visible) => $visible->whereNull('data->internal')->orWhere('data->internal', false),
            ));
    }

    public function unreadCount(User $user): int
    {
        return $this->query($user)->whereNull('read_at')->count();
    }

    public function markAllRead(User $user): void
    {
        $this->query($user)->whereNull('read_at')->update(['read_at' => now()]);
    }

    /**
     * Aki megnyitotta a feladatot, az latta a hozza tartozo ertesiteseket.
     */
    public function markTaskRead(User $user, int $taskId): void
    {
        $this->query($user)->whereNull('read_at')->where('data->task_id', $taskId)->update(['read_at' => now()]);
    }

    /**
     * @param  iterable<DatabaseNotification>  $notifications
     * @return list<array{id: string, category: string, title: string, text: string, context: string|null, url: string|null, is_read: bool, created_at: string|null}>
     */
    public function present(iterable $notifications): array
    {
        $rows = [];

        foreach ($notifications as $notification) {
            $rows[] = [$notification, (array) $notification->data];
        }

        // Torolt feladatra nem mutat link.
        $taskIds = Cast::idList(array_map(static fn (array $row): mixed => $row[1]['task_id'] ?? null, $rows));
        $liveTasks = array_flip(Cast::idList(Task::query()->whereKey($taskIds)->pluck('id')->all()));

        return array_map(fn (array $row): array => $this->row($row[0], $row[1], $liveTasks), $rows);
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @param  array<int, int>  $liveTasks
     * @return array{id: string, category: string, title: string, text: string, context: string|null, url: string|null, is_read: bool, created_at: string|null}
     */
    private function row(DatabaseNotification $notification, array $data, array $liveTasks): array
    {
        $category = NotificationCategory::tryFrom(Cast::string($data['type'] ?? null)) ?? NotificationCategory::Task;
        $taskId = Cast::int($data['task_id'] ?? null);
        $url = isset($liveTasks[$taskId]) ? route('tasks.show', $taskId, false) : null;

        if ($url !== null && $category === NotificationCategory::Mention) {
            $url .= '#comment-'.Cast::int($data['comment_id'] ?? null);
        }

        if ($category === NotificationCategory::Retainer) {
            $url = Cast::string($data['path'] ?? null) ?: null;
        }

        $context = Cast::string($data['project'] ?? null);

        return [
            'id' => Cast::string($notification->getKey()),
            'category' => $category->value,
            'title' => Cast::string($data['task_title'] ?? $data['title'] ?? null),
            'text' => $this->text($category, $data),
            'context' => $context !== '' ? $context : null,
            'url' => $url,
            'is_read' => $notification->read_at !== null,
            'created_at' => $notification->created_at?->toIso8601String(),
        ];
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private function text(NotificationCategory $category, array $data): string
    {
        if ($category === NotificationCategory::Mention) {
            return __('notifications.mention', ['author' => Cast::string($data['author'] ?? null)]);
        }

        if ($category === NotificationCategory::Retainer) {
            return Cast::string($data['text'] ?? null);
        }

        $changes = [];

        foreach ((array) ($data['changes'] ?? []) as $change) {
            if (is_array($change)) {
                $changes[] = ($change['type'] ?? null) === 'approval_requested'
                    ? __('notifications.approval_requested')
                    : TaskChangeText::describe([...$change, 'internal' => $data['internal'] ?? false]);
            }
        }

        return Cast::string($data['actor'] ?? null).': '.implode(', ', $changes);
    }
}
