<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Modules\Notifications\Services\NotificationCenter;
use App\Modules\TimeTracking\Services\TimeTracker;
use App\Modules\Users\Models\User;
use App\Modules\Users\Services\ViewAs;
use Illuminate\Http\Request;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    /**
     * @var string
     */
    protected $rootView = 'app';

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $viewAs = ViewAs::target($request);

        return [
            ...parent::share($request),
            'name' => config()->string('app.name'),
            'locale' => app()->getLocale(),
            'timezone' => config('projectmanager.display_timezone'),
            'auth' => [
                'user' => $user instanceof User ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'initials' => $user->initials(),
                    'role' => $user->roleSlug()->value,
                    'role_label' => $user->roleSlug()->label(),
                    'two_factor_enabled' => $user->hasTwoFactorEnabled(),
                ] : null,
                'can' => $user instanceof User ? [
                    'admin' => $user->isAdmin(),
                    'create_project' => $user->isAdmin() || $user->isStaff(),
                ] : [],
            ],
            // Kinek a nezeteben van a foadmin (null: a sajatjaban).
            'viewAs' => $viewAs === null ? null : ['name' => $viewAs->name, 'role_label' => $viewAs->roleSlug()->label()],
            // A futó időmérés a fejlécben látszik (ügyfélnél nincs).
            'timer' => fn (): ?array => $this->runningTimer($user),
            'unreadNotifications' => static fn (): int => $user instanceof User ? app(NotificationCenter::class)->unreadCount($user) : 0,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * @return array{id: int, task_id: int, task_title: string, started_at: string}|null
     */
    private function runningTimer(mixed $user): ?array
    {
        if (! $user instanceof User || $user->isClient()) {
            return null;
        }

        $entry = app(TimeTracker::class)->running($user);

        return $entry === null ? null : [
            'id' => $entry->id,
            'task_id' => $entry->task_id,
            'task_title' => $entry->task->title,
            'started_at' => $entry->started_at->toIso8601String(),
        ];
    }
}
