<?php

declare(strict_types=1);

use App\Modules\Projects\Models\Project;
use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Felhasználó a megadott szerepkörrel, beállított kétlépcsős azonosítással
 * (a 2FA-kötelezettség így nem irányítja át a kéréseket).
 */
function userWithRole(string $role = 'staff', array $attributes = []): User
{
    return User::factory()->{$role}()->withTwoFactor()->create($attributes);
}

function admin(array $attributes = []): User
{
    return userWithRole('admin', $attributes);
}

function staff(array $attributes = []): User
{
    return userWithRole('staff', $attributes);
}

function client(array $attributes = []): User
{
    return userWithRole('client', $attributes);
}

/**
 * Projekt a megadott tagokkal (az első tag a felelős, ha nincs más megadva).
 *
 * @param  list<User>  $members
 */
function projectWith(array $members, array $attributes = []): Project
{
    $project = Project::factory()->create($attributes + ['owner_id' => $members[0]->id ?? null]);
    $project->members()->sync(collect($members)->pluck('id')->all());

    return $project;
}

/**
 * Érvényes honeypot mezők (üres csapda + régebben kiadott időbélyeg).
 *
 * @return array<string, string>
 */
function honeypot(int $secondsAgo = 10): array
{
    return [
        (string) config('projectmanager.honeypot.field') => '',
        (string) config('projectmanager.honeypot.time_field') => Crypt::encryptString((string) (microtime(true) - $secondsAgo)),
    ];
}
