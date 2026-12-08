<?php

declare(strict_types=1);

namespace App\Modules\Users\Notifications;

use App\Modules\Users\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Meghívó jelszóbeállító linkkel. Szándékosan nem sorból küldött (lásd SendAccountSetupLink).
 */
final class AccountSetupNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly string $token) {}

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $url = route('account-setup.show', [
            'token' => $this->token,
            'email' => $notifiable->email,
        ]);

        $hours = (int) round(config()->integer('auth.passwords.invitations.expire') / 60);

        return (new MailMessage)
            ->subject(__('mail.account_setup.subject', ['app' => config()->string('app.name')]))
            ->greeting(__('mail.greeting', ['name' => $notifiable->name]))
            ->line(__('mail.account_setup.intro', ['app' => config()->string('app.name')]))
            ->action(__('mail.account_setup.action'), $url)
            ->line(__('mail.account_setup.expiry', ['hours' => $hours]))
            ->line(__('mail.account_setup.two_factor'))
            ->salutation(__('mail.salutation', ['app' => config()->string('app.name')]));
    }
}
