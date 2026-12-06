<?php

declare(strict_types=1);

namespace App\Modules\Account\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A saját profilban csak a név módosítható; az e-mail-cím (belépési
 * azonosító) cseréje adminisztrátori művelet.
 */
final class ProfileUpdateRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
        ];
    }
}
