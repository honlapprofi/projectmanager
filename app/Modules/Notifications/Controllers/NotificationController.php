<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Notifications\Services\NotificationCenter;
use App\Modules\Users\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Ertesitesi kozpont: mindenki csak a sajat ertesiteseit latja.
 */
final class NotificationController extends Controller
{
    private const int LATEST = 10;

    public function __construct(private readonly NotificationCenter $center) {}

    public function index(Request $request, #[CurrentUser] User $user): Response
    {
        $unreadOnly = $request->boolean('unread');
        $page = $this->center->query($user)
            ->when($unreadOnly, static fn (Builder $q) => $q->whereNull('read_at'))
            ->latest()->latest('id')
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('Notifications', [
            'items' => $this->center->present($page->items()),
            'pagination' => [
                'links' => $page->linkCollection(),
                'from' => $page->firstItem(),
                'to' => $page->lastItem(),
                'total' => $page->total(),
            ],
            'unreadOnly' => $unreadOnly,
        ]);
    }

    /**
     * A harang lenyilo listaja.
     */
    public function latest(#[CurrentUser] User $user): JsonResponse
    {
        return response()->json([
            'items' => $this->center->present($this->center->query($user)->latest()->latest('id')->limit(self::LATEST)->get()),
            'unread' => $this->center->unreadCount($user),
        ]);
    }

    public function read(string $notification, #[CurrentUser] User $user): RedirectResponse
    {
        $this->center->query($user)->findOrFail($notification)->markAsRead();

        return back();
    }

    public function readAll(#[CurrentUser] User $user): RedirectResponse
    {
        $this->center->markAllRead($user);

        return back();
    }
}
