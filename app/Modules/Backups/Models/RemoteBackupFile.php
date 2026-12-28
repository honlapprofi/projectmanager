<?php

declare(strict_types=1);

namespace App\Modules\Backups\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A kulso tarhelyre mar feltoltott fajl.
 *
 * @property int $id
 * @property string $kind
 * @property string $path
 * @property string $remote_id
 * @property int $size
 */
#[Fillable(['kind', 'path', 'remote_id', 'size'])]
final class RemoteBackupFile extends Model
{
    public const string DATABASE = 'database';

    public const string ATTACHMENT = 'attachment';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['size' => 'integer'];
    }
}
