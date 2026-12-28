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

#[Signature('backup:restore-attachments')]
#[Description('A hiányzó csatolmányok visszatöltése a Google Drive-ról (meglévő fájlt nem ír felül).')]
final class RestoreAttachmentsCommand extends Command
{
    public function handle(DriveBackupService $drive, DriveSettings $settings, ActivityLogger $activity): int
    {
        if (! $settings->isConnected()) {
            $this->error('A Google Drive nincs csatlakoztatva.');

            return self::FAILURE;
        }

        try {
            $result = $drive->restoreAttachments();
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $activity->log('backup.attachments_restored', properties: $result);
        $this->info(sprintf('Visszatöltve: %d, már megvolt: %d', $result['restored'], $result['present']));

        return self::SUCCESS;
    }
}
