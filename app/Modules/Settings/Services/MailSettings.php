<?php

declare(strict_types=1);

namespace App\Modules\Settings\Services;

use App\Support\Cast;
use Illuminate\Contracts\Config\Repository as Config;

/**
 * A felületen megadott SMTP-beállítások. Ha nincs megadva, a .env értékei érvényesek.
 */
final readonly class MailSettings
{
    public const array KEYS = ['host', 'port', 'encryption', 'username', 'password', 'from_address', 'from_name'];

    public function __construct(
        private SettingsRepository $settings,
        private Config $config,
    ) {}

    /**
     * A felületen szerkeszthető értékek (a jelszó soha nem kerül vissza a böngészőbe).
     *
     * @return array{host: string, port: int, encryption: string, username: string, from_address: string, from_name: string, has_password: bool, configured: bool}
     */
    public function forForm(): array
    {
        $current = $this->current();

        return [
            'host' => $current['host'],
            'port' => $current['port'],
            'encryption' => $current['encryption'],
            'username' => $current['username'],
            'from_address' => $current['from_address'],
            'from_name' => $current['from_name'],
            'has_password' => $current['password'] !== '',
            'configured' => $this->settings->get('mail.host') !== null,
        ];
    }

    /**
     * @param  array{host: string, port: int, encryption: string, username?: string|null, password?: string|null, from_address: string, from_name: string}  $data
     */
    public function save(array $data): void
    {
        $values = [
            'mail.host' => $data['host'],
            'mail.port' => $data['port'],
            'mail.encryption' => $data['encryption'],
            'mail.username' => $data['username'] ?? '',
            'mail.from_address' => $data['from_address'],
            'mail.from_name' => $data['from_name'],
        ];

        // Üres jelszó = a korábbi jelszó megtartása.
        if (filled($data['password'] ?? null)) {
            $values['mail.password'] = $data['password'];
        }

        $this->settings->setMany($values);
    }

    /**
     * Felülírja a Laravel levelezési konfigurációját az adatbázisban tárolt értékekkel.
     */
    public function apply(): void
    {
        if ($this->settings->get('mail.host') === null) {
            return;
        }

        $current = $this->current();

        $this->config->set('mail.default', 'smtp');
        $this->config->set('mail.mailers.smtp', array_merge((array) $this->config->get('mail.mailers.smtp'), [
            'transport' => 'smtp',
            'scheme' => $current['encryption'] === 'ssl' ? 'smtps' : 'smtp',
            'host' => $current['host'],
            'port' => $current['port'],
            'username' => $current['username'] !== '' ? $current['username'] : null,
            'password' => $current['password'] !== '' ? $current['password'] : null,
            // STARTTLS kényszerítése, ha TLS van kiválasztva.
            'require_tls' => $current['encryption'] === 'tls',
        ]));
        $this->config->set('mail.from', [
            'address' => $current['from_address'],
            'name' => $current['from_name'],
        ]);
    }

    /**
     * @return array{host: string, port: int, encryption: string, username: string, password: string, from_address: string, from_name: string}
     */
    private function current(): array
    {
        $scheme = Cast::string($this->config->get('mail.mailers.smtp.scheme'));
        $port = Cast::int($this->config->get('mail.mailers.smtp.port'), 465);

        return [
            'host' => Cast::string($this->settings->get('mail.host', $this->config->get('mail.mailers.smtp.host'))),
            'port' => Cast::int($this->settings->get('mail.port', $port), $port),
            'encryption' => Cast::string($this->settings->get('mail.encryption', $scheme === 'smtps' || $port === 465 ? 'ssl' : 'tls')),
            'username' => Cast::string($this->settings->get('mail.username', $this->config->get('mail.mailers.smtp.username'))),
            'password' => Cast::string($this->settings->get('mail.password', $this->config->get('mail.mailers.smtp.password'))),
            'from_address' => Cast::string($this->settings->get('mail.from_address', $this->config->get('mail.from.address'))),
            'from_name' => Cast::string($this->settings->get('mail.from_name', $this->config->get('mail.from.name'))),
        ];
    }
}
