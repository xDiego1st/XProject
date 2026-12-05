<?php

declare(strict_types=1);

namespace App\Platform\Auth;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserProfileIsComplete
{
    public function __construct(
        protected AuthenticateAttemptGuard $attemptGuard
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        /** @var User|null $user */
        $user = Auth::user();

        if ($this->attemptGuard->terminateIfIneligible($request, $user)) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => AuthenticateAttemptGuard::INELIGIBLE_MESSAGE], 403)
                : redirect()->route('login')->withErrors(['email' => AuthenticateAttemptGuard::INELIGIBLE_MESSAGE]);
        }

        if ($user instanceof User && (bool) $user->must_change_password === true) {
            if (! $request->routeIs('auth.password.force', 'auth.password.force.update', 'admin.profile.setup', 'user-password.update', 'logout')
                && ! $request->is('livewire/*')
            ) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Anda wajib mengganti kata sandi sebelum melanjutkan.',
                        'must_change_password' => true,
                    ], 403);
                }

                if (Route::has('auth.password.force')) {
                    return redirect()->route('auth.password.force');
                }
            }
        }

        if ($user instanceof User && AuthSettings::isEmailVerificationRequired() && ! $user->hasVerifiedEmail()) {
            if (! $request->routeIs('verification.*', 'logout', 'auth.password.force*') && ! $request->is('livewire/*')) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Alamat email Anda belum diverifikasi.',
                    ], 403);
                }

                if (Route::has('verification.notice')) {
                    return redirect()->route('verification.notice');
                }
            }
        }

        return $next($request);
    }
}
