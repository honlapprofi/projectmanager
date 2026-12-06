<?php

declare(strict_types=1);

namespace App\Modules\Settings\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Users\Models\User;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Próbalevél küldése azonnal (sor nélkül), hogy a hiba rögtön látszódjon.
 */
final readonly class SendTestMail
{
    public function __construct(private ActivityLogger $activity) {}

    /**
     * @return string|null Hibaüzenet, vagy null siker esetén.
     */
    public function handle(User $recipient): ?string
    {
        try {
            Mail::raw(__('settings.mail.test_body', ['app' => config()->string('app.name')]), static function (Message $message) use ($recipient): void {
                $message->to($recipient->email, $recipient->name)
                    ->subject(__('settings.mail.test_subject', ['app' => config()->string('app.name')]));
            });

            $this->activity->log('settings.mail_test_sent');

            return null;
        } catch (Throwable $exception) {
            Log::warning('Próbalevél küldése sikertelen.', ['exception' => $exception->getMessage()]);

            return mb_substr($exception->getMessage(), 0, 300);
        }
    }
}
