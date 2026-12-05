<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Http\Controllers\Api\Security\CspViolationReportController;
use App\Livewire\Modals\ModalSecurityOtp;
use App\Livewire\System\DeviceManagement\DeviceList;
use App\Livewire\System\Iam\IamSecuritySetting;
use App\Livewire\System\SecurityCenter;
use App\Mail\ActionVerificationOtpMail;
use App\Models\Iam\IamSetting;
use App\Models\Iam\IamUserOverride;
use App\Models\System\IpBlacklist;
use App\Models\System\SystemAuditLog;
use App\Models\User;
use App\Platform\Iam\SudoModeService;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\Security\EncryptedFieldService;
use App\Platform\Security\SecurityPolicyEnforcer;
use App\Services\System\FirewallService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SecurityCenterAndCryptoTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $admin;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        SecurityPolicyEnforcer::invalidateCache();
        app(UnifiedAuthorizationService::class)->invalidateAllCache();

        $this->superAdmin = User::factory()->create([
            'status_account' => 1,
            'password' => Hash::make('SuperStr0ng!Pass'),
        ]);
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);

        $this->admin = User::factory()->create([
            'status_account' => 1,
            'password' => Hash::make('AdminStr0ng!Pass'),
        ]);
        $this->admin->syncRoles(['ADMIN']);

        $this->regularUser = User::factory()->create([
            'status_account' => 1,
            'password' => Hash::make('UserStr0ng!Pass'),
        ]);
        $this->regularUser->syncRoles(['USER']);
    }

    public function test_iam_setting_enforces_password_complexity_and_login_lockout_at_runtime(): void
    {
        IamSetting::set('auth.registration_enabled', 'true', 'boolean', 'auth');
        IamSetting::set('iam.security.min_password_length', '12', 'integer', 'security');
        IamSetting::set('iam.security.require_uppercase', '1', 'boolean', 'security');
        IamSetting::set('iam.security.require_numeric', '1', 'boolean', 'security');
        IamSetting::set('iam.security.require_special_char', '1', 'boolean', 'security');
        IamSetting::set('iam.security.max_login_attempts', '3', 'integer', 'security');
        IamSetting::set('iam.security.lockout_minutes', '20', 'integer', 'security');
        SecurityPolicyEnforcer::invalidateCache();

        // Weak password is rejected with HTTP 422 JSON validation error
        $this->postJson('/register', [
            'name' => 'Weak Password User',
            'email' => 'weak@example.test',
            'password' => 'weakpass',
            'password_confirmation' => 'weakpass',
            'terms' => 'on',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        // Strong password meeting 12+ chars, mixed case, numeric, special char succeeds
        $this->postJson('/register', [
            'name' => 'Strong Password User',
            'email' => 'strong@example.test',
            'password' => 'Str0ng!Pass2026',
            'password_confirmation' => 'Str0ng!Pass2026',
            'terms' => 'on',
        ])->assertStatus(201);

        // Log out registered session before testing login lockout
        Auth::guard('web')->logout();
        session()->invalidate();

        // Enforce max_login_attempts = 3 -> locks user's locked_until column
        $target = User::factory()->create([
            'status_account' => 1,
            'password' => Hash::make('ValidPass!123'),
            'locked_until' => null,
        ]);

        for ($i = 0; $i < 3; $i++) {
            $this->post('/login', [
                'email' => $target->email,
                'password' => 'WrongPassword!',
            ])->assertSessionHasErrors('email');
        }

        $target->refresh();
        $this->assertNotNull($target->locked_until);
        $this->assertTrue($target->locked_until->isFuture());

        // Even valid credentials must be rejected while locked_until is in the future
        $this->post('/login', [
            'email' => $target->email,
            'password' => 'ValidPass!123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_firewall_block_ip_immediately_invalidates_cache_and_blocks_next_request(): void
    {
        $firewall = app(FirewallService::class);
        $attackerIp = '198.51.100.77';

        // Warm cache as non-blocked first
        $initialStatus = $firewall->checkIpStatus($attackerIp);
        $this->assertFalse($initialStatus['blocked']);
        $this->assertTrue(Cache::has('ip_blacklist_state_'.$attackerIp));

        // Block IP via FirewallService::blockIp()
        $blocked = $firewall->blockIp(
            ipAddress: $attackerIp,
            reason: 'Automated penetration probe',
            blockedUntil: now()->addMinutes(15),
            createdBy: $this->superAdmin->id,
            source: 'manual',
        );

        $this->assertInstanceOf(IpBlacklist::class, $blocked);
        $this->assertFalse(Cache::has('ip_blacklist_state_'.$attackerIp));

        // Next HTTP request on the exact same second must be intercepted immediately
        $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
            ->getJson('/api/login')
            ->assertStatus(429)
            ->assertJson(['status' => 'blocked']);

        // Emergency allowlist IP (127.0.0.1) must never be blocked
        $this->assertNull($firewall->blockIp('127.0.0.1', 'Should not block loopback'));
    }

    public function test_anti_idor_prevents_lower_level_admin_from_terminating_super_admin_session(): void
    {
        $viewPerm = Permission::where('name', 'security.center.view')->firstOrFail();
        $sessionPerm = Permission::where('name', 'security.sessions.manage')->firstOrFail();

        IamUserOverride::create([
            'user_id' => $this->admin->id,
            'permission_id' => $viewPerm->id,
            'effect' => 'allow',
            'reason' => 'Test grant view',
            'granted_by' => $this->superAdmin->id,
            'is_active' => true,
        ]);
        IamUserOverride::create([
            'user_id' => $this->admin->id,
            'permission_id' => $sessionPerm->id,
            'effect' => 'allow',
            'reason' => 'Test grant sessions',
            'granted_by' => $this->superAdmin->id,
            'is_active' => true,
        ]);
        app(UnifiedAuthorizationService::class)->invalidateAllCache();

        $superSessionId = 'sess-super-'.Str::random(16);
        $userSessionId = 'sess-user-'.Str::random(16);

        DB::table('sessions')->insert([
            [
                'id' => $superSessionId,
                'user_id' => $this->superAdmin->id,
                'ip_address' => '10.10.0.1',
                'user_agent' => 'Mozilla/5.0 SuperAdmin',
                'payload' => base64_encode('super'),
                'last_activity' => time(),
            ],
            [
                'id' => $userSessionId,
                'user_id' => $this->regularUser->id,
                'ip_address' => '10.10.0.2',
                'user_agent' => 'Mozilla/5.0 RegularUser',
                'payload' => base64_encode('user'),
                'last_activity' => time(),
            ],
        ]);

        // ADMIN (level 80) attempting to terminate SUPER-ADMIN (level 100) session via SecurityCenter -> 403
        Livewire::actingAs($this->admin)
            ->test(SecurityCenter::class)
            ->call('executeTerminateSession', [
                'user_id' => $this->superAdmin->id,
                'session_id' => $superSessionId,
            ])
            ->assertForbidden();

        // Also via DeviceList -> 403
        Livewire::actingAs($this->admin)
            ->test(DeviceList::class)
            ->call('executeForceLogout', ['sessionId' => $superSessionId])
            ->assertForbidden();

        // SUPER-ADMIN session must remain untouched in DB
        $this->assertDatabaseHas('sessions', ['id' => $superSessionId, 'user_id' => $this->superAdmin->id]);

        // ADMIN CAN terminate lower-level USER session
        Livewire::actingAs($this->admin)
            ->test(DeviceList::class)
            ->call('executeForceLogout', ['sessionId' => $userSessionId])
            ->assertOk();

        $this->assertDatabaseMissing('sessions', ['id' => $userSessionId]);
    }

    public function test_modal_security_otp_ignores_client_email_and_enforces_five_attempt_limit(): void
    {
        Mail::fake();

        $component = Livewire::actingAs($this->superAdmin)
            ->test(ModalSecurityOtp::class)
            ->call('openModal', [
                'id' => 'action-77',
                'email' => 'attacker@evil.test',
                'callback_event' => 'confirmRestoreBackup',
            ]);

        // Must ONLY mail auth()->user()->email and NEVER attacker@evil.test
        Mail::assertQueued(ActionVerificationOtpMail::class, function (ActionVerificationOtpMail $mail): bool {
            return $mail->hasTo($this->superAdmin->email) && ! $mail->hasTo('attacker@evil.test');
        });
        Mail::assertNotQueued(ActionVerificationOtpMail::class, function (ActionVerificationOtpMail $mail): bool {
            return $mail->hasTo('attacker@evil.test');
        });

        // Set a known OTP hash to test 5-attempt lockout
        $knownOtp = '654321';
        $cacheKey = "sec_action_otp:{$this->superAdmin->id}:action-77";
        Cache::put($cacheKey, [
            'hash' => Hash::make($knownOtp),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10)->getTimestamp(),
            'user_id' => $this->superAdmin->id,
        ], now()->addMinutes(10));

        // 5 failed attempts invalidate the OTP
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $component->set('otp', '000000')
                ->call('submitOtp')
                ->assertHasErrors(['otp']);
        }

        $this->assertNull(Cache::get($cacheKey));

        // 6th attempt even with the previously valid OTP must fail because OTP was invalidated
        $component->set('otp', $knownOtp)
            ->call('submitOtp')
            ->assertHasErrors(['otp'])
            ->assertNotDispatched('confirmRestoreBackup');

        // Fresh OTP succeeds within limit
        Cache::put($cacheKey, [
            'hash' => Hash::make($knownOtp),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10)->getTimestamp(),
            'user_id' => $this->superAdmin->id,
        ], now()->addMinutes(10));

        $component->set('otp', $knownOtp)
            ->call('submitOtp')
            ->assertHasNoErrors()
            ->assertDispatched('confirmRestoreBackup');
    }

    public function test_security_headers_use_nonce_without_unsafe_inline_script_and_csp_report_truncates_payload(): void
    {
        Config::set('csp.enabled', true);
        Config::set('csp.report_only', false);

        $response = $this->get('/login');
        $response->assertSuccessful();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $cspHeader = (string) $response->headers->get('Content-Security-Policy');
        $nonce = (string) app('csp-nonce');

        $this->assertStringContainsString("'nonce-{$nonce}'", $cspHeader);

        // Extract script-src directive and ensure 'unsafe-inline' is absent
        preg_match('/script-src\s+([^;]+)/', $cspHeader, $matches);
        $scriptSrc = $matches[1] ?? '';
        $this->assertNotEmpty($scriptSrc);
        $this->assertStringNotContainsString("'unsafe-inline'", $scriptSrc);
        $this->assertStringNotContainsString('pekanbaru.go.id', strtolower($cspHeader));
        $this->assertStringNotContainsString('sidak', strtolower($cspHeader));
        $this->assertStringNotContainsString('selaras', strtolower($cspHeader));

        // Oversized > 2 KB payload to /api/csp-violations is truncated safely
        $hugePayload = json_encode([
            'csp-report' => [
                'document-uri' => 'https://xproject.test/dashboard',
                'violated-directive' => 'script-src',
                'blocked-uri' => str_repeat('https://evil.example/', 250),
            ],
        ]);
        $this->assertGreaterThan(CspViolationReportController::MAX_PAYLOAD_BYTES, strlen((string) $hugePayload));

        $this->call(
            'POST',
            '/api/csp-violations',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            $hugePayload
        )->assertNoContent();

        $auditLog = SystemAuditLog::query()
            ->where('stream', SystemAuditLog::STREAM_SECURITY)
            ->where('action', 'csp.violation')
            ->latest('id')
            ->first();

        $this->assertNotNull($auditLog);
        $this->assertTrue((bool) ($auditLog->metadata['truncated'] ?? false));
        $this->assertLessThanOrEqual(
            CspViolationReportController::MAX_PAYLOAD_BYTES,
            strlen((string) json_encode($auditLog->metadata))
        );
    }

    public function test_iam_security_setting_requires_ten_minute_sudo_mode(): void
    {
        // Without sudo mode active and no sudoPassword -> 403 Forbidden
        Livewire::actingAs($this->superAdmin)
            ->test(IamSecuritySetting::class)
            ->set('minPasswordLength', 12)
            ->call('saveSettings')
            ->assertForbidden();

        Livewire::actingAs($this->superAdmin)
            ->test(IamSecuritySetting::class)
            ->call('revokeAllSessions')
            ->assertForbidden();

        // Wrong sudoPassword adds validation error
        Livewire::actingAs($this->superAdmin)
            ->test(IamSecuritySetting::class)
            ->set('sudoPassword', 'WrongSudoPass')
            ->call('saveSettings')
            ->assertHasErrors(['sudoPassword']);

        // Activate 10-minute sudo mode -> saveSettings succeeds and invalidates cache
        $sudo = app(SudoModeService::class);
        $this->actingAs($this->superAdmin);
        $this->assertTrue($sudo->confirmWithPassword($this->superAdmin, 'SuperStr0ng!Pass'));

        Livewire::actingAs($this->superAdmin)
            ->test(IamSecuritySetting::class)
            ->set('minPasswordLength', 14)
            ->set('requireUppercase', true)
            ->set('requireNumeric', true)
            ->set('requireSpecialChar', true)
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertSame(14, app(SecurityPolicyEnforcer::class)->minPasswordLength());
    }

    public function test_encrypted_field_service_supports_aes_gcm_rotation_blind_index_iam_deny_and_audit(): void
    {
        Config::set('security.field_encryption.app_slug', 'xproject');
        Config::set('security.field_encryption.domains.customer_tax', [
            'active_version' => 'v1',
            'keys' => [
                'v1' => 'base64:'.base64_encode(random_bytes(32)),
                'v2' => 'base64:'.base64_encode(random_bytes(32)),
            ],
            'blind_index_active_version' => 'v1',
            'blind_index_keys' => [
                'v1' => 'base64:'.base64_encode(random_bytes(32)),
                'v2' => 'base64:'.base64_encode(random_bytes(32)),
            ],
        ]);

        $crypto = app(EncryptedFieldService::class);
        $crypto->clearKeyCache();

        $secretValue = 'TAX-ID-9988776655';
        $ciphertextV1 = $crypto->encrypt($secretValue, 'customer_tax');

        $this->assertNotNull($ciphertextV1);
        $this->assertStringStartsWith('enc:v1:v1:', $ciphertextV1);
        $this->assertSame($secretValue, $crypto->decrypt($ciphertextV1, 'customer_tax'));
        // Wrong AAD domain must fail closed (return null)
        $this->assertNull($crypto->decrypt($ciphertextV1, 'other_domain'));

        $v1BlindIndex = $crypto->blindIndex($secretValue, 'customer_tax');
        $this->assertNotNull($v1BlindIndex);

        // Rotate active version from v1 -> v2
        Config::set('security.field_encryption.domains.customer_tax.active_version', 'v2');
        Config::set('security.field_encryption.domains.customer_tax.blind_index_active_version', 'v2');

        $this->assertTrue($crypto->needsReEncryption($ciphertextV1, 'customer_tax'));
        // Old ciphertext v1 is still decryptable
        $this->assertSame($secretValue, $crypto->decrypt($ciphertextV1, 'customer_tax'));

        // Re-encrypt idempotently upgrades v1 -> v2
        $ciphertextV2 = $crypto->encryptIfNeeded($ciphertextV1, 'customer_tax');
        $this->assertNotNull($ciphertextV2);
        $this->assertStringStartsWith('enc:v1:v2:', $ciphertextV2);
        $this->assertFalse($crypto->needsReEncryption($ciphertextV2, 'customer_tax'));
        $this->assertSame($secretValue, $crypto->decrypt($ciphertextV2, 'customer_tax'));

        // Blind index lookup returns both v1 and v2 hashes
        $allHashes = $crypto->allBlindIndexes($secretValue, 'customer_tax');
        $this->assertContains($v1BlindIndex, $allHashes);
        $this->assertCount(2, $allHashes);

        // Key rotation via app.previous_keys (prev_0) remains decryptable
        $prevKey = 'base64:'.base64_encode(random_bytes(32));
        Config::set('app.previous_keys', [$prevKey]);
        $crypto->clearKeyCache();
        $prevCiphertext = $crypto->encrypt('PREV-KEY-SECRET', 'default', 'prev_0');
        $this->assertNotNull($prevCiphertext);
        $this->assertStringStartsWith('enc:v1:prev_0:', $prevCiphertext);
        $this->assertSame('PREV-KEY-SECRET', $crypto->decrypt($prevCiphertext, 'default'));

        // IAM permission & DENY override check for revealForUser() via UnifiedAuthorizationService
        $revealPerm = Permission::where('name', 'security.sensitive.reveal')->firstOrFail();
        $override = IamUserOverride::create([
            'user_id' => $this->admin->id,
            'permission_id' => $revealPerm->id,
            'effect' => 'allow',
            'reason' => 'Grant reveal permission for verification',
            'granted_by' => $this->superAdmin->id,
            'is_active' => true,
        ]);
        app(UnifiedAuthorizationService::class)->invalidateAllCache();

        $this->assertTrue($crypto->canReveal($this->admin));
        $revealed = $crypto->revealForUser($this->admin, $ciphertextV2, 'customer_tax', [
            'subject_type' => 'Customer',
            'subject_id' => '42',
            'field' => 'tax_id',
        ]);
        $this->assertSame($secretValue, $revealed);

        $this->assertDatabaseHas('system_audit_logs', [
            'stream' => SystemAuditLog::STREAM_SENSITIVE_ACCESS,
            'action' => 'sensitive_field.revealed',
            'actor_id' => $this->admin->id,
        ]);

        // Switch IAM override to DENY -> must block revealForUser()
        $override->update([
            'effect' => 'deny',
            'reason' => 'Sensitive access suspended',
        ]);
        app(UnifiedAuthorizationService::class)->invalidateAllCache();

        $this->assertFalse($crypto->canReveal($this->admin));

        $this->expectException(AuthorizationException::class);
        $crypto->revealForUser($this->admin, $ciphertextV2, 'customer_tax');
    }

    public function test_security_center_unlock_account_resets_locked_until_and_logs_audit(): void
    {
        $lockedUser = User::factory()->create([
            'status_account' => 1,
            'locked_until' => now()->addMinutes(45),
        ]);

        Livewire::actingAs($this->superAdmin)
            ->test(SecurityCenter::class)
            ->set('activeTab', 'accounts')
            ->assertSee($lockedUser->email)
            ->call('unlockAccount', $lockedUser->id)
            ->assertHasNoErrors();

        $this->assertNull($lockedUser->fresh()->locked_until);
        $this->assertDatabaseHas('system_audit_logs', [
            'stream' => SystemAuditLog::STREAM_SECURITY,
            'action' => 'account.unlocked',
            'subject_id' => (string) $lockedUser->id,
        ]);
    }

    public function test_all_18_iam_policies_ip_strike_threshold_and_real_posture_score_are_enforced(): void
    {
        $sudo = app(SudoModeService::class);
        $this->actingAs($this->superAdmin);
        $this->assertTrue($sudo->confirmWithPassword($this->superAdmin, 'SuperStr0ng!Pass'));

        Livewire::actingAs($this->superAdmin)
            ->test(IamSecuritySetting::class)
            ->set('require2fa', true)
            ->set('defaultUserRole', 'USER')
            ->set('rememberMeDays', 14)
            ->set('loginAlertNotification', true)
            ->set('passwordExpiryDays', 60)
            ->set('minPasswordLength', 12)
            ->set('requireUppercase', true)
            ->set('requireNumeric', true)
            ->set('requireSpecialChar', true)
            ->set('passwordHistoryCount', 5)
            ->set('maxLoginAttempts', 4)
            ->set('lockoutDurationMinutes', 30)
            ->set('autoBlockIp', true)
            ->set('sessionTimeoutMinutes', 45)
            ->set('singleSessionPerUser', true)
            ->set('strictSessionIp', true)
            ->set('ipWhitelistEnabled', true)
            ->set('ipWhitelist', "127.0.0.1\n198.51.100.10")
            ->call('saveSettings')
            ->assertHasNoErrors();

        IamSetting::set('iam.security.mandatory_2fa_roles', json_encode(['SUPER-ADMIN', 'ADMIN']), 'json', 'security');
        IamSetting::set('iam.security.ip_strike_threshold', '2', 'integer', 'security');
        IamSetting::set('iam.security.ip_block_duration_minutes', '15', 'integer', 'security');
        SecurityPolicyEnforcer::invalidateCache();

        $enforcer = app(SecurityPolicyEnforcer::class);
        $policies = $enforcer->allPolicies();

        $this->assertTrue($policies['require_2fa']);
        $this->assertSame(['SUPER-ADMIN', 'ADMIN'], $policies['mandatory_2fa_roles']);
        $this->assertSame('USER', $policies['default_user_role']);
        $this->assertSame(14, $policies['remember_me_days']);
        $this->assertTrue($policies['login_alert_notification']);
        $this->assertSame(60, $policies['password_expiry_days']);
        $this->assertSame(12, $policies['min_password_length']);
        $this->assertTrue($policies['require_uppercase']);
        $this->assertTrue($policies['require_numeric']);
        $this->assertTrue($policies['require_special_char']);
        $this->assertSame(5, $policies['password_history_count']);
        $this->assertSame(4, $policies['max_login_attempts']);
        $this->assertSame(30, $policies['lockout_minutes']);
        $this->assertTrue($policies['auto_block_ip']);
        $this->assertSame(45, $policies['session_timeout_minutes']);
        $this->assertTrue($policies['single_session']);
        $this->assertTrue($policies['strict_session_ip']);
        $this->assertTrue($policies['ip_whitelist_enabled']);
        $this->assertStringContainsString('198.51.100.10', $policies['ip_whitelist']);

        // Runtime enforcement checks for session, IP whitelist, and 2FA policies
        $this->assertTrue($enforcer->isTwoFactorRequiredForUser($this->admin));
        $this->assertTrue($enforcer->isIpAllowedForAdmin('198.51.100.10'));
        $this->assertFalse($enforcer->isIpAllowedForAdmin('203.0.113.99'));
        $this->assertFalse($enforcer->isSessionIpValid('10.0.0.1', '10.0.0.2'));
        $this->assertTrue($enforcer->isSessionExpired(now()->subMinutes(50)->getTimestamp()));
        $this->assertFalse($enforcer->isSessionExpired(now()->subMinutes(10)->getTimestamp()));

        // IP strike threshold enforcement via FirewallService
        $firewall = app(FirewallService::class);
        $strikeIp = '203.0.113.55';

        $firstStrike = $firewall->recordStrikeAndBlock($strikeIp, 'Probe 1');
        $this->assertTrue($firstStrike['blocked']);
        $this->assertSame('temporary', $firstStrike['type']);
        $this->assertSame(1, $firstStrike['strike_count']);

        $secondStrike = $firewall->recordStrikeAndBlock($strikeIp, 'Probe 2');
        $this->assertTrue($secondStrike['blocked']);
        $this->assertSame('permanent', $secondStrike['type']);
        $this->assertSame(2, $secondStrike['strike_count']);

        // Real Security Posture Score reacts to actual runtime config & IAM policy hardening
        Config::set('app.debug', false);
        Config::set('session.encrypt', true);
        Config::set('csp.enabled', true);
        Config::set('csp.report_only', false);
        Config::set('security.enabled', true);

        $hardenedPosture = $enforcer->computeSecurityPostureScore();
        $this->assertGreaterThanOrEqual(85, $hardenedPosture['score']);
        $this->assertSame('A+', $hardenedPosture['grade']);

        // Weakening runtime configuration visibly lowers the Security Posture Score and surfaces warnings
        Config::set('session.encrypt', false);
        Config::set('csp.enabled', false);
        Config::set('security.enabled', false);
        IamSetting::set('iam.security.require_2fa', '0', 'boolean', 'security');
        IamSetting::set('iam.security.mandatory_2fa_roles', '[]', 'json', 'security');
        SecurityPolicyEnforcer::invalidateCache();

        $weakPosture = $enforcer->computeSecurityPostureScore();
        $this->assertLessThan($hardenedPosture['score'], $weakPosture['score']);
        $this->assertNotEmpty($weakPosture['warnings']);
    }
}
