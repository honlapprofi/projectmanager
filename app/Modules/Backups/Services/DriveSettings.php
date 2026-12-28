<?php

declare(strict_types=1);

namespace App\Modules\Backups\Services;

use App\Modules\Settings\Services\SettingsRepository;
use App\Support\Cast;

/**
 * A Google Drive kapcsolat titkositva tarolt adatai es a legutobbi futas allapota.
 */
final readonly class DriveSettings
{
    public function __construct(private SettingsRepository $settings) {}

    public function clientId(): string
    {
        return Cast::string($this->settings->get('drive.client_id'));
    }

    public function clientSecret(): string
    {
        return Cast::string($this->settings->get('drive.client_secret'));
    }

    public function refreshToken(): string
    {
        return Cast::string($this->settings->get('drive.refresh_token'));
    }

    public function isConfigured(): bool
    {
        return $this->clientId() !== '' && $this->clientSecret() !== '';
    }

    public function isConnected(): bool
    {
        return $this->isConfigured() && $this->refreshToken() !== '';
    }

    public function saveCredentials(string $clientId, ?string $clientSecret): void
    {
        $values = ['drive.client_id' => $clientId];

        // Ures titok = a korabbi megtartasa.
        if ($clientSecret !== null && $clientSecret !== '') {
            $values['drive.client_secret'] = $clientSecret;
        }

        $this->settings->setMany($values);
    }

    public function connect(string $refreshToken, string $account): void
    {
        $this->settings->setMany([
            'drive.refresh_token' => $refreshToken,
            'drive.account' => $account,
            'drive.reconciled_at' => null,
            'drive.last_success_at' => null,
            'drive.last_error' => null,
        ]);
    }

    public function disconnect(): void
    {
        $this->settings->setMany([
            'drive.refresh_token' => null,
            'drive.account' => null,
            'drive.reconciled_at' => null,
            'drive.last_error' => null,
        ]);
    }

    public function reconciledAt(): int
    {
        return Cast::int($this->settings->get('drive.reconciled_at'));
    }

    public function markReconciled(): void
    {
        $this->settings->setMany(['drive.reconciled_at' => now()->getTimestamp()]);
    }

    public function lastError(): ?string
    {
        $error = Cast::string($this->settings->get('drive.last_error'));

        return $error !== '' ? $error : null;
    }

    public function recordSuccess(int $remaining): void
    {
        $this->settings->setMany([
            'drive.last_success_at' => now()->toIso8601String(),
            'drive.last_error' => null,
            'drive.remaining' => $remaining,
        ]);
    }

    public function recordError(string $message): void
    {
        $this->settings->setMany(['drive.last_error' => mb_substr($message, 0, 500)]);
    }

    /**
     * A felulet adatai (titok soha nem kerul a bongeszobe).
     *
     * @return array{client_id: string, has_secret: bool, configured: bool, connected: bool, account: string|null, last_success_at: string|null, last_error: string|null, remaining: int}
     */
    public function forPage(): array
    {
        $account = Cast::string($this->settings->get('drive.account'));
        $success = Cast::string($this->settings->get('drive.last_success_at'));

        return [
            'client_id' => $this->clientId(),
            'has_secret' => $this->clientSecret() !== '',
            'configured' => $this->isConfigured(),
            'connected' => $this->isConnected(),
            'account' => $account !== '' ? $account : null,
            'last_success_at' => $success !== '' ? $success : null,
            'last_error' => $this->lastError(),
            'remaining' => Cast::int($this->settings->get('drive.remaining')),
        ];
    }
}
