<?php

declare(strict_types=1);

use App\Modules\Backups\Services\DatabaseBackupService;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('private');
});

function fakeBackup(string $name = 'backup-2026-12-01_023000.sql.gz'): string
{
    Storage::disk('private')->put('backups/'.$name, gzencode('-- dump'));

    return $name;
}

it('lists backups for admins', function (): void {
    fakeBackup();

    $this->actingAs(admin())->get(route('admin.backups.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/Backups')->has('backups', 1));
});

it('requires password confirmation to download', function (): void {
    $name = fakeBackup();

    $this->actingAs(admin())->get(route('admin.backups.download', $name))->assertRedirect(route('password.confirm'));

    $this->actingAs(admin())
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('admin.backups.download', $name))
        ->assertOk()
        ->assertDownload($name);
});

it('rejects file names outside the backup pattern', function (string $name): void {
    $this->actingAs(admin())
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get('/admin/backups/'.rawurlencode($name).'/download')
        ->assertNotFound();
})->with(['..%2F.env', '.env', 'backup-x.sql.gz', 'laravel.log']);

it('deletes a backup', function (): void {
    $name = fakeBackup();

    $this->actingAs(admin())->delete(route('admin.backups.destroy', $name))->assertRedirect();

    Storage::disk('private')->assertMissing('backups/'.$name);
});

it('prunes old backups beyond the retention limit', function (): void {
    config(['projectmanager.backup.keep' => 2]);
    foreach (['01', '02', '03'] as $day) {
        fakeBackup("backup-2026-12-{$day}_023000.sql.gz");
        touch(Storage::disk('private')->path("backups/backup-2026-12-{$day}_023000.sql.gz"), strtotime("2026-12-{$day}"));
    }

    expect(app(DatabaseBackupService::class)->prune())->toBe(1);
    Storage::disk('private')->assertMissing('backups/backup-2026-12-01_023000.sql.gz');
});

it('keeps every backup of the last days, so manual ones never push out a daily one', function (): void {
    config(['projectmanager.backup.keep' => 2]);
    foreach (['01_013000', '05_013000', '08_013000', '08_100000', '08_110000'] as $moment) {
        fakeBackup("backup-2026-12-{$moment}.sql.gz");
    }

    expect(app(DatabaseBackupService::class)->prune())->toBe(1);
    expect(array_column(app(DatabaseBackupService::class)->list(), 'name'))->toBe([
        'backup-2026-12-08_110000.sql.gz', 'backup-2026-12-08_100000.sql.gz', 'backup-2026-12-08_013000.sql.gz', 'backup-2026-12-05_013000.sql.gz',
    ]);
});

it('is forbidden for non admins', function (): void {
    $this->actingAs(staff())->get(route('admin.backups.index'))->assertForbidden();
});

it('keeps the private files folder outside the web root', function (): void {
    expect(config('filesystems.disks.private.root'))->toBe(base_path('files'))
        ->and(base_path('files'))->not->toStartWith(public_path());
});
