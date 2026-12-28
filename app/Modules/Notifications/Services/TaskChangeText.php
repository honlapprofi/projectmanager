<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

/**
 * Egy rogzitett feladatvaltozas magyar szovege (levelben es a feluleten is).
 */
final class TaskChangeText
{
    /**
     * @param  array<array-key, mixed>  $entry
     */
    public static function describe(array $entry): string
    {
        $type = is_string($entry['type'] ?? null) ? $entry['type'] : '';
        $from = self::value($entry['from'] ?? null);
        $to = self::value($entry['to'] ?? null);

        return match ($type) {
            'created', 'reported', 'deleted', 'approval_requested', 'approval_cancelled', 'approved', 'changes_requested' => __('mail.task_changes.'.$type),
            'status', 'assignees', 'due_date', 'priority', 'title' => __('mail.task_changes.'.$type, ['from' => $from, 'to' => $to]),
            'comment' => __(($entry['internal'] ?? false) === true ? 'mail.task_changes.internal_comment' : 'mail.task_changes.comment', ['text' => $to]),
            default => __('mail.task_changes.updated'),
        };
    }

    private static function value(mixed $value): string
    {
        return is_string($value) && $value !== '' ? $value : __('mail.task_changes.none');
    }
}
