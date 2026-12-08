<?php

declare(strict_types=1);

namespace App\Modules\Users\Exceptions;

use App\Modules\Users\Models\User;
use RuntimeException;
use Throwable;

/**
 * A meghívó (jelszóbeállító link) levelét a levelezőszerver nem fogadta el.
 */
final class InvitationDeliveryFailed extends RuntimeException
{
    public function __construct(public readonly User $user, Throwable $previous)
    {
        parent::__construct(mb_substr($previous->getMessage(), 0, 300), 0, $previous);
    }
}
