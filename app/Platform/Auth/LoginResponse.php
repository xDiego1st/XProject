<?php

declare(strict_types=1);

namespace App\Platform\Auth;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): Response
    {
        /** @var User|null $user */
        $user = $request instanceof Request ? $request->user() : auth()->user();

        if ($user instanceof User && (bool) $user->must_change_password === true) {
            if ($request instanceof Request && $request->wantsJson()) {
                return new JsonResponse([
                    'two_factor' => false,
                    'must_change_password' => true,
                    'redirect' => Route::has('auth.password.force') ? route('auth.password.force') : '/force-change-password',
                ], 200);
            }

            if (Route::has('auth.password.force')) {
                return redirect()->route('auth.password.force');
            }
        }

        if ($request instanceof Request && $request->wantsJson()) {
            return new JsonResponse(['two_factor' => false], 200);
        }

        $defaultHome = (string) config('platform.home_redirect', '/dashboard');
        $intendedUrl = ($request instanceof Request && $request->hasSession())
            ? $request->session()->get('url.intended')
            : null;

        if ($this->shouldDiscardIntendedUrl(is_string($intendedUrl) ? $intendedUrl : null)) {
            if ($request instanceof Request && $request->hasSession()) {
                $request->session()->forget('url.intended');
            }

            return redirect()->to($defaultHome);
        }

        return redirect()->intended($defaultHome);
    }

    protected function shouldDiscardIntendedUrl(?string $url): bool
    {
        if (empty($url)) {
            return true;
        }

        if (str_contains($url, '/waku/dashboard/qr') || str_contains($url, '/waku/qr') || str_contains($url, '/api/')) {
            return true;
        }

        $parsedHost = parse_url($url, PHP_URL_HOST);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        if ($parsedHost !== null && $appHost !== null && strcasecmp($parsedHost, $appHost) !== 0) {
            return true;
        }

        return false;
    }
}
