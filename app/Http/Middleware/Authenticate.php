<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Platform\Auth\AuthenticateAttemptGuard;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Determine if the user is logged in to any of the given guards and still eligible.
     *
     * @param  Request  $request
     * @param  array<int, string|null>  $guards
     *
     * @throws AuthenticationException
     */
    protected function authenticate($request, array $guards)
    {
        parent::authenticate($request, $guards);

        $user = $this->auth->user();
        if ($user instanceof User && app(AuthenticateAttemptGuard::class)->terminateIfIneligible($request, $user)) {
            $this->unauthenticated($request, $guards);
        }
    }

    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        if ($this->shouldNotSetIntendedUrl($request)) {
            return null;
        }

        session()->flash('auth_message', 'Untuk mengakses halaman atau layanan tersebut, Anda perlu masuk ke akun Anda terlebih dahulu.');

        return route('login');
    }

    /**
     * Tentukan apakah request merupakan API, polling AJAX, atau endpoint QR Waku
     * yang TIDAK BOLEH mencemari session dengan url.intended.
     */
    protected function shouldNotSetIntendedUrl(Request $request): bool
    {
        return $request->expectsJson() ||
            $request->ajax() ||
            $request->is('waku/dashboard/qr*') ||
            $request->is('*/qr*') ||
            $request->is('api/*') ||
            $request->is('waku/api/*') ||
            $request->is('livewire/*') ||
            $request->has('session_id');
    }

    /**
     * Tangani request yang tidak terautentikasi (guest).
     *
     * @param  Request  $request
     * @return void
     *
     * @throws AuthenticationException
     */
    protected function unauthenticated($request, array $guards)
    {
        if ($request->is('api/*')) {
            parent::unauthenticated($request, $guards);
        }

        if ($this->shouldNotSetIntendedUrl($request)) {
            abort(response()->json([
                'success' => false,
                'status' => 401,
                'message' => 'Sesi autentikasi telah berakhir. Silakan login kembali.',
                'redirect' => route('login'),
            ], 401));
        }

        parent::unauthenticated($request, $guards);
    }
}
