<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Platform\Auth\AuthenticateAttemptGuard;
use App\Platform\Auth\AuthSettings;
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
}
