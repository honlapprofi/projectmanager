<?php

declare(strict_types=1);

namespace App\Modules\Snippets\Resources;

use App\Modules\Snippets\Models\CodeSnippet;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CodeSnippet
 */
final class CodeSnippetResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'language' => $this->language->value,
            'language_label' => $this->language->label(),
            'folder' => $this->folder,
            'description' => $this->description,
            'code' => $this->code,
            'is_pinned' => $this->is_pinned,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
