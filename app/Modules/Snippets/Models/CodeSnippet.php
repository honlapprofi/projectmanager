<?php

declare(strict_types=1);

namespace App\Modules\Snippets\Models;

use App\Modules\Snippets\Enums\SnippetLanguage;
use App\Modules\Snippets\Policies\CodeSnippetPolicy;
use App\Modules\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Saját kódrészlet: csak a tulajdonosa látja és kezeli.
 *
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property SnippetLanguage $language
 * @property string|null $folder
 * @property string|null $description
 * @property string $code
 * @property bool $is_pinned
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 */
#[Fillable(['title', 'language', 'folder', 'description', 'code', 'is_pinned'])]
#[UsePolicy(CodeSnippetPolicy::class)]
final class CodeSnippet extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'language' => SnippetLanguage::class,
            'is_pinned' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<CodeSnippet>  $query
     */
    public function scopeOwnedBy(Builder $query, User $user): void
    {
        $query->where('user_id', $user->id);
    }
}
