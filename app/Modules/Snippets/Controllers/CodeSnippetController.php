<?php

declare(strict_types=1);

namespace App\Modules\Snippets\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Snippets\Enums\SnippetLanguage;
use App\Modules\Snippets\Models\CodeSnippet;
use App\Modules\Snippets\Requests\CodeSnippetRequest;
use App\Modules\Snippets\Resources\CodeSnippetResource;
use App\Modules\Users\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Saját kódjaim: a bejelentkezett felhasználó privát kódrészletei. A szűrés
 * (nyelv, mappa, keresés) a böngészőben történik, azonnal.
 */
final class CodeSnippetController extends Controller
{
    private const int LIMIT = 1000;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', CodeSnippet::class);

        /** @var User $user */
        $user = $request->user();

        $snippets = CodeSnippet::query()
            ->ownedBy($user)
            ->orderByDesc('is_pinned')
            ->orderBy('title')
            ->limit(self::LIMIT)
            ->get();

        return Inertia::render('snippets/Index', [
            'snippets' => CodeSnippetResource::collection($snippets)->resolve(),
            'languages' => SnippetLanguage::options(),
        ]);
    }

    public function store(CodeSnippetRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $snippet = new CodeSnippet($request->validated());
        $snippet->user_id = $user->id;
        $snippet->save();

        $this->toast(__('snippets.saved'));

        return back();
    }

    public function update(CodeSnippetRequest $request, CodeSnippet $snippet): RedirectResponse
    {
        $snippet->update($request->validated());

        $this->toast(__('snippets.saved'));

        return back();
    }

    public function pin(CodeSnippet $snippet): RedirectResponse
    {
        $this->authorize('update', $snippet);

        $snippet->update(['is_pinned' => ! $snippet->is_pinned]);

        return back();
    }

    public function destroy(CodeSnippet $snippet): RedirectResponse
    {
        $this->authorize('delete', $snippet);

        $snippet->delete();

        $this->toast(__('snippets.deleted'));

        return back();
    }
}
