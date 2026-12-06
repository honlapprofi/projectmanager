<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Users\Enums\RoleSlug;
use App\Modules\Users\Models\Role;
use Illuminate\Database\Seeder;

final class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $descriptions = [
            RoleSlug::Admin->value => 'Minden projekt és feladat kezelése, felhasználók és rendszerbeállítások.',
            RoleSlug::Staff->value => 'A számára engedélyezett projektek és feladatok kezelése.',
            RoleSlug::Client->value => 'A számára engedélyezett projektek és feladatok megtekintése.',
        ];

        foreach (RoleSlug::cases() as $role) {
            Role::query()->updateOrCreate(
                ['slug' => $role->value],
                ['name' => $role->label(), 'description' => $descriptions[$role->value]],
            );
        }
    }
}
