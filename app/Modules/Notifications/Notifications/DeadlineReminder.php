<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Notifications;

use App\Modules\Users\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Reggeli level a lejart, a mai es a holnapi feladatokrol.
 */
final class DeadlineReminder extends Notification
{
    private const int MAX_PER_GROUP = 20;

    /**
     * @param  array<string, list<array{title: string, project: string, due: string}>>  $groups
     */
    public function __construct(public readonly array $groups) {}

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject(__('mail.deadlines.subject', ['summary' => $this->summary()]))
            ->greeting(__('mail.greeting', ['name' => $notifiable->name]))
            ->line(__('mail.deadlines.intro'));

        foreach ($this->groups as $group => $tasks) {
            $message->line('**'.__('mail.deadlines.groups.'.$group, ['count' => count($tasks)]).'**');

            foreach (array_slice($tasks, 0, self::MAX_PER_GROUP) as $task) {
                $message->line('• '.__('mail.deadlines.'.($group === 'overdue' ? 'line_overdue' : 'line'), $task));
            }

            if (count($tasks) > self::MAX_PER_GROUP) {
                $message->line(__('mail.deadlines.more', ['count' => count($tasks) - self::MAX_PER_GROUP]));
            }
        }

        return $message
            ->action(__('mail.deadlines.action'), route('tasks.mine'))
            ->line(__('mail.deadlines.footer'))
            ->salutation(__('mail.salutation', ['app' => config()->string('app.name')]));
    }

    /**
     * Pl. „2 lejárt, 1 mai”.
     */
    private function summary(): string
    {
        $parts = [];

        foreach ($this->groups as $group => $tasks) {
            $parts[] = __('mail.deadlines.short.'.$group, ['count' => count($tasks)]);
        }

        return implode(', ', $parts);
    }
}
