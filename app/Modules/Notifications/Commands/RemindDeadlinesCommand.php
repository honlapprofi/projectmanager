<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Commands;

use App\Modules\Notifications\Services\DeadlineReminders;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('notifications:remind-deadlines')]
#[Description('Reggeli emlékeztető a lejárt, a mai és a holnapi feladatokról.')]
final class RemindDeadlinesCommand extends Command
{
    public function handle(DeadlineReminders $reminders): int
    {
        $this->info('Elküldött emlékeztetők: '.$reminders->send());

        return self::SUCCESS;
    }
}
