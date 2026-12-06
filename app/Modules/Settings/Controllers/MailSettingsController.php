<?php

declare(strict_types=1);

namespace App\Modules\Settings\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Settings\Actions\SendTestMail;
use App\Modules\Settings\Requests\MailSettingsRequest;
use App\Modules\Settings\Services\MailSettings;
use App\Modules\Users\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class MailSettingsController extends Controller
{
    public function edit(MailSettings $mailSettings): Response
    {
        return Inertia::render('admin/settings/Mail', [
            'settings' => $mailSettings->forForm(),
        ]);
    }

    public function update(MailSettingsRequest $request, MailSettings $mailSettings, ActivityLogger $activity): RedirectResponse
    {
        /** @var array{host: string, port: int, encryption: string, username?: string|null, password?: string|null, from_address: string, from_name: string} $data */
        $data = $request->validated();
        $mailSettings->save($data);

        $activity->log('settings.mail_updated');
        $this->toast(__('settings.mail.saved'));

        return back();
    }

    public function test(Request $request, MailSettings $mailSettings, SendTestMail $sendTestMail): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $mailSettings->apply();
        $error = $sendTestMail->handle($user);

        if ($error !== null) {
            $this->toast(__('settings.mail.test_failed', ['error' => $error]), 'error');
        } else {
            $this->toast(__('settings.mail.test_sent', ['email' => $user->email]));
        }

        return back();
    }
}
