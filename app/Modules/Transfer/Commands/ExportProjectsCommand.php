<?php

declare(strict_types=1);

namespace App\Modules\Transfer\Commands;

use App\Modules\Transfer\Services\ProjectExporter;
use App\Support\Cast;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Projektek kimentése zip csomagba, egy másik telepítésbe való átvitelhez.
 */
#[Signature('app:export-projects {path? : A csomag helye (alapból files/exports/projektek-DÁTUM.zip)} {--project=* : Csak ezek a projektek (azonosító), alapból mind}')]
#[Description('Projektek kimentése zip csomagba (átvitelhez egy másik telepítésbe).')]
final class ExportProjectsCommand extends Command
{
    public function handle(ProjectExporter $exporter): int
    {
        $path = Cast::string($this->argument('path'));
        $path = $path !== '' ? $path : base_path('files/exports/projektek-'.now()->format('Y-m-d-His').'.zip');

        $counts = $exporter->export($path, Cast::idList($this->option('project')));

        $this->info('A csomag elkészült: '.$path);
        $this->table(['Mi', 'Darab'], collect(TransferLabels::LABELS)
            ->map(static fn (string $label, string $key): array => [$label, $counts[$key] ?? 0])
            ->values()
            ->all());

        if (($counts['missing_files'] ?? 0) > 0) {
            $this->warn($counts['missing_files'].' csatolmány fájlja hiányzik a lemezről, ezek kimaradtak.');
        }

        return self::SUCCESS;
    }
}
