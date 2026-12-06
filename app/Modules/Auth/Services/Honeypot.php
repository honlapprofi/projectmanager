<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Http\Request;

/**
 * Rejtett mező + szerver által aláírt időbélyeg a robotok kiszűrésére.
 * Az időbélyeget titkosítva adjuk ki, így a kliens nem tudja hamisítani.
 */
final readonly class Honeypot
{
    public function __construct(private Encrypter $encrypter) {}

    public function enabled(): bool
    {
        return config()->boolean('projectmanager.honeypot.enabled');
    }

    /**
     * Az űrlapba ágyazandó adatok.
     *
     * @return array{enabled: bool, field: string, timeField: string, token: string}
     */
    public function formData(): array
    {
        return [
            'enabled' => $this->enabled(),
            'field' => $this->field(),
            'timeField' => $this->timeField(),
            'token' => $this->encrypter->encryptString((string) microtime(true)),
        ];
    }

    /**
     * @return 'field'|'timing'|null A hiba oka, vagy null, ha a kérés rendben van.
     */
    public function violation(Request $request): ?string
    {
        if (filled($request->input($this->field()))) {
            return 'field';
        }

        $token = $request->input($this->timeField());

        if (! is_string($token) || $token === '') {
            return 'timing';
        }

        try {
            $issuedAt = (float) $this->encrypter->decryptString($token);
        } catch (DecryptException) {
            return 'timing';
        }

        $minSeconds = config()->integer('projectmanager.honeypot.min_seconds');

        return (microtime(true) - $issuedAt) < $minSeconds ? 'timing' : null;
    }

    private function field(): string
    {
        return config()->string('projectmanager.honeypot.field');
    }

    private function timeField(): string
    {
        return config()->string('projectmanager.honeypot.time_field');
    }
}
