<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Enums;

use App\Modules\Users\Models\User;

/**
 * Az ertesitesek fajtai: ezek szerint kapcsolhato ki az e-mail.
 */
enum NotificationCategory: string
{
    case Mention = 'mention';
    case Comment = 'comment';
    case Approval = 'approval';
    case Status = 'status';
    case Task = 'task';
    case Deadline = 'deadline';
    case Retainer = 'retainer';

    /**
     * @return list<self>
     */
    public static function availableTo(User $user): array
    {
        $categories = [self::Mention, self::Comment, self::Approval, self::Status, self::Task];

        return $user->isClient() ? $categories : [...$categories, self::Deadline, self::Retainer];
    }

    /**
     * A feladatvaltozas-bejegyzes tipusabol.
     */
    public static function fromChangeType(string $type): self
    {
        return match ($type) {
            'comment' => self::Comment,
            'status' => self::Status,
            'approval_requested', 'approval_cancelled', 'approved', 'changes_requested' => self::Approval,
            default => self::Task,
        };
    }
}
