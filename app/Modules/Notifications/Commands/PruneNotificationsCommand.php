<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('notifications:prune {--days=90 : Ennyi napnál régebbi olvasott értesítések törlődnek}')]
#[Description('A régi, már olvasott értesítések törlése.')]
final class PruneNotificationsCommand extends Command
{
    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $deleted = DB::table('notifications')->whereNotNull('read_at')->where('created_at', '<', now()->subDays($days))->delete();
        $this->info('Törölt értesítések: '.$deleted);

        return self::SUCCESS;
    }
}
