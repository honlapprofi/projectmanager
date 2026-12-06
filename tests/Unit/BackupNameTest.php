<?php

declare(strict_types=1);

use App\Modules\Backups\Services\DatabaseBackupService;

it('accepts only generated backup names', function (string $name, bool $valid): void {
    $service = (new ReflectionClass(DatabaseBackupService::class))->newInstanceWithoutConstructor();

    expect($service->isValidName($name))->toBe($valid);
})->with([
    ['backup-2026-12-06_023000.sql.gz', true],
    ['backup-2026-12-06_023000.sql', false],
    ['../backup-2026-12-06_023000.sql.gz', false],
    ['.env', false],
]);
