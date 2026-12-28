<?php

declare(strict_types=1);

use App\Modules\Backups\Models\RemoteBackupFile;
use App\Modules\Backups\Services\DriveBackupService;
use App\Modules\Backups\Services\DriveSettings;
use App\Modules\Settings\Models\Setting;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

const DRIVE_CLIENT_ID = '123-abc.apps.googleusercontent.com';

beforeEach(function (): void {
    Storage::fake('private');
    Http::preventStrayRequests();
});

function connectedDrive(): DriveSettings
{
    $settings = app(DriveSettings::class);
    $settings->saveCredentials(DRIVE_CLIENT_ID, 'titok');
    $settings->connect('refresh', 'laszlo@example.com');

    return $settings;
}

/**
 * Memoriaban futo Drive: mappak, darabolt feltoltes, lista, letoltes, torles.
 */
function fakeDrive(): ArrayObject
{
    $drive = new ArrayObject(['files' => [], 'sessions' => [], 'next' => 1]);

    Http::fake(function (Request $request) use ($drive) {
        $url = $request->url();
        $files = $drive['files'];

        if (str_contains($url, 'oauth2.googleapis.com/token')) {
            return Http::response(['access_token' => 'access', 'expires_in' => 3600]);
        }

        if (str_contains($url, '/upload/drive/v3/files')) {
            $session = 'https://upload.test/'.$drive['next'];
            $drive['sessions'] = $drive['sessions'] + [$session => ['meta' => $request->data(), 'body' => '']];
            $drive['next'] = $drive['next'] + 1;

            return Http::response('', 200, ['Location' => $session]);
        }

        if (str_starts_with($url, 'https://upload.test/')) {
            $sessions = $drive['sessions'];
            $sessions[$url]['body'] .= $request->body();
            $drive['sessions'] = $sessions;
            [, $total] = explode('/', $request->header('Content-Range')[0]);
            $body = $sessions[$url]['body'];

            if (strlen($body) < (int) $total) {
                return Http::response('', 308, ['Range' => 'bytes=0-'.(strlen($body) - 1)]);
            }

            $id = 'file'.(count($files) + 1);
            $drive['files'] = $files + [$id => $sessions[$url]['meta'] + ['body' => $body]];

            return Http::response(['id' => $id, 'md5Checksum' => md5($body)]);
        }

        if ($request->method() === 'POST') {
            $id = 'dir'.(count($files) + 1);
            $drive['files'] = $files + [$id => $request->data() + ['folder' => true]];

            return Http::response(['id' => $id]);
        }

        if ($request->method() === 'DELETE') {
            unset($files[basename($url)]);
            $drive['files'] = $files;

            return Http::response('', 204);
        }

        if (str_contains($url, 'alt=media')) {
            return Http::response($files[basename((string) parse_url($url, PHP_URL_PATH))]['body']);
        }

        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $q = (string) $query['q'];
        $found = [];

        foreach ($files as $id => $file) {
            $role = $file['appProperties']['role'] ?? null;
            $isFolderQuery = str_contains($q, "key='role'");

            if ($isFolderQuery ? $role !== null && str_contains($q, "value='{$role}'") : str_contains($q, "'".($file['parents'][0] ?? '-')."' in parents")) {
                $found[] = [
                    'id' => $id,
                    'appProperties' => $file['appProperties'],
                    'size' => (string) strlen($file['body'] ?? ''),
                    'md5Checksum' => md5($file['body'] ?? ''),
                ];
            }
        }

        return Http::response(['files' => $found]);
    });

    return $drive;
}

function driveFile(ArrayObject $drive, string $path): ?array
{
    return collect($drive['files'])->first(fn (array $file): bool => ($file['appProperties']['path'] ?? null) === $path);
}

it('stores the google credentials encrypted and never sends the secret to the browser', function (): void {
    $this->actingAs(admin())->put(route('admin.backups.drive.update'), [
        'client_id' => DRIVE_CLIENT_ID,
        'client_secret' => 'nagyon-titkos',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $raw = Setting::query()->toBase()->where('key', 'drive.client_secret')->value('value');
    expect($raw)->not->toContain('nagyon-titkos');

    $this->actingAs(admin())->get(route('admin.backups.index'))
        ->assertInertia(fn ($page) => $page
            ->where('drive.configured', true)
            ->where('drive.connected', false)
            ->where('drive.has_secret', true)
            ->missing('drive.client_secret'))
        ->assertDontSee('nagyon-titkos');
});

it('is only available to admins and asks for the password before connecting', function (): void {
    $this->actingAs(staff())->put(route('admin.backups.drive.update'), [])->assertForbidden();
    $this->actingAs(admin())->get(route('admin.backups.drive.connect'))->assertRedirect(route('password.confirm'));
});

it('connects through the google consent page with a one time state', function (): void {
    app(DriveSettings::class)->saveCredentials(DRIVE_CLIENT_ID, 'titok');
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'a', 'expires_in' => 3600, 'refresh_token' => 'r1', 'scope' => 'https://www.googleapis.com/auth/drive.file']),
        'www.googleapis.com/drive/v3/about*' => Http::response(['user' => ['emailAddress' => 'laszlo@example.com']]),
    ]);

    $this->actingAs(admin());
    $location = (string) $this->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('admin.backups.drive.connect'))->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

    expect($location)->toStartWith('https://accounts.google.com/')
        ->and($query['scope'])->toBe('https://www.googleapis.com/auth/drive.file')
        ->and($query['redirect_uri'])->toBe(route('admin.backups.drive.callback'));

    $callback = route('admin.backups.drive.callback', ['code' => 'kod', 'state' => $query['state']]);
    $this->get($callback)->assertRedirect(route('admin.backups.index'));

    $settings = app(DriveSettings::class);
    expect($settings->refreshToken())->toBe('r1')
        ->and($settings->forPage()['account'])->toBe('laszlo@example.com');

    // Ugyanaz a state masodszor mar nem hasznalhato.
    $this->get($callback)->assertForbidden();
});

