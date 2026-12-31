<?php

declare(strict_types=1);

namespace App\Modules\Users\Requests;

use App\Modules\Users\Enums\RoleSlug;
use App\Modules\Users\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

final class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower(trim($this->string('email')->toString())),
            'name' => trim($this->string('name')->toString()),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:191', Rule::unique('users', 'email')->withoutTrashed()],
            'role' => ['required', Rule::enum(RoleSlug::class)],
            'password' => ['nullable', 'string', Password::default(), 'confirmed'],
            'send_invitation' => ['boolean'],
        ];
    }
}
