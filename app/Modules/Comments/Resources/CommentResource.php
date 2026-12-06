<?php

declare(strict_types=1);

namespace App\Modules\Comments\Resources;

use App\Modules\Comments\Models\TaskComment;
use App\Modules\Users\Resources\UserSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TaskComment
 */
final class CommentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'is_internal' => $this->is_internal,
            'mentions' => $this->mentions ?? [],
            'author' => $this->author ? UserSummaryResource::make($this->author)->resolve($request) : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'can' => [
                'delete' => $request->user()?->can('delete', $this->resource) ?? false,
            ],
        ];
    }
}
