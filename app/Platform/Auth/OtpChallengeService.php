<?php

declare(strict_types=1);

namespace App\Platform\Auth;

use App\Mail\OtpChallengeMail;
use App\Models\User;
use App\Platform\Auth\Models\PasswordResetOtp;
use App\Platform\Security\SecurityPolicyEnforcer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use WaIntegration\Laravel\Facades\WhatsApp;

class OtpChallengeService
{
    public const GENERIC_DISPATCH_MESSAGE = 'Jika akun terdaftar dan memenuhi syarat, kode OTP 6 digit telah dikirim melalui kanal yang dipilih.';

    public function __construct(
        protected AuthenticateAttemptGuard $attemptGuard,
        protected AuthSessionInvalidator $sessionInvalidator
    ) {}

    /**
     * Request a password-reset OTP across 'email' or 'whatsapp' channels with strict anti-enumeration.
     *
     * @return array{ok: bool, status: string, message: string, challenge_id: string, channel: string, dispatched: bool}
     */
    public function requestOtp(string $identifier, string $channel, string $ipAddress): array
    {
        $normalizedChannel = $this->normalizeChannel($channel);
        $syntheticChallengeId = (string) Str::uuid();

        $ipKey = 'auth-otp:request:ip:'.$ipAddress;
        if (RateLimiter::tooManyAttempts($ipKey, 15)) {
            return $this->genericResponse($syntheticChallengeId, $normalizedChannel, false);
        }
        RateLimiter::hit($ipKey, 60);

        $user = $this->resolveEligibleUser($identifier, $normalizedChannel);
        if (! $user) {
            return $this->genericResponse($syntheticChallengeId, $normalizedChannel, false);
        }

        $accountKey = 'auth-otp:request:user:'.$user->id;
        if (RateLimiter::tooManyAttempts($accountKey, 5)) {
            return $this->genericResponse($syntheticChallengeId, $normalizedChannel, false);
        }
        RateLimiter::hit($accountKey, 900);

        $destination = $this->resolveDestination($user, $normalizedChannel);
        if ($destination === null) {
            return $this->genericResponse($syntheticChallengeId, $normalizedChannel, false);
        }

        $ttlMinutes = AuthSettings::otpTtlMinutes();
        $maxAttempts = AuthSettings::otpMaxAttempts();
        $plainOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $maskedDestination = $this->maskDestination($destination, $normalizedChannel);

        /** @var PasswordResetOtp $record */
        $record = DB::transaction(function () use (
            $user,
            $normalizedChannel,
            $plainOtp,
            $maskedDestination,
            $maxAttempts,
            $ttlMinutes,
            $ipAddress
        ): PasswordResetOtp {
            PasswordResetOtp::query()
                ->where('user_id', $user->id)
                ->where('purpose', 'password_reset')
                ->whereNull('consumed_at')
                ->update([
                    'consumed_at' => now(),
                    'updated_at' => now(),
                ]);

            return PasswordResetOtp::create([
                'challenge_id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'purpose' => 'password_reset',
                'channel' => $normalizedChannel,
                'otp_hash' => Hash::make($plainOtp),
                'destination_masked' => $maskedDestination,
                'attempts' => 0,
                'max_attempts' => $maxAttempts,
                'resend_count' => 0,
                'expires_at' => now()->addMinutes($ttlMinutes),
                'ip_address' => $ipAddress,
            ]);
        });

        $dispatched = $this->dispatchOtp($user, $normalizedChannel, $destination, $plainOtp, $ttlMinutes, $record->challenge_id);

        return $this->genericResponse($record->challenge_id, $normalizedChannel, $dispatched);
    }

