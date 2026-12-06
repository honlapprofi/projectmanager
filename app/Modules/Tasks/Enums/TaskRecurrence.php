<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Enums;

use Carbon\CarbonImmutable;

enum TaskRecurrence: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return __('tasks.recurrence.'.$this->value);
    }

    /**
     * A következő előfordulás dátuma. Hónap végén nincs átcsúszás
     * (jan. 31. után feb. 28/29. jön, nem márc. 3.).
     */
    public function next(CarbonImmutable $date): CarbonImmutable
    {
        return match ($this) {
            self::Daily => $date->addDay(),
            self::Weekly => $date->addWeek(),
            self::Monthly => $date->addMonthNoOverflow(),
            self::Yearly => $date->addYearNoOverflow(),
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $r): array => ['value' => $r->value, 'label' => $r->label()],
            self::cases(),
        );
    }
}
