<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Notifications;

use App\Modules\Users\Models\User;
use App\Support\Cast;
use Carbon\CarbonImmutable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Összefoglaló levél egy projekt feladatainak változásairól. Szándékosan nem
 * sorból megy: a küldő a válasz után, ugyanabban a PHP-folyamatban küldi el.
 */
final class TaskChangesDigest extends Notification
{
    private const int MAX_LINES = 50;

    /**
     * @param  list<array<string, mixed>>  $entries
     */
    public function __construct(
        public readonly int $projectId,
        public readonly string $projectName,
        public readonly array $entries,
    ) {}

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $count = count($this->entries);

        $message = (new MailMessage)
            ->subject(__('mail.task_changes.subject', ['project' => $this->projectName]))
            ->greeting(__('mail.greeting', ['name' => $notifiable->name]))
            ->line(trans_choice('mail.task_changes.intro', $count, ['count' => $count, 'project' => $this->projectName]));

        foreach (array_slice($this->entries, 0, self::MAX_LINES) as $entry) {
            $message->line('• '.$this->describe($entry));
        }

        if ($count > self::MAX_LINES) {
            $message->line(__('mail.task_changes.more', ['count' => $count - self::MAX_LINES]));
        }

        return $message
            ->action(...$this->action())
            ->line(__('mail.task_changes.footer'))
            ->salutation(__('mail.salutation', ['app' => config()->string('app.name')]));
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    public function describe(array $entry): string
    {
        $type = is_string($entry['type'] ?? null) ? $entry['type'] : '';
        $from = $this->value($entry['from'] ?? null);
        $to = $this->value($entry['to'] ?? null);

        $change = match ($type) {
            'created' => __('mail.task_changes.created'),
            'deleted' => __('mail.task_changes.deleted'),
            'approval_requested' => __('mail.task_changes.approval_requested'),
            'approval_cancelled' => __('mail.task_changes.approval_cancelled'),
            'approved' => __('mail.task_changes.approved'),
            'changes_requested' => __('mail.task_changes.changes_requested'),
            'status' => __('mail.task_changes.status', ['from' => $from, 'to' => $to]),
            'assignees' => __('mail.task_changes.assignees', ['from' => $from, 'to' => $to]),
            'due_date' => __('mail.task_changes.due_date', ['from' => $from, 'to' => $to]),
            'priority' => __('mail.task_changes.priority', ['from' => $from, 'to' => $to]),
            'title' => __('mail.task_changes.title', ['from' => $from, 'to' => $to]),
            'comment' => __(($entry['internal'] ?? false) === true ? 'mail.task_changes.internal_comment' : 'mail.task_changes.comment', ['text' => $to]),
            default => __('mail.task_changes.updated'),
        };

        return __('mail.task_changes.line', [
            'task' => is_string($entry['task_title'] ?? null) ? $entry['task_title'] : '',
            'change' => $change,
            'actor' => is_string($entry['actor'] ?? null) ? $entry['actor'] : '',
            'time' => $this->time($entry['at'] ?? null),
        ]);
    }

    /**
     * Egyetlen (nem törölt) feladat változásainál a feladatra, egyébként a projektre mutat.
     *
     * @return array{0: string, 1: string}
     */
    private function action(): array
    {
        $taskIds = Cast::idList(array_map(static fn (array $entry): mixed => $entry['task_id'] ?? null, $this->entries));
        $deleted = array_filter($this->entries, static fn (array $entry): bool => ($entry['type'] ?? null) === 'deleted');

        if (count($taskIds) === 1 && $deleted === []) {
            return [__('mail.task_changes.open_task'), route('tasks.show', $taskIds[0])];
        }

        return [__('mail.task_changes.open_project'), route('projects.show', $this->projectId)];
    }

    private function value(mixed $value): string
    {
        return is_string($value) && $value !== '' ? $value : __('mail.task_changes.none');
    }

    private function time(mixed $at): string
    {
        if (! is_string($at)) {
            return '';
        }

        $timezone = config()->string('projectmanager.display_timezone');
        $time = CarbonImmutable::parse($at)->setTimezone($timezone);

        return $time->isSameDay(CarbonImmutable::now($timezone)) ? $time->format('H:i') : $time->format('m. d. H:i');
    }
}
