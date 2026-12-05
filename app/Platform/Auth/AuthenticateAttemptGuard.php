<?php

declare(strict_types=1);

namespace App\Platform\Auth;

use App\Models\User;
use App\Platform\Security\SecurityPolicyEnforcer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class AuthenticateAttemptGuard
{
    public const GENERIC_FAILURE_MESSAGE = 'Email, username, atau kata sandi tidak valid, atau akun sedang tidak aktif / terkunci.';

    public const INELIGIBLE_MESSAGE = self::GENERIC_FAILURE_MESSAGE;

    public const INVALID_CREDENTIALS_MESSAGE = self::GENERIC_FAILURE_MESSAGE;

    protected static ?string $dummyTimingHash = null;

    protected static ?int $dummyTimingRounds = null;

    public function __construct(
        protected AuthSessionInvalidator $sessionInvalidator
    ) {}

    public function findUserByIdentifier(string $identifier): ?User
    {
        $clean = trim($identifier);
        if ($clean === '') {
            return null;
        }

        return User::query()
            ->where(function ($query) use ($clean): void {
                $query->whereRaw('LOWER(email) = ?', [Str::lower($clean)])
                    ->orWhere('username', $clean);
            })
            ->first();
    }

    public function isAccountEligible(?User $user): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        if (method_exists($user, 'trashed') && $user->trashed()) {
            return false;
        }

        $status = $user->status_account === null ? 1 : (int) $user->status_account;
        if ($status !== 1) {
            return false;
        }

        if ($user->locked_until !== null && $user->locked_until->isFuture()) {
            return false;
        }

        return true;
    }

    /**
     * Attempt web authentication for Fortify::authenticateUsing.
     * Uses generic rejection (returning null) for invalid credentials, inactive accounts,
     * and locked accounts to prevent user/status enumeration.
     */
    public function attemptWeb(string $identifier, string $password, ?string $ipAddress = null, ?Request $request = null): ?User
    {
        $user = $this->findUserByIdentifier($identifier);
        if (! $user instanceof User || ! $this->isAccountEligible($user)) {
            $this->consumeDummyHashCheck($password);

            return null;
        }

        if (! Hash::check($password, (string) $user->password)) {
            $this->recordFailedAttempt($user);

            return null;
        }

        $this->clearFailedAttempts($user);

        $user->forceFill([
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => $ipAddress,
        ])->save();

        // Apply IAM remember_me_days duration dynamically to the web guard
        try {
            $guard = Auth::guard('web');
            if (method_exists($guard, 'setRememberDuration')) {
                $rememberDays = app(SecurityPolicyEnforcer::class)->rememberMeDays();
                $guard->setRememberDuration($rememberDays * 1440);
            }
        } catch (\Throwable) {
        }

        if (AuthSettings::isSingleSessionEnforced() && $request instanceof Request) {
            $currentSessionId = $request->hasSession() ? $request->session()->getId() : null;
            $this->sessionInvalidator->invalidateOtherSessions($user, $currentSessionId);
        }

        return $user;
    }

    /**
     * Attempt API authentication for Sanctum token issuance with generic anti-enumeration responses.
     *
     * @return array{ok: bool, status: int, message: string, user?: User, must_change_password?: bool}
     */
    public function attemptApi(string $identifier, string $password, ?string $ipAddress = null): array
    {
        $user = $this->findUserByIdentifier($identifier);

        if (! $user instanceof User || ! $this->isAccountEligible($user)) {
            $this->consumeDummyHashCheck($password);

            return [
                'ok' => false,
                'status' => 401,
                'message' => self::GENERIC_FAILURE_MESSAGE,
            ];
        }

        if (! Hash::check($password, (string) $user->password)) {
            $this->recordFailedAttempt($user);

            return [
                'ok' => false,
                'status' => 401,
                'message' => self::GENERIC_FAILURE_MESSAGE,
            ];
        }

        $this->clearFailedAttempts($user);

        $user->forceFill([
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => $ipAddress,
            'last_seen' => now(),
        ])->save();

        return [
            'ok' => true,
            'status' => 200,
            'message' => 'Login Berhasil',
            'user' => $user,
            'must_change_password' => (bool) $user->must_change_password,
        ];
    }

    /**
     * Terminate active Web session or Sanctum token if account is no longer eligible.
     */
    public function terminateIfIneligible(Request $request, ?User $user): bool
    {
        if (! $user instanceof User || $this->isAccountEligible($user)) {
            return false;
        }

        if (method_exists($user, 'currentAccessToken')) {
            $token = $user->currentAccessToken();
            if ($token instanceof PersonalAccessToken) {
                $token->delete();
            }
        }

        if ($request->hasSession()) {
            if (Auth::guard('web')->check()) {
                Auth::guard('web')->logout();
            }
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->flash('error', self::GENERIC_FAILURE_MESSAGE);
        }

        Auth::forgetGuards();

        return true;
    }

    protected function recordFailedAttempt(User $user): void
    {
        $maxAttempts = AuthSettings::maxLoginAttempts();
        $lockoutMinutes = AuthSettings::lockoutMinutes();
        $cacheKey = "auth:failed_attempts:user:{$user->id}";

        try {
            $attempts = (int) Cache::get($cacheKey, 0) + 1;
            Cache::put($cacheKey, $attempts, $lockoutMinutes * 60);

            if ($attempts >= $maxAttempts) {
                $user->forceFill([
                    'locked_until' => now()->addMinutes($lockoutMinutes),
                ])->save();
            }
        } catch (\Throwable) {
            // Skip lockout counter when cache store is unavailable
        }
    }

    protected function clearFailedAttempts(User $user): void
    {
        try {
            Cache::forget("auth:failed_attempts:user:{$user->id}");
        } catch (\Throwable) {
        }
    }

    /**
     * Execute a constant-cost Hash::check() when the user does not exist or is ineligible
     * so login response timing cannot be used for account enumeration (SEC-L04).
     */
    protected function consumeDummyHashCheck(string $password): void
    {
        $rounds = (int) config('hashing.bcrypt.rounds', 12);
        if (self::$dummyTimingHash === null || self::$dummyTimingRounds !== $rounds) {
            self::$dummyTimingHash = Hash::make('xproject-timing-equalizer-dummy-secret');
            self::$dummyTimingRounds = $rounds;
        }

        Hash::check($password, self::$dummyTimingHash);
    }
}
