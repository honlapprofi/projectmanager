<?php

declare(strict_types=1);

namespace App\Modules\Retainers\Notifications;

use App\Modules\Retainers\Services\RetainerAlerts;
use App\Modules\Users\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Egy karbantartasi keret elerte a figyelmeztetesi szintet, vagy elfogyott.
 */
final class RetainerThresholdReached extends Notification
{
    private string $path = '/';

    public function __construct(
        public readonly string $name,
        public readonly string $level,
        public readonly int $percent,
        public readonly int $usedSeconds,
        public readonly int $monthlyMinutes,
    ) {}

    public function withPath(string $path): self
    {
        $copy = clone $this;
        $copy->path = $path;

        return $copy;
    }

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('retainers.mail.subject_'.$this->level, ['name' => $this->name]))
            ->greeting(__('mail.greeting', ['name' => $notifiable->name]))
            ->line(__('retainers.mail.intro', ['name' => $this->name]))
            ->line($this->summary())
            ->action(__('retainers.mail.action'), url($this->path))
            ->salutation(__('mail.salutation', ['app' => config()->string('app.name')]));
    }

    public function summary(): string
    {
        return __($this->level === RetainerAlerts::EXCEEDED ? 'retainers.exceeded' : 'retainers.warning', [
            'percent' => $this->percent,
            'used' => $this->hours($this->usedSeconds / 60),
            'total' => $this->hours($this->monthlyMinutes),
        ]);
    }

    private function hours(float $minutes): string
    {
        return rtrim(rtrim(number_format($minutes / 60, 1, ',', ' '), '0'), ',');
    }
}
