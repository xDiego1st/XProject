<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Mail\OtpChallengeMail;
use App\Models\Iam\IamSetting;
use App\Models\Role;
use App\Models\User;
use App\Models\WebSettings;
use App\Platform\Auth\AuthenticateAttemptGuard;
use App\Platform\Auth\Models\PasswordResetOtp;
use App\Platform\Auth\OtpChallengeService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AuthHardeningAndOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_centered_card_auth_views_render_cleanly_with_sanitized_notice(): void
    {
        WebSettings::set('login_notice_enabled', '1', 'boolean', 'auth', true);
        WebSettings::set('login_notice_title', 'Informasi Resmi', 'string', 'auth', true);
        WebSettings::set(
            'login_notice_message',
            '<p>Selamat datang.</p><script>alert("xss")</script>',
            'string',
            'auth',
            true
        );

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('auth-card')
            ->assertSee('Selamat datang.')
            ->assertDontSee('<script>alert("xss")</script>', false);

        $this->get(route('password.request'))->assertOk()->assertSee('auth-card');

        $user = User::factory()->create(['must_change_password' => true]);
        $this->actingAs($user)
            ->get(route('auth.password.force'))
            ->assertOk()
            ->assertSee('auth-card');
    }

    public function test_authenticate_attempt_guard_rejects_inactive_and_locked_accounts_across_web_and_api(): void
    {
        $inactive = User::factory()->create(['status_account' => 0]);
        $locked = User::factory()->create(['locked_until' => now()->addMinutes(30)]);

        $this->post('/login', ['email' => $inactive->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => $locked->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->postJson('/api/login', ['email' => $inactive->email, 'password' => 'password'])
            ->assertStatus(401)
            ->assertJson(['success' => false]);

        $this->postJson('/api/login', ['email' => $locked->email, 'password' => 'password'])
            ->assertStatus(401)
            ->assertJson(['success' => false]);
    }

    public function test_active_session_is_terminated_immediately_when_account_is_deactivated(): void
    {
        $user = User::factory()->create(['status_account' => 1]);
        $this->actingAs($user);

        $user->forceFill(['status_account' => 0])->save();

        $response = $this->get(route('auth.password.force'));
        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_must_change_password_redirects_to_force_change_flow_and_clears_flag_on_update(): void
    {
        $user = User::factory()->create([
            'must_change_password' => true,
            'status_account' => 1,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('auth.password.force'));

        $this->actingAs($user)
            ->post(route('auth.password.force.update'), [
                'current_password' => 'password',
                'password' => 'NewStr0ngP@ssword!',
                'password_confirmation' => 'NewStr0ngP@ssword!',
            ])
            ->assertRedirect(config('platform.home_redirect', '/dashboard'));

        $this->assertFalse((bool) $user->fresh()->must_change_password);
        $this->assertTrue(Hash::check('NewStr0ngP@ssword!', (string) $user->fresh()->password));
    }

    public function test_registration_toggle_respects_iam_setting_and_assigns_default_role(): void
    {
        $this->get('/register')->assertStatus(404);
        $this->post('/register', [
            'name' => 'Blocked Registration',
            'email' => 'blocked-reg@example.test',
            'password' => 'Str0ngPass!2026',
            'password_confirmation' => 'Str0ngPass!2026',
        ])->assertStatus(404);

        // Explicit IamSetting false overrides config true
        config(['platform.auth.registration_enabled' => true]);
        IamSetting::set('auth.registration_enabled', 'false', 'boolean', 'auth');
        $this->get('/register')->assertStatus(404);

        Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web'], ['level' => 10]);
        IamSetting::set('auth.registration_enabled', 'true', 'boolean', 'auth');
        IamSetting::set('iam.default_role', 'USER', 'string', 'general');

        $this->get('/register')->assertOk()->assertSee('auth-card');

        $response = $this->post('/register', [
            'name' => 'Test User Registration',
            'email' => 'new-registered@example.test',
            'password' => 'Str0ngPass!2026',
            'password_confirmation' => 'Str0ngPass!2026',
            'terms' => 'on',
        ]);

        $response->assertRedirect(config('platform.home_redirect', '/dashboard'));

        $created = User::where('email', 'new-registered@example.test')->first();
        $this->assertNotNull($created);
        $this->assertTrue($created->hasRole('USER'));
    }

    public function test_otp_challenge_service_enforces_anti_enumeration_email_queue_whatsapp_skip_and_session_invalidation(): void
    {
        Mail::fake();
        config(['waku.api_key' => '']);

        $user = User::factory()->create([
            'email' => 'otp-user@example.test',
            'phone_e164' => '+6281234567890',
            'status_account' => 1,
        ]);

        $user->createToken('mobile-device');
        DB::table('sessions')->insert([
            'id' => Str::random(40),
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        $registeredResp = $this->postJson(route('password.otp.send'), [
            'identifier' => $user->email,
            'channel' => 'email',
        ]);
        $unknownResp = $this->postJson(route('password.otp.send'), [
            'identifier' => 'nobody-here@example.test',
            'channel' => 'email',
        ]);

        $registeredResp->assertOk();
        $unknownResp->assertOk();
        $this->assertSame(
            $registeredResp->json('message'),
            $unknownResp->json('message')
        );

        Mail::assertQueued(OtpChallengeMail::class, 1);

        // WhatsApp channel with empty WAKU API key must skip gracefully without crashing
        $waResp = $this->postJson(route('password.otp.send'), [
            'identifier' => $user->phone_e164,
            'channel' => 'whatsapp',
        ]);
        $waResp->assertOk();

        // Now test OTP verify + consume + session/token invalidation via service
        $otpService = app(OtpChallengeService::class);
        $challenge = $otpService->requestOtp($user->email, 'email', '127.0.0.1');
        $record = PasswordResetOtp::where('challenge_id', $challenge['challenge_id'])->firstOrFail();

        $knownOtp = '654321';
        $record->forceFill(['otp_hash' => Hash::make($knownOtp)])->save();

        // Wrong OTP decrements attempts
        $badVerify = $otpService->verifyOtp($record->challenge_id, '000000', '127.0.0.1');
        $this->assertFalse($badVerify['ok']);
        $this->assertSame(1, $record->fresh()->attempts);

        // Valid OTP issues single-use reset token
        $goodVerify = $otpService->verifyOtp($record->challenge_id, $knownOtp, '127.0.0.1');
        $this->assertTrue($goodVerify['ok']);
        $this->assertNotEmpty($goodVerify['reset_token']);

        // Consuming token updates password and revokes all sessions & Sanctum tokens
        $consumed = $otpService->consumeAndResetPassword(
            $record->challenge_id,
            $goodVerify['reset_token'],
            'UpdatedP@ssword2026!'
        );
        $this->assertTrue($consumed['ok']);
        $this->assertTrue(Hash::check('UpdatedP@ssword2026!', (string) $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
    }

    public function test_user_activity_throttles_last_seen_updates_and_sanctum_prune_is_scheduled(): void
    {
        Cache::flush();
        $user = User::factory()->create(['last_seen' => null]);
        $this->actingAs($user);

        DB::enableQueryLog();
        for ($i = 0; $i < 10; $i++) {
            $this->get(route('login'));
        }
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $lastSeenUpdates = array_filter(
            $queries,
            static fn (array $q): bool => str_contains(strtolower($q['query']), 'update')
                && str_contains(strtolower($q['query']), 'last_seen')
        );

        $this->assertLessThanOrEqual(1, count($lastSeenUpdates));

        $events = collect(app(Schedule::class)->events())
            ->map(static fn ($event): string => (string) ($event->command ?? ''));

        $this->assertTrue(
            $events->contains(static fn (string $cmd): bool => str_contains($cmd, 'sanctum:prune-expired --hours=24'))
        );
    }

    public function test_remaining_auth_views_and_notice_ack_180_day_cookie_and_email_verification_toggle(): void
    {
        $ack = $this->post('/notice/ack', ['version' => 'v3-test']);
        $ack->assertOk()->assertJson(['ok' => true]);
        $ack->assertCookie('login_notice_seen', 'v3-test');

        $cookies = $ack->headers->getCookies();
        $noticeCookie = collect($cookies)->first(static fn ($c): bool => $c->getName() === 'login_notice_seen');
        $this->assertNotNull($noticeCookie);
        $this->assertGreaterThan(time() + (179 * 86400), $noticeCookie->getExpiresTime());

        // Verify-OTP view renders in uniform centered card when challenge session exists
        $this->withSession([
            'auth_otp_password_reset_challenge' => [
                'challenge_id' => (string) Str::uuid(),
                'channel' => 'email',
            ],
        ])->get(route('password.otp.verify.view'))->assertOk()->assertSee('auth-card');

        // Reset-password view renders in uniform centered card
        $this->get('/reset-password/dummy-token?email=test@example.test')
            ->assertOk()
            ->assertSee('auth-card');

        // Two-factor challenge view renders in uniform centered card
        $user = User::factory()->create(['status_account' => 1]);
        $this->withSession(['login.id' => $user->id])
            ->get('/two-factor-challenge')
            ->assertOk()
            ->assertSee('auth-card');

        // Email verification toggle: disabled allows unverified user, enabled redirects unverified & allows verified
        IamSetting::set('auth.email_verification_required', 'false', 'boolean', 'auth');
        $unverified = User::factory()->unverified()->create(['status_account' => 1]);
        $this->actingAs($unverified)
            ->get('/dashboard')
            ->assertOk();

        IamSetting::set('auth.email_verification_required', 'true', 'boolean', 'auth');
        $this->actingAs($unverified)
            ->get('/dashboard')
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($unverified)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('auth-card');

        $verified = User::factory()->create(['status_account' => 1, 'email_verified_at' => now()]);
        $this->actingAs($verified)
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_failed_login_attempts_trigger_lockout_and_anti_enumeration_messages_match(): void
    {
        Cache::flush();
        IamSetting::set('security.max_login_attempts', '3', 'integer', 'security');
        IamSetting::set('security.lockout_duration_minutes', '15', 'integer', 'security');

        $active = User::factory()->create(['status_account' => 1]);
        $inactive = User::factory()->create(['status_account' => 0]);

        $wrongPassApi = $this->postJson('/api/login', [
            'email' => $active->email,
            'password' => 'WrongPass123!',
        ])->assertStatus(401);

        $inactiveApi = $this->postJson('/api/login', [
            'email' => $inactive->email,
            'password' => 'password',
        ])->assertStatus(401);

        $this->assertSame(AuthenticateAttemptGuard::GENERIC_FAILURE_MESSAGE, $wrongPassApi->json('message'));
        $this->assertSame($wrongPassApi->json('message'), $inactiveApi->json('message'));

        // Two more failed attempts hit threshold (3) and lock account
        $this->postJson('/api/login', ['email' => $active->email, 'password' => 'WrongPass123!'])->assertStatus(401);
        $this->postJson('/api/login', ['email' => $active->email, 'password' => 'WrongPass123!'])->assertStatus(401);

        $active->refresh();
        $this->assertNotNull($active->locked_until);
        $this->assertTrue($active->locked_until->isFuture());

        // Correct password is now rejected on both Web and API while locked
        $this->post('/login', ['email' => $active->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->postJson('/api/login', ['email' => $active->email, 'password' => 'password'])
            ->assertStatus(401)
            ->assertJson(['success' => false, 'message' => AuthenticateAttemptGuard::GENERIC_FAILURE_MESSAGE]);
    }

    public function test_two_factor_totp_challenge_login_flow_rejects_invalid_and_accepts_valid_code(): void
    {
        $provider = app(TwoFactorAuthenticationProvider::class);
        $plainSecret = $provider->generateSecretKey();

        $user = User::factory()->create([
            'status_account' => 1,
            'two_factor_secret' => encrypt($plainSecret),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1', 'recovery-code-2'])),
            'two_factor_confirmed_at' => now(),
        ]);

        // Initial login redirects to two-factor challenge without authenticating yet
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();

        // Invalid TOTP fails
        $this->post('/two-factor-challenge', [
            'code' => '000000',
        ])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();

        // Valid TOTP authenticates and redirects to dashboard
        $validOtp = app(Google2FA::class)->getCurrentOtp($plainSecret);
        $this->post('/two-factor-challenge', [
            'code' => $validOtp,
        ])->assertRedirect(config('platform.home_redirect', '/dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_otp_http_reset_flow_updates_password_and_revokes_sessions_and_sanctum_tokens(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'http-otp@example.test',
            'status_account' => 1,
        ]);
        $user->createToken('web-client');
        DB::table('sessions')->insert([
            'id' => Str::random(40),
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('session-payload'),
            'last_activity' => time(),
        ]);

        $sendResp = $this->postJson(route('password.otp.send'), [
            'identifier' => $user->email,
            'channel' => 'email',
        ])->assertOk();

        $challengeId = (string) $sendResp->json('challenge_id');
        $record = PasswordResetOtp::where('challenge_id', $challengeId)->firstOrFail();
        $record->forceFill(['otp_hash' => Hash::make('246810')])->save();

        $verifyResp = $this->postJson(route('password.otp.verify'), [
            'challenge_id' => $challengeId,
            'otp' => '246810',
        ])->assertOk()->assertJson(['ok' => true, 'status' => 'verified']);

        $resetToken = (string) $verifyResp->json('reset_token');

        $this->postJson(route('password.otp.reset'), [
            'challenge_id' => $challengeId,
            'reset_token' => $resetToken,
            'password' => 'ResetHttpP@ss2026!',
            'password_confirmation' => 'ResetHttpP@ss2026!',
        ])->assertOk()->assertJson(['ok' => true, 'status' => 'reset_completed']);

        $this->assertTrue(Hash::check('ResetHttpP@ss2026!', (string) $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
    }

    public function test_otp_max_attempts_exhaustion_consumes_challenge_and_sanctum_token_revoked_when_deactivated(): void
    {
        $user = User::factory()->create([
            'email' => 'exhaust@example.test',
            'status_account' => 1,
        ]);

        // Active Sanctum token rejected & revoked when user is deactivated
        $loginRes = $this->postJson('/api/login', [
            'email' => $user->username,
            'password' => 'password',
        ])->assertOk();
        $token = (string) $loginRes->json('token');
        $this->assertNotSame('', $token);

        $user->forceFill(['status_account' => 0])->save();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/profile/detail')
            ->assertStatus(401);
        $this->assertSame(0, $user->fresh()->tokens()->count());

        // Re-enable user and test OTP max_attempts exhaustion
        $user->forceFill(['status_account' => 1])->save();
        config(['platform.auth.otp_max_attempts' => 2]);

        $otpService = app(OtpChallengeService::class);
        $challenge = $otpService->requestOtp($user->email, 'email', '127.0.0.1');
        $record = PasswordResetOtp::where('challenge_id', $challenge['challenge_id'])->firstOrFail();

        $otpService->verifyOtp($record->challenge_id, '111111', '127.0.0.1');
        $second = $otpService->verifyOtp($record->challenge_id, '222222', '127.0.0.1');

        $this->assertFalse($second['ok']);
        $this->assertSame('max_attempts', $second['status']);
        $this->assertNotNull($record->fresh()->consumed_at);
    }
}
