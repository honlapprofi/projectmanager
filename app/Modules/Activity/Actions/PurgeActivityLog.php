<?php

declare(strict_types=1);

namespace App\Modules\Activity\Actions;

use App\Modules\Activity\Enums\PurgePeriod;
use App\Modules\Activity\Models\ActivityLog;
use App\Modules\Activity\Services\ActivityLogger;
use App\Support\Cast;
use Carbon\CarbonImmutable;

/**
 * Régi eseménynapló-bejegyzések törlése. Maga a törlés is naplózásra kerül,
 * így mindig nyoma marad, ki és mikor ürítette a naplót.
 */
final readonly class PurgeActivityLog
{
    public function __construct(private ActivityLogger $activity) {}

    public function handle(PurgePeriod $period): int
    {
        $cutoff = $period->cutoff(CarbonImmutable::now());

        $query = ActivityLog::query();

        if ($cutoff !== null) {
            $query->where('created_at', '<', $cutoff);
        }

        $deleted = Cast::int($query->delete());

        $this->activity->log('activity.purged', properties: ['period' => $period->value, 'deleted' => $deleted]);

        return $deleted;
    }
}
