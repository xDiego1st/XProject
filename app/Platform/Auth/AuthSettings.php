<?php

declare(strict_types=1);

namespace App\Platform\Auth;

use App\Platform\Security\SecurityPolicyEnforcer;

class AuthSettings
{
    public static function isRegistrationEnabled(): bool
    {
        return app(SecurityPolicyEnforcer::class)->isRegistrationEnabled();
    }

    public static function isEmailVerificationRequired(): bool
    {
        return app(SecurityPolicyEnforcer::class)->isEmailVerificationRequired();
    }

    public static function defaultRegistrationRole(): string
    {
        return app(SecurityPolicyEnforcer::class)->defaultUserRole();
    }

    public static function maxLoginAttempts(): int
    {
        return app(SecurityPolicyEnforcer::class)->maxLoginAttempts();
    }

    public static function lockoutMinutes(): int
    {
        return app(SecurityPolicyEnforcer::class)->lockoutMinutes();
    }

    public static function minPasswordLength(): int
    {
        return app(SecurityPolicyEnforcer::class)->minPasswordLength();
    }

    public static function isSingleSessionEnforced(): bool
    {
        return app(SecurityPolicyEnforcer::class)->singleSession();
    }

    public static function is2faRequired(): bool
    {
        return app(SecurityPolicyEnforcer::class)->require2fa();
    }

    public static function sessionTimeoutMinutes(): int
    {
        return app(SecurityPolicyEnforcer::class)->sessionTimeoutMinutes();
    }

    public static function isStrictSessionIpEnforced(): bool
    {
        return app(SecurityPolicyEnforcer::class)->strictSessionIp();
    }

    public static function isIpWhitelistEnabled(): bool
    {
        return app(SecurityPolicyEnforcer::class)->ipWhitelistEnabled();
    }

    /**
     * @return list<string>
     */
    public static function ipWhitelist(): array
    {
        return app(SecurityPolicyEnforcer::class)->ipWhitelist();
    }

    public static function otpTtlMinutes(): int
    {
        return max(1, (int) config('platform.auth.otp_ttl_minutes', 10));
    }

    public static function otpMaxAttempts(): int
    {
        return max(1, (int) config('platform.auth.otp_max_attempts', 5));
    }

    /**
     * @return array<int, string>
     */
    public static function otpChannels(): array
    {
        $channels = config('platform.auth.otp_channels', ['email', 'whatsapp']);

        return is_array($channels) && $channels !== [] ? array_values($channels) : ['email'];
    }

    public static function lastSeenThrottleSeconds(): int
    {
        return max(30, (int) config('platform.auth.last_seen_throttle_seconds', 300));
    }
}
