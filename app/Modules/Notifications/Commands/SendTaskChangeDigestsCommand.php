<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Commands;

use App\Modules\Notifications\Services\TaskChangeDigestSender;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Tartalék út: ha a szerveren működik a cron, percenként kiküldi az esedékes
 * összefoglalókat akkor is, ha épp senki nem használja a rendszert.
 */
#[Signature('notifications:send-task-changes')]
#[Description('Az esedékes feladatváltozás-értesítők kiküldése.')]
final class SendTaskChangeDigestsCommand extends Command
{
    public function handle(TaskChangeDigestSender $sender): int
    {
        $sent = $sender->flushDue(200);
        $this->info('Elküldött értesítők: '.$sent);

        return self::SUCCESS;
    }
}
