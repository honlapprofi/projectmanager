<?php

declare(strict_types=1);

namespace App\Modules\Account\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Account\Requests\ProfileUpdateRequest;
use App\Modules\Users\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class ProfileController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('settings/Profile');
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->update(['name' => $request->string('name')->trim()->toString()]);

        $this->toast(__('account.profile_updated'));

        return to_route('profile.edit');
    }
}
