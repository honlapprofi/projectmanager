<?php

declare(strict_types=1);

namespace App\Modules\Users\Commands;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Users\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;

/**
 * Jelszó beállítása parancssorból, ha valaki nem tud belépni és e-mail
 * (elfelejtett jelszó) még nem érhető el. A jelszót rejtett bevitellel kéri,
 * így nem kerül a parancssori előzményekbe.
 */
#[Signature('app:reset-password {email : A felhasználó e-mail-címe} {--activate : A letiltott fiók újraengedélyezése}')]
#[Description('Felhasználó jelszavának beállítása parancssorból.')]
final class ResetPasswordCommand extends Command
{
    public function handle(ActivityLogger $activity): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->error('Nincs ilyen e-mail-című felhasználó: '.$email);
            $this->line('Meglévő fiókok: '.(User::query()->orderBy('id')->pluck('email')->implode(', ') ?: 'nincs egy sem'));

            return self::FAILURE;
        }

        $min = config()->integer('projectmanager.password.min_length');
        $plain = password('Új jelszó (min. '.$min.' karakter, kis- és nagybetű, szám, jel)', required: true);
        $again = password('Új jelszó még egyszer', required: true);

        if ($plain !== $again) {
            $this->error('A két jelszó nem egyezik, semmi nem változott.');

            return self::FAILURE;
        }

        $validator = Validator::make(
            ['password' => $plain],
            ['password' => ['required', Password::min($min)->letters()->mixedCase()->numbers()->symbols()]],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user->forceFill(['password' => $plain, 'remember_token' => Str::random(60)]);

        if ($this->option('activate')) {
            $user->forceFill(['is_active' => true]);
        }

        $user->save();
        $activity->log('auth.password_reset', $user, ['via' => 'console']);

        $this->info('Az új jelszó beállítva: '.$email);

        if (! $user->is_active) {
            $this->warn('A fiók le van tiltva, így még nem tud belépni. Futtasd újra a --activate kapcsolóval.');
        }

        return self::SUCCESS;
    }
}
