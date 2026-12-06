<?php

declare(strict_types=1);

namespace App\Modules\Auth\Actions;

use App\Modules\Users\Models\User;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Fortify bejelentkezési ellenőrzés: csak aktív, nem törölt felhasználó
 * léphet be. Nem létező e-mail esetén is lefut egy hash-ellenőrzés, így a
 * válaszidőből nem lehet következtetni a fiók létezésére.
 */
final readonly class AuthenticateUser
{
    /**
     * Egy véletlen szöveg argon2id hash-e, a nem létező fiókok időzítés-kiegyenlítéséhez.
     */
    private const string DUMMY_HASH = '$argon2id$v=19$m=65536,t=4,p=1$uGFqed4ZqiX45qY8QGYypw$hKei0zHrCZ6ezxllEs4vo+crGZTrNzKiWjAv38q/fOM';

    public function __construct(private Hasher $hasher) {}

    public function __invoke(Request $request): ?User
    {
        $email = Str::lower(trim($request->string('email')->toString()));
        $password = $request->string('password')->toString();

        $user = User::query()->active()->where('email', $email)->first();

        if ($user === null) {
            $this->hasher->check($password, self::DUMMY_HASH);

            return null;
        }

        if (! $this->hasher->check($password, $user->getAuthPassword())) {
            return null;
        }

        if ($this->hasher->needsRehash($user->getAuthPassword())) {
            $user->forceFill(['password' => $password])->save();
        }

        return $user;
    }
}
