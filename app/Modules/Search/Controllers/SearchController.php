<?php

declare(strict_types=1);

namespace App\Modules\Search\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Search\Services\SearchService;
use App\Modules\Users\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SearchController extends Controller
{
    public function __invoke(Request $request, SearchService $search): Response
    {
        /** @var User $user */
        $user = $request->user();
        $term = mb_substr(trim($request->string('q')->toString()), 0, 100);

        return Inertia::render('Search', [
            'term' => $term,
            'minLength' => SearchService::MIN_LENGTH,
            ...$search->search($user, $term),
        ]);
    }
}
