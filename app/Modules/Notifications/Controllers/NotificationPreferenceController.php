<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Notifications\Enums\NotificationCategory;
use App\Modules\Users\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mindenki maga allitja be, mirol ker e-mailt.
 */
final class NotificationPreferenceController extends Controller
{
    public function edit(#[CurrentUser] User $user): Response
    {
        return Inertia::render('settings/Notifications', [
            'categories' => array_map(static fn (NotificationCategory $category): array => [
                'value' => $category->value,
                'enabled' => $user->wantsMail($category),
            ], NotificationCategory::availableTo($user)),
        ]);
    }

    public function update(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        $available = array_map(static fn (NotificationCategory $c): string => $c->value, NotificationCategory::availableTo($user));

        $request->validate([
            'enabled' => ['present', 'array'],
            'enabled.*' => ['string', Rule::in($available)],
        ]);

        $enabled = $request->array('enabled');
        $muted = array_values(array_filter($available, static fn (string $value): bool => ! in_array($value, $enabled, true)));
        $user->forceFill(['muted_mails' => $muted])->save();
        $this->toast(__('notifications.preferences_saved'));

        return back();
    }
}
