<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Platform\Security\FirewallService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckIpBlacklist
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $firewall = app(FirewallService::class);
        $ip = $request->ip();

        if (! $ip || $firewall->isAllowlisted($ip)) {
            return $next($request);
        }

        // 1. Allow access to the blocked route itself to prevent redirect loops
        if ($request->is('blocked')) {
            return $next($request);
        }

        // 2. Check immediate cache ip_blacklist_state_{$ip} + ip_blacklists table
        $status = $firewall->checkIpStatus($ip);

        // 3. If not already blocked, inspect for honeypots, bad bots, or attack payloads
        if (! $status['blocked'] && config('security.enabled', true)) {
            $strikeResult = $firewall->recordHitAndCheckRateLimit($request);
            if ($strikeResult && $strikeResult['blocked']) {
                $status = $strikeResult;
            }
        }

        // 4. Intercept immediately when blocked
        if ($status['blocked']) {
            return $this->buildBlockedResponse($request, $status);
        }

        return $next($request);
    }

    /**
     * Build appropriate blocked response (Livewire redirect, Web browser redirect to /blocked, or JSON for API).
     *
     * @param  array<string, mixed>  $status
     */
    protected function buildBlockedResponse(Request $request, array $status): Response
    {
        $isLivewire = $request->header('X-Livewire') !== null;
        $isApi = ! $isLivewire && ($request->expectsJson() || $request->is('api/*'));
        $isPermanent = ($status['type'] === 'permanent');
        $statusCode = $isPermanent ? 403 : 429;
        $temporaryMinutes = (int) config('security.temporary_block_minutes', 10);

        if ($isApi) {
            $payload = [
                'success' => false,
                'status' => 'blocked',
                'type' => $status['type'],
                'incident_id' => $status['incident_id'] ?? 'INC-SEC-'.strtoupper(substr(md5((string) $request->ip()), 0, 8)),
                'message' => $isPermanent
                    ? 'Akses API Anda telah diblokir secara permanen oleh sistem keamanan '.config('platform.name', 'ProjectStarter').'.'
                    : "Akses API Anda ditangguhkan sementara selama {$temporaryMinutes} menit karena melebihi ambang batas request.",
                'reason' => $status['reason'] ?? 'Security Firewall Intercept',
                'ip_address' => $request->ip(),
                'strike_count' => $status['strike_count'] ?? 1,
            ];

            if (! $isPermanent && isset($status['remaining_seconds'])) {
                $payload['retry_after_seconds'] = $status['remaining_seconds'];
                $payload['blocked_until'] = $status['blocked_until'] ?? null;
            }

            $response = response()->json($payload, $statusCode);

            if (! $isPermanent && isset($status['remaining_seconds'])) {
                $response->header('Retry-After', (string) $status['remaining_seconds']);
            }

            return $response;
        }

        if ($isLivewire) {
            $blockedUrl = route('security.blocked');

            return response("<script>window.location.href = '{$blockedUrl}';</script>", 200)
                ->header('X-Livewire-Redirect', $blockedUrl)
                ->header('Content-Type', 'text/html');
        }

        return redirect()->route('security.blocked');
    }
}
