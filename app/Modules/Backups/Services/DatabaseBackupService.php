<?php

declare(strict_types=1);

namespace App\Modules\Backups\Services;

use App\Support\Cast;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * MySQL/MariaDB adatbázis mentése mysqldump-pal, gzip tömörítéssel, a privát
 * files/backups mappába. A jelszó ideiglenes, csak a tulajdonos által
 * olvasható beállításfájlon keresztül jut el a mysqldump-hoz (nem a
 * parancssorban, így a folyamatlistában sem látszik).
 */
final readonly class DatabaseBackupService
{
    private const string NAME_PATTERN = '/^backup-\d{4}-\d{2}-\d{2}_\d{6}\.sql\.gz$/';

    /**
     * Mentés készítése; visszaadja a fájl nevét.
     */
    public function create(): string
    {
        $connection = config()->string('database.default');
        $db = config()->array('database.connections.'.$connection);

        if (! in_array($db['driver'] ?? null, ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('Az adatbázis-mentés csak MySQL/MariaDB esetén támogatott.');
        }

        $disk = $this->disk();
        $directory = $this->directory();
        $disk->makeDirectory($directory);

        $name = 'backup-'.now()->utc()->format('Y-m-d_His').'.sql.gz';
        $target = $disk->path($directory.'/'.$name);
        $credentials = $this->writeCredentialsFile($db);

        $gz = gzopen($target, 'wb6');

        if ($gz === false) {
            unlink($credentials);
            throw new RuntimeException('A mentésfájl nem hozható létre.');
        }

        try {
            $process = new Process([
                config()->string('projectmanager.backup.mysqldump_path'),
                '--defaults-extra-file='.$credentials,
                '--single-transaction',
                '--quick',
                '--skip-lock-tables',
                '--no-tablespaces',
                '--hex-blob',
                '--default-character-set=utf8mb4',
                Cast::string($db['database'] ?? ''),
            ]);
            $process->setTimeout((float) config()->integer('projectmanager.backup.timeout'));

            $errors = '';
            $process->run(static function (string $type, string $buffer) use ($gz, &$errors): void {
                if ($type === Process::OUT) {
                    gzwrite($gz, $buffer);
                } else {
                    $errors .= $buffer;
                }
            });

            if (! $process->isSuccessful()) {
                throw new RuntimeException('A mysqldump hibával állt le: '.mb_substr(trim($errors), 0, 500));
            }
        } catch (\Throwable $exception) {
            gzclose($gz);
            @unlink($target);

            throw $exception instanceof RuntimeException ? $exception : new RuntimeException($exception->getMessage(), 0, $exception);
        } finally {
            @unlink($credentials);
        }

        gzclose($gz);
        @chmod($target, 0600);

        $this->prune();

        return $name;
    }

    /**
     * @return list<array{name: string, size: int, created_at: string}>
     */
    public function list(): array
    {
        $disk = $this->disk();
        $backups = [];

        foreach ($disk->files($this->directory()) as $path) {
            $name = basename($path);

            if (! $this->isValidName($name)) {
                continue;
            }

            $backups[] = [
                'name' => $name,
                'size' => $disk->size($path),
                'created_at' => CarbonImmutable::createFromTimestamp($disk->lastModified($path))->toIso8601String(),
            ];
        }

        usort($backups, static fn (array $a, array $b): int => strcmp($b['name'], $a['name']));

        return $backups;
    }

    /**
     * A fájl teljes útvonala letöltéshez. Szigorú névellenőrzés: nincs
     * könyvtárbejárás (../) és más fájl nem érhető el.
     */
    public function path(string $name): string
    {
        $this->assertExists($name);

        return $this->disk()->path($this->directory().'/'.$name);
    }

    public function delete(string $name): void
    {
        $this->assertExists($name);
        $this->disk()->delete($this->directory().'/'.$name);
    }

    /**
     * Csak a legutóbbi N nap mentései maradnak meg.
     */
    public function prune(): int
    {
        $expired = $this->expired(array_column($this->list(), 'name'));

        foreach ($expired as $name) {
            $this->disk()->delete($this->directory().'/'.$name);
        }

        return count($expired);
    }

    /**
     * A megőrzési időn túli mentések (a szerveren és a Drive-on is ez a szabály).
     * Azokat a napokat számolja, amelyeken készült mentés: így egy kézi mentés
     * nem szorít ki egy napit, és ha a cron leáll, a meglévők nem fogynak el.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    public function expired(array $names): array
    {
        $day = static fn (string $name): string => substr($name, strlen('backup-'), 10);
        $days = array_unique(array_map($day, $names));
        rsort($days);
        $kept = array_slice($days, 0, max(1, config()->integer('projectmanager.backup.keep')));

        return array_values(array_filter($names, static fn (string $name): bool => ! in_array($day($name), $kept, true)));
    }

    public function isValidName(string $name): bool
    {
        return preg_match(self::NAME_PATTERN, $name) === 1;
    }

    private function assertExists(string $name): void
    {
        if (! $this->isValidName($name) || ! $this->disk()->exists($this->directory().'/'.$name)) {
            abort(404);
        }
    }

    /**
     * @param  array<array-key, mixed>  $db
     */
    private function writeCredentialsFile(array $db): string
    {
        $lines = ['[client]'];
        $lines[] = 'user="'.addcslashes(Cast::string($db['username'] ?? ''), '"\\').'"';
        $lines[] = 'password="'.addcslashes(Cast::string($db['password'] ?? ''), '"\\').'"';
        $socket = Cast::string($db['unix_socket'] ?? '');

        if ($socket !== '') {
            $lines[] = 'socket="'.addcslashes($socket, '"\\').'"';
        } else {
            $host = Cast::string($db['host'] ?? '');
            $port = Cast::string($db['port'] ?? '');
            $lines[] = 'host="'.addcslashes($host !== '' ? $host : 'localhost', '"\\').'"';
            $lines[] = 'port='.(ctype_digit($port) ? $port : '3306');
        }

        $file = tempnam(sys_get_temp_dir(), 'pmdump');

        if ($file === false) {
            throw new RuntimeException('Ideiglenes fájl nem hozható létre.');
        }

        chmod($file, 0600);
        file_put_contents($file, implode(PHP_EOL, $lines).PHP_EOL);

        return $file;
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config()->string('projectmanager.backup.disk'));
    }

    private function directory(): string
    {
        return config()->string('projectmanager.backup.directory');
    }
}
