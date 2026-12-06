<?php

declare(strict_types=1);

namespace App\Modules\Attachments\Resources;

use App\Modules\Attachments\Models\TaskAttachment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TaskAttachment
 */
final class AttachmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size' => $this->size,
            'is_internal' => $this->is_internal,
            'is_image' => str_starts_with($this->mime_type, 'image/') && $this->mime_type !== 'image/svg+xml',
            'uploader' => $this->uploader?->name,
            'created_at' => $this->created_at?->toIso8601String(),
            'can' => [
                'delete' => $request->user()?->can('delete', $this->resource) ?? false,
            ],
        ];
    }
}
