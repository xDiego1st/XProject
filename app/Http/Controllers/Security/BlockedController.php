<?php

declare(strict_types=1);

namespace App\Http\Controllers\Security;

use App\Http\Controllers\Controller;
use App\Platform\Security\FirewallService;
use Illuminate\Http\Request;

class BlockedController extends Controller
{
    /**
     * Display the dedicated blocked security page.
     */
    public function show(Request $request, FirewallService $firewall)
    {
        $ip = (string) $request->ip();
        $status = $firewall->checkIpStatus($ip);

        // If IP is no longer blocked (e.g. unblocked or block expired), return to home
        if (! $status['blocked']) {
            return redirect()->route('home');
        }

        $isPermanent = ($status['type'] === 'permanent');
        $incidentId = $status['incident_id'] ?? 'INC-SEC-'.strtoupper(substr(md5($ip), 0, 8));
        $reason = $status['reason'] ?? 'Security Firewall Intercept';
        $strikeCount = $status['strike_count'] ?? 1;

        if ($isPermanent) {
            return response()->view('errors.blocked-permanent', [
                'ip' => $ip,
                'incident_id' => $incidentId,
                'reason' => $reason,
                'strike_count' => $strikeCount,
                'max_strikes' => config('security.max_strikes', 3),
            ], 403);
        }

        $temporaryMinutes = config('security.temporary_block_minutes', 10);
        $remainingSeconds = $status['remaining_seconds'] ?? ($temporaryMinutes * 60);

        return response()->view('errors.blocked-temporary', [
            'ip' => $ip,
            'incident_id' => $incidentId,
            'reason' => $reason,
            'strike_count' => $strikeCount,
            'remaining_seconds' => $remainingSeconds,
            'blocked_until' => $status['blocked_until'] ?? null,
            'temporary_minutes' => $temporaryMinutes,
            'max_strikes' => config('security.max_strikes', 3),
        ], 429)->header('Retry-After', (string) $remainingSeconds);
    }
}
