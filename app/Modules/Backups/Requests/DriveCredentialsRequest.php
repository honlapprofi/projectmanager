<?php

declare(strict_types=1);

namespace App\Modules\Backups\Requests;

use App\Modules\Backups\Services\DriveSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class DriveCredentialsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(DriveSettings $settings): array
    {
        return [
            'client_id' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9\-_.]+\.apps\.googleusercontent\.com$/'],
            'client_secret' => [Rule::requiredIf($settings->clientSecret() === ''), 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['client_id.regex' => __('backups.drive.client_id_format')];
    }
}
