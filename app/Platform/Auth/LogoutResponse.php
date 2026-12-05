<?php

declare(strict_types=1);

namespace App\Platform\Auth;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LogoutResponse implements LogoutResponseContract
{
    public function toResponse($request): Response
    {
        if ($request instanceof Request && $request->hasSession()) {
            $request->session()->forget('url.intended');
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return ($request instanceof Request && $request->wantsJson())
            ? new JsonResponse('', 204)
            : redirect()->route('login');
    }
}
