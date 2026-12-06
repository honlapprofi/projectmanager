<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Modules\Users\Models\User;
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
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
