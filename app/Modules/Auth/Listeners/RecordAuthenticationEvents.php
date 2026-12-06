<?php

declare(strict_types=1);

namespace App\Modules\Auth\Listeners;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Users\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Bejelentkezési események naplózása (sikeres, sikertelen, kitiltás, kilépés).
 */
final readonly class RecordAuthenticationEvents
{
    public function __construct(private ActivityLogger $activity) {}

    /**
     * Az aktuális kérés (a feliratkozó a kérésnél tovább élhet, ezért nem injektáljuk).
     */
    private function request(): Request
    {
        return request();
    }

    public function handleLogin(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $event->user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $this->request()->ip(),
        ])->saveQuietly();

        // Aki most adta meg a jelszavát, annak ne kelljen azonnal újra megerősítenie
        // (pl. az első belépés utáni 2FA-beállításnál). Emlékeztető sütinél nem.
        if (! Auth::viaRemember() && $this->request()->hasSession()) {
            $this->request()->session()->passwordConfirmed();
        }

        $this->activity->log('auth.login', $event->user, actor: $event->user);
    }

    public function handleFailed(Failed $event): void
    {
        $this->activity->log('auth.failed', properties: [
            'email' => mb_substr(is_string($event->credentials['email'] ?? null) ? $event->credentials['email'] : '', 0, 191),
        ]);
    }

    public function handleLockout(Lockout $event): void
    {
        $this->activity->log('auth.lockout', properties: [
            'email' => mb_substr($event->request->string('email')->toString(), 0, 191),
        ]);
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user instanceof User) {
            $this->activity->log('auth.logout', $event->user, actor: $event->user);
        }
    }

    /**
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'handleLogin',
            Failed::class => 'handleFailed',
            Lockout::class => 'handleLockout',
            Logout::class => 'handleLogout',
        ];
    }
}