    /**
     * Resend an OTP for an existing challenge while preserving cooldown, resend limit, and anti-enumeration.
     *
     * @return array{ok: bool, status: string, message: string, challenge_id: string, channel: string, dispatched: bool}
     */
    public function resendOtp(string $challengeId, string $ipAddress): array
    {
        $ipKey = 'auth-otp:resend:ip:'.$ipAddress;
        if (RateLimiter::tooManyAttempts($ipKey, 10)) {
            return $this->genericResponse($challengeId, 'email', false);
        }
        RateLimiter::hit($ipKey, 60);

        if ($challengeId === '' || ! Str::isUuid($challengeId)) {
            return $this->genericResponse($challengeId, 'email', false);
        }

        $ttlMinutes = AuthSettings::otpTtlMinutes();
        $plainOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        /** @var PasswordResetOtp|null $updatedRecord */
        $updatedRecord = DB::transaction(function () use ($challengeId, $plainOtp, $ttlMinutes): ?PasswordResetOtp {
            /** @var PasswordResetOtp|null $record */
            $record = PasswordResetOtp::query()
                ->with('user')
                ->where('challenge_id', $challengeId)
                ->where('purpose', 'password_reset')
                ->lockForUpdate()
                ->first();

            if (! $record || $record->isConsumed() || $record->isVerified()) {
                return null;
            }

            if ($record->resend_count >= 3 || $record->remainingCooldownSeconds(60) > 0) {
                return null;
            }

            if (! $record->user instanceof User || ! $this->attemptGuard->isAccountEligible($record->user)) {
                return null;
            }

            $record->forceFill([
                'otp_hash' => Hash::make($plainOtp),
                'attempts' => 0,
                'resend_count' => $record->resend_count + 1,
                'expires_at' => now()->addMinutes($ttlMinutes),
            ])->save();

            return $record;
        });

        $dispatched = false;
        $channel = 'email';
        if ($updatedRecord instanceof PasswordResetOtp && $updatedRecord->user instanceof User) {
            $channel = (string) ($updatedRecord->channel ?: 'email');
            $destination = $this->resolveDestination($updatedRecord->user, $channel);
            if ($destination !== null) {
                $dispatched = $this->dispatchOtp($updatedRecord->user, $channel, $destination, $plainOtp, $ttlMinutes, $updatedRecord->challenge_id);
            }
        }

        return $this->genericResponse($challengeId, $channel, $dispatched);
    }

    /**
     * Atomically verify a 6-digit OTP using row-level locking and issue a short-lived single-use reset token.
     *
     * @return array{ok: bool, status: string, message: string, challenge_id?: string, reset_token?: string, remaining_attempts?: int}
     */
    public function verifyOtp(string $challengeId, string $submittedOtp, string $ipAddress): array
    {
        $ipKey = 'auth-otp:verify:ip:'.$ipAddress;
        if (RateLimiter::tooManyAttempts($ipKey, 15)) {
            return [
                'ok' => false,
                'status' => 'rate_limited',
                'message' => 'Terlalu banyak percobaan verifikasi OTP. Silakan tunggu beberapa saat.',
            ];
        }
        RateLimiter::hit($ipKey, 60);

        $cleanOtp = preg_replace('/[^0-9]/', '', $submittedOtp) ?? '';
        if (strlen($cleanOtp) !== 6) {
            return [
                'ok' => false,
                'status' => 'invalid_format',
                'message' => 'Kode OTP harus terdiri dari 6 digit angka.',
            ];
        }

        if ($challengeId === '' || ! Str::isUuid($challengeId)) {
            return [
                'ok' => false,
                'status' => 'invalid_otp',
                'message' => 'Kode OTP tidak valid atau telah kedaluwarsa.',
            ];
        }

        return DB::transaction(function () use ($challengeId, $cleanOtp): array {
            /** @var PasswordResetOtp|null $record */
            $record = PasswordResetOtp::query()
                ->where('challenge_id', $challengeId)
                ->where('purpose', 'password_reset')
                ->lockForUpdate()
                ->first();

            if (! $record || $record->isConsumed() || $record->isVerified() || $record->isExpired()) {
                // Track synthetic/unknown challenge attempts identically to prevent enumeration oracle (SEC-H05)
                $maxAttempts = max(1, (int) config('platform.auth.otp_max_attempts', 5));
                $syntheticKey = "otp:synthetic_attempts:{$challengeId}";
                $attempts = (int) Cache::get($syntheticKey, 0) + 1;
                Cache::put($syntheticKey, $attempts, now()->addMinutes(AuthSettings::otpTtlMinutes()));

                if ($attempts >= $maxAttempts) {
                    return [
                        'ok' => false,
                        'status' => 'max_attempts',
                        'message' => 'Batas maksimal percobaan OTP telah tercapai. Silakan minta kode OTP baru.',
                    ];
                }

                return [
                    'ok' => false,
                    'status' => 'invalid_otp',
                    'message' => 'Kode OTP tidak valid atau telah kedaluwarsa.',
                ];
            }

            if ($record->hasExceededAttempts()) {
                $record->forceFill(['consumed_at' => now()])->save();

                return [
                    'ok' => false,
                    'status' => 'max_attempts',
                    'message' => 'Batas maksimal percobaan OTP telah tercapai. Silakan minta kode OTP baru.',
                ];
            }

            if (! Hash::check($cleanOtp, $record->otp_hash)) {
                $record->attempts = $record->attempts + 1;
                if ($record->attempts >= $record->max_attempts) {
                    $record->consumed_at = now();
                    $record->save();

                    return [
                        'ok' => false,
                        'status' => 'max_attempts',
                        'message' => 'Batas maksimal percobaan OTP telah tercapai. Silakan minta kode OTP baru.',
                    ];
                }
                $record->save();

                // Uniform generic response matching synthetic challenges (no remaining_attempts oracle)
                return [
                    'ok' => false,
                    'status' => 'invalid_otp',
                    'message' => 'Kode OTP tidak valid atau telah kedaluwarsa.',
                ];
            }

            $plainResetToken = Str::random(64);
            $record->forceFill([
                'verified_at' => now(),
                'reset_token_hash' => hash('sha256', $plainResetToken),
                'reset_token_expires_at' => now()->addMinutes(15),
            ])->save();

            return [
                'ok' => true,
                'status' => 'verified',
                'message' => 'Kode OTP berhasil diverifikasi. Silakan buat kata sandi baru Anda.',
                'challenge_id' => $record->challenge_id,
                'reset_token' => $plainResetToken,
            ];
        });
    }

