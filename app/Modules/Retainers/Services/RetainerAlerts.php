<?php

declare(strict_types=1);

namespace App\Modules\Retainers\Services;

use App\Modules\Notifications\Enums\NotificationCategory;
use App\Modules\Notifications\Services\InAppNotifier;
use App\Modules\Retainers\Models\Retainer;
use App\Modules\Retainers\Notifications\RetainerThresholdReached;
use App\Modules\Users\Enums\RoleSlug;
use App\Modules\Users\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Figyelmeztetes, ha egy keret eleri a beallitott szintet vagy elfogy.
 * Szintenkent havonta egyszer, az adminoknak es az erintett projektek felelos munkatarsainak.
 */
final readonly class RetainerAlerts
{
    public const string WARNING = 'warning';

    public const string EXCEEDED = 'exceeded';

    public function __construct(
        private RetainerUsage $usage,
        private InAppNotifier $inApp,
    ) {}

    /**
     * Idorogzites utan, a valasz elkuldese utan ellenoriz, igy nem lassitja a mentest.
     */
    public function checkAfterResponse(): void
    {
        app()->terminating(function (): void {
            try {
                $this->check();
            } catch (Throwable $exception) {
                Log::warning('A karbantartasi keretek ellenorzese sikertelen.', ['exception' => $exception->getMessage()]);
            }
        });
    }

    /**
     * @return int a kikuldott figyelmeztetesek szama
     */
    public function check(): int
    {
        $retainers = Retainer::query()->where('is_active', true)->get();

        if ($retainers->isEmpty()) {
            return 0;
        }

        $seconds = $this->usage->secondsByRetainer(now());
        $month = now(config()->string('projectmanager.display_timezone'))->format('Y-m');
        $sent = 0;

        foreach ($retainers as $retainer) {
            $percent = $retainer->percentOf($seconds[$retainer->id] ?? 0);

            if ($percent < min(100, $retainer->warning_percent)) {
                continue;
            }

            $level = $percent >= 100 ? self::EXCEEDED : self::WARNING;

            if ($this->claim($retainer->id, $month, $level)) {
                $this->notify($retainer, $level, $percent, $seconds[$retainer->id] ?? 0);
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * Ha valtozik a keret merete, az uj meret szerint ujra szolhatunk.
     */
    public function reset(Retainer $retainer): void
    {
        DB::table('retainer_alerts')->where('retainer_id', $retainer->id)->delete();
    }

    /**
     * Az egyedi index miatt parhuzamos kereseknel is csak egy szol.
     */
    private function claim(int $retainerId, string $month, string $level): bool
    {
        // Ha mar elfogyott, a korabbi szintrol utolag nem szolunk.
        if ($level === self::EXCEEDED) {
            DB::table('retainer_alerts')->insertOrIgnore([
                'retainer_id' => $retainerId, 'month' => $month, 'level' => self::WARNING, 'created_at' => now(),
            ]);
        }

        return DB::table('retainer_alerts')->insertOrIgnore([
            'retainer_id' => $retainerId, 'month' => $month, 'level' => $level, 'created_at' => now(),
        ]) === 1;
    }

    private function notify(Retainer $retainer, string $level, int $percent, int $usedSeconds): void
    {
        $notification = new RetainerThresholdReached($retainer->name, $level, $percent, $usedSeconds, $retainer->monthly_minutes);

        $admins = User::query()->active()
            ->whereHas('role', static fn (Builder $role) => $role->where('slug', RoleSlug::Admin->value))
            ->get();
        $this->deliver($admins, $notification, route('admin.retainers.index', absolute: false));

        // Munkatars a sajat projektjere jut, a keretek oldalat csak admin latja.
        foreach ($retainer->projects()->with('owner')->get() as $project) {
            $owner = $project->owner;

            if ($owner !== null && $owner->is_active && $owner->isStaff() && $admins->doesntContain('id', $owner->id)) {
                $admins->push($owner);
                $this->deliver(new Collection([$owner]), $notification, route('projects.show', $project, false), $project->id);
            }
        }
    }

    /**
     * @param  Collection<int, User>  $users
     */
    private function deliver(Collection $users, RetainerThresholdReached $notification, string $path, ?int $projectId = null): void
    {
        $this->inApp->send($users, NotificationCategory::Retainer, [
            'title' => $notification->name,
            'text' => $notification->summary(),
            'path' => $path,
            // Ez alapjan szurjuk ki, ha a munkatars mar nem felelos a projektert.
            'project_id' => $projectId,
        ]);

        foreach ($users->filter(static fn (User $user): bool => $user->wantsMail(NotificationCategory::Retainer)) as $user) {
            try {
                $user->notifyNow($notification->withPath($path));
            } catch (Throwable $exception) {
                Log::warning('Keret-figyelmezteto level kuldese sikertelen.', [
                    'user_id' => $user->id,
                    'exception' => $exception->getMessage(),
                ]);
            }
        }
    }
}
