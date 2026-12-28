<?php

declare(strict_types=1);

namespace App\Modules\Backups\Services;

use App\Support\Cast;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * A Google Drive API szukseges resze, kulon csomag nelkul. A drive.file
 * jogosultsaggal csak az alkalmazas altal letrehozott fajlokat latja,
 * a Drive tobbi tartalmat nem.
 */
final class GoogleDriveClient
{
    public const string SCOPE = 'https://www.googleapis.com/auth/drive.file';

    private const string FOLDER_TYPE = 'application/vnd.google-apps.folder';

    private const string API = 'https://www.googleapis.com/drive/v3';

    private ?string $accessToken = null;

    private int $expiresAt = 0;

    public function __construct(private readonly DriveSettings $settings) {}

    public function authorizationUrl(string $redirectUri, string $state): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => $this->settings->clientId(),
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => self::SCOPE,
            'access_type' => 'offline',
            // Ujracsatlakozasnal is adjon hosszu eletu tokent.
            'prompt' => 'consent',
            'state' => $state,
        ]);
    }

    /**
     * Az engedelyezes utan kapott kod bevaltasa; a hosszu eletu tokent adja vissza.
     */
    public function exchangeCode(string $code, string $redirectUri): string
    {
        $response = $this->tokenRequest([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
        ]);

        if (! str_contains(Cast::string($response->json('scope')), self::SCOPE)) {
            throw new RuntimeException(__('backups.drive.scope_missing'));
        }

        $refreshToken = Cast::string($response->json('refresh_token'));

        if ($refreshToken === '') {
            throw new RuntimeException(__('backups.drive.token_missing'));
        }

        return $refreshToken;
    }

    public function accountEmail(): string
    {
        $response = $this->check($this->request()->get(self::API.'/about', ['fields' => 'user(emailAddress)']));

        return Cast::string($response->json('user.emailAddress'));
    }

    public function revoke(string $token): void
    {
        $this->accessToken = null;
        Http::timeout(15)->asForm()->post('https://oauth2.googleapis.com/revoke', ['token' => $token]);
    }

    /**
     * Mappa keresese a sajat jeloles alapjan, vagy letrehozasa.
     */
    public function ensureFolder(string $role, string $name, ?string $parentId = null): string
    {
        $query = "mimeType = '".self::FOLDER_TYPE."' and trashed = false and appProperties has { key='role' and value='".$role."' }";

        if ($parentId !== null) {
            $query .= " and '".$parentId."' in parents";
        }

        $found = $this->check($this->request()->get(self::API.'/files', [
            'q' => $query,
            'fields' => 'files(id)',
            'orderBy' => 'createdTime',
            'pageSize' => 1,
        ]));
        $id = Cast::string($found->json('files.0.id'));

        if ($id !== '') {
            return $id;
        }

        $created = $this->check($this->request()->post(self::API.'/files?fields=id', [
            'name' => $name,
            'mimeType' => self::FOLDER_TYPE,
            'appProperties' => ['role' => $role],
            ...($parentId !== null ? ['parents' => [$parentId]] : []),
        ]));

        return $this->requireId($created);
    }

    /**
     * A mappaban levo, altalunk feltoltott fajlok.
     *
     * @return iterable<array{id: string, path: string, size: int, md5: string}>
     */
    public function files(string $folderId): iterable
    {
        $pageToken = '';

        do {
            $response = $this->check($this->request()->get(self::API.'/files', [
                'q' => "'".$folderId."' in parents and trashed = false",
                'fields' => 'nextPageToken,files(id,size,md5Checksum,appProperties)',
                'pageSize' => 1000,
                ...($pageToken !== '' ? ['pageToken' => $pageToken] : []),
            ]));

            foreach ((array) $response->json('files') as $file) {
                $path = Cast::string(data_get($file, 'appProperties.path'));
                $id = Cast::string(data_get($file, 'id'));

                if ($path !== '' && $id !== '') {
                    yield [
                        'id' => $id,
                        'path' => $path,
                        'size' => Cast::int(data_get($file, 'size')),
                        'md5' => Cast::string(data_get($file, 'md5Checksum')),
                    ];
                }
            }

            $pageToken = Cast::string($response->json('nextPageToken'));
        } while ($pageToken !== '');
    }

    /**
     * Megszakithato (resumable) feltoltes darabokban, igy nagy fajl sem foglal
     * sok memoriat. A visszaadott azonosito mar ellenorzott (MD5) feltoltes.
     */
    public function upload(string $localFile, string $name, string $folderId, string $path): string
    {
        $size = filesize($localFile);
        $md5 = md5_file($localFile);

        if ($size === false || $md5 === false) {
            throw new RuntimeException('A fajl nem olvashato: '.$path);
        }

        $start = $this->check($this->request()
            ->withHeaders(['X-Upload-Content-Length' => (string) $size, 'X-Upload-Content-Type' => 'application/octet-stream'])
            ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable&fields=id,md5Checksum', [
                'name' => $name,
                'parents' => [$folderId],
                'appProperties' => ['path' => $path],
            ]));
        $session = $start->header('Location');

        if ($session === '') {
            throw new RuntimeException('A Google Drive nem adott feltoltesi cimet.');
        }

        $done = $this->sendChunks($localFile, $size, $session);
        $id = $this->requireId($done);

        if (Cast::string($done->json('md5Checksum')) !== $md5) {
            $this->delete($id);

            throw new RuntimeException('A feltoltott fajl serult: '.$path);
        }

        return $id;
    }

    public function download(string $id, string $target): void
    {
        $this->check($this->request()->sink($target)->get(self::API.'/files/'.rawurlencode($id), ['alt' => 'media']));
    }

    public function delete(string $id): void
    {
        $response = $this->request()->delete(self::API.'/files/'.rawurlencode($id));

        // A mar kezzel torolt fajl nem hiba.
        if ($response->status() !== 404) {
            $this->check($response);
        }
    }

    private function sendChunks(string $localFile, int $size, string $session): Response
    {
        $handle = fopen($localFile, 'rb');

        if ($handle === false) {
            throw new RuntimeException('A fajl nem nyithato meg.');
        }

        try {
            $offset = 0;
            $chunkBytes = max(262144, config()->integer('projectmanager.backup.drive.chunk_bytes'));

            while (true) {
                fseek($handle, $offset);
                $chunk = $size > 0 ? (string) fread($handle, $chunkBytes) : '';
                $length = strlen($chunk);

                if ($size > 0 && $length === 0) {
                    throw new RuntimeException('A fajl feltoltes kozben megvaltozott.');
                }

                $range = $size > 0 ? 'bytes '.$offset.'-'.($offset + $length - 1).'/'.$size : 'bytes */0';
                $response = $this->request()
                    ->withOptions(['allow_redirects' => false])
                    ->withHeaders(['Content-Range' => $range])
                    ->withBody($chunk, 'application/octet-stream')
                    ->put($session);

                if ($response->status() !== 308) {
                    return $this->check($response);
                }

                // A szerver megmondja, meddig kapta meg az adatot.
                $next = preg_match('/bytes=0-(\d+)/', $response->header('Range'), $match) === 1 ? (int) $match[1] + 1 : 0;

                if ($next <= $offset) {
                    throw new RuntimeException('A Google Drive nem fogadta a feltoltott adatot.');
                }

                $offset = $next;
            }
        } finally {
            fclose($handle);
        }
    }

    private function request(): PendingRequest
    {
        return Http::withToken($this->accessToken())->timeout(120)->connectTimeout(15);
    }

    private function accessToken(): string
    {
        if ($this->accessToken !== null && $this->expiresAt > time() + 60) {
            return $this->accessToken;
        }

        $response = $this->tokenRequest([
            'grant_type' => 'refresh_token',
            'refresh_token' => $this->settings->refreshToken(),
        ]);

        $this->accessToken = Cast::string($response->json('access_token'));
        $this->expiresAt = time() + Cast::int($response->json('expires_in'), 3600);

        return $this->accessToken;
    }

    /**
     * @param  array<string, string>  $data
     */
    private function tokenRequest(array $data): Response
    {
        $response = Http::asForm()->timeout(30)->post('https://oauth2.googleapis.com/token', [
            'client_id' => $this->settings->clientId(),
            'client_secret' => $this->settings->clientSecret(),
            ...$data,
        ]);

        if (Cast::string($response->json('error')) === 'invalid_grant') {
            throw new RuntimeException(__('backups.drive.expired'));
        }

        return $this->check($response);
    }

    private function requireId(Response $response): string
    {
        $id = Cast::string($response->json('id'));

        return $id !== '' ? $id : throw new RuntimeException('Hianyos valasz a Google Drive-tol.');
    }

    private function check(Response $response): Response
    {
        if ($response->successful()) {
            return $response;
        }

        $message = Cast::string($response->json('error.message'))
            ?: Cast::string($response->json('error_description'))
            ?: Cast::string($response->json('error'));

        throw new RuntimeException(__('backups.drive.api_error', ['status' => $response->status(), 'message' => $message]));
    }
}