    public function resolveVerifiedChallenge(string $challengeId, string $plainResetToken): ?PasswordResetOtp
    {
        if ($challengeId === '' || $plainResetToken === '' || ! Str::isUuid($challengeId)) {
            return null;
        }

        $record = PasswordResetOtp::query()
            ->with('user')
            ->where('challenge_id', $challengeId)
            ->where('purpose', 'password_reset')
            ->first();

        if (! $record || ! $record->isResetTokenValid()) {
            return null;
        }

        if (! hash_equals((string) $record->reset_token_hash, hash('sha256', $plainResetToken))) {
            return null;
        }

        return $record;
    }

    /**
     * Alias for consumeAndResetPassword().
     *
     * @return array{ok: bool, status: string, message: string, user?: User}
     */
    public function consumeResetToken(string $challengeId, string $plainResetToken, string $newPassword): array
    {
        return $this->consumeAndResetPassword($challengeId, $plainResetToken, $newPassword);
    }

    /**
     * Consume the verified reset token atomically, update password, and invalidate all other sessions/tokens.
     *
     * @return array{ok: bool, status: string, message: string, user?: User}
     */
    public function consumeAndResetPassword(string $challengeId, string $plainResetToken, string $newPassword): array
    {
        if ($challengeId === '' || $plainResetToken === '' || ! Str::isUuid($challengeId)) {
            return [
                'ok' => false,
                'status' => 'invalid_token',
                'message' => 'Sesi pemulihan kata sandi tidak valid atau sudah kedaluwarsa.',
            ];
        }

        return DB::transaction(function () use ($challengeId, $plainResetToken, $newPassword): array {
            /** @var PasswordResetOtp|null $record */
            $record = PasswordResetOtp::query()
                ->with('user')
                ->where('challenge_id', $challengeId)
                ->where('purpose', 'password_reset')
                ->lockForUpdate()
                ->first();

            if (
                ! $record
                || ! $record->isResetTokenValid()
                || ! hash_equals((string) $record->reset_token_hash, hash('sha256', $plainResetToken))
                || ! $record->user instanceof User
            ) {
                return [
                    'ok' => false,
                    'status' => 'invalid_token',
                    'message' => 'Sesi pemulihan kata sandi tidak valid atau sudah kedaluwarsa.',
                ];
            }

            $user = $record->user;

            $enforcer = app(SecurityPolicyEnforcer::class);
            if ($enforcer->isPasswordInHistory($user, $newPassword)) {
                return [
                    'ok' => false,
                    'status' => 'password_reused',
                    'message' => 'Kata sandi baru tidak boleh sama dengan riwayat kata sandi sebelumnya.',
                ];
            }

            $record->forceFill([
                'consumed_at' => now(),
                'reset_token_hash' => null,
            ])->save();

            PasswordResetOtp::query()
                ->where('user_id', $user->id)
                ->where('id', '!=', $record->id)
                ->whereNull('consumed_at')
                ->update([
                    'consumed_at' => now(),
                    'updated_at' => now(),
                ]);

            $hashedPassword = Hash::make($newPassword);
            $updates = [
                'password' => $hashedPassword,
                'must_change_password' => false,
            ];
            if (Schema::hasColumn('users', 'password_changed_at')) {
                $updates['password_changed_at'] = now();
            }
            $user->forceFill($updates)->save();

            $enforcer->recordPasswordHistory($user, $hashedPassword);

            $this->sessionInvalidator->invalidateAllForUser($user);

            return [
                'ok' => true,
                'status' => 'reset_completed',
                'message' => 'Kata sandi berhasil diperbarui. Silakan masuk menggunakan kata sandi baru Anda.',
                'user' => $user,
            ];
        });
    }

