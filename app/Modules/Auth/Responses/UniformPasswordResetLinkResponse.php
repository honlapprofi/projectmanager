<?php

declare(strict_types=1);

namespace App\Modules\Auth\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sikertelen kérésnél (ismeretlen cím, túl gyakori kérés) is ugyanazt a választ
 * adja, mint sikeresnél, így az űrlapból nem deríthető ki, mely címek léteznek.
 */
final readonly class UniformPasswordResetLinkResponse implements FailedPasswordResetLinkRequestResponse
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        $message = __(Password::RESET_LINK_SENT);

        return $request->wantsJson()
            ? new JsonResponse(['message' => $message])
            : back()->with('status', $message);
    }
}
