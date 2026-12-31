<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schedule;

/*
| Ütemezett feladatok. cPanel cron (percenként):
|   * * * * * cd /home/FELHASZNALO/projekt && php artisan schedule:run >> /dev/null 2>&1
*/

$timezone = config()->string('projectmanager.display_timezone');

// Várakozó feladatok (pl. e-mailek) feldolgozása: websocket és háttérfolyamat nélkül.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping(5);

// Feladatváltozás-értesítők (tartalék: enélkül is kimennek a webes kérések végén).
Schedule::command('notifications:send-task-changes')
    ->everyMinute()
    ->withoutOverlapping(5);

// Reggeli hatarido-emlekezteto. Naponta egyszer kuld, a tobbi futas csak potlas.
$reminderTime = config()->string('projectmanager.deadline_reminder.time');
Schedule::command('notifications:remind-deadlines')
    ->everyFifteenMinutes()
    ->timezone($timezone)
    ->between($reminderTime, CarbonImmutable::parse($reminderTime)->addHours(3)->format('H:i'))
    ->withoutOverlapping(10);

// Napi adatbázis-mentés.
Schedule::command('backup:database')
    ->dailyAt(config()->string('projectmanager.backup.schedule_time'))
    ->timezone($timezone)
    ->withoutOverlapping(60);

// Az uj mentesek es csatolmanyok masolata a Google Drive-ra (ha csatlakoztatva van).
Schedule::command('backup:drive')
    ->hourlyAt(45)
    ->withoutOverlapping(60);

// Lejárt jelszó-visszaállító tokenek takarítása.
Schedule::command('auth:clear-resets')->daily()->timezone($timezone);
Schedule::command('auth:clear-resets', ['name' => 'invitations'])->daily()->timezone($timezone);

// Régi, lejárt munkamenetek és sikertelen sorfeladatok takarítása.
Schedule::command('queue:prune-failed --hours=720')->daily()->timezone($timezone);

// Karbantartasi keretek figyelese (futo idomeres kozben is).
Schedule::command('retainers:check')->everyFifteenMinutes()->withoutOverlapping(10);

// Regi, mar olvasott ertesitesek takaritasa.
Schedule::command('notifications:prune')->daily()->timezone($timezone);
