<?php

declare(strict_types=1);

namespace App\Modules\Account\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Laravel\Fortify\InteractsWithTwoFactorState;

final class TwoFactorAuthenticationRequest extends FormRequest
{
    use InteractsWithTwoFactorState;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
