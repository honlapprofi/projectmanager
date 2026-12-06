<?php

declare(strict_types=1);

namespace App\Modules\Comments\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Comments\Models\TaskComment;
use App\Modules\Comments\Notifications\MentionedInComment;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\Notification;

/**
 * Hozzászólás mentése és az @említett felhasználók értesítése.
 * A szerző saját magát nem értesíti.
 */
final readonly class PostComment
{
    public function __construct(private ActivityLogger $logger) {}

    /**
     * @param  list<int>  $mentionIds  már ellenőrzött (projekttag) azonosítók
     */
    public function handle(User $author, Task $task, string $body, bool $isInternal, array $mentionIds): TaskComment
    {
        $mentionIds = array_values(array_unique($mentionIds));

        $comment = TaskComment::query()->create([
            'task_id' => $task->id,
            'user_id' => $author->id,
            'body' => $body,
            'is_internal' => $isInternal && ! $author->isClient(),
            'mentions' => $mentionIds !== [] ? $mentionIds : null,
        ]);

        $this->logger->log('task.comment_added', $task, [
            'comment_id' => $comment->id,
            'internal' => $comment->is_internal,
        ], $author);

        $recipients = User::query()
            ->whereKey($mentionIds)
            ->whereKeyNot($author->id)
            ->where('is_active', true)
            ->get()
            ->filter(static fn (User $user): bool => ! ($comment->is_internal && $user->isClient()));

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new MentionedInComment($comment->id, $task->id, $task->title, $author->name, $comment->is_internal));
        }

        return $comment;
    }
}
