<?php

declare(strict_types=1);

namespace App\Platform\Security;

use App\Jobs\Tracked\BulkUnblockIpJob;
use App\Models\System\IpBlacklist;
use App\Models\System\SystemAuditLog;
use App\Models\User;
use App\Platform\Audit\UnifiedAuditLogger;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class FirewallService
{
    public const MAX_STRIKES_FOR_PERMANENT = 3;

    public const TEMPORARY_BLOCK_DURATION_MINUTES = 10;

    public const DEFAULT_RATE_LIMIT_HITS = 3;

    public const DEFAULT_RATE_LIMIT_WINDOW = 60;

    /**
     * List of honeypot traps - immediate strike / ban on access.
     *
     * @var array<int, string>
     */
    protected array $honeypots = [
        '.env',
        '.git',
        'wp-admin',
        'wp-login.php',
        'phpmyadmin',
        'pma',
        'xmlrpc.php',
        'admin.php',
        'config.php',
        'actuator',
        'api/v1/dump',
        'telescope',
        'solr',
        'shell',
        'eval-stdin.php',
    ];

    /**
     * List of malicious bot / scanner User-Agents.
     *
     * @var array<int, string>
     */
    protected array $badBots = [
        'sqlmap',
        'nikto',
        'dirbuster',
        'masscan',
        'wpscan',
        'acunetix',
        'nessus',
        'nmap',
        'zgrab',
        'gobuster',
        'censys',
    ];

    public function normalizeIp(string $ip): string
    {
        $trimmed = trim($ip);
        if ($trimmed === '') {
            return '';
        }

        $packed = @inet_pton($trimmed);
        if ($packed !== false) {
            $canonical = @inet_ntop($packed);
            if ($canonical !== false) {
                return strtolower($canonical);
            }
        }

        return strtolower($trimmed);
    }

    /**
     * Check if an IP is in emergency allowlist or configured whitelist.
     */
    public function isAllowlisted(string $ip): bool
    {
        $normalized = $this->normalizeIp($ip);
        if ($normalized === '') {
            return false;
        }

        $lists = array_merge(
            (array) config('security.emergency_allowlist', ['127.0.0.1', '::1']),
            (array) config('security.allowlist', []),
            (array) config('security.whitelist', ['127.0.0.1', '::1']),
        );

        try {
            $enforcer = app(SecurityPolicyEnforcer::class);
            if ($enforcer->isIpWhitelistEnabled()) {
                $lists = array_merge($lists, $enforcer->whitelistedIps());
            }
        } catch (\Throwable) {
        }

        foreach ($lists as $candidate) {
            if (is_string($candidate) && $this->normalizeIp($candidate) === $normalized) {
                return true;
            }
        }

        // Allow local private subnets ONLY in non-test local development environment
        if (! app()->runningUnitTests() && app()->environment('local') && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE) === false) {
            return true;
        }

        return false;
    }

    public function isEmergencyAllowlisted(string $ip): bool
    {
        $normalized = $this->normalizeIp($ip);
        if ($normalized === '') {
            return false;
        }

        foreach ((array) config('security.emergency_allowlist', ['127.0.0.1', '::1']) as $candidate) {
            if (is_string($candidate) && $this->normalizeIp($candidate) === $normalized) {
                return true;
            }
        }

        return false;
    }

    /**
     * Backward-compatible alias for isAllowlisted().
     */
    public function isWhitelisted(string $ip): bool
    {
        return $this->isAllowlisted($ip);
    }

    /**
     * Check if request path should be excluded from visitor rate limit hit tracking.
     */
    public function isExcludedPath(Request $request): bool
    {
        if ($request->header('X-Livewire') !== null || $request->is('livewire/*') || $request->is('livewire')) {
            return true;
        }

        if ($request->is('blocked')) {
            return true;
        }

        $excluded = config('security.excluded_paths', []);
        foreach ($excluded as $pattern) {
            if ($request->is($pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if request belongs to an authenticated user exempt from visitor rate limits.
     */
    public function isExemptUser(Request $request): bool
    {
        if (! config('security.exempt_authenticated', true)) {
            return false;
        }

        if (auth()->check() || $request->user()) {
            return true;
        }

        if ($request->hasSession()) {
            $session = $request->session();
            if ($session->has('login_web_'.sha1(User::class)) || $session->has(auth()->getName())) {
                return true;
            }
        }

        try {
            $cookieName = config('session.cookie');
            $rawCookie = $request->cookies->get($cookieName);
            if ($rawCookie && Schema::hasTable('sessions')) {
                $encrypter = app('encrypter');
                $sessionId = $encrypter->decrypt($rawCookie, false);
                if (is_string($sessionId)) {
                    if (str_contains($sessionId, '|')) {
                        $sessionId = explode('|', $sessionId)[1] ?? $sessionId;
                    }
                    if (DB::table('sessions')->where('id', $sessionId)->whereNotNull('user_id')->exists()) {
                        return true;
                    }
                }
            }
        } catch (\Throwable) {
        }

        return false;
    }

    /**
     * Check IP blacklist status (Cache-first lookup with immediate invalidation on blockIp/unblock).
     *
     * @return array<string, mixed>
     */
    public function checkIpStatus(string $ip): array
    {
        if ($this->isAllowlisted($ip)) {
            return ['blocked' => false];
        }

        $normalized = $this->normalizeIp($ip);
        $cacheKey = 'ip_blacklist_state_'.$normalized;

        return Cache::remember($cacheKey, 30, function () use ($ip, $normalized): array {
            $candidates = array_values(array_unique(array_filter([trim($ip), $normalized])));
            $record = IpBlacklist::whereIn('ip_address', $candidates)->first();

            if (! $record) {
                return ['blocked' => false];
            }

            $maxStrikes = $this->resolveStrikeThreshold();
            $tempMinutes = $this->resolveBlockDurationMinutes();
            $expiresAt = $record->expires_at ?? $record->blocked_until;

            if ($record->is_permanent || is_null($expiresAt)) {
                return [
                    'blocked' => true,
                    'type' => 'permanent',
                    'record' => $record,
                    'incident_id' => $record->incident_id ?: 'INC-SEC-'.strtoupper(substr(md5($record->id.$normalized), 0, 8)),
                    'reason' => $record->reason ?: 'Permanent IP ban applied by system',
                    'strike_count' => $record->strikes ?: $maxStrikes,
                    'remaining_seconds' => -1,
                ];
            }

            if ($expiresAt->isFuture()) {
                $remaining = max(1, (int) now()->diffInSeconds($expiresAt, false));

                return [
                    'blocked' => true,
                    'type' => 'temporary',
                    'record' => $record,
                    'incident_id' => $record->incident_id ?: 'INC-SEC-'.strtoupper(substr(md5($record->id.$normalized), 0, 8)),
                    'reason' => $record->reason ?: "Temporary ban for {$tempMinutes} minutes",
                    'strike_count' => $record->strikes ?: 1,
                    'blocked_until' => $expiresAt->toIso8601String(),
                    'remaining_seconds' => $remaining,
                ];
            }

            return ['blocked' => false, 'expired' => true];
        });
    }

    /**
     * Block an IP address and immediately invalidate firewall state caches (FR-SEC-002).
     */
    public function blockIp(
        string $ipAddress,
        string $reason = 'Manually blocked by Admin',
        ?CarbonInterface $blockedUntil = null,
        ?int $createdBy = null,
        string $source = 'manual',
        ?int $strikes = null,
    ): ?IpBlacklist {
        $normalized = $this->normalizeIp($ipAddress);
        if ($normalized === '' || $this->isAllowlisted($normalized)) {
            return null;
        }

        $isPermanent = is_null($blockedUntil);
        $incidentId = 'INC-'.($source === 'manual' ? 'MANUAL' : 'SEC').'-'.strtoupper(Str::random(8));
        $strikeValue = $strikes ?? ($isPermanent ? $this->resolveStrikeThreshold() : 1);

        $blacklist = IpBlacklist::updateOrCreate(
            ['ip_address' => $normalized],
            [
                'reason' => $reason,
                'source' => $source,
                'strikes' => $strikeValue,
                'expires_at' => $blockedUntil,
                'blocked_until' => $blockedUntil,
                'strike_count' => $strikeValue,
                'last_strike_at' => now(),
                'incident_id' => $incidentId,
                'is_permanent' => $isPermanent,
                'metadata' => [
                    'incident_id' => $incidentId,
                    'source' => $source,
                ],
                'created_by' => $createdBy ?? auth()->id(),
            ]
        );

        // Immediately invalidate firewall cache keys (raw + normalized)
        $this->purgeIpCaches($ipAddress);
        if ($normalized !== $ipAddress) {
            $this->purgeIpCaches($normalized);
        }

        $this->recordSecurityAudit(
            action: $source === 'manual' ? 'manual_ip_block' : ($isPermanent ? 'auto_blocked_permanent' : 'auto_blocked_temporary'),
            ip: $normalized,
            status: 'blocked',
            severity: $isPermanent ? 'critical' : 'warning',
            metadata: [
                'reason' => $reason,
                'source' => $source,
                'blocked_until' => $blockedUntil?->toIso8601String(),
                'is_permanent' => $isPermanent,
                'incident_id' => $incidentId,
                'strike_count' => $strikeValue,
            ]
        );

        return $blacklist;
    }

    /**
     * Record a hit on a URL/API endpoint and check if threshold/honeypot/attack is triggered.
     *
     * @return array<string, mixed>|null
     */
    public function recordHitAndCheckRateLimit(Request $request): ?array
    {
        if (! config('security.enabled', true)) {
            return null;
        }

        $ip = $request->ip();
        if (! $ip || $this->isAllowlisted($ip)) {
            return null;
        }

        $status = $this->checkIpStatus($ip);
        if ($status['blocked']) {
            return $status;
        }

        if ($this->isExcludedPath($request) || $this->isExemptUser($request)) {
            return null;
        }

        // Inspect bad bots and attack payloads BEFORE checking registered routes so valid endpoints (/login, /api/*) are protected
        $userAgent = $request->userAgent();
        if ($this->isBadBot($userAgent)) {
            return $this->recordStrikeAndBlock(
                $ip,
                "Malicious Scanner / Bad Bot Detected: {$userAgent}",
                $request
            );
        }

        $attackDetected = $this->inspectPayloadForAttacks($request);
        if ($attackDetected) {
            return $this->recordStrikeAndBlock(
                $ip,
                "Web Attack Detected: {$attackDetected}",
                $request
            );
        }

        if ($this->isRegisteredRoute($request)) {
            return null;
        }

        $path = trim($request->path(), '/');
        if ($this->isHoneypot($path, $request)) {
            return $this->recordStrikeAndBlock(
                $ip,
                "Honeypot Trapped: Akses route sensitif yang dilarang ({$path})",
                $request
            );
        }

        return null;
    }

    /**
     * Record an invalid/non-existent route access (404 probing) and strike if threshold exceeded.
     *
     * @return array<string, mixed>|null
     */
    public function recordInvalidRouteProbe(Request $request): ?array
    {
        if (! config('security.enabled', true)) {
            return null;
        }

        $ip = $request->ip();
        if (! $ip || $this->isAllowlisted($ip) || $this->isExemptUser($request) || $this->isExcludedPath($request)) {
            return null;
        }

        $status = $this->checkIpStatus($ip);
        if ($status['blocked']) {
            return $status;
        }

        $path = trim($request->path(), '/');

        if ($this->isHoneypot($path, $request)) {
            return $this->recordStrikeAndBlock(
                $ip,
                "Akses URL Terlarang (.env / Honeypot): Percobaan akses route sensitif ({$path})",
                $request
            );
        }

        $threshold = (int) config('security.rate_limit_hits', 10);
        $windowSeconds = (int) config('security.rate_limit_window', 60);
        $normalized = $this->normalizeIp($ip);

        $cacheKey = "fw_probe_404_{$normalized}";
        $currentProbes = (int) Cache::get($cacheKey, 0) + 1;
        Cache::put($cacheKey, $currentProbes, $windowSeconds);

        if ($currentProbes >= $threshold) {
            Cache::forget($cacheKey);

            return $this->recordStrikeAndBlock(
                $ip,
                "Probing URL Tidak Terdaftar (404): Mengakses {$threshold}x URL/API yang tidak ada dalam {$windowSeconds} detik ({$path})",
                $request
            );
        }

        return null;
    }

    /**
     * Record a strike against an IP and block it (temporary or permanent on max strikes).
     *
     * @return array<string, mixed>
     */
    public function recordStrikeAndBlock(string $ip, string $reason, ?Request $request = null, ?int $createdBy = null): array
    {
        if ($this->isAllowlisted($ip)) {
            return ['blocked' => false];
        }

        $normalized = $this->normalizeIp($ip);
        $maxStrikes = $this->resolveStrikeThreshold();
        $tempMinutes = $this->resolveBlockDurationMinutes();

        $existing = IpBlacklist::whereIn('ip_address', array_values(array_unique([trim($ip), $normalized])))->first();
        $currentStrikes = ($existing ? (int) ($existing->strikes ?? $existing->strike_count) : 0) + 1;
        $incidentId = 'INC-SEC-'.strtoupper(Str::random(8));

        $isPermanent = ($currentStrikes >= $maxStrikes);
        $blockedUntil = $isPermanent ? null : now()->addMinutes($tempMinutes);
        $banType = $isPermanent ? 'permanent' : 'temporary';

        $fullReason = $isPermanent
            ? "PERMANENT BAN ({$currentStrikes}/{$maxStrikes} Strikes): {$reason}"
            : "TEMPORARY BAN {$tempMinutes} MIN (Strike {$currentStrikes}/{$maxStrikes}): {$reason}";

        $blacklist = IpBlacklist::updateOrCreate(
            ['ip_address' => $normalized],
            [
                'reason' => $fullReason,
                'source' => 'auto_bruteforce',
                'strikes' => $currentStrikes,
                'expires_at' => $blockedUntil,
                'blocked_until' => $blockedUntil,
                'strike_count' => $currentStrikes,
                'last_strike_at' => now(),
                'incident_id' => $incidentId,
                'is_permanent' => $isPermanent,
                'metadata' => [
                    'incident_id' => $incidentId,
                    'source' => 'auto_bruteforce',
                    'url' => $request?->fullUrl(),
                ],
                'created_by' => $createdBy ?? auth()->id(),
            ]
        );

        $this->purgeIpCaches($ip);
        if ($normalized !== $ip) {
            $this->purgeIpCaches($normalized);
        }

        $this->recordSecurityAudit(
            action: $isPermanent ? 'auto_blocked_permanent' : 'auto_blocked_temporary',
            ip: $normalized,
            status: 'blocked',
            severity: $isPermanent ? 'critical' : 'warning',
            metadata: [
                'strike_count' => $currentStrikes,
                'incident_id' => $incidentId,
                'reason' => $reason,
                'url' => $request?->fullUrl(),
                'blocked_until' => $blockedUntil?->toIso8601String(),
                'is_permanent' => $isPermanent,
            ],
            userAgent: $request?->userAgent() ?? 'System/WAF'
        );

        return [
            'blocked' => true,
            'type' => $banType,
            'record' => $blacklist,
            'incident_id' => $incidentId,
            'reason' => $fullReason,
            'strike_count' => $currentStrikes,
            'remaining_seconds' => $isPermanent ? -1 : ($tempMinutes * 60),
            'blocked_until' => $blockedUntil?->toIso8601String(),
        ];
    }

    /**
     * Purge all cache keys related to an IP address (both raw and canonical normalized forms).
     */
    public function purgeIpCaches(string $ip): void
    {
        $candidates = array_values(array_unique(array_filter([
            trim($ip),
            strtolower(trim($ip)),
            $this->normalizeIp($ip),
        ])));

        foreach ($candidates as $variant) {
            Cache::forget('ip_blacklist_'.$variant);
            Cache::forget('ip_blacklist_state_'.$variant);
            Cache::forget('fw_probe_404_'.$variant);
            Cache::forget('failed_login_attempts:'.$variant);
        }
    }

    public function unblock(string $ip, string $unblockedBy = 'Admin Security Center'): bool
    {
        $normalized = $this->normalizeIp($ip);
        $candidates = array_values(array_unique(array_filter([trim($ip), $normalized])));

        $blacklist = IpBlacklist::whereIn('ip_address', $candidates)->first();
        $this->purgeIpCaches($ip);

        if ($blacklist) {
            $blacklist->delete();

            $this->recordSecurityAudit(
                action: 'manual_unblock',
                ip: $normalized,
                status: 'success',
                severity: 'info',
                metadata: [
                    'action' => 'unblock',
                    'unblocked_by' => auth()->user()?->name ?? $unblockedBy,
                ]
            );

            return true;
        }

        return false;
    }

    /**
     * Dispatch asynchronous TrackedJob to unblock multiple IP addresses.
     *
     * @param  array<int, string>  $ips
     */
    public function dispatchBulkUnblock(array $ips, ?int $actorId = null): string
    {
        $token = (string) Str::uuid();
        $actorName = auth()->user()?->name ?? 'Admin Security Center';

        dispatch(new BulkUnblockIpJob(
            ipAddresses: $ips,
            token: $token,
            meta: [
                'title' => 'Bulk Unblock IP Address',
                'message' => 'Membuka blokir IP terpilih di latar belakang...',
                'actor_id' => $actorId ?? auth()->id(),
                'actor_name' => $actorName,
            ]
        ));

        return $token;
    }

    public function unblockAll(string $unblockedBy = 'Admin Security Center'): int
    {
        $count = 0;
        IpBlacklist::query()->chunkById(500, function ($items) use (&$count): void {
            $ids = [];
            foreach ($items as $item) {
                $this->purgeIpCaches((string) $item->ip_address);
                $ids[] = $item->id;
                $count++;
            }
            if ($ids !== []) {
                IpBlacklist::whereIn('id', $ids)->delete();
            }
        });

        if ($count > 0) {
            $this->recordSecurityAudit(
                action: 'manual_unblock_all',
                ip: request()?->ip() ?? '127.0.0.1',
                status: 'success',
                severity: 'info',
                metadata: [
                    'action' => 'unblock_all',
                    'unblocked_count' => $count,
                    'unblocked_by' => auth()->user()?->name ?? $unblockedBy,
                ]
            );
        }

        return $count;
    }

    public function unblockExpired(string $unblockedBy = 'Admin Security Center'): int
    {
        $expired = IpBlacklist::where('is_permanent', false)
            ->where(function ($q): void {
                $q->whereNotNull('expires_at')->where('expires_at', '<=', now());
            })
            ->get();

        $count = $expired->count();

        foreach ($expired as $item) {
            $this->purgeIpCaches((string) $item->ip_address);
            $item->delete();
        }

        return $count;
    }

    public function isRegisteredRoute(?Request $request = null): bool
    {
        $req = $request ?? request();
        if (! $req) {
            return false;
        }

        try {
            return app('router')->getRoutes()->match($req) !== null;
        } catch (\Throwable) {
            return false;
        }
    }

    public function isHoneypot(string $path, ?Request $request = null): bool
    {
        if ($request && $this->isRegisteredRoute($request)) {
            return false;
        }

        $cleanPath = trim($path, '/');
        $lowerPath = strtolower($cleanPath);
        $segments = explode('/', $lowerPath);

        $segmentTraps = [
            'pma',
            'phpmyadmin',
            'wp-admin',
            'actuator',
            'solr',
            'telescope',
            'api/v1/dump',
        ];

        $fileTraps = [
            'wp-login.php',
            'xmlrpc.php',
            'admin.php',
            'config.php',
            'eval-stdin.php',
            'shell.php',
        ];

        foreach ($segmentTraps as $trap) {
            if ($lowerPath === $trap || str_starts_with($lowerPath, $trap.'/') || in_array($trap, $segments, true)) {
                return true;
            }
        }

        $basename = basename($lowerPath);
        if (in_array($basename, $fileTraps, true)) {
            return true;
        }

        foreach ($segments as $seg) {
            if (str_starts_with($seg, '.env') || str_starts_with($seg, '.git')) {
                return true;
            }
        }

        return false;
    }

    public function isBadBot(?string $userAgent): bool
    {
        if (empty($userAgent)) {
            return false;
        }

        $lowerUa = strtolower($userAgent);
        foreach ($this->badBots as $bot) {
            if (str_contains($lowerUa, $bot)) {
                return true;
            }
        }

        return false;
    }

    public function inspectPayloadForAttacks(Request $request): ?string
    {
        $payload = urldecode($request->getQueryString() ?? '').' '.json_encode($request->all());

        if (preg_match("/(union\s+select|select\s+.*\s+from|benchmark\s*\(|sleep\s*\(|'\s*or\s*'1'\s*=\s*'1|;\s*drop\s+table)/i", $payload)) {
            return 'SQL Injection Pattern';
        }

        if (preg_match('/(<script\b[^>]*>|javascript\s*:|onload\s*=|onerror\s*=|document\.cookie)/i', $payload)) {
            return 'Cross-Site Scripting (XSS) Pattern';
        }

        if (preg_match('/(\.\.\/|\.\.\\\\|\/etc\/passwd|\/proc\/self)/i', $payload)) {
            return 'Path Traversal (LFI) Pattern';
        }

        return null;
    }

    /**
     * Single-pass conditional aggregation metrics for Security Center dashboard.
     *
     * @return array<string, int>
     */
    public function getDashboardMetrics(): array
    {
        $maxStrikes = $this->resolveStrikeThreshold();
        $now = now()->toDateTimeString();

        $totalBlocks = 0;
        $permanentBlocks = 0;
        $temporaryBlocks = 0;
        $activeStrikes = 0;

        if (Schema::hasTable('ip_blacklists')) {
            $driver = DB::connection()->getDriverName();
            $isTrue = $driver === 'pgsql' ? 'TRUE' : '1';
            $isFalse = $driver === 'pgsql' ? 'FALSE' : '0';

            $agg = IpBlacklist::query()->selectRaw(
                'COUNT(*) as total_blocks, '
                ."SUM(CASE WHEN is_permanent = {$isTrue} OR expires_at IS NULL THEN 1 ELSE 0 END) as permanent_blocks, "
                ."SUM(CASE WHEN is_permanent = {$isFalse} AND expires_at > ? THEN 1 ELSE 0 END) as temporary_blocks, "
                .'SUM(CASE WHEN strikes > 0 AND strikes < ? THEN 1 ELSE 0 END) as active_strikes',
                [$now, $maxStrikes]
            )->first();

            $totalBlocks = (int) ($agg->total_blocks ?? 0);
            $permanentBlocks = (int) ($agg->permanent_blocks ?? 0);
            $temporaryBlocks = (int) ($agg->temporary_blocks ?? 0);
            $activeStrikes = (int) ($agg->active_strikes ?? 0);
        }

        $eventsToday = 0;
        $criticalToday = 0;
        if (Schema::hasTable('system_audit_logs')) {
            $startOfDay = now()->startOfDay();
            $endOfDay = now()->endOfDay();
            $auditAgg = SystemAuditLog::query()
                ->where('stream', SystemAuditLog::STREAM_SECURITY)
                ->where('occurred_at', '>=', $startOfDay)
                ->where('occurred_at', '<=', $endOfDay)
                ->selectRaw(
                    'COUNT(*) as events_today, '
                    ."SUM(CASE WHEN severity = 'critical' THEN 1 ELSE 0 END) as critical_today"
                )->first();

            $eventsToday = (int) ($auditAgg->events_today ?? 0);
            $criticalToday = (int) ($auditAgg->critical_today ?? 0);
        }

        return [
            'total_blocks' => $totalBlocks,
            'permanent_blocks' => $permanentBlocks,
            'temporary_blocks' => $temporaryBlocks,
            'active_strikes' => $activeStrikes,
            'events_today' => $eventsToday,
            'critical_today' => $criticalToday,
        ];
    }

    protected function resolveStrikeThreshold(): int
    {
        try {
            return app(SecurityPolicyEnforcer::class)->ipAutoBlockStrikeThreshold();
        } catch (\Throwable) {
            return (int) config('security.max_strikes', self::MAX_STRIKES_FOR_PERMANENT);
        }
    }

    protected function resolveBlockDurationMinutes(): int
    {
        try {
            return app(SecurityPolicyEnforcer::class)->ipAutoBlockDurationMinutes();
        } catch (\Throwable) {
            return (int) config('security.temporary_block_minutes', self::TEMPORARY_BLOCK_DURATION_MINUTES);
        }
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    protected function recordSecurityAudit(
        string $action,
        string $ip,
        string $status,
        string $severity,
        array $metadata = [],
        ?string $userAgent = null,
    ): void {
        try {
            if (class_exists(UnifiedAuditLogger::class)) {
                $auditMetadata = array_merge($metadata, ['ip_address' => $ip]);
                if ($userAgent !== null && $userAgent !== '') {
                    $auditMetadata['user_agent'] = $userAgent;
                }

                UnifiedAuditLogger::record(
                    stream: SystemAuditLog::STREAM_SECURITY,
                    action: $action,
                    subject: ['type' => IpBlacklist::class, 'id' => $ip, 'label' => $ip],
                    metadata: $auditMetadata,
                    module: 'firewall',
                    status: $status,
                    severity: $severity,
                );

                return;
            }

            if (Schema::hasTable('system_audit_logs')) {
                SystemAuditLog::create([
                    'stream' => SystemAuditLog::STREAM_SECURITY,
                    'module' => 'firewall',
                    'action' => $action,
                    'status' => $status,
                    'severity' => $severity,
                    'actor_id' => auth()->id(),
                    'actor_name' => auth()->user()?->name,
                    'ip_address' => $ip,
                    'user_agent' => $userAgent ?? request()?->userAgent() ?? 'System/WAF',
                    'metadata' => $metadata,
                    'occurred_at' => now(),
                ]);
            }
        } catch (\Throwable) {
        }
    }
}
