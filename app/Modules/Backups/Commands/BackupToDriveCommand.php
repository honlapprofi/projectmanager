<?php

declare(strict_types=1);

namespace App\Modules\Backups\Commands;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Backups\Services\DriveBackupService;
use App\Modules\Backups\Services\DriveSettings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('backup:drive')]
#[Description('Az új mentések és csatolmányok feltöltése a Google Drive-ra.')]
final class BackupToDriveCommand extends Command
{
    public function handle(DriveBackupService $drive, DriveSettings $settings, ActivityLogger $activity): int
    {
        if (! $settings->isConnected()) {
            $this->info('A Google Drive nincs csatlakoztatva, nincs teendő.');

            return self::SUCCESS;
        }

        try {
            $result = $drive->sync(config()->integer('projectmanager.backup.drive.time_budget'));
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());
            report($exception);

            return self::FAILURE;
        }

        if ($result['uploaded'] > 0) {
            $activity->log('backup.drive_synced', properties: $result);
        }

        $this->info(sprintf('Feltöltve: %d, hátra van: %d', $result['uploaded'], $result['remaining']));

        return self::SUCCESS;
    }
}
