<?php

declare(strict_types=1);

namespace App\Modules\Retainers\Commands;

use App\Modules\Retainers\Services\RetainerAlerts;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * A futo idomeresek miatt kell idozitve is: a keret meres kozben is elfogyhat.
 */
#[Signature('retainers:check')]
#[Description('Figyelmeztetés a betelő karbantartási keretekről.')]
final class CheckRetainersCommand extends Command
{
    public function handle(RetainerAlerts $alerts): int
    {
        $this->info('Kiküldött figyelmeztetések: '.$alerts->check());

        return self::SUCCESS;
    }
}
