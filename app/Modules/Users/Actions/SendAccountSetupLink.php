<?php

declare(strict_types=1);

namespace App\Modules\Users\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Users\Models\User;
use App\Modules\Users\Notifications\AccountSetupNotification;
use Illuminate\Support\Facades\Password;

/**
 * Meghívó e-mail jelszóbeállító linkkel (hosszabb érvényességű token).
 */
final readonly class SendAccountSetupLink
{
    public const string BROKER = 'invitations';

    public function __construct(private ActivityLogger $activity) {}

    public function handle(User $user): void
    {
        $token = Password::broker(self::BROKER)->createToken($user);

        $user->notify(new AccountSetupNotification($token));

        $this->activity->log('user.invitation_sent', $user);
    }
}
