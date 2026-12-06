<?php

declare(strict_types=1);

namespace App\Modules\Attachments\Actions;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Attachments\Models\TaskAttachment;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Feltöltött fájlok mentése a privát tárhelyre véletlen (UUID) néven.
 * Az eredeti fájlnév csak az adatbázisban él, a lemezen soha nem használjuk.
 */
final readonly class StoreAttachments
{
    public function __construct(private ActivityLogger $logger) {}

    /**
     * @param  list<UploadedFile>  $files
     * @return list<TaskAttachment>
     */
    public function handle(User $uploader, Task $task, array $files, bool $isInternal): array
    {
        $diskName = config()->string('projectmanager.attachments.disk');
        $disk = Storage::disk($diskName);
        $directory = config()->string('projectmanager.attachments.directory').'/'.$task->project_id.'/'.$task->id;
        $isInternal = $isInternal && ! $uploader->isClient();
        $stored = [];

        foreach ($files as $file) {
            $extension = Str::lower($file->getClientOriginalExtension());
            $name = Str::uuid()->toString().($extension !== '' ? '.'.$extension : '');
            $path = $disk->putFileAs($directory, $file, $name);

            if ($path === false) {
                throw new RuntimeException('A fájl mentése nem sikerült.');
            }

            $checksum = hash_file('sha256', $file->getRealPath());

            $stored[] = TaskAttachment::query()->create([
                'task_id' => $task->id,
                'user_id' => $uploader->id,
                'disk' => $diskName,
                'path' => $path,
                'original_name' => self::cleanName($file->getClientOriginalName()),
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'size' => $file->getSize() ?: 0,
                'checksum' => $checksum !== false ? $checksum : str_repeat('0', 64),
                'is_internal' => $isInternal,
            ]);
        }

        $this->logger->log('task.attachment_added', $task, [
            'files' => array_map(static fn (TaskAttachment $a): string => $a->original_name, $stored),
            'internal' => $isInternal,
        ], $uploader);

        return $stored;
    }

    /**
     * Megjelenítési név: vezérlőkarakterek és útvonalrészek nélkül.
     */
    public static function cleanName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = (string) preg_replace('/[\x00-\x1F\x7F]/u', '', $name);
        $name = trim($name);

        return $name !== '' ? mb_substr($name, -200) : 'fajl';
    }
}
