<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Services;

use App\Modules\Tasks\Models\TaskStatus;

/**
 * Projektenkénti (és projekt sablonbeli) egyedi oszlopnevek tisztítása.
 */
final class StatusNames
{
    /**
     * Csak létező státuszok, levágott szóközökkel; az üres név kimarad,
     * vagyis az a státusz a globális nevét mutatja.
     *
     * @return array<int, mixed>
     */
    public static function normalize(mixed $input): array
    {
        if (! is_array($input)) {
            return [];
        }

        $known = TaskStatus::query()->pluck('id')->all();
        $names = [];

        foreach ($input as $id => $name) {
            if (! is_numeric($id) || ! in_array((int) $id, $known, true)) {
                continue;
            }

            $name = is_string($name) ? trim($name) : $name;

            if ($name === '' || $name === null) {
                continue;
            }

            $names[(int) $id] = $name;
        }

        return $names;
    }

    /**
     * Elrejtett oszlopok listája: csak létező státuszok, ismétlés nélkül,
     * a státuszok sorrendjében.
     *
     * @return list<int>
     */
    public static function hiddenIds(mixed $input): array
    {
        if (! is_array($input)) {
            return [];
        }

        $wanted = [];

        foreach ($input as $id) {
            if (is_numeric($id)) {
                $wanted[] = (int) $id;
            }
        }

        return array_values(array_map(
            static fn (mixed $id): int => (int) (is_numeric($id) ? $id : 0),
            TaskStatus::query()->ordered()->whereIn('id', $wanted)->pluck('id')->all(),
        ));
    }
}
