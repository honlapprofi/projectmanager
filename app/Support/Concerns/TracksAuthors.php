<?php

declare(strict_types=1);

namespace App\Support\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Automatikusan kitölti a created_by / updated_by mezőket a bejelentkezett
 * felhasználó azonosítójával. Egy helyen, minden érintett modellre.
 *
 * @mixin Model
 */
trait TracksAuthors
{
    public static function bootTracksAuthors(): void
    {
        static::creating(static function (Model $model): void {
            $userId = Auth::id();

            if ($userId === null) {
                return;
            }

            $model->setAttribute('created_by', $model->getAttribute('created_by') ?? $userId);
            $model->setAttribute('updated_by', $model->getAttribute('updated_by') ?? $userId);
        });

        static::updating(static function (Model $model): void {
            $userId = Auth::id();

            if ($userId !== null) {
                $model->setAttribute('updated_by', $userId);
            }
        });
    }
}
