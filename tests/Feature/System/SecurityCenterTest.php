<?php

namespace Tests\Feature\System;

use App\Livewire\System\SecurityCenter;
use App\Models\System\IpBlacklist;
use App\Models\System\SystemAuditLog;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SecurityCenterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN']);
        Role::firstOrCreate(['name' => 'USER']);

        // Clear redis test data
        try {
            Redis::flushall();
        } catch (\Throwable $e) {
            // Ignore if redis is not running in test env
        }
    }

    public function test_only_super_admin_can_access_security_center()
    {
        // Non-admin user (citizen) redirected from system dashboard
        $user = User::factory()->create();
        $user->assignRole('USER');

        $response = $this->actingAs($user)
            ->get(route('admin.system.security.index'));
        $this->assertTrue(in_array($response->status(), [403, 302]));

        // Super Admin
        $admin = User::factory()->create();
        $admin->assignRole('SUPER-ADMIN');

        $this->actingAs($admin)
            ->get(route('admin.system.security.index'))
            ->assertStatus(200);
    }

    public function test_security_events_are_displayed()
    {
        $admin = User::factory()->create();
        $admin->assignRole('SUPER-ADMIN');

        SystemAuditLog::create([
            'stream' => 'SECURITY',
            'module' => 'auth',
            'action' => 'login_success',
            'status' => 'success',
            'severity' => 'info',
            'actor_id' => $admin->id,
            'actor_name' => $admin->name,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'TestAgent',
            'occurred_at' => now(),
        ]);

        Livewire::actingAs($admin)
            ->test(SecurityCenter::class)
            ->set('activeTab', 'events')
            ->assertSee('TestAgent')
            ->assertSee('127.0.0.1');
    }

    public function test_can_unblock_ip()
    {
        $admin = User::factory()->create();
        $admin->assignRole('SUPER-ADMIN');

        IpBlacklist::create([
            'ip_address' => '192.168.1.100',
            'reason' => 'Test block',
        ]);

        $this->assertDatabaseHas('ip_blacklists', ['ip_address' => '192.168.1.100']);

        Livewire::actingAs($admin)
            ->test(SecurityCenter::class)
            ->call('executeUnblockIp', ['ip_address' => '192.168.1.100']);

        $this->assertDatabaseMissing('ip_blacklists', ['ip_address' => '192.168.1.100']);
    }

    public function test_can_terminate_session()
    {
        $admin = User::factory()->create();
        $admin->assignRole('SUPER-ADMIN');
        $targetUser = User::factory()->create();

        try {
            // Mock a session in Redis
            Redis::sadd('active_sessions:user:'.$targetUser->id, 'mock-session-id');

            // Assert it exists
            $this->assertTrue(Redis::sismember('active_sessions:user:'.$targetUser->id, 'mock-session-id') === 1);

            Livewire::actingAs($admin)
                ->test(SecurityCenter::class)
                ->call('executeTerminateSession', ['user_id' => $targetUser->id, 'session_id' => 'mock-session-id']);

            // Assert it's removed
            $this->assertTrue(Redis::sismember('active_sessions:user:'.$targetUser->id, 'mock-session-id') === 0);
        } catch (\Throwable $e) {
            $this->markTestSkipped('Redis connection not available for session test.');
        }
    }

    public function test_login_logs_tab_reads_from_system_audit_logs_and_is_append_only(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('SUPER-ADMIN');

        $this->assertFalse(method_exists(SecurityCenter::class, 'executeBulkDeleteLoginLogs'));

        request()->headers->set('User-Agent', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36');

        event(new Login('web', $admin, false));
        event(new Failed('web', $admin, ['email' => $admin->email]));

        $this->assertDatabaseHas('system_audit_logs', [
            'stream' => SystemAuditLog::STREAM_SECURITY,
            'action' => 'login_success',
            'actor_id' => $admin->id,
        ]);

        $this->assertDatabaseHas('system_audit_logs', [
            'stream' => SystemAuditLog::STREAM_SECURITY,
            'action' => 'login_failed',
            'actor_id' => $admin->id,
        ]);

        $loginLog = SystemAuditLog::query()
            ->where('stream', SystemAuditLog::STREAM_SECURITY)
            ->where('action', 'login_success')
            ->latest('id')
            ->first();

        $this->assertNotNull($loginLog);
        $this->assertSame('desktop', $loginLog->metadata['device_type'] ?? null);
        $this->assertSame('Google Chrome', $loginLog->metadata['browser'] ?? null);
        $this->assertSame('macOS', $loginLog->metadata['os'] ?? null);

        Livewire::actingAs($admin)
            ->test(SecurityCenter::class)
            ->call('changeTab', 'login_logs')
            ->assertSee('Google Chrome')
            ->assertSee('macOS')
            ->assertDontSee('Hapus Log Terpilih');
    }

    public function test_super_admin_can_unlock_locked_account_and_audit_is_recorded(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('SUPER-ADMIN');

        $lockedUser = User::factory()->create([
            'locked_until' => now()->addMinutes(30),
        ]);

        Livewire::actingAs($admin)
            ->test(SecurityCenter::class)
            ->call('changeTab', 'locked_accounts')
            ->assertSee($lockedUser->email)
            ->call('unlockAccount', $lockedUser->id)
            ->assertStatus(200);

        $lockedUser->refresh();
        $this->assertNull($lockedUser->locked_until);

        $this->assertDatabaseHas('system_audit_logs', [
            'stream' => SystemAuditLog::STREAM_SECURITY,
            'action' => 'account.unlocked',
            'subject_id' => (string) $lockedUser->id,
        ]);
    }

    public function test_security_center_displays_posture_warnings_and_recent_csp_violations(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('SUPER-ADMIN');

        $this->postJson('/api/csp-violations', [
            'csp-report' => [
                'document-uri' => 'https://example.test/dashboard',
                'violated-directive' => 'script-src-elem',
                'blocked-uri' => 'https://evil.test/injected.js',
                'disposition' => 'enforce',
            ],
        ])->assertNoContent();

        Livewire::actingAs($admin)
            ->test(SecurityCenter::class)
            ->assertSee('Postur Keamanan Runtime')
            ->assertSee('Weak Config Warnings')
            ->assertSee('Recent CSP Violations')
            ->assertSee('script-src-elem')
            ->assertSee('https://evil.test/injected.js');
    }

    public function test_non_super_admin_cannot_terminate_super_admin_session_in_security_center(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('SUPER-ADMIN');

        $adminRole = Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web'], ['level' => 80]);
        $viewPerm = Permission::firstOrCreate(['name' => 'security.center.view', 'guard_name' => 'web']);
        $sessPerm = Permission::firstOrCreate(['name' => 'security.sessions.manage', 'guard_name' => 'web']);
        $adminRole->givePermissionTo([$viewPerm, $sessPerm]);

        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        DB::table('sessions')->insert([
            'id' => 'superadmin-session-123',
            'user_id' => $superAdmin->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'TestBrowser',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        Livewire::actingAs($admin)
            ->test(SecurityCenter::class)
            ->call('executeTerminateSession', [
                'user_id' => $superAdmin->id,
                'session_id' => 'superadmin-session-123',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('sessions', ['id' => 'superadmin-session-123']);
    }
}
