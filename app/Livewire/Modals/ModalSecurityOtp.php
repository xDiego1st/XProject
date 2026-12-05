<?php

declare(strict_types=1);

namespace App\Livewire\Modals;

use App\Mail\ActionVerificationOtpMail;
use App\Models\System\SystemAuditLog;
use App\Models\User;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Traits\WithSweetAlert;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class ModalSecurityOtp extends Component
{
    use WithSweetAlert;

    public const MAX_VERIFY_ATTEMPTS = 5;

    public const OTP_TTL_MINUTES = 10;

    public const RESEND_COOLDOWN_SECONDS = 60;

    public const MAX_HOURLY_RESENDS = 3;

    #[Locked]
    public mixed $otpTargetId = null;

    #[Locked]
    public string $actionLabel = 'Verifikasi Tindakan Sensitif';

    #[Locked]
    public string $callbackEvent = 'confirmSecurityActionOtp';

    #[Locked]
    public string $maskedEmail = '';

    public string $otp = '';

    public bool $isOpen = false;

    public function render()
    {
        return view('livewire.modals.modal-security-otp');
    }

    #[On('openSecurityOtpModal')]
    public function openModal(mixed $data = []): void
    {
        $payload = is_array($data) ? $data : ['id' => $data];

        $this->otpTargetId = $payload['id'] ?? 'default';
        $this->actionLabel = is_string($payload['action_label'] ?? null) && trim($payload['action_label']) !== ''
            ? trim($payload['action_label'])
            : 'Verifikasi Tindakan Sensitif';
        $this->callbackEvent = is_string($payload['callback_event'] ?? null) && trim($payload['callback_event']) !== ''
            ? trim($payload['callback_event'])
            : 'confirmSecurityActionOtp';

        // Security rule (AUD-SEC-08): NEVER accept client-supplied email!
        $this->otp = '';
        $this->isOpen = true;

        if (! $this->sendOtp($payload)) {
            $this->alertMessageError('Gagal mengirim email OTP ke akun terverifikasi Anda. Silakan coba beberapa saat lagi.');
        }
    }

    /**
     * Send OTP strictly to the authenticated user's verified email address.
     * Any client-supplied email parameter in $data is completely ignored.
     *
     * @param  array<string, mixed>  $data
     */
    public function sendOtp(array $data = []): bool
    {
        $user = auth()->user();
        if (! $user instanceof User || ! is_string($user->email) || trim($user->email) === '') {
            abort(403, 'Pengguna terautentikasi dengan email valid diperlukan.');
        }

        if ($this->otpTargetId === null) {
            $this->otpTargetId = $data['id'] ?? 'default';
        }

        $verifiedEmail = trim($user->email);
        $this->maskedEmail = $this->maskEmail($verifiedEmail);

        $rateLimitKey = 'sec-otp-send:user:'.$user->id.':'.(string) $this->otpTargetId;
        if (RateLimiter::tooManyAttempts($rateLimitKey, 6)) {
            $this->addError('otp', 'Terlalu banyak permintaan OTP. Silakan tunggu beberapa menit.');

            return false;
        }
        RateLimiter::hit($rateLimitKey, 300);

        return $this->generateAndSendOtp($user, $verifiedEmail, (string) $this->otpTargetId);
    }

    public function closeModal(): void
    {
        $this->reset(['otp', 'otpTargetId', 'maskedEmail', 'isOpen']);
        $this->actionLabel = 'Verifikasi Tindakan Sensitif';
        $this->callbackEvent = 'confirmSecurityActionOtp';
    }

    public function submitOtp(): void
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            abort(403, 'Unauthorized.');
        }

        $this->validate([
            'otp' => 'required|digits:6',
        ], [
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus 6 digit.',
        ]);

        if (! $this->otpTargetId) {
            $this->addError('otp', 'Sesi verifikasi OTP tidak valid.');

            return;
        }

        $cacheKey = $this->otpCacheKey($user->id, (string) $this->otpTargetId);
        $challenge = Cache::get($cacheKey);

        if (! is_array($challenge) || empty($challenge['hash']) || empty($challenge['expires_at'])) {
            $this->addError('otp', 'Kode OTP salah atau sudah kedaluwarsa.');

            return;
        }

        if (now()->getTimestamp() > (int) $challenge['expires_at']) {
            Cache::forget($cacheKey);
            $this->addError('otp', 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode.');

            return;
        }

        $attempts = (int) ($challenge['attempts'] ?? 0);
        if ($attempts >= self::MAX_VERIFY_ATTEMPTS) {
            Cache::forget($cacheKey);
            $this->addError('otp', 'Batas maksimal percobaan verifikasi OTP (5x) telah tercapai. Silakan kirim ulang kode baru.');

            return;
        }

        if (! Hash::check($this->otp, (string) $challenge['hash'])) {
            $attempts++;
            $remaining = max(0, self::MAX_VERIFY_ATTEMPTS - $attempts);

            if ($remaining === 0) {
                Cache::forget($cacheKey);
                $this->recordOtpAudit($user, 'security_otp.max_attempts_exceeded', 'warning');
                $this->addError('otp', 'Batas maksimal percobaan verifikasi OTP (5x) telah tercapai. Kode dibatalkan.');

                return;
            }

            $ttlSeconds = max(1, (int) $challenge['expires_at'] - now()->getTimestamp());
            $challenge['attempts'] = $attempts;
            Cache::put($cacheKey, $challenge, $ttlSeconds);

            $this->addError('otp', "Kode OTP salah. Sisa percobaan: {$remaining} kali.");

            return;
        }

        // OTP verified cleanly
        Cache::forget($cacheKey);
        $this->recordOtpAudit($user, 'security_otp.verified', 'info');

        $targetId = $this->otpTargetId;
        $callbackEvent = $this->callbackEvent;

        $this->dispatch($callbackEvent, ['id' => $targetId]);
        $this->closeModal();
        $this->dispatch('otp-success-close-modal');
    }

    public function resendOtp(): void
    {
        $user = auth()->user();
        if (! $user instanceof User || ! is_string($user->email) || trim($user->email) === '') {
            abort(403, 'Unauthorized.');
        }

        if (! $this->otpTargetId) {
            return;
        }

        $targetKey = (string) $this->otpTargetId;
        $attemptsKey = 'resend_otp_attempts_'.$user->id.'_'.$targetKey;
        $lastSentKey = 'resend_otp_last_sent_'.$user->id.'_'.$targetKey;

        $attempts = (int) Cache::get($attemptsKey, 0);
        if ($attempts >= self::MAX_HOURLY_RESENDS) {
            $this->alertMessageError('Batas pengiriman ulang tercapai (Maksimal 3x per jam). Silakan coba lagi nanti.');

            return;
        }

        if (Cache::has($lastSentKey)) {
            $this->alertMessageError('Harap tunggu '.self::RESEND_COOLDOWN_SECONDS.' detik sebelum mengirim ulang kode OTP baru.');

            return;
        }

        if (! $this->generateAndSendOtp($user, trim($user->email), $targetKey)) {
            $this->alertMessageError('Gagal mengirim email OTP. Silakan periksa konfigurasi mail Anda.');

            return;
        }

        Cache::put($attemptsKey, $attempts + 1, now()->addHour());
        Cache::put($lastSentKey, true, now()->addSeconds(self::RESEND_COOLDOWN_SECONDS));

        $this->alertMessageSuccess('Kode OTP baru telah dikirim ke email terverifikasi Anda.');
        $this->dispatch('reset-otp-timer');
    }

    private function generateAndSendOtp(User $user, string $verifiedEmail, string $targetId): bool
    {
        try {
            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $expiresAt = now()->addMinutes(self::OTP_TTL_MINUTES);

            Cache::put($this->otpCacheKey($user->id, $targetId), [
                'hash' => Hash::make($otp),
                'attempts' => 0,
                'expires_at' => $expiresAt->getTimestamp(),
                'user_id' => $user->id,
            ], $expiresAt);

            $lastSentKey = 'resend_otp_last_sent_'.$user->id.'_'.$targetId;
            if (! Cache::has($lastSentKey)) {
                Cache::put($lastSentKey, true, now()->addSeconds(self::RESEND_COOLDOWN_SECONDS));
            }

            Mail::to($verifiedEmail)->queue(
                new ActionVerificationOtpMail($user, $otp, self::OTP_TTL_MINUTES, $this->actionLabel)
            );

            $this->recordOtpAudit($user, 'security_otp.dispatched', 'info');

            return true;
        } catch (\Throwable $e) {
            Log::error('Failed to send action verification OTP: '.$e->getMessage());

            return false;
        }
    }

    private function otpCacheKey(int $userId, string $targetId): string
    {
        return 'sec_action_otp:'.$userId.':'.$targetId;
    }

    private function maskEmail(string $email): string
    {
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return '***';
        }

        $local = $parts[0];
        $prefix = substr($local, 0, min(2, strlen($local)));

        return $prefix.'***@'.$parts[1];
    }

    private function recordOtpAudit(User $user, string $action, string $severity): void
    {
        try {
            if (class_exists(UnifiedAuditLogger::class)) {
                UnifiedAuditLogger::record(
                    stream: SystemAuditLog::STREAM_SECURITY,
                    action: $action,
                    subject: $user,
                    metadata: [
                        'target_id' => $this->otpTargetId,
                        'action_label' => $this->actionLabel,
                    ],
                    module: 'security_otp',
                    status: 'success',
                    severity: $severity,
                    actor: $user,
                );
            }
        } catch (\Throwable) {
        }
    }
}
