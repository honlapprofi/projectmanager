<?php

declare(strict_types=1);

use App\Modules\Account\Controllers\ProfileController;
use App\Modules\Account\Controllers\SecurityController;
use App\Modules\Notifications\Controllers\NotificationPreferenceController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

/*
| Saját fiók beállításai (profil, jelszó, kétlépcsős azonosítás, megjelenés).
*/
Route::middleware(['auth', 'active', 'two-factor.required'])->group(function (): void {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::get('settings/notifications', [NotificationPreferenceController::class, 'edit'])->name('notification-preferences.edit');
    Route::put('settings/notifications', [NotificationPreferenceController::class, 'update'])->name('notification-preferences.update');

    Route::inertia('settings/appearance', 'settings/Appearance')->name('appearance.edit');
});