it('rejects a callback with a wrong state', function (): void {
    $this->actingAs(admin())->withSession(['drive_oauth_state' => 'jo'])
        ->get(route('admin.backups.drive.callback', ['code' => 'kod', 'state' => 'rossz']))->assertForbidden();
});

it('uploads database dumps and attachments once, in chunks', function (): void {
    config(['projectmanager.backup.drive.chunk_bytes' => 262144]);
    connectedDrive();
    $drive = fakeDrive();
    $big = random_bytes(600000);
    Storage::disk('private')->put('backups/backup-2026-12-01_023000.sql.gz', 'dump');
    Storage::disk('private')->put('attachments/1/2/kep.png', $big);

    $service = app(DriveBackupService::class);
    expect($service->sync(60))->toBe(['uploaded' => 2, 'remaining' => 0])
        ->and(driveFile($drive, 'attachments/1/2/kep.png')['body'])->toBe($big)
        ->and(driveFile($drive, 'backup-2026-12-01_023000.sql.gz')['body'])->toBe('dump')
        ->and($service->sync(60))->toBe(['uploaded' => 0, 'remaining' => 0])
        ->and(app(DriveSettings::class)->forPage()['last_success_at'])->not->toBeNull();
});

it('continues in the next run when the time budget is over', function (): void {
    connectedDrive();
    fakeDrive();
    Storage::disk('private')->put('attachments/1/2/a.txt', 'a');

    expect(app(DriveBackupService::class)->sync(0))->toBe(['uploaded' => 0, 'remaining' => 1])
        ->and(app(DriveBackupService::class)->sync(60))->toBe(['uploaded' => 1, 'remaining' => 0]);
});

it('keeps drive copies of attachments that disappear locally and can restore them', function (): void {
    connectedDrive();
    $drive = fakeDrive();
    Storage::disk('private')->put('attachments/1/2/a.txt', 'tartalom');
    app(DriveBackupService::class)->sync(60);

    Storage::disk('private')->delete('attachments/1/2/a.txt');
    $this->travel(2)->days();
    app(DriveBackupService::class)->sync(60);
    expect(driveFile($drive, 'attachments/1/2/a.txt'))->not->toBeNull();

    $this->artisan('backup:restore-attachments')->assertSuccessful();
    expect(Storage::disk('private')->get('attachments/1/2/a.txt'))->toBe('tartalom');
});

it('uploads again what was removed from drive', function (): void {
    connectedDrive();
    $drive = fakeDrive();
    Storage::disk('private')->put('attachments/1/2/a.txt', 'a');
    app(DriveBackupService::class)->sync(60);

    $drive['files'] = array_filter($drive['files'], fn (array $file): bool => isset($file['folder']));
    $this->travel(2)->days();

    expect(app(DriveBackupService::class)->sync(60)['uploaded'])->toBe(1);
});

it('keeps the same days on drive as on the server and never deletes attachments', function (): void {
    config(['projectmanager.backup.keep' => 2]);
    connectedDrive();
    $drive = fakeDrive();
    $disk = Storage::disk('private');
    $disk->put('attachments/1/1/regi.pdf', 'regi');
    foreach (['01', '02', '03'] as $day) {
        $disk->put("backups/backup-2026-12-{$day}_023000.sql.gz", $day);
    }

    // Amig a szerveren megvan, a Drive-on is marad.
    app(DriveBackupService::class)->sync(60);
    expect(driveFile($drive, 'backup-2026-12-01_023000.sql.gz'))->not->toBeNull();

    $disk->delete(['backups/backup-2026-12-01_023000.sql.gz', 'attachments/1/1/regi.pdf']);
    $this->travel(60)->days();
    app(DriveBackupService::class)->sync(60);

    expect(RemoteBackupFile::query()->pluck('path')->sort()->values()->all())
        ->toBe(['attachments/1/1/regi.pdf', 'backup-2026-12-02_023000.sql.gz', 'backup-2026-12-03_023000.sql.gz'])
        ->and(driveFile($drive, 'backup-2026-12-01_023000.sql.gz'))->toBeNull();
});

it('shows an understandable error when the google access expired', function (): void {
    connectedDrive();
    Http::fake(['oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400)]);

    $this->artisan('backup:drive')->assertFailed();
    expect(app(DriveSettings::class)->lastError())->toContain('Csatlakoztasd újra');
});

it('does nothing when drive is not connected', function (): void {
    $this->artisan('backup:drive')->assertSuccessful();
    Http::assertNothingSent();
});
