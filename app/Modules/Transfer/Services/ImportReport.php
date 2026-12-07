<?php

declare(strict_types=1);

namespace App\Modules\Transfer\Services;

/**
 * Az import eredménye: táblánkénti darabszám, figyelmeztetések és a
 * felhasználók párosítása.
 */
final class ImportReport
{
    /** @var array<string, int> */
    public array $counts = [];

    /** @var list<string> */
    public array $warnings = [];

    /** @var array<string, string> */
    public array $users = [];

    public function __construct(public readonly bool $dryRun) {}

    public function count(string $table): void
    {
        $this->counts[$table] = ($this->counts[$table] ?? 0) + 1;
    }

    public function warn(string $message): void
    {
        $this->warnings[] = $message;
    }

    public function user(string $from, string $to): void
    {
        $this->users[$from] = $to;
    }
}
