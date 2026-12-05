<?php

declare(strict_types=1);

namespace App\Platform\Security;

use App\Models\Iam\IamSetting;
use App\Models\System\IpBlacklist;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;

/**
 * Runtime Security Policy Enforcer & Real Security Posture Scorer (FR-SEC-001, FR-SEC-007).
 *
 * Bridges all 18 IAM security settings (`iam.security.*` / `security.*`) to actual runtime
 * password validation, brute-force lockout, IP auto-blocking, session governance, and 2FA rules.
 */
class SecurityPolicyEnforcer
{
    /** @var array<string, mixed>|null */
    private static ?array $sharedSettingsMap = null;

    /** @var array<string, mixed>|null */
    private ?array $settingsMap = null;

    public static function invalidateCache(): void
    {
        self::$sharedSettingsMap = null;
    }

    public function clearMemo(): void
    {
        $this->settingsMap = null;
        self::$sharedSettingsMap = null;
    }

    public function isRegistrationEnabled(): bool
    {
        $val = $this->getRaw(['auth.registration_enabled', 'iam.security.registration_enabled']);
        if ($val !== null) {
            return filter_var($val, FILTER_VALIDATE_BOOLEAN);
        }

        return (bool) config('platform.auth.registration_enabled', false);
    }

    public function isEmailVerificationRequired(): bool
    {
        $val = $this->getRaw(['auth.email_verification_required', 'iam.security.email_verification_required']);
        if ($val !== null) {
            return filter_var($val, FILTER_VALIDATE_BOOLEAN);
        }

        return (bool) config('platform.auth.email_verification_required', false);
    }

    public function require2fa(): bool
    {
        return $this->getBool(
            ['iam.security.require_2fa', 'security.require_2fa', 'require_2fa'],
            false
        );
    }

    /**
     * Role-based mandatory 2FA requirement (e.g., ['SUPER-ADMIN', 'ADMIN']).
     *
     * @return list<string>
     */
    public function mandatory2faRoles(): array
    {
        $raw = $this->getRaw([
            'iam.security.mandatory_2fa_roles',
            'security.mandatory_2fa_roles',
        ]);

        if (is_array($raw)) {
            return array_values(array_filter(array_map('strval', $raw)));
        }

        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return array_values(array_filter(array_map('strval', $decoded)));
            }

