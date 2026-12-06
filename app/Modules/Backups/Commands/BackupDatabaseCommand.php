<?php

declare(strict_types=1);

namespace App\Modules\Backups\Commands;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Backups\Services\DatabaseBackupService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('backup:database')]
#[Description('Adatbázis mentése a files/backups mappába (mysqldump, gzip).')]
final class BackupDatabaseCommand extends Command
{
    public function handle(DatabaseBackupService $backups, ActivityLogger $activity): int
    {
        try {
            $name = $backups->create();
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());
            report($exception);

            return self::FAILURE;
        }

        $activity->log('backup.created', properties: ['name' => $name, 'trigger' => 'schedule']);
        $this->info('Mentés elkészült: '.$name);

        return self::SUCCESS;
    }
}
