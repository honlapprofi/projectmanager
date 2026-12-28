<?php

declare(strict_types=1);

namespace App\Modules\Backups\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Backups\Models\RemoteBackupFile;
use App\Modules\Backups\Requests\DriveCredentialsRequest;
use App\Modules\Backups\Services\DriveBackupService;
use App\Modules\Backups\Services\DriveSettings;
use App\Modules\Backups\Services\GoogleDriveClient;
use App\Support\Cast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

/**
 * A Google Drive kapcsolat beallitasa, bontasa es a kezi feltoltes.
 */
final class DriveBackupController extends Controller
{
    private const string STATE_KEY = 'drive_oauth_state';

    /** A webes keres legfeljebb ennyi ideig tolt fel, a tobbi a cronra marad. */
    private const int WEB_BUDGET_SECONDS = 15;

    public function __construct(
        private readonly DriveSettings $settings,
        private readonly GoogleDriveClient $client,
        private readonly ActivityLogger $activity,
    ) {}

    public function update(DriveCredentialsRequest $request): RedirectResponse
    {
        $this->settings->saveCredentials(
            $request->string('client_id')->toString(),
            $request->string('client_secret')->toString(),
        );

        $this->activity->log('backup.drive_configured');
        $this->toast(__('backups.drive.saved'));

        return back();
    }

    public function connect(Request $request): RedirectResponse
    {
        if (! $this->settings->isConfigured()) {
            return to_route('admin.backups.index');
        }

        $state = Str::random(40);
        $request->session()->put(self::STATE_KEY, $state);

        return redirect()->away($this->client->authorizationUrl(route('admin.backups.drive.callback'), $state));
    }

    public function callback(Request $request): RedirectResponse
    {
        $state = Cast::string($request->session()->pull(self::STATE_KEY));

        abort_unless($state !== '' && hash_equals($state, $request->string('state')->toString()), 403);

        if ($request->string('code')->toString() === '') {
            $this->toast(__('backups.drive.denied'), 'error');

            return to_route('admin.backups.index');
        }

        try {
            $token = $this->client->exchangeCode($request->string('code')->toString(), route('admin.backups.drive.callback'));
            $this->settings->connect($token, '');
            $this->settings->connect($token, $this->client->accountEmail());
            RemoteBackupFile::query()->delete();
        } catch (Throwable $exception) {
            report($exception);
            $this->settings->disconnect();
            $this->toast($exception->getMessage(), 'error');

            return to_route('admin.backups.index');
        }

        $this->activity->log('backup.drive_connected');
        $this->toast(__('backups.drive.connected'));

        return to_route('admin.backups.index');
    }

    public function sync(DriveBackupService $drive): RedirectResponse
    {
        abort_unless($this->settings->isConnected(), 409);

        try {
            $result = $drive->sync(self::WEB_BUDGET_SECONDS);
        } catch (Throwable $exception) {
            report($exception);
            $this->toast(__('backups.drive.failed', ['error' => mb_substr($exception->getMessage(), 0, 300)]), 'error');

            return back();
        }

        $this->activity->log('backup.drive_synced', properties: $result);
        $this->toast(__($result['remaining'] > 0 ? 'backups.drive.partial' : 'backups.drive.synced', $result));

        return back();
    }

    public function destroy(): RedirectResponse
    {
        $token = $this->settings->refreshToken();

        try {
            if ($token !== '') {
                $this->client->revoke($token);
            }
        } catch (Throwable $exception) {
            // A helyi kapcsolatot akkor is bontjuk, ha a Google epp nem elerheto.
            report($exception);
        }

        $this->settings->disconnect();
        $this->activity->log('backup.drive_disconnected');
        $this->toast(__('backups.drive.disconnected'));

        return back();
    }
}
