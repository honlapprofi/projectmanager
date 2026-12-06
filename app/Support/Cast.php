<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Típusbiztos átalakítás vegyes (mixed) értékekről, pl. konfigurációból,
 * munkamenetből vagy adatbázis-beállításból olvasott adatokhoz.
 */
final class Cast
{
    public static function string(mixed $value, string $default = ''): string
    {
        return is_scalar($value) ? (string) $value : $default;
    }

    public static function int(mixed $value, int $default = 0): int
    {
        return is_numeric($value) ? (int) $value : $default;
    }

    /**
     * Számszerű azonosítók listája (ismétlődés és nem szám nélkül).
     *
     * @return list<int>
     */
    public static function idList(mixed $value): array
    {
        $ids = array_filter(
            array_map(static fn (mixed $id): int => self::int($id), (array) $value),
            static fn (int $id): bool => $id > 0,
        );

        return array_values(array_unique($ids));
    }
}
