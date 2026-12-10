<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Enums;

/**
 * Ügyfél jóváhagyás állapota egy feladaton.
 */
enum TaskApprovalState: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case ChangesRequested = 'changes_requested';

    public function label(): string
    {
        return __('tasks.approval.state.'.$this->value);
    }
}
