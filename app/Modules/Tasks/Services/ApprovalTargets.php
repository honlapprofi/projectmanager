<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Services;

use App\Modules\Settings\Services\SettingsRepository;
use App\Modules\Tasks\Models\TaskStatus;
use App\Support\Cast;
use Illuminate\Database\Eloquent\Collection;

/**
 * Melyik oszlopba kerül a feladat az ügyfél döntése után (minden projektre
 * egyformán, az admin a Feladatstátuszok oldalon állíthatja).
 *
 * Alapértelmezés: elfogadás után az első „kész” státusz, javításkérés után
 * az első olyan, ami se nem alapállapot, se nem kész (pl. Folyamatban).
 */
final readonly class ApprovalTargets
{
    public const string APPROVED_KEY = 'approval.approved_status_id';

    public const string CHANGES_KEY = 'approval.changes_status_id';

    public function __construct(private SettingsRepository $settings) {}

    public function approved(): ?TaskStatus
    {
        $statuses = $this->statuses();

        return $this->configured($statuses, self::APPROVED_KEY)
            ?? $statuses->first(static fn (TaskStatus $s): bool => $s->is_completed);
    }

    public function changes(): ?TaskStatus
    {
        $statuses = $this->statuses();

        return $this->configured($statuses, self::CHANGES_KEY)
            ?? $statuses->first(static fn (TaskStatus $s): bool => ! $s->is_completed && ! $s->is_default)
            ?? $statuses->first(static fn (TaskStatus $s): bool => ! $s->is_completed);
    }

    /**
     * @return array{approved_status_id: int|null, changes_status_id: int|null}
     */
    public function toArray(): array
    {
        return [
            'approved_status_id' => $this->approved()?->id,
            'changes_status_id' => $this->changes()?->id,
        ];
    }

    public function save(int $approvedStatusId, int $changesStatusId): void
    {
        $this->settings->setMany([
            self::APPROVED_KEY => $approvedStatusId,
            self::CHANGES_KEY => $changesStatusId,
        ]);
    }

    /**
     * @return Collection<int, TaskStatus>
     */
    private function statuses(): Collection
    {
        return TaskStatus::query()->ordered()->get();
    }

    /**
     * @param  Collection<int, TaskStatus>  $statuses
     */
    private function configured(Collection $statuses, string $key): ?TaskStatus
    {
        $id = Cast::int($this->settings->get($key));

        return $id > 0 ? $statuses->firstWhere('id', $id) : null;
    }
}