            return array_values(array_filter(array_map(
                static fn (string $r): string => trim($r),
                explode(',', $raw)
            )));
        }

        return [];
    }

    public function isTwoFactorRequiredForUser(?User $user): bool
    {
        if ($this->require2fa()) {
            return true;
        }

        if (! $user instanceof User) {
            return false;
        }

        $roles = $this->mandatory2faRoles();
        if ($roles === []) {
            return false;
        }

        return $user->hasAnyRole($roles);
    }

    public function defaultUserRole(): string
    {
        $val = $this->getRaw([
            'iam.security.default_user_role',
            'iam.default_role',
            'default_user_role',
        ]);

        $role = is_string($val) && trim($val) !== '' ? trim($val) : 'USER';

        // Security invariant: public/default user role must NEVER escalate to SUPER-ADMIN
        if (strtoupper($role) === 'SUPER-ADMIN') {
            return 'USER';
        }

        return $role;
    }

    public function rememberMeDays(): int
    {
        return max(1, min(90, $this->getInt(['iam.security.remember_me_days', 'security.remember_me_days'], 30)));
    }

    public function loginAlertNotification(): bool
    {
        return $this->getBool(['iam.security.login_alert_notification', 'security.login_alert_notification'], true);
    }

    public function passwordExpiryDays(): int
    {
        return max(0, min(365, $this->getInt(['iam.security.password_expiry_days', 'security.password_expiry_days', 'password_expiry_days'], 90)));
    }

    public function minPasswordLength(): int
    {
        return max(6, min(64, $this->getInt(
            ['iam.security.min_password_length', 'security.min_password_length'],
            (int) config('security.password.min_length', 8)
        )));
    }

    public function requireUppercase(): bool
    {
        return $this->getBool(
            ['iam.security.require_uppercase', 'security.require_uppercase'],
            (bool) config('security.password.require_uppercase', false)
        );
    }

    public function requireNumeric(): bool
    {
        return $this->getBool(
            ['iam.security.require_numeric', 'security.require_numeric'],
            (bool) config('security.password.require_numeric', false)
        );
    }

    public function requireSpecialChar(): bool
    {
        return $this->getBool(
            ['iam.security.require_special_char', 'security.require_special_char', 'iam.security.require_symbols', 'security.require_symbols'],
            (bool) config('security.password.require_special_char', false)
        );
    }

    public function requireUncompromisedPassword(): bool
    {
        return $this->getBool(
            ['iam.security.require_uncompromised_password', 'security.require_uncompromised_password'],
            (bool) config('security.password.uncompromised', false)
        );
    }

    public function passwordHistoryCount(): int
    {
        return max(0, min(10, $this->getInt(['iam.security.password_history_count', 'security.password_history_count'], 3)));
    }

    public function maxLoginAttempts(): int
    {
        return max(1, min(50, $this->getInt(
            ['iam.security.max_login_attempts', 'security.max_login_attempts', 'max_login_attempts'],
            (int) config('platform.auth.max_login_attempts', 5)
        )));
    }

    public function lockoutDurationMinutes(): int
    {
        return max(1, min(1440, $this->getInt(
            ['iam.security.lockout_minutes', 'security.lockout_duration_minutes', 'security.lockout_minutes'],
            (int) config('platform.auth.lockout_minutes', 15)
        )));
    }

    public function lockoutMinutes(): int
    {
        return $this->lockoutDurationMinutes();
    }

    public function autoBlockIp(): bool
    {
        return $this->getBool(
            ['iam.security.auto_block_ip', 'security.auto_block_ip'],
            (bool) config('security.enabled', true)
        );
    }

    public function ipAutoBlockStrikeThreshold(): int
    {
        return max(1, min(20, $this->getInt(
            ['iam.security.ip_strike_threshold', 'security.ip_strike_threshold'],
            (int) config('security.max_strikes', 3)
        )));
    }

    public function ipAutoBlockDurationMinutes(): int
    {
        return max(1, min(10080, $this->getInt(
            ['iam.security.ip_block_duration_minutes', 'security.ip_block_duration_minutes'],
            (int) config('security.temporary_block_minutes', 10)
        )));
    }

    public function sessionTimeoutMinutes(): int
    {
        return max(5, min(1440, $this->getInt(
            ['iam.security.session_timeout_minutes', 'iam.session_lifetime', 'security.session_timeout_minutes', 'session_timeout_minutes'],
            (int) config('session.lifetime', 120)
        )));
    }

    public function isSingleSessionEnforced(): bool
    {
        return $this->getBool(['iam.security.single_session', 'security.single_session'], false);
    }

    public function singleSession(): bool
    {
        return $this->isSingleSessionEnforced();
    }

    public function isStrictSessionIpEnforced(): bool
    {
        return $this->getBool(['iam.security.strict_session_ip', 'security.strict_session_ip'], false);
    }

    public function strictSessionIp(): bool
    {
        return $this->isStrictSessionIpEnforced();
    }

    public function isIpWhitelistEnabled(): bool
    {
        return $this->getBool(['iam.security.ip_whitelist_enabled', 'security.ip_whitelist_enabled'], false);
    }

    public function ipWhitelistEnabled(): bool
    {
        return $this->isIpWhitelistEnabled();
    }

    public function ipWhitelistRaw(): string
    {
        $raw = $this->getRaw(['iam.security.ip_whitelist', 'security.ip_whitelist']);

        return is_string($raw) ? $raw : "127.0.0.1\n::1";
    }

    /**
     * @return list<string>
     */
    public function whitelistedIps(): array
    {
        $raw = $this->ipWhitelistRaw();
        $lines = preg_split('/[\r\n,]+/', $raw) ?: [];

        return array_values(array_unique(array_filter(array_map(
            static fn (string $ip): string => trim($ip),
            $lines
        ), static fn (string $ip): bool => $ip !== '')));
    }

    /**
     * @return list<string>
     */
    public function ipWhitelist(): array
    {
        return $this->whitelistedIps();
    }

    public function isIpAllowedForAdmin(string $ip): bool
    {
        if (! $this->isIpWhitelistEnabled()) {
            return true;
        }

        $emergency = (array) config('security.emergency_allowlist', ['127.0.0.1', '::1']);
        $allowed = array_values(array_unique(array_merge($emergency, $this->whitelistedIps())));

        return in_array($ip, $allowed, true);
    }

    public function isSessionIpValid(?string $sessionIp, ?string $currentIp): bool
    {
        if (! $this->isStrictSessionIpEnforced()) {
            return true;
        }

        if ($sessionIp === null || $sessionIp === '' || $currentIp === null || $currentIp === '') {
            return true;
        }

        return hash_equals($sessionIp, $currentIp);
    }

    public function isSessionExpired(int|string|null $lastActivity): bool
    {
        if ($lastActivity === null || $lastActivity === '') {
            return false;
        }

        $timestamp = is_numeric($lastActivity) ? (int) $lastActivity : strtotime((string) $lastActivity);
        if (! $timestamp) {
            return false;
        }

        return ($timestamp + ($this->sessionTimeoutMinutes() * 60)) < time();
    }

    /**
     * Check whether the user's password has expired according to `password_expiry_days`.
     */
    public function isPasswordExpired(?User $user): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        $expiryDays = $this->passwordExpiryDays();
        if ($expiryDays <= 0) {
            return false;
        }

        $changedAt = $user->password_changed_at ?? $user->created_at;
        if (! $changedAt) {
            return false;
        }

        $reference = $changedAt instanceof Carbon ? $changedAt : Carbon::parse((string) $changedAt);

        return $reference->copy()->addDays($expiryDays)->isPast();
    }

    /**
     * Check whether a candidate plaintext password violates `password_history_count`.
     */
    public function isPasswordInHistory(?User $user, string $plainPassword): bool
    {
        if (! $user instanceof User || $plainPassword === '') {
            return false;
        }

        $historyLimit = $this->passwordHistoryCount();
        if ($historyLimit <= 0) {
            return false;
        }

        if (! empty($user->password) && Hash::check($plainPassword, (string) $user->password)) {
            return true;
        }

        try {
            if (! Schema::hasTable('password_histories')) {
                return false;
            }

            $recentHashes = DB::table('password_histories')
                ->where('user_id', $user->id)
                ->orderByDesc('id')
                ->limit($historyLimit)
                ->pluck('password_hash');

            foreach ($recentHashes as $hash) {
                if (is_string($hash) && $hash !== '' && Hash::check($plainPassword, $hash)) {
                    return true;
                }
            }
        } catch (\Throwable) {
            return false;
        }

        return false;
    }

    /**
     * Persist a hashed password into `password_histories` and prune oldest entries beyond retention window.
     */
    public function recordPasswordHistory(?User $user, string $passwordHash, ?string $previousPasswordHash = null): void
    {
        if (! $user instanceof User || $passwordHash === '') {
            return;
        }

        try {
            if (! Schema::hasTable('password_histories')) {
                return;
            }

            if (
                is_string($previousPasswordHash)
                && $previousPasswordHash !== ''
                && $previousPasswordHash !== $passwordHash
                && ! DB::table('password_histories')
                    ->where('user_id', $user->id)
                    ->where('password_hash', $previousPasswordHash)
                    ->exists()
            ) {
                DB::table('password_histories')->insert([
                    'user_id' => $user->id,
                    'password_hash' => $previousPasswordHash,
                    'created_at' => now()->subSecond(),
                ]);
            }

            DB::table('password_histories')->insert([
                'user_id' => $user->id,
                'password_hash' => $passwordHash,
                'created_at' => now(),
            ]);

            $retain = max(10, $this->passwordHistoryCount());
            $idsToKeep = DB::table('password_histories')
                ->where('user_id', $user->id)
                ->orderByDesc('id')
                ->limit($retain)
                ->pluck('id')
                ->all();

            if ($idsToKeep !== []) {
                DB::table('password_histories')
                    ->where('user_id', $user->id)
                    ->whereNotIn('id', $idsToKeep)
                    ->delete();
            }
        } catch (\Throwable) {
            // Do not break password changes if history table cannot be updated
        }
    }

    /**
     * Build Laravel Password validation rule enforcing all active IAM password policies.
     */
    public function passwordRule(): Password
    {
        $rule = Password::min($this->minPasswordLength());

        if ($this->requireUppercase()) {
            $rule->mixedCase();
        }

        if ($this->requireNumeric()) {
            $rule->numbers();
        }

        if ($this->requireSpecialChar()) {
            $rule->symbols();
        }

        if ($this->requireUncompromisedPassword()) {
            $rule->uncompromised();
        }

        return $rule;
    }

    /**
     * @return array<int, mixed>
     */
    public function passwordValidationRules(bool $confirmed = true): array
    {
        $rules = [
            'required',
            'string',
            $this->passwordRule(),
        ];

        if ($confirmed) {
            $rules[] = 'confirmed';
        }

        return $rules;
    }

    /**
     * @return array<int, mixed>
     */
    public function passwordRules(bool $confirmed = true): array
    {
        return $this->passwordValidationRules($confirmed);
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->allPolicies();
    }

    /**
     * @return array<string, mixed>
     */
    public function calculatePostureScore(): array
    {
        $posture = $this->computeSecurityPostureScore();
        $posture['policies'] = $this->allPolicies();
        $posture['warnings'] = $this->getWeakConfigurationWarnings();

        return $posture;
    }

    /**
     * @return list<array{key: string, severity: string, title: string, detail: string}>
     */
    public function getWeakConfigurationWarnings(): array
    {
        $warnings = [];

        if (! app()->isLocal() && (bool) config('app.debug', false)) {
            $warnings[] = [
                'key' => 'app_debug_enabled',
                'severity' => 'critical',
                'title' => 'APP_DEBUG Aktif di Non-Local',
                'detail' => 'APP_DEBUG=true di environment non-local berisiko membocorkan stack trace dan variabel sensitif.',
            ];
        }

        if (! (bool) config('session.encrypt', false)) {
            $warnings[] = [
                'key' => 'session_encrypt_disabled',
                'severity' => 'high',
                'title' => 'Enkripsi Sesi Non-Aktif',
                'detail' => 'SESSION_ENCRYPT=false menyebabkan payload sesi tidak terenkripsi di storage.',
            ];
        }

        if (! (bool) config('security.enabled', true)) {
            $warnings[] = [
                'key' => 'waf_disabled',
                'severity' => 'critical',
                'title' => 'WAF & Firewall Non-Aktif',
                'detail' => 'SECURITY_ENABLED=false mematikan inspeksi payload dan proteksi rate limit.',
            ];
        }

        if (app()->isProduction() && ! (bool) config('csp.enabled', false)) {
            $warnings[] = [
                'key' => 'csp_disabled',
                'severity' => 'medium',
                'title' => 'Content Security Policy (CSP) Non-Aktif',
                'detail' => 'CSP_ENABLED=false pada mode produksi mengurangi proteksi XSS berbasis nonce.',
            ];
        }

        return $warnings;
    }

    /**
     * Export all 18 managed security policies as a normalized associative array.
     *
     * @return array<string, mixed>
     */
    public function allPolicies(): array
    {
        return [
            'require_2fa' => $this->require2fa(),
            'mandatory_2fa_roles' => $this->mandatory2faRoles(),
            'default_user_role' => $this->defaultUserRole(),
            'remember_me_days' => $this->rememberMeDays(),
            'login_alert_notification' => $this->loginAlertNotification(),
            'password_expiry_days' => $this->passwordExpiryDays(),
            'min_password_length' => $this->minPasswordLength(),
            'require_uppercase' => $this->requireUppercase(),
            'require_numeric' => $this->requireNumeric(),
            'require_special_char' => $this->requireSpecialChar(),
            'password_history_count' => $this->passwordHistoryCount(),
            'max_login_attempts' => $this->maxLoginAttempts(),
            'lockout_minutes' => $this->lockoutDurationMinutes(),
            'auto_block_ip' => $this->autoBlockIp(),
            'session_timeout_minutes' => $this->sessionTimeoutMinutes(),
            'single_session' => $this->isSingleSessionEnforced(),
            'strict_session_ip' => $this->isStrictSessionIpEnforced(),
            'ip_whitelist_enabled' => $this->isIpWhitelistEnabled(),
            'ip_whitelist' => $this->ipWhitelistRaw(),
        ];
    }

    /**
     * Compute real runtime Security Posture Score (0-100) from actual runtime state and IAM policies.
     *
     * @return array<string, mixed>
     */
    public function computeSecurityPostureScore(): array
    {
        $checks = [];
        $warnings = [];
        $score = 0;

        // 1. APP_DEBUG hygiene (max 15 pts)
        $isDebug = (bool) config('app.debug', false);
        $isLocalOrTest = app()->environment(['local', 'testing']);
        if (! $isDebug) {
            $score += 15;
            $checks[] = ['key' => 'app_debug', 'label' => 'APP_DEBUG Nonaktif', 'passed' => true, 'points' => 15];
        } elseif ($isLocalOrTest) {
            $score += 8;
            $checks[] = ['key' => 'app_debug', 'label' => 'APP_DEBUG Aktif (Dev/Test)', 'passed' => true, 'points' => 8];
        } else {
            $checks[] = ['key' => 'app_debug', 'label' => 'APP_DEBUG Aktif di Non-Local!', 'passed' => false, 'points' => 0];
            $warnings[] = 'APP_DEBUG=true aktif di lingkungan non-lokal! Segera matikan di .env.';
        }

        // 2. Session Encryption (max 10 pts)
        $sessionEncrypted = (bool) config('session.encrypt', true);
        if ($sessionEncrypted) {
            $score += 10;
            $checks[] = ['key' => 'session_encrypt', 'label' => 'SESSION_ENCRYPT Aktif', 'passed' => true, 'points' => 10];
        } else {
            $checks[] = ['key' => 'session_encrypt', 'label' => 'SESSION_ENCRYPT Nonaktif', 'passed' => false, 'points' => 0];
            $warnings[] = 'Enkripsi payload sesi (SESSION_ENCRYPT) tidak aktif.';
        }

        // 3. HTTPS / HSTS transport posture (max 10 pts)
        $isHttps = str_starts_with((string) config('app.url', ''), 'https://') || app()->environment('production');
        if ($isHttps) {
            $score += 10;
            $checks[] = ['key' => 'https_hsts', 'label' => 'HTTPS & HSTS Aktif', 'passed' => true, 'points' => 10];
        } else {
            $score += 4;
            $checks[] = ['key' => 'https_hsts', 'label' => 'HTTP Lokal (Non-HTTPS)', 'passed' => false, 'points' => 4];
        }

        // 4. CSP Nonce Enforcement (max 10 pts)
        $cspEnabled = (bool) config('csp.enabled', false) || app()->environment('production');
        $cspReportOnly = (bool) config('csp.report_only', false);
        if ($cspEnabled && ! $cspReportOnly) {
            $score += 10;
            $checks[] = ['key' => 'csp_nonce', 'label' => 'Nonce CSP Enforced', 'passed' => true, 'points' => 10];
        } elseif ($cspEnabled && $cspReportOnly) {
            $score += 6;
            $checks[] = ['key' => 'csp_nonce', 'label' => 'CSP Report-Only Mode', 'passed' => true, 'points' => 6];
            $warnings[] = 'CSP masih berada dalam mode Report-Only.';
        } else {
            $checks[] = ['key' => 'csp_nonce', 'label' => 'CSP Nonaktif', 'passed' => false, 'points' => 0];
            $warnings[] = 'Content Security Policy (CSP_ENABLED) belum diaktifkan.';
        }

        // 5. Key Hygiene (APP_KEY / Crypto Key) (max 10 pts)
        $appKey = (string) config('app.key', '');
        $masterCryptoKey = (string) (config('security.field_encryption.master_key') ?: '');
        if ($appKey !== '' && $masterCryptoKey !== '') {
            $score += 10;
            $checks[] = ['key' => 'key_hygiene', 'label' => 'APP_KEY & Master Crypto Key Terpisah', 'passed' => true, 'points' => 10];
        } elseif ($appKey !== '') {
            $score += 7;
            $checks[] = ['key' => 'key_hygiene', 'label' => 'APP_KEY Aktif (HKDF Fallback)', 'passed' => true, 'points' => 7];
        } else {
            $checks[] = ['key' => 'key_hygiene', 'label' => 'APP_KEY Kosong!', 'passed' => false, 'points' => 0];
            $warnings[] = 'APP_KEY belum dikonfigurasi.';
        }

        // 6. Password Policy Strength (max 15 pts)
        $minLen = $this->minPasswordLength();
        $pwdPts = $minLen >= 10 ? 6 : ($minLen >= 8 ? 3 : 0);
        if ($this->requireUppercase()) {
            $pwdPts += 3;
        }
        if ($this->requireNumeric()) {
            $pwdPts += 3;
        }
        if ($this->requireSpecialChar()) {
            $pwdPts += 3;
        }
        $score += $pwdPts;
        $checks[] = ['key' => 'password_policy', 'label' => "Kebijakan Password ({$minLen} kar.)", 'passed' => $pwdPts >= 9, 'points' => $pwdPts];
        if ($pwdPts < 9) {
            $warnings[] = 'Kebijakan kompleksitas atau panjang minimal password masih longgar.';
        }

        // 7. Brute-Force & Firewall Protection (max 15 pts)
        $wafEnabled = (bool) config('security.enabled', true);
        $bfPts = 0;
        if ($wafEnabled) {
            $bfPts += 5;
        } else {
            $warnings[] = 'WAF Firewall Protection (SECURITY_ENABLED) dimatikan.';
        }
        if ($this->maxLoginAttempts() <= 5) {
            $bfPts += 4;
        }
        if ($this->lockoutDurationMinutes() >= 15) {
            $bfPts += 3;
        }
        if ($this->autoBlockIp()) {
            $bfPts += 3;
        }
        $score += $bfPts;
        $checks[] = ['key' => 'brute_force', 'label' => 'Brute-Force & WAF Defense', 'passed' => $bfPts >= 12, 'points' => $bfPts];

        // 8. 2FA Policy & Real Adoption + Session Governance (max 15 pts)
        $twoFaAdoptionPct = 0.0;
        $activeBlacklistCount = 0;
        $lockedAccountCount = 0;
        try {
            if (Schema::hasTable('users')) {
                $totalUsers = User::count();
                if ($totalUsers > 0) {
                    $twoFaCount = User::whereNotNull('two_factor_secret')->count();
                    $twoFaAdoptionPct = round(($twoFaCount / $totalUsers) * 100, 1);
                }
                $lockedAccountCount = User::whereNotNull('locked_until')->where('locked_until', '>', now())->count();
            }
            if (Schema::hasTable('ip_blacklists')) {
                $activeBlacklistCount = IpBlacklist::where('is_permanent', true)
                    ->orWhere('expires_at', '>', now())
                    ->count();
            }
        } catch (\Throwable) {
            // Keep runtime defaults if tables are unavailable during bootstrap
        }

        $authPts = 0;
        if ($this->require2fa()) {
            $authPts += 8;
        } elseif ($this->mandatory2faRoles() !== [] || $twoFaAdoptionPct >= 50.0) {
            $authPts += 5;
        } elseif ($twoFaAdoptionPct > 0.0) {
            $authPts += 2;
        }

        if ($this->sessionTimeoutMinutes() <= 120) {
            $authPts += 3;
        }
        if ($this->isSingleSessionEnforced()) {
            $authPts += 2;
        }
        if ($this->isStrictSessionIpEnforced()) {
            $authPts += 2;
        }
        $score += $authPts;
        $checks[] = ['key' => 'auth_session', 'label' => '2FA & Session Governance', 'passed' => $authPts >= 9, 'points' => $authPts];

        $score = min(100, max(0, $score));

        if ($score >= 85) {
            $meta = [
                'grade' => 'A+',
                'status' => 'SANGAT AMAN / ENTERPRISE',
                'color' => 'success',
                'bg_gradient' => 'linear-gradient(135deg, #059669 0%, #10b981 100%)',
                'text_color' => '#10b981',
                'badge_class' => 'bg-success',
                'description' => 'Konfigurasi perlindungan berlapis aktif dengan standar pertahanan siber enterprise.',
            ];
        } elseif ($score >= 70) {
            $meta = [
                'grade' => 'A',
                'status' => 'AMAN & TERLINDUNGI',
                'color' => 'info',
                'bg_gradient' => 'linear-gradient(135deg, #0284c7 0%, #0ea5e9 100%)',
                'text_color' => '#0ea5e9',
                'badge_class' => 'bg-info',
                'description' => 'Sistem memiliki proteksi kredensial, firewall, dan sesi yang solid.',
            ];
        } elseif ($score >= 55) {
            $meta = [
                'grade' => 'B',
                'status' => 'MODERAT / CUKUP',
                'color' => 'warning',
                'bg_gradient' => 'linear-gradient(135deg, #d97706 0%, #f59e0b 100%)',
                'text_color' => '#f59e0b',
                'badge_class' => 'bg-warning',
                'description' => 'Keamanan berjalan standar. Disarankan mengaktifkan 2FA dan memperketat kebijakan sandi/CSP.',
            ];
        } else {
            $meta = [
                'grade' => 'C',
                'status' => 'BUTUH PENINGKATAN',
                'color' => 'danger',
                'bg_gradient' => 'linear-gradient(135deg, #dc2626 0%, #f43f5e 100%)',
                'text_color' => '#f43f5e',
                'badge_class' => 'bg-danger',
                'description' => 'Terdapat celah konfigurasi atau kebijakan keamanan yang perlu segera diperkeras.',
            ];
        }

        return array_merge($meta, [
            'score' => $score,
            'checks' => $checks,
            'warnings' => $this->getWeakConfigurationWarnings(),
            'warning_messages' => $warnings,
            'policies' => $this->allPolicies(),
            'runtime' => [
                'app_debug' => $isDebug,
                'session_encrypt' => $sessionEncrypted,
                'csp_enabled' => $cspEnabled,
                'csp_report_only' => $cspReportOnly,
                'waf_enabled' => $wafEnabled,
                'two_factor_adoption_pct' => $twoFaAdoptionPct,
                'active_blacklist_count' => $activeBlacklistCount,
                'locked_account_count' => $lockedAccountCount,
            ],
        ]);
    }

    /**
     * @param  list<string>  $keys
     */
    private function getRaw(array $keys): mixed
    {
        $map = $this->loadSettingsMap();
        foreach ($keys as $key) {
            if (array_key_exists($key, $map) && $map[$key] !== null && $map[$key] !== '') {
                return $map[$key];
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $keys
     */
    private function getBool(array $keys, bool $default): bool
    {
        $val = $this->getRaw($keys);
        if ($val === null) {
            return $default;
        }

        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param  list<string>  $keys
     */
    private function getInt(array $keys, int $default): int
    {
        $val = $this->getRaw($keys);
        if ($val === null || ! is_numeric($val)) {
            return $default;
        }

        return (int) $val;
    }

    /**
     * Load raw IAM settings map.
     * In unit tests, always query DB directly to prevent stale static cache across tests or Model::clearBootedModels().
     *
     * @return array<string, mixed>
     */
    public function rawSettings(): array
    {
        if (app()->runningUnitTests()) {
            $this->settingsMap = null;
            self::$sharedSettingsMap = null;

            return $this->fetchSettingsMap();
        }

        if ($this->settingsMap !== null) {
            return $this->settingsMap;
        }

        if (self::$sharedSettingsMap !== null) {
            return $this->settingsMap = self::$sharedSettingsMap;
        }

        return $this->settingsMap = self::$sharedSettingsMap = $this->fetchSettingsMap();
    }

    /**
     * @return array<string, mixed>
     */
    private function loadSettingsMap(): array
    {
        return $this->rawSettings();
    }

    /**
     * @return array<string, mixed>
     */
    private function fetchSettingsMap(): array
    {
        try {
            if (! Schema::hasTable('iam_settings')) {
                return [];
            }

            return IamSetting::query()
                ->pluck('value', 'key')
                ->toArray();
        } catch (\Throwable) {
            return [];
        }
    }
}
