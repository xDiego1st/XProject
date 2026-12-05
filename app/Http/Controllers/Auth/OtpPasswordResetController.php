<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Fortify\PasswordValidationRules;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Platform\Auth\AuthSessionInvalidator;
use App\Platform\Auth\OtpChallengeService;
use App\Platform\Security\SecurityPolicyEnforcer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class OtpPasswordResetController extends Controller
{
    use PasswordValidationRules;

    public const SESSION_CHALLENGE_KEY = 'auth_otp_password_reset_challenge';

    public const SESSION_VERIFIED_KEY = 'auth_otp_password_reset_verified';

    public function __construct(
        protected OtpChallengeService $otpService,
        protected AuthSessionInvalidator $sessionInvalidator
    ) {}

    /**
     * Request an OTP for password reset across email or whatsapp channels (generic anti-enumeration).
     */
    public function requestOtp(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:191'],
            'channel' => ['nullable', 'string', 'in:email,whatsapp'],
        ], [
            'identifier.required' => 'Masukkan email, username, atau nomor WhatsApp Anda.',
        ]);

        $channel = (string) ($validated['channel'] ?? 'email');
        $result = $this->otpService->requestOtp(
            (string) $validated['identifier'],
            $channel,
            (string) $request->ip()
        );

        if ($request->hasSession()) {
            $request->session()->put(self::SESSION_CHALLENGE_KEY, [
                'challenge_id' => $result['challenge_id'],
                'channel' => $result['channel'],
            ]);
            $request->session()->forget(self::SESSION_VERIFIED_KEY);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'status' => $result['status'],
                'challenge_id' => $result['challenge_id'],
                'channel' => $result['channel'],
                'message' => $result['message'],
            ], 200);
        }

        return redirect()
            ->route('password.otp.verify.view')
            ->with('status', $result['message']);
    }

    /**
     * Resend an OTP for the active challenge with cooldown & anti-enumeration.
     */
    public function resendOtp(Request $request): JsonResponse|RedirectResponse
    {
        $challengeSession = $request->hasSession()
            ? $request->session()->get(self::SESSION_CHALLENGE_KEY)
            : null;

        $challengeId = (string) ($request->input('challenge_id') ?: ($challengeSession['challenge_id'] ?? ''));

        if ($challengeId === '') {
            return $request->expectsJson()
                ? response()->json(['ok' => true, 'message' => OtpChallengeService::GENERIC_DISPATCH_MESSAGE], 200)
                : redirect()->route('password.request');
        }

        $result = $this->otpService->resendOtp($challengeId, (string) $request->ip());

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'status' => $result['status'],
                'challenge_id' => $result['challenge_id'],
                'message' => $result['message'],
            ], 200);
        }

        return redirect()
            ->route('password.otp.verify.view')
            ->with('status', $result['message']);
    }

    /**
     * Show the 6-digit OTP verification view.
     */
    public function showVerifyForm(Request $request): View|RedirectResponse
    {
        $challengeSession = $request->hasSession()
            ? $request->session()->get(self::SESSION_CHALLENGE_KEY)
            : null;

        $challengeId = (string) ($request->query('challenge_id') ?: ($challengeSession['challenge_id'] ?? ''));
        $channel = (string) ($challengeSession['channel'] ?? 'email');

        if ($challengeId === '') {
            return redirect()
                ->route('password.request')
                ->withErrors(['identifier' => 'Silakan ajukan permintaan kode OTP terlebih dahulu.']);
        }

        return view('auth.verify-otp', [
            'challengeId' => $challengeId,
            'channel' => $channel,
            'ttlMinutes' => max(1, (int) config('platform.auth.otp_ttl_minutes', 10)),
        ]);
    }

    /**
     * Verify a submitted 6-digit OTP atomically.
     */
    public function verifyOtp(Request $request): JsonResponse|RedirectResponse
    {
        $challengeSession = $request->hasSession()
            ? $request->session()->get(self::SESSION_CHALLENGE_KEY)
            : null;

        $challengeId = (string) ($request->input('challenge_id') ?: ($challengeSession['challenge_id'] ?? ''));

        $validated = $request->validate([
            'otp' => ['required', 'string', 'regex:/^\d{6}$/'],
        ], [
            'otp.required' => 'Masukkan 6 digit kode OTP.',
            'otp.regex' => 'Kode OTP harus terdiri dari 6 digit angka.',
        ]);

        $result = $this->otpService->verifyOtp(
            $challengeId,
            (string) $validated['otp'],
            (string) $request->ip()
        );

        if (! $result['ok']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'status' => $result['status'],
                    'message' => $result['message'],
                ], 422);
            }

            if ($result['status'] === 'max_attempts' && $request->hasSession()) {
                $request->session()->forget(self::SESSION_CHALLENGE_KEY);

                return redirect()
                    ->route('password.request')
                    ->withErrors(['otp' => $result['message']]);
            }

            return redirect()
                ->route('password.otp.verify.view')
                ->withErrors(['otp' => $result['message']]);
        }

        if ($request->hasSession()) {
            $request->session()->put(self::SESSION_VERIFIED_KEY, [
                'challenge_id' => $result['challenge_id'],
                'token' => $result['reset_token'],
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'status' => 'verified',
                'challenge_id' => $result['challenge_id'],
                'reset_token' => $result['reset_token'],
                'message' => $result['message'],
            ], 200);
        }

        return redirect()
            ->route('password.otp.reset.view')
            ->with('status', $result['message']);
    }

    /**
     * Show the password reset view after OTP verification.
     */
    public function showResetForm(Request $request): View|RedirectResponse
    {
        $verified = $request->hasSession()
            ? $request->session()->get(self::SESSION_VERIFIED_KEY)
            : null;

        if (! is_array($verified) || empty($verified['challenge_id']) || empty($verified['token'])) {
            return redirect()
                ->route('password.request')
                ->withErrors(['identifier' => 'Silakan selesaikan verifikasi kode OTP terlebih dahulu.']);
        }

        $record = $this->otpService->resolveVerifiedChallenge(
            (string) $verified['challenge_id'],
            (string) $verified['token']
        );

        if (! $record || ! $record->user) {
            if ($request->hasSession()) {
                $request->session()->forget([self::SESSION_VERIFIED_KEY, self::SESSION_CHALLENGE_KEY]);
            }

            return redirect()
                ->route('password.request')
                ->withErrors(['identifier' => 'Sesi verifikasi OTP telah kedaluwarsa. Silakan ulangi permintaan OTP.']);
        }

        return view('auth.reset-password', [
            'request' => $request,
            'isOtpReset' => true,
            'challengeId' => $record->challenge_id,
            'otpResetToken' => (string) $verified['token'],
            'otpEmail' => $record->user->email,
        ]);
    }

    /**
     * Consume the verified OTP reset token and update the password.
     */
    public function resetPassword(Request $request): JsonResponse|RedirectResponse
    {
        $verified = $request->hasSession()
            ? $request->session()->get(self::SESSION_VERIFIED_KEY)
            : null;

        $challengeId = (string) ($request->input('challenge_id') ?: ($verified['challenge_id'] ?? ''));
        $resetToken = (string) ($request->input('reset_token') ?: ($verified['token'] ?? ''));

        $request->validate([
            'password' => $this->passwordRules(),
        ]);

        $result = $this->otpService->consumeAndResetPassword(
            $challengeId,
            $resetToken,
            (string) $request->input('password')
        );

        if (! $result['ok']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'status' => $result['status'],
                    'message' => $result['message'],
                ], 422);
            }

            if ($request->hasSession()) {
                $request->session()->forget([self::SESSION_VERIFIED_KEY, self::SESSION_CHALLENGE_KEY]);
            }

            return redirect()
                ->route('password.request')
                ->withErrors(['identifier' => $result['message']]);
        }

        if ($request->hasSession()) {
            $request->session()->forget([self::SESSION_VERIFIED_KEY, self::SESSION_CHALLENGE_KEY]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'status' => 'reset_completed',
                'message' => $result['message'],
            ], 200);
        }

        return redirect()
            ->route('login')
            ->with('status', $result['message']);
    }

    /**
     * Show the forced password change page when user->must_change_password is true.
     */
    public function showForceChangeForm(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        $enforcer = app(SecurityPolicyEnforcer::class);
        if (! $user instanceof User || (! (bool) $user->must_change_password && ! $enforcer->isPasswordExpired($user))) {
            return redirect()->to((string) config('platform.home_redirect', '/dashboard'));
        }

        return view('auth.force-password-change', [
            'user' => $user,
        ]);
    }

    /**
     * Update password for a user flagged with must_change_password or expired password.
     */
    public function updateForcedPassword(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return redirect()->route('login');
        }

        $request->validate([
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => $this->passwordRules(),
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
        ]);

        $plainPassword = (string) $request->input('password');
        $enforcer = app(SecurityPolicyEnforcer::class);
        if ($enforcer->isPasswordInHistory($user, $plainPassword)) {
            return back()->withErrors([
                'password' => 'Kata sandi baru tidak boleh sama dengan riwayat kata sandi sebelumnya.',
            ]);
        }

        $hashed = Hash::make($plainPassword);
        $updates = [
            'password' => $hashed,
            'must_change_password' => false,
        ];
        if (Schema::hasColumn('users', 'password_changed_at')) {
            $updates['password_changed_at'] = now();
        }
        $user->forceFill($updates)->save();

        $enforcer->recordPasswordHistory($user, $hashed);

        $currentSessionId = $request->hasSession() ? $request->session()->getId() : null;
        $this->sessionInvalidator->invalidateOnCredentialChange($user, $currentSessionId);

        if ($request->hasSession()) {
            $guard = (string) config('jetstream.guard', config('auth.defaults.guard', 'web'));
            $request->session()->put('password_hash_'.$guard, $user->getAuthPassword());
            $request->session()->regenerate();
        }

        return redirect()
            ->to((string) config('platform.home_redirect', '/dashboard'))
            ->with('status', 'Kata sandi baru berhasil disimpan.');
    }
}
