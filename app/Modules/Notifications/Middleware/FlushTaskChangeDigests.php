<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Middleware;

use App\Modules\Notifications\Services\TaskChangeDigestSender;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Cron nélküli kézbesítés: minden webes kérés végén (a válasz elküldése után)
 * egyetlen indexelt lekérdezéssel megnézzük, van-e esedékes összefoglaló, és
 * ha igen, kiküldjük. Így a várakozási idő után összegyűlt változások akkor
 * is kimennek, ha a szerveren nem fut ütemező.
 */
final readonly class FlushTaskChangeDigests
{
    public function __construct(private TaskChangeDigestSender $sender) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            if ($this->sender->hasDue()) {
                $this->sender->flushDue();
            }
        } catch (Throwable $exception) {
            Log::warning('Feladatváltozás-értesítők ürítése sikertelen.', ['exception' => $exception->getMessage()]);
        }
    }
}