    protected function normalizeChannel(string $channel): string
    {
        $allowed = AuthSettings::otpChannels();
        $candidate = strtolower(trim($channel));

        if (in_array($candidate, $allowed, true) && in_array($candidate, ['email', 'whatsapp'], true)) {
            return $candidate;
        }

        return 'email';
    }

    protected function resolveEligibleUser(string $identifier, string $channel): ?User
    {
        $clean = trim($identifier);
        if ($clean === '') {
            return null;
        }

        $user = $this->attemptGuard->findUserByIdentifier($clean);

        if (! $user && $channel === 'whatsapp') {
            $normalizedPhone = $this->normalizePhone($clean);
            if ($normalizedPhone !== null) {
                $user = User::query()
                    ->where('phone_e164', $normalizedPhone)
                    ->orWhere('phone_e164', '+'.$normalizedPhone)
                    ->first();
            }
        }

        if (! $user || ! $this->attemptGuard->isAccountEligible($user)) {
            return null;
        }

        return $user;
    }

    protected function resolveDestination(User $user, string $channel): ?string
    {
        if ($channel === 'email') {
            return is_string($user->email) && trim($user->email) !== '' ? trim($user->email) : null;
        }

        $rawPhone = $user->phone_e164 ?? $user->phone ?? null;
        if (! is_string($rawPhone) || trim($rawPhone) === '') {
            return null;
        }

        return $this->normalizePhone($rawPhone);
    }

    protected function normalizePhone(string $raw): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', $raw) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        if (strlen($digits) < 10 || strlen($digits) > 15) {
            return null;
        }

        return $digits;
    }

    protected function maskDestination(string $destination, string $channel): string
    {
        if ($channel === 'email') {
            $parts = explode('@', $destination, 2);
            if (count($parts) !== 2) {
                return '***';
            }

            $local = $parts[0];
            $prefix = substr($local, 0, min(2, strlen($local)));

            return $prefix.'***@'.$parts[1];
        }

        if (strlen($destination) < 6) {
            return '***';
        }

        return '+'.substr($destination, 0, 4).'****'.substr($destination, -3);
    }

    protected function dispatchOtp(
        User $user,
        string $channel,
        string $destination,
        string $plainOtp,
        int $ttlMinutes,
        string $challengeId
    ): bool {
        if ($channel === 'email') {
            try {
                Mail::to($destination)->send(new OtpChallengeMail($user, $plainOtp, $ttlMinutes));

                return true;
            } catch (\Throwable $e) {
                Log::warning('[Auth OTP] Pengiriman OTP email gagal.', [
                    'challenge_id' => $challengeId,
                    'error' => $e->getMessage(),
                ]);

                return false;
            }
        }

        // WhatsApp via WAKU (DEC-09) — graceful auto-skip when API key is empty
        $apiKey = (string) config('waku.api_key', '');
        if (trim($apiKey) === '') {
            Log::info('[Auth OTP] WAKU API key kosong, pengiriman WhatsApp OTP dilewati dengan aman.', [
                'challenge_id' => $challengeId,
            ]);

            return false;
        }

        try {
            $appName = (string) config('platform.name', 'ProjectStarter');
            $message = "[{$appName}] Kode OTP pemulihan kata sandi Anda adalah: {$plainOtp}. Berlaku {$ttlMinutes} menit. Jangan bagikan kode ini kepada siapa pun.";
            $response = WhatsApp::send($destination, $message, null, 'otp-'.$challengeId);

            return method_exists($response, 'isSuccessful') ? (bool) $response->isSuccessful() : true;
        } catch (\Throwable $e) {
            Log::warning('[Auth OTP] Pengiriman WhatsApp OTP gagal melalui WAKU.', [
                'challenge_id' => $challengeId,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * @return array{ok: bool, status: string, message: string, challenge_id: string, channel: string, dispatched: bool}
     */
    protected function genericResponse(string $challengeId, string $channel, bool $dispatched): array
    {
        return [
            'ok' => true,
            'status' => 'dispatched',
            'message' => self::GENERIC_DISPATCH_MESSAGE,
            'challenge_id' => $challengeId,
            'channel' => $channel,
            'dispatched' => $dispatched,
        ];
    }
}
