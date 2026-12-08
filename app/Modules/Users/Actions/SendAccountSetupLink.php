<?php

declare(strict_types=1);

namespace App\Modules\Users\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Users\Exceptions\InvitationDeliveryFailed;
use App\Modules\Users\Models\User;
use App\Modules\Users\Notifications\AccountSetupNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Throwable;

/**
 * Meghívó e-mail jelszóbeállító linkkel (hosszabb érvényességű token).
 *
 * A levél azonnal megy ki (nem a sorból), mint a próbalevél: így nem függ
 * a cron által indított sorfeldolgozótól, és a hiba rögtön látszik.
 */
final readonly class SendAccountSetupLink
{
    public const string BROKER = 'invitations';

    public function __construct(private ActivityLogger $activity) {}

    /**
     * @throws InvitationDeliveryFailed
     */
    public function handle(User $user): void
    {
        $token = Password::broker(self::BROKER)->createToken($user);

        try {
            $user->notify(new AccountSetupNotification($token));
        } catch (Throwable $exception) {
            Log::warning('Meghívó levél küldése sikertelen.', [
                'user_id' => $user->id,
                'exception' => $exception->getMessage(),
            ]);
            $this->activity->log('user.invitation_failed', $user);

            throw new InvitationDeliveryFailed($user, $exception);
        }

        $this->activity->log('user.invitation_sent', $user);
    }
}
