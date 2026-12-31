<?php

declare(strict_types=1);

namespace App\Modules\Users\Resources;

use App\Modules\Users\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
final class AdminUserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'initials' => $this->initials(),
            'email' => $this->email,
            'role' => $this->role->slug->value,
            'role_label' => $this->role->slug->label(),
            'is_active' => $this->is_active,
            'is_owner' => $this->isOwner(),
            'can_update' => $request->user()?->can('update', $this->resource) ?? false,
            'two_factor_enabled' => $this->hasTwoFactorEnabled(),
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'projects_count' => $this->whenCounted('projects'),
            'open_tasks_count' => $this->whenCounted('open_tasks'),
            'can_view_as' => $request->user()?->can('viewAs', $this->resource) ?? false,
            'can_suspend' => $request->user()?->can('suspend', $this->resource) ?? false,
        ];
    }
}
