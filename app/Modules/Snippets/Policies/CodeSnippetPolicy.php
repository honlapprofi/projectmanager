<?php

declare(strict_types=1);

namespace App\Modules\Snippets\Policies;

use App\Modules\Snippets\Models\CodeSnippet;
use App\Modules\Users\Models\User;

/**
 * A kódrészletek személyesek: csak a tulajdonos látja, módosítja, törli,
 * az admin sem fér hozzá másokéhoz. Ügyfeleknek nincs ilyen menüjük.
 */
final class CodeSnippetPolicy
{
    public function viewAny(User $actor): bool
    {
        return ! $actor->isClient();
    }

    public function create(User $actor): bool
    {
        return ! $actor->isClient();
    }

    public function update(User $actor, CodeSnippet $snippet): bool
    {
        return ! $actor->isClient() && $snippet->user_id === $actor->id;
    }

    public function delete(User $actor, CodeSnippet $snippet): bool
    {
        return $this->update($actor, $snippet);
    }
}
