<?php

declare(strict_types=1);

namespace App\Modules\Users\Commands;

use App\Modules\Users\Actions\CreateUser;
use App\Modules\Users\Enums\RoleSlug;
use App\Modules\Users\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Első (vagy további) adminisztrátor létrehozása parancssorból, mivel
 * nyilvános regisztráció nincs.
 */
#[Signature('app:create-admin {--name=} {--email=}')]
#[Description('Adminisztrátor felhasználó létrehozása.')]
final class CreateAdminCommand extends Command
{
    public function handle(CreateUser $createUser): int
    {
        $this->callSilently('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);

        $name = (string) ($this->option('name') ?: text('Név', required: true));
        $email = Str::lower((string) ($this->option('email') ?: text('E-mail-cím', required: true)));
        $plain = password('Jelszó (min. '.config()->integer('projectmanager.password.min_length').' karakter, kis- és nagybetű, szám, jel)', required: true);

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $plain],
            [
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email:rfc', 'max:191', Rule::unique('users', 'email')->withoutTrashed()],
                'password' => ['required', Password::min(config()->integer('projectmanager.password.min_length'))->letters()->mixedCase()->numbers()->symbols()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = $createUser->handle([
            'name' => $name,
            'email' => $email,
            'role' => RoleSlug::Admin->value,
            'password' => $plain,
            'send_invitation' => false,
        ]);

        // Az első admin lesz a főadmin (tulajdonos), ha még nincs ilyen.
        if (! User::query()->where('is_owner', true)->exists()) {
            $user->forceFill(['is_owner' => true])->save();
            $this->info('Főadminként (tulajdonosként) jelölve.');
        }

        $this->info('Az adminisztrátor létrejött: '.$email);
        $this->line('Első belépéskor a rendszer kéri a kétlépcsős azonosítás beállítását.');

        return self::SUCCESS;
    }
}
