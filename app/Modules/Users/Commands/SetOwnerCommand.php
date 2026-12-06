<?php

declare(strict_types=1);

namespace App\Modules\Users\Commands;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Users\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A főadmin (tulajdonos) kijelölése vagy átadása. Csak parancssorból, szerverhozzáféréssel
 * végezhető el, a webes felületről nem.
 */
#[Signature('app:set-owner {email : A leendő főadmin e-mail-címe}')]
#[Description('Főadmin (tulajdonos) kijelölése egy meglévő, aktív admin felhasználónak.')]
final class SetOwnerCommand extends Command
{
    public function handle(ActivityLogger $activity): int
    {
        $email = Str::lower((string) $this->argument('email'));
        $user = User::query()->active()->where('email', $email)->first();

        if ($user === null || ! $user->isAdmin()) {
            $this->error('Nincs ilyen aktív admin felhasználó: '.$email);

            return self::FAILURE;
        }

        DB::transaction(static function () use ($user): void {
            User::query()->where('is_owner', true)->whereKeyNot($user->id)->update(['is_owner' => false]);
            $user->forceFill(['is_owner' => true])->save();
        });

        $activity->log('user.owner_set', $user);
        $this->info('Főadmin: '.$user->name.' <'.$user->email.'>');

        return self::SUCCESS;
    }
}
