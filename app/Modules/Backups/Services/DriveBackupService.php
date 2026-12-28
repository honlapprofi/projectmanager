<?php

declare(strict_types=1);

namespace App\Modules\Backups\Services;

use App\Modules\Backups\Models\RemoteBackupFile;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Teljes mentes a Google Drive-ra: az adatbazismentesek es a csatolmanyok.
 * A csatolmanyok soha nem valtoznak (veletlen nev), ezert mindegyik csak
 * egyszer megy fel. A Drive-rol csatolmanyt soha nem torlunk: ha a szerverrol
 * eltunnek a fajlok, a masolat akkor is megmarad.
 */
final readonly class DriveBackupService
{
    public function __construct(
        private GoogleDriveClient $drive,
        private DriveSettings $settings,
        private DatabaseBackupService $databases,
    ) {}

    /**
     * @return array{uploaded: int, remaining: int}
     */
    public function sync(int $budgetSeconds): array
    {
        $lock = Cache::lock('drive-backup', $budgetSeconds + 600);

        if (! $lock->get()) {
            throw new RuntimeException(__('backups.drive.busy'));
        }

        try {
            $result = $this->run(microtime(true) + $budgetSeconds);
            $this->settings->recordSuccess($result['remaining']);

            return $result;
        } catch (Throwable $exception) {
            $this->settings->recordError($exception->getMessage());

            throw $exception;
        } finally {
            $lock->release();
        }
    }

    /**
     * A szerverrol hianyzo csatolmanyok visszatoltese a Drive-rol.
     *
     * @return array{restored: int, present: int}
     */
    public function restoreAttachments(): array
    {
        $disk = $this->attachmentDisk();
        $folders = $this->folders();
        $restored = 0;
        $present = 0;

        foreach ($this->drive->files($folders[RemoteBackupFile::ATTACHMENT]) as $file) {
            if (! $this->isAttachmentPath($file['path'])) {
                continue;
            }

            if ($disk->exists($file['path'])) {
                $present++;

                continue;
            }

            $disk->makeDirectory(dirname($file['path']));
            $target = $disk->path($file['path']);
            $temporary = $target.'.part';

            try {
                $this->drive->download($file['id'], $temporary);

                if (md5_file($temporary) !== $file['md5']) {
                    throw new RuntimeException('A letoltott fajl serult: '.$file['path']);
                }

                rename($temporary, $target);
            } finally {
                if (is_file($temporary)) {
                    unlink($temporary);
                }
            }

            $restored++;
        }

        return ['restored' => $restored, 'present' => $present];
    }

    /**
     * @return array{uploaded: int, remaining: int}
     */
    private function run(float $deadline): array
    {
        $folders = $this->folders();

        // Naponta egyszer a Drive valodi tartalmahoz igazitjuk a nyilvantartast.
        if ($this->settings->reconciledAt() < now()->subDay()->getTimestamp()) {
            $this->reconcile($folders);
        }

        $pending = $this->pending();
        $uploaded = 0;

        foreach ($pending as [$kind, $path, $file]) {
            if (microtime(true) >= $deadline) {
                break;
            }

            // Kozben torolhettek a feluleten.
            if (is_file($file)) {
                $this->store($kind, $path, $file, $folders[$kind]);
            }

            $uploaded++;
        }

        $this->pruneDatabases();

        return ['uploaded' => $uploaded, 'remaining' => count($pending) - $uploaded];
    }

    /**
     * @return array{database: string, attachment: string}
     */
    private function folders(): array
    {
        $root = $this->drive->ensureFolder('root', config()->string('projectmanager.backup.drive.folder'));

        return [
            RemoteBackupFile::DATABASE => $this->drive->ensureFolder('database', 'adatbazis', $root),
            RemoteBackupFile::ATTACHMENT => $this->drive->ensureFolder('attachment', 'csatolmanyok', $root),
        ];
    }

    /**
     * @param  array{database: string, attachment: string}  $folders
     */
    private function reconcile(array $folders): void
    {
        foreach ($folders as $kind => $folderId) {
            $seen = [];

            foreach ($this->drive->files($folderId) as $file) {
                $record = RemoteBackupFile::query()->updateOrCreate(
                    ['kind' => $kind, 'path' => $file['path']],
                    ['remote_id' => $file['id'], 'size' => $file['size']],
                );
                $seen[$record->id] = true;
            }

            // Ami a Drive-on mar nincs meg, ujra felkerul.
            foreach (RemoteBackupFile::query()->where('kind', $kind)->pluck('id') as $id) {
                if (is_int($id) && ! isset($seen[$id])) {
                    RemoteBackupFile::query()->whereKey($id)->delete();
                }
            }
        }

        $this->settings->markReconciled();
    }

    /**
     * Feltoltesre varo fajlok: elobb az adatbazis, utana a csatolmanyok.
     *
     * @return list<array{0: 'database'|'attachment', 1: string, 2: string}>
     */
    private function pending(): array
    {
        $done = RemoteBackupFile::query()->get(['kind', 'path'])
            ->mapWithKeys(static fn (RemoteBackupFile $file): array => [$file->kind.':'.$file->path => true])
            ->all();
        $pending = [];

        foreach ($this->databases->list() as $backup) {
            if (! isset($done['database:'.$backup['name']])) {
                $pending[] = [RemoteBackupFile::DATABASE, $backup['name'], $this->databases->path($backup['name'])];
            }
        }

        $disk = $this->attachmentDisk();

        foreach ($disk->allFiles(config()->string('projectmanager.attachments.directory')) as $path) {
            if (! isset($done['attachment:'.$path]) && $this->isAttachmentPath($path)) {
                $pending[] = [RemoteBackupFile::ATTACHMENT, $path, $disk->path($path)];
            }
        }

        return $pending;
    }

    private function store(string $kind, string $path, string $file, string $folderId): void
    {
        $name = $kind === RemoteBackupFile::DATABASE ? $path : str_replace('/', '_', $path);
        $id = $this->drive->upload($file, $name, $folderId, $path);

        RemoteBackupFile::query()->updateOrCreate(
            ['kind' => $kind, 'path' => $path],
            ['remote_id' => $id, 'size' => (int) filesize($file)],
        );
    }

    /**
     * A Drive-on is a szerver megorzesi szabalya ervenyes, csak az adatbazismentesekre.
     */
    private function pruneDatabases(): void
    {
        $stored = RemoteBackupFile::query()->where('kind', RemoteBackupFile::DATABASE)->get();
        $names = array_values($stored->map(static fn (RemoteBackupFile $file): string => $file->path)->all());

        // A helyben meg meglevo mentest nem toroljuk, kulonben ujra felkerulne.
        $expired = array_diff($this->databases->expired($names), array_column($this->databases->list(), 'name'));

        foreach ($stored->whereIn('path', $expired) as $file) {
            $this->drive->delete($file->remote_id);
            $file->delete();
        }
    }

    private function isAttachmentPath(string $path): bool
    {
        $directory = preg_quote(config()->string('projectmanager.attachments.directory'), '#');

        return preg_match('#^'.$directory.'(/[A-Za-z0-9_-][A-Za-z0-9._-]*)+$#', $path) === 1;
    }

    private function attachmentDisk(): Filesystem
    {
        return Storage::disk(config()->string('projectmanager.attachments.disk'));
    }
}
