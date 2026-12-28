<?php

declare(strict_types=1);

namespace App\Modules\Comments\Notifications;

use App\Modules\Notifications\Enums\NotificationCategory;
use App\Modules\Users\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Értesítés @említésről (rendszeren belül és e-mailben). Nem sorból megy:
 * a hozzászólás mentése után, a válasz elküldésekor küldjük el, mert élesben
 * nincs megbízható sorfeldolgozó.
 */
final class MentionedInComment extends Notification
{
    public function __construct(
        public readonly int $commentId,
        public readonly int $taskId,
        public readonly string $taskTitle,
        public readonly string $authorName,
        public readonly bool $isInternal,
    ) {}

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return $notifiable->wantsMail(NotificationCategory::Mention) ? ['database', 'mail'] : ['database'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.mention.subject', ['task' => $this->taskTitle]))
            ->greeting(__('mail.greeting', ['name' => $notifiable->name]))
            ->line(__('mail.mention.intro', ['author' => $this->authorName, 'task' => $this->taskTitle]))
            ->action(__('mail.mention.action'), $this->url())
            ->salutation(__('mail.salutation', ['app' => config()->string('app.name')]));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(User $notifiable): array
    {
        return [
            'type' => 'mention',
            'comment_id' => $this->commentId,
            'task_id' => $this->taskId,
            'task_title' => $this->taskTitle,
            'author' => $this->authorName,
            'internal' => $this->isInternal,
            'url' => $this->url(),
        ];
    }

    private function url(): string
    {
        return route('tasks.show', $this->taskId).'#comment-'.$this->commentId;
    }
}
