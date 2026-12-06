<?php

declare(strict_types=1);

namespace App\Modules\Users\Resources;

use App\Modules\Users\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Felhasználó rövid adatai listákhoz (tagok, felelősök).
 * Ügyfél nem látja mások e-mail-címét.
 *
 * @mixin User
 */
final class UserSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $canSeeEmail = $viewer instanceof User && ! $viewer->isClient();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'initials' => $this->initials(),
            'email' => $this->when($canSeeEmail, $this->email),
            'role' => $this->role->slug->value,
        ];
    }
}
