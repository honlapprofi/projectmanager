<?php

declare(strict_types=1);

namespace App\Modules\Activity\Enums;

use Carbon\CarbonImmutable;

/**
 * Az eseménynapló törlésének időszakai: az ennél régebbi bejegyzések törlődnek.
 */
enum PurgePeriod: string
{
    case Week = 'week';
    case TwoWeeks = 'two_weeks';
    case Month = 'month';
    case All = 'all';

    /**
     * Az időpont, aminél régebbi bejegyzések törlődnek (null = minden).
     */
    public function cutoff(CarbonImmutable $now): ?CarbonImmutable
    {
        return match ($this) {
            self::Week => $now->subWeek(),
            self::TwoWeeks => $now->subWeeks(2),
            self::Month => $now->subMonth(),
            self::All => null,
        };
    }
}
