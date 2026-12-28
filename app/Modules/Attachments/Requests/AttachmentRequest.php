<?php

declare(strict_types=1);

namespace App\Modules\Attachments\Requests;

use App\Modules\Attachments\Models\TaskAttachment;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rules\File;

final class AttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task instanceof Task
            && ($this->user()?->can('create', [TaskAttachment::class, $task]) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'files' => ['required', 'array', 'min:1', 'max:'.config()->integer('projectmanager.attachments.max_files')],
            'files.*' => self::fileRules(),
            'is_internal' => ['boolean'],
        ];
    }

    /**
     * Egy feltöltött fájl szabályai (a hibabejelentő űrlap is ezt használja).
     *
     * @return list<mixed>
     */
    public static function fileRules(): array
    {
        /** @var list<string> $extensions */
        $extensions = config()->array('projectmanager.attachments.extensions');

        // A kiterjesztés és a tényleges tartalomtípus is a listán kell legyen.
        return [
            'required',
            File::types($extensions)->extensions($extensions)->max(config()->integer('projectmanager.attachments.max_kb')),
        ];
    }

    /**
     * @return array{max_kb: int, max_files: int, extensions: array<array-key, mixed>}
     */
    public static function clientRules(): array
    {
        return [
            'max_kb' => config()->integer('projectmanager.attachments.max_kb'),
            'max_files' => config()->integer('projectmanager.attachments.max_files'),
            'extensions' => config()->array('projectmanager.attachments.extensions'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'files' => __('attachments.attributes.files'),
            'files.*' => __('attachments.attributes.file'),
        ];
    }

    public function isInternal(): bool
    {
        $user = $this->user();

        return $user instanceof User && ! $user->isClient() && $this->boolean('is_internal');
    }

    /**
     * @return list<UploadedFile>
     */
    public function uploadedFiles(): array
    {
        $files = [];

        foreach ((array) $this->file('files', []) as $file) {
            if ($file instanceof UploadedFile) {
                $files[] = $file;
            }
        }

        return $files;
    }
}
