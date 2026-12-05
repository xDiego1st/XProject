<?php

declare(strict_types=1);

namespace App\Platform\Auth;

use App\Models\User;
use App\Platform\Security\SecurityPolicyEnforcer;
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
        $enforcer = app(SecurityPolicyEnforcer::class);

        if ($this->attemptGuard->terminateIfIneligible($request, $user)) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => AuthenticateAttemptGuard::INELIGIBLE_MESSAGE], 403)
                : redirect()->route('login')->withErrors(['email' => AuthenticateAttemptGuard::INELIGIBLE_MESSAGE]);
        }

        // Enforce Admin IP Whitelist on /system/* routes when enabled
        if ($request->is('system', 'system/*') && ! $enforcer->isIpAllowedForAdmin((string) $request->ip())) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses panel sistem ditolak: Alamat IP Anda tidak terdaftar dalam IP Whitelist.',
                ], 403);
            }

            abort(403, 'Akses panel sistem ditolak: Alamat IP Anda tidak terdaftar dalam IP Whitelist.');
        }

        // Enforce mandatory password change or password expiry policy
        $requiresPasswordChange = $user instanceof User
            && ((bool) $user->must_change_password === true || $enforcer->isPasswordExpired($user));

        if ($requiresPasswordChange) {
            if (! $request->routeIs('auth.password.force', 'auth.password.force.update', 'admin.profile.setup', 'user-password.update', 'logout')
                && ! $request->is('livewire/*')
            ) {
                $reason = (bool) $user->must_change_password
                    ? 'Anda wajib mengganti kata sandi sebelum melanjutkan.'
                    : 'Masa berlaku kata sandi Anda telah habis. Silakan perbarui kata sandi Anda.';

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $reason,
                        'must_change_password' => true,
                    ], 403);
                }

                if (Route::has('auth.password.force')) {
                    return redirect()->route('auth.password.force')->with('warning', $reason);
                }
            }
        }

        // Enforce Email Verification when enabled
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

        // Enforce Global 2FA (`require_2fa`) & Role-Based Mandatory 2FA (`mandatory_2fa_roles`)
        if ($user instanceof User && $enforcer->isTwoFactorRequiredForUser($user) && $user->two_factor_confirmed_at === null) {
            if (! $request->routeIs(
                'admin.profile.*',
                'profile.show',
                'two-factor.*',
                'user-password.*',
                'password.confirm*',
                'auth.password.force*',
                'verification.*',
                'logout'
            ) && ! $request->is('livewire/*') && ! $request->is('user/two-factor-*') && ! $request->is('user/confirm-password*')) {
                $msg = 'Kebijakan keamanan mewajibkan Anda mengaktifkan Autentikasi Dua Faktor (2FA) sebelum mengakses modul lainnya.';

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $msg,
                        'two_factor_setup_required' => true,
                    ], 403);
                }

                if (Route::has('admin.profile.show')) {
                    return redirect()
                        ->route('admin.profile.show', ['tab' => 'security'])
                        ->with('warning', $msg);
                }
            }
        }

        return $next($request);
    }
}
