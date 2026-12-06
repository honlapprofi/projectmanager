<?php

declare(strict_types=1);

namespace App\Modules\Attachments\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Attachments\Actions\StoreAttachments;
use App\Modules\Attachments\Models\TaskAttachment;
use App\Modules\Attachments\Requests\AttachmentRequest;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AttachmentController extends Controller
{
    public function store(AttachmentRequest $request, Task $task, StoreAttachments $store): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $files = $store->handle($user, $task, $request->uploadedFiles(), $request->isInternal());

        $this->toast(trans_choice('attachments.uploaded', count($files), ['count' => count($files)]));

        return back();
    }

    /**
     * Letöltés mindig csatolmányként, tartalomtípus-szimatolás és
     * szkriptfuttatás nélkül (így egy feltöltött fájl sem futhat a böngészőben).
     */
    public function download(TaskAttachment $attachment): StreamedResponse
    {
        $this->authorize('view', $attachment);

        $disk = Storage::disk($attachment->disk);

        abort_unless($disk->exists($attachment->path), 404);

        return $disk->download($attachment->path, $attachment->original_name, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroy(TaskAttachment $attachment, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('delete', $attachment);

        Storage::disk($attachment->disk)->delete($attachment->path);
        $attachment->forceDelete();
        $logger->log('task.attachment_deleted', $attachment->task, ['file' => $attachment->original_name]);

        $this->toast(__('attachments.deleted'));

        return back();
    }
}
