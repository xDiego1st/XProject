<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Platform\Auth\AuthenticateAttemptGuard;
use App\Platform\Auth\AuthSettings;
use App\Platform\Security\SecurityPolicyEnforcer;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class UserActivity
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user instanceof User) {
            if (app(AuthenticateAttemptGuard::class)->terminateIfIneligible($request, $user)) {
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => AuthenticateAttemptGuard::GENERIC_FAILURE_MESSAGE,
                    ], 403);
                }

                return redirect()
                    ->route('login')
                    ->withErrors(['email' => AuthenticateAttemptGuard::GENERIC_FAILURE_MESSAGE]);
            }

            // Enforce session_timeout_minutes and strict_session_ip on active web sessions
            if ($request->hasSession()) {
                $enforcer = app(SecurityPolicyEnforcer::class);
                $session = $request->session();
                $lastActivity = $session->get('_security_last_activity');
                $boundIp = $session->get('_security_ip');
                $currentIp = $request->ip();

                if ($lastActivity !== null && $enforcer->isSessionExpired($lastActivity)) {
                    return $this->terminateSessionForPolicy(
                        $request,
                        'Sesi Anda telah berakhir karena melebihi batas waktu idle.'
                    );
                }

                if (is_string($boundIp) && $boundIp !== '' && ! $enforcer->isSessionIpValid($boundIp, $currentIp)) {
                    return $this->terminateSessionForPolicy(
                        $request,
                        'Sesi Anda dihentikan karena perubahan alamat IP (Strict IP Session Binding).'
                    );
                }

                $session->put('_security_last_activity', time());
                if (! is_string($boundIp) || $boundIp === '') {
                    $session->put('_security_ip', (string) $currentIp);
                }
            }

            $throttleSeconds = AuthSettings::lastSeenThrottleSeconds();
            $shouldUpdateLastSeen = false;

            try {
                Cache::put('user-is-online-'.$user->id, true, now()->addMinute());
                $shouldUpdateLastSeen = Cache::add("user:last_seen:{$user->id}", true, $throttleSeconds);
            } catch (\Throwable) {
                $shouldUpdateLastSeen = false;
            }

            if ($shouldUpdateLastSeen) {
                User::query()->whereKey($user->id)->update(['last_seen' => now()]);
            }
        }

        return $next($request);
    }

    protected function terminateSessionForPolicy(Request $request, string $message): Response
    {
        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
        }

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        Auth::forgetGuards();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 401);
        }

        return redirect()
            ->route('login')
            ->withErrors(['email' => $message]);
    }
}
