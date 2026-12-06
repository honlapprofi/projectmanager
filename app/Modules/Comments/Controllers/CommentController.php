<?php

declare(strict_types=1);

namespace App\Modules\Comments\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Comments\Actions\PostComment;
use App\Modules\Comments\Models\TaskComment;
use App\Modules\Comments\Requests\CommentRequest;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use Illuminate\Http\RedirectResponse;

final class CommentController extends Controller
{
    public function store(CommentRequest $request, Task $task, PostComment $post): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{body: string, mention_ids?: list<int>} $data */
        $data = $request->validated();

        $post->handle($user, $task, $data['body'], $request->isInternal(), $data['mention_ids'] ?? []);

        return back();
    }

    public function destroy(TaskComment $comment, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('delete', $comment);

        $comment->delete();
        $logger->log('task.comment_deleted', $comment->task, ['comment_id' => $comment->id]);

        $this->toast(__('comments.deleted'));

        return back();
    }
}
