<?php

declare(strict_types=1);

namespace App\Modules\Transfer\Commands;

use App\Modules\Transfer\Services\ImportReport;
use App\Modules\Transfer\Services\ProjectImporter;
use App\Support\Cast;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Az app:export-projects csomagjának betöltése. Csak új adatot hoz létre.
 */
#[Signature('app:import-projects
    {path : Az export csomag (zip) helye}
    {--dry-run : Próbafuttatás: csak kiírja, mi történne, semmit nem ment}
    {--map=* : Felhasználó átirányítása: forras@pelda.hu=cel@pelda.hu}
    {--fallback= : Ehhez a fiókhoz kerül minden, akinek nincs párja (alapból a főadmin)}
    {--create-users : A pár nélküli felhasználók létrehozása (jelszót később állítanak)}
    {--force : Megerősítés kérése nélkül}')]
#[Description('Projektek betöltése export csomagból (meglévő adat nem változik).')]
final class ImportProjectsCommand extends Command
{
    public function handle(ProjectImporter $importer): int
    {
        $map = [];

        foreach ((array) $this->option('map') as $pair) {
            $parts = explode('=', Cast::string($pair), 2);

            if (count($parts) !== 2 || ! str_contains($parts[0], '@') || ! str_contains($parts[1], '@')) {
                $this->error('Hibás --map érték: '.Cast::string($pair).' (helyesen: forras@pelda.hu=cel@pelda.hu)');

                return self::FAILURE;
            }

            $map[$parts[0]] = $parts[1];
        }

        $dryRun = (bool) $this->option('dry-run');
        $fallback = Cast::string($this->option('fallback'));

        if (! $dryRun && ! $this->option('force') && ! $this->confirm('Biztosan betöltöd a csomagot? (Javasolt előbb --dry-run próbafuttatással.)')) {
            $this->line('Megszakítva, semmi nem változott.');

            return self::FAILURE;
        }

        try {
            $report = $importer->import(
                Cast::string($this->argument('path')),
                $dryRun,
                $map,
                $fallback !== '' ? $fallback : null,
                (bool) $this->option('create-users'),
            );
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());
            $this->line('Semmi nem változott.');

            return self::FAILURE;
        }

        $this->summary($report);

        return self::SUCCESS;
    }

    private function summary(ImportReport $report): void
    {
        $this->newLine();
        $this->info($report->dryRun
            ? 'PRÓBAFUTTATÁS: ennyi kerülne be, de semmi nem lett mentve.'
            : 'A betöltés kész.');

        $this->table(['Mi', 'Darab'], collect(TransferLabels::LABELS)
            ->except('users')
            ->map(static fn (string $label, string $key): array => [$label, $report->counts[$key] ?? 0])
            ->values()
            ->all());

        $this->line('Felhasználók párosítása:');

        foreach ($report->users as $from => $to) {
            $this->line('  '.$from.' → '.$to);
        }

        foreach ($report->warnings as $warning) {
            $this->warn('Figyelem: '.$warning);
        }
    }
}
