<?php

declare(strict_types=1);

namespace App\Modules\Trash\Enums;

use App\Modules\Users\Models\User;

enum TrashType: string
{
    case Tasks = 'tasks';
    case Projects = 'projects';
    case Workspaces = 'workspaces';
    case Users = 'users';

    /**
     * Munkatars csak a feladatokat latja, admin mindent.
     *
     * @return list<self>
     */
    public static function visibleTo(User $user): array
    {
        return $user->isAdmin() ? self::cases() : [self::Tasks];
    }

    /**
     * Felhasznalo nem torolheto veglegesen: a munkaja es a naploi hozza kotodnek.
     */
    public function canBePurged(): bool
    {
        return $this !== self::Users;
    }
}
