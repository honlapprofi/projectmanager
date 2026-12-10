<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Alapadatok (éles környezetben is futtatható, idempotens).
 * Az első adminisztrátort a `php artisan app:create-admin` parancs hozza létre.
 */
final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            TaskStatusSeeder::class,
            ProjectTemplateSeeder::class,
        ]);
    }
}
