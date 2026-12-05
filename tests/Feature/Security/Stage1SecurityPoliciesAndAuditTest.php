<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Actions\Fortify\UpdateUserPassword;
use App\Models\Iam\IamSetting;
use App\Models\Notification;
use App\Models\User;
use App\Models\WebSettings;
use App\Platform\Audit\AuditIntegrityVerifier;
use App\Platform\Audit\RecordAuditEventJob;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Auth\OtpChallengeService;
use App\Platform\Security\FirewallService;
use App\Platform\Security\SecurityPolicyEnforcer;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Events\Login;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class Stage1SecurityPoliciesAndAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->superAdmin = User::factory()->create([
            'status_account' => 1,
            'email_verified_at' => now(),
            'password' => Hash::make('InitialPass!2026'),
            'password_changed_at' => now(),
        ]);
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);

        $this->regularUser = User::factory()->create([
            'status_account' => 1,
            'email_verified_at' => now(),
            'password' => Hash::make('UserInitial!2026'),
            'password_changed_at' => now(),
        ]);
        $this->regularUser->syncRoles(['USER']);
    }

    public function test_password_history_blocks_reusing_recent_passwords(): void
    {
        IamSetting::set('iam.security.password_history_count', 3, 'integer', 'security');
        app(SecurityPolicyEnforcer::class)->clearMemo();

        $this->actingAs($this->regularUser);
        $updater = app(UpdateUserPassword::class);

        // First change succeeds and records old hash in password_histories
        $updater->update($this->regularUser, [
            'current_password' => 'UserInitial!2026',
            'password' => 'RotatedPass!2026',
            'password_confirmation' => 'RotatedPass!2026',
        ]);

        $this->assertGreaterThanOrEqual(1, DB::table('password_histories')->where('user_id', $this->regularUser->id)->count());

        // Attempting to change back to UserInitial!2026 must fail validation
        $this->expectException(ValidationException::class);

        $freshUser = $this->regularUser->fresh();
        $this->actingAs($freshUser);
        $updater->update($freshUser, [
            'current_password' => 'RotatedPass!2026',
            'password' => 'UserInitial!2026',
            'password_confirmation' => 'UserInitial!2026',
        ]);
    }

    public function test_password_expiry_days_redirects_expired_user_to_force_change_password(): void
    {
        IamSetting::set('iam.security.password_expiry_days', 30, 'integer', 'security');
        app(SecurityPolicyEnforcer::class)->clearMemo();

        $this->regularUser->forceFill([
            'password_changed_at' => now()->subDays(45),
        ])->save();

        $this->actingAs($this->regularUser)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('auth.password.force'));
    }

    public function test_require_2fa_redirects_user_without_confirmed_2fa_to_profile_security(): void
    {
        IamSetting::set('iam.security.require_2fa', true, 'boolean', 'security');
        app(SecurityPolicyEnforcer::class)->clearMemo();

        $this->regularUser->forceFill([
            'two_factor_confirmed_at' => null,
        ])->save();

        $response = $this->actingAs($this->regularUser)
            ->get(route('admin.dashboard'));

        $response->assertRedirect();
        $this->assertStringContainsString('/profile', (string) $response->headers->get('Location'));
    }

    public function test_ip_whitelist_blocks_non_whitelisted_ip_on_system_routes(): void
    {
        IamSetting::set('iam.security.ip_whitelist_enabled', true, 'boolean', 'security');
        IamSetting::set('iam.security.ip_whitelist', '10.99.88.77', 'string', 'security');
        app(SecurityPolicyEnforcer::class)->clearMemo();

        // Request from non-whitelisted IP -> 403
        $this->actingAs($this->superAdmin)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.55'])
            ->get(route('admin.system.audit.index'))
            ->assertForbidden();

        // Request from whitelisted IP -> 200
        $this->actingAs($this->superAdmin)
            ->withServerVariables(['REMOTE_ADDR' => '10.99.88.77'])
            ->get(route('admin.system.audit.index'))
            ->assertOk();
    }

    public function test_session_timeout_and_strict_session_ip_invalidate_web_session(): void
    {
        IamSetting::set('iam.security.session_timeout_minutes', 15, 'integer', 'security');
        IamSetting::set('iam.security.strict_session_ip', true, 'boolean', 'security');
        app(SecurityPolicyEnforcer::class)->clearMemo();

        // Expired idle timestamp -> redirected to login
        $this->actingAs($this->regularUser)
            ->withSession([
                '_security_last_activity' => now()->subMinutes(20)->timestamp,
                '_security_ip' => '127.0.0.1',
            ])
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();

        // IP mismatch under strict_session_ip -> redirected to login
        $this->actingAs($this->regularUser)
            ->withSession([
                '_security_last_activity' => now()->timestamp,
                '_security_ip' => '198.51.100.10',
            ])
            ->withServerVariables(['REMOTE_ADDR' => '198.51.100.99'])
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_email_verification_is_enforced_dynamically_when_setting_enabled(): void
    {
        $unverified = User::factory()->unverified()->create([
            'status_account' => 1,
            'password_changed_at' => now(),
        ]);
        $unverified->syncRoles(['USER']);

        // Disabled -> allowed
        IamSetting::set('auth.email_verification_required', false, 'boolean', 'security');
        app(SecurityPolicyEnforcer::class)->clearMemo();

        $this->actingAs($unverified)
            ->get(route('admin.dashboard'))
            ->assertOk();

        // Enabled -> redirected to verification notice
        IamSetting::set('auth.email_verification_required', true, 'boolean', 'security');
        app(SecurityPolicyEnforcer::class)->clearMemo();

        $this->actingAs($unverified)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_login_alert_notification_creates_notification_and_auth_audit_entry(): void
    {
        IamSetting::set('iam.security.login_alert_notification', true, 'boolean', 'security');
        app(SecurityPolicyEnforcer::class)->clearMemo();

        Event::dispatch(new Login('web', $this->regularUser, false));

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->regularUser->id,
            'type' => 'user',
        ]);

        $this->assertTrue(
            SystemAuditLog::where('stream', SystemAuditLog::STREAM_AUTH)
                ->where('actor_id', $this->regularUser->id)
                ->exists()
        );
    }

    public function test_otp_verify_returns_uniform_errors_for_real_and_unknown_challenges(): void
    {
        $service = app(OtpChallengeService::class);
        $issued = $service->requestOtp($this->regularUser->email, 'email', '127.0.0.1');

        $realWrong = $service->verifyOtp((string) $issued['challenge_id'], '000000', '127.0.0.1');
        $fakeWrong = $service->verifyOtp('nonexistent-challenge-'.str_repeat('a', 16), '000000', '127.0.0.1');

        $this->assertFalse($realWrong['ok']);
        $this->assertFalse($fakeWrong['ok']);
        $this->assertSame($realWrong['reason'] ?? null, $fakeWrong['reason'] ?? null);
        $this->assertArrayNotHasKey('remaining_attempts', $realWrong);
        $this->assertArrayNotHasKey('remaining_attempts', $fakeWrong);
    }

    public function test_firewall_inspects_sqli_payloads_on_registered_routes(): void
    {
        WebSettings::set('firewall_enabled', 'true');
        SecurityPolicyEnforcer::invalidateCache();

        $request = Request::create('/login?q=1+UNION+SELECT+password+FROM+users', 'GET', [], [], [], [
            'REMOTE_ADDR' => '198.51.100.77',
            'HTTP_USER_AGENT' => 'Mozilla/5.0',
        ]);

        $firewall = app(FirewallService::class);
        $blocked = $firewall->recordHitAndCheckRateLimit($request);

        $this->assertNotNull($blocked);
    }

    public function test_audit_integrity_verifier_detects_prefix_deletion(): void
    {
        $partition = now()->format('Y-m');
        $logger = app(UnifiedAuditLogger::class);

        $logger->log(
            stream: SystemAuditLog::STREAM_AUTH,
            action: 'test.prefix.1',
            actor: $this->superAdmin,
            metadata: ['note' => 'First record']
        );
        $logger->log(
            stream: SystemAuditLog::STREAM_AUTH,
            action: 'test.prefix.2',
            actor: $this->superAdmin,
            metadata: ['note' => 'Second record']
        );

        $logs = SystemAuditLog::where('partition_key', $partition)
            ->orderBy('chain_seq', 'asc')
            ->get();
        $this->assertGreaterThanOrEqual(2, $logs->count());
        $first = $logs->first();
        $second = $logs->skip(1)->first();

        $verifier = app(AuditIntegrityVerifier::class);
        $this->assertTrue($verifier->verify($partition)['valid']);

        // Simulate attacker deleting the leading chain_seq = 1 row directly in DB
        SystemAuditLog::withoutImmutabilityForArchive(function () use ($first): void {
            SystemAuditLog::whereKey($first->id)->delete();
        });

        $result = $verifier->verify($partition);
        $this->assertFalse($result['valid']);
        $this->assertSame((int) $second->id, $result['corrupted_id']);
        $this->assertStringContainsString('Missing leading audit chain entries', (string) $result['reason']);
    }

    public function test_record_audit_event_job_rethrows_lock_timeout_exception(): void
    {
        $lockMock = Mockery::mock();
        $lockMock->shouldReceive('block')
            ->once()
            ->andThrow(new LockTimeoutException('Lock timed out'));

        Cache::shouldReceive('lock')
            ->once()
            ->andReturn($lockMock);

        $job = new RecordAuditEventJob([
            'stream' => SystemAuditLog::STREAM_SYSTEM,
            'event' => 'test.lock.timeout',
            'description' => 'Should rethrow on lock timeout',
            'partition_key' => now()->format('Y-m'),
        ]);

        $this->expectException(LockTimeoutException::class);
        $job->handle();
    }

    public function test_audit_hmac_secret_throws_in_production_when_unset(): void
    {
        Config::set('platform.audit.hmac_secret', '');
        Config::set('app.key', '');

        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->expectException(RuntimeException::class);
            SystemAuditLog::hmacSecret();
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
