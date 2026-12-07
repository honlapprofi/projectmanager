<?php

declare(strict_types=1);

namespace App\Modules\Snippets\Requests;

use App\Modules\Snippets\Enums\SnippetLanguage;
use App\Modules\Snippets\Models\CodeSnippet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CodeSnippetRequest extends FormRequest
{
    public function authorize(): bool
    {
        $snippet = $this->route('snippet');

        if ($snippet instanceof CodeSnippet) {
            return $this->user()?->can('update', $snippet) ?? false;
        }

        return $this->user()?->can('create', CodeSnippet::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $folder = trim($this->string('folder')->toString());

        // A kódot nem vágjuk le (a behúzás számít), csak a sorvégeket egységesítjük.
        $this->merge([
            'title' => trim($this->string('title')->toString()),
            'folder' => $folder !== '' ? $folder : null,
            'code' => str_replace("\r\n", "\n", $this->string('code')->toString()),
            'is_pinned' => $this->boolean('is_pinned'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'language' => ['required', Rule::enum(SnippetLanguage::class)],
            'folder' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:5000'],
            'code' => ['required', 'string', 'max:100000'],
            'is_pinned' => ['boolean'],
        ];
    }
}
