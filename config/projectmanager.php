<?php

declare(strict_types=1);

return [

    /*
    | Megjelenítési időzóna. Az adatbázis UTC-ben tárol, a felület és az
    | e-mailek ebben az időzónában mutatják az időpontokat.
    */
    'display_timezone' => env('APP_DISPLAY_TIMEZONE', 'Europe/Budapest'),

    /*
    | Kétlépcsős azonosítás kötelezősége: none | admins | all
    */
    'require_two_factor' => env('AUTH_REQUIRE_2FA', 'all'),

    /*
    | Honeypot (rejtett mező) és időcsapda a nyilvános űrlapokon.
    */
    'honeypot' => [
        'enabled' => (bool) env('HONEYPOT_ENABLED', true),
        'field' => 'website',
        'time_field' => 'form_started_at',
        'min_seconds' => (int) env('HONEYPOT_MIN_SECONDS', 2),
        // A védett (vendég) útvonalak nevei.
        'routes' => ['login.store', 'password.email', 'password.update'],
    ],

    /*
    | Jelszóházirend (éles környezetben szigorú).
    */
    'password' => [
        'min_length' => (int) env('PASSWORD_MIN_LENGTH', 12),
        'check_uncompromised' => (bool) env('PASSWORD_CHECK_UNCOMPROMISED', false),
    ],

    /*
    | Biztonsági fejlécek.
    */
    'security_headers' => [
        'hsts' => (bool) env('SECURITY_HSTS', true),
        'csp' => (bool) env('SECURITY_CSP', true),
    ],

    /*
    | Feladatváltozás-értesítők. Az első változásról azonnal megy levél (a
    | válasz elküldése után, sor és cron nélkül), az ezt követő ennyi percen
    | belüli változások egy összefoglaló levélbe gyűlnek, így egy gyors
    | húzogatás a Táblán nem árasztja el a címzettet.
    */
    'task_change_mail' => [
        'enabled' => (bool) env('TASK_CHANGE_MAIL_ENABLED', true),
        'window_minutes' => (int) env('TASK_CHANGE_MAIL_WINDOW', 5),
        // A módosító admin a saját változásairól is kapjon levelet.
        'notify_admin_actor' => (bool) env('TASK_CHANGE_MAIL_NOTIFY_ADMIN_ACTOR', true),
        'max_entries' => 50,
    ],

    /*
    | Reggeli hatarido-emlekezteto (helyi ido szerint). Ha a cron vagy a
    | levelezes epp nem mukodik, a rendszer 3 oran at negyedorankent ujraprobalja.
    */
    'deadline_reminder' => [
        'enabled' => (bool) env('DEADLINE_REMINDER_ENABLED', true),
        'time' => env('DEADLINE_REMINDER_TIME', '07:00'),
    ],

    /*
    | Feladat-csatolmányok: a webrooton kívüli files/attachments mappában,
    | engedélyezett kiterjesztés-listával (a tartalom típusát is ellenőrizzük).
    */
    'attachments' => [
        'disk' => 'private',
        'directory' => 'attachments',
        'max_kb' => (int) env('ATTACHMENT_MAX_KB', 20480),
        'max_files' => 10,
        'extensions' => [
            'pdf', 'txt', 'csv', 'rtf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp',
            'jpg', 'jpeg', 'png', 'gif', 'webp', 'heic',
            'zip', 'mp3', 'mp4', 'mov',
        ],
    ],

    /*
    | Adatbázis-mentés (mysqldump).
    */
    'backup' => [
        'disk' => 'private',
        'directory' => 'backups',
        'mysqldump_path' => env('BACKUP_MYSQLDUMP_PATH', 'mysqldump'),
        // Ennyi nap mentesei maradnak meg, a szerveren es a Google Drive-on is.
        'keep' => (int) env('BACKUP_KEEP', 14),
        'schedule_time' => env('BACKUP_SCHEDULE_TIME', '02:30'),
        'timeout' => (int) env('BACKUP_TIMEOUT', 600),
        // Kulso masolat a Google Drive-on (a kapcsolatot az admin allitja be a feluleten).
        'drive' => [
            'folder' => env('BACKUP_DRIVE_FOLDER', 'Projektkezelo mentes'),
            // Egy futas ennyi ideig tolt fel, a maradek a kovetkezo futasra marad.
            'time_budget' => (int) env('BACKUP_DRIVE_TIME_BUDGET', 600),
            // 256 KB tobbszorose kell legyen (Google eloiras).
            'chunk_bytes' => 8 * 1024 * 1024,
        ],
    ],

    /*
    | Lapozás alapértékei.
    */
    'pagination' => [
        'per_page' => 25,
    ],

];
