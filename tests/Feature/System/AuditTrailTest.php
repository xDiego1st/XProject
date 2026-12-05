<?php

declare(strict_types=1);

namespace Tests\Feature\System;

use App\Jobs\Tracked\ExportAuditLogsJob;
use App\Jobs\Tracked\JobProgress;
use App\Livewire\Platform\Audit\MyActivityLog;
use App\Livewire\Platform\Audit\UnifiedAuditExplorer;
use App\Models\User;
use App\Platform\Audit\ActivityLog;
use App\Platform\Audit\AuditableModel;
use App\Platform\Audit\AuditArchiveService;
use App\Platform\Audit\AuditIntegrityVerifier;
use App\Platform\Audit\AuditPiiRedactor;
use App\Platform\Audit\CorrelationContextMiddleware;
use App\Platform\Audit\RecordAuditEventJob;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use LogicException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuditTrailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_audit_explorer_requires_audit_logs_view_permission_or_super_admin(): void
    {
        $user = User::factory()->create(['status_account' => true]);
        $user->assignRole('USER');

        $response = $this->actingAs($user)
            ->get(route('admin.system.audit.index'));

        $this->assertTrue(in_array($response->status(), [403, 302], true));

        $auditorRole = Role::firstOrCreate(['name' => 'AUDITOR', 'guard_name' => 'web'], ['level' => 80]);
        $permView = Permission::firstOrCreate(['name' => 'audit.logs.view', 'guard_name' => 'web']);
        $permSysMenu = Permission::firstOrCreate(['name' => 'menu.system_center', 'guard_name' => 'web']);
        $auditorRole->givePermissionTo([$permView, $permSysMenu]);

        $auditor = User::factory()->create(['status_account' => true]);
        $auditor->assignRole($auditorRole);

        $this->actingAs($auditor)
            ->get(route('admin.system.audit.index'))
            ->assertOk();
    }

    public function test_super_admin_can_access_unified_audit_explorer_and_legacy_route_redirects(): void
    {
        $superAdmin = User::factory()->create(['status_account' => true]);
        $superAdmin->assignRole('SUPER-ADMIN');

        $this->actingAs($superAdmin)
            ->get(route('admin.system.audit.index'))
            ->assertOk()
            ->assertDontSee('clearLogs');

        $this->actingAs($superAdmin)
            ->get(route('admin.system.audit-trail.index'))
            ->assertOk();

        $this->actingAs($superAdmin)
            ->get(route('admin.iam.audit-logs.index'))
            ->assertOk()
            ->assertSee('Audit Log IAM');
    }

    public function test_unified_audit_explorer_has_no_clear_or_truncate_method(): void
    {
        $this->assertFalse(method_exists(UnifiedAuditExplorer::class, 'clearLogs'));
        $this->assertFalse(method_exists(UnifiedAuditExplorer::class, 'truncateLogs'));
        $this->assertFalse(method_exists(UnifiedAuditExplorer::class, 'deleteAll'));

        $superAdmin = User::factory()->create(['status_account' => true]);
        $superAdmin->assignRole('SUPER-ADMIN');

        Livewire::actingAs($superAdmin)
            ->test(UnifiedAuditExplorer::class)
            ->assertStatus(200)
            ->assertDontSee('Kosongkan Log')
            ->assertDontSee('Truncate');
    }

    public function test_pii_redactor_masks_passwords_tokens_secrets_otp_ciphertexts_and_model_redact_fields(): void
    {
        $redacted = AuditPiiRedactor::redact([
            'username' => 'jdoe',
            'password' => 'Secret123!',
            'current_password' => 'OldPass!',
            'api_token' => 'tok_live_abc',
            'client_secret' => 'sec_xyz',
            'otp_code' => '482910',
            'two_factor_secret' => 'BASE32SECRET',
            'recovery_codes' => ['code1', 'code2'],
            'national_id_cipher' => 'enc:v1:k1:abcdef',
            'nested' => [
                'access_token' => 'bearer-123',
                'custom_sensitive' => 'raw-pii-value',
            ],
        ], ['custom_sensitive']);

        $this->assertSame('jdoe', $redacted['username']);
        $this->assertSame(AuditPiiRedactor::REDACTED, $redacted['password']);
        $this->assertSame(AuditPiiRedactor::REDACTED, $redacted['current_password']);
        $this->assertSame(AuditPiiRedactor::REDACTED, $redacted['api_token']);
        $this->assertSame(AuditPiiRedactor::REDACTED, $redacted['client_secret']);
        $this->assertSame(AuditPiiRedactor::REDACTED, $redacted['otp_code']);
        $this->assertSame(AuditPiiRedactor::REDACTED, $redacted['two_factor_secret']);
        $this->assertSame(AuditPiiRedactor::REDACTED, $redacted['recovery_codes']);
        $this->assertSame(AuditPiiRedactor::REDACTED, $redacted['national_id_cipher']);
        $this->assertSame(AuditPiiRedactor::REDACTED, $redacted['nested']['access_token']);
        $this->assertSame(AuditPiiRedactor::REDACTED, $redacted['nested']['custom_sensitive']);
    }

    public function test_correlation_context_propagates_header_and_into_system_audit_logs(): void
    {
        $user = User::factory()->create(['status_account' => true]);
        $user->assignRole('SUPER-ADMIN');
        $correlationId = (string) Str::uuid();

        $response = $this->actingAs($user)
            ->withHeader(CorrelationContextMiddleware::HEADER_NAME, $correlationId)
            ->get(route('admin.account.my-activity'));

        $response->assertOk();
        $response->assertHeader(CorrelationContextMiddleware::HEADER_NAME, strtolower($correlationId));

        ActivityLog::record('invoice.approved', ['type' => 'Invoice', 'id' => '42', 'label' => 'INV-042'], [
            'amount' => 150000,
            'secret_key' => 'do-not-leak',
        ]);

        $this->assertDatabaseHas('system_audit_logs', [
            'correlation_id' => strtolower($correlationId),
            'stream' => SystemAuditLog::STREAM_USER_ACTIVITY,
            'action' => 'invoice.approved',
            'subject_id' => '42',
            'actor_id' => $user->id,
        ]);

        $row = SystemAuditLog::query()->where('action', 'invoice.approved')->latest('id')->first();
        $this->assertNotNull($row);
        $this->assertSame(AuditPiiRedactor::REDACTED, $row->metadata['secret_key'] ?? null);
    }

    public function test_system_audit_log_model_is_immutable_and_integrity_verifier_detects_tampering(): void
    {
        $actor = User::factory()->create(['status_account' => true]);
        $actor->assignRole('SUPER-ADMIN');

        UnifiedAuditLogger::recordSync(
            stream: SystemAuditLog::STREAM_SYSTEM,
            action: 'settings.updated',
            subject: $actor,
            oldValues: ['name' => 'Alpha'],
            newValues: ['name' => 'Beta'],
            module: 'settings',
            actor: $actor,
        );

        UnifiedAuditLogger::recordSync(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'role.assigned',
            subject: $actor,
            metadata: ['role' => 'ADMIN'],
            module: 'iam',
            actor: $actor,
        );

        $verifier = app(AuditIntegrityVerifier::class);
        $clean = $verifier->verify();
        $this->assertTrue($clean['valid']);
        $this->assertGreaterThanOrEqual(2, $clean['count']);
        $this->assertSame(SystemAuditLog::count(), $clean['count']);

        $first = SystemAuditLog::query()->orderBy('id')->firstOrFail();

        $this->expectException(LogicException::class);
        $first->update(['action' => 'tampered']);
    }

    public function test_system_audit_log_blocks_delete_and_detects_raw_db_tamper(): void
    {
        $actor = User::factory()->create(['status_account' => true]);
        UnifiedAuditLogger::recordSync(
            stream: SystemAuditLog::STREAM_AUTH,
            action: 'login_success',
            subject: $actor,
            module: 'auth',
            actor: $actor,
        );

        $row = SystemAuditLog::query()->orderBy('id')->firstOrFail();

        try {
            $row->delete();
            $this->fail('Expected LogicException on direct delete.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('append-only', $e->getMessage());
        }

        // Simulate raw DB tampering bypassing Eloquent
        DB::table('system_audit_logs')
            ->where('id', $row->id)
            ->update(['action' => 'tampered_action']);

        $result = app(AuditIntegrityVerifier::class)->verify();
        $this->assertFalse($result['valid']);
        $this->assertSame((int) $row->id, $result['corrupted_id']);
        $this->assertSame((int) $row->chain_seq, $result['corrupted_chain_seq']);
    }

    public function test_audit_archive_exports_encrypted_jsonl_gz_and_prunes_old_partitions_only(): void
    {
        Storage::fake('local');
        Storage::fake('private');

        $actor = User::factory()->create(['status_account' => true]);

        // Old entry (200 days ago, previous partition)
        (new RecordAuditEventJob([
            'stream' => SystemAuditLog::STREAM_SYSTEM,
            'module' => 'core',
            'action' => 'legacy.event',
            'status' => 'success',
            'severity' => 'info',
            'actor_id' => $actor->id,
            'occurred_at' => now()->subDays(200)->toIso8601String(),
        ]))->handle();

        // Current month entry
        UnifiedAuditLogger::recordSync(
            stream: SystemAuditLog::STREAM_SYSTEM,
            action: 'current.event',
            module: 'core',
            actor: $actor,
        );

        $summary = app(AuditArchiveService::class)->archive(180);

        $this->assertSame(1, $summary['archived_count']);
        $this->assertNotNull($summary['archive_path']);
        $this->assertNotNull($summary['manifest_path']);
        Storage::disk((string) $summary['disk'])->assertExists((string) $summary['archive_path']);
        Storage::disk((string) $summary['disk'])->assertExists((string) $summary['manifest_path']);

        $this->assertDatabaseMissing('system_audit_logs', ['action' => 'legacy.event']);
        $this->assertDatabaseHas('system_audit_logs', ['action' => 'current.event']);

        // Active partition integrity must remain 100% intact
        $verifyActive = app(AuditIntegrityVerifier::class)->verify(now()->format('Y-m'));
        $this->assertTrue($verifyActive['valid']);
        $this->assertSame(
            SystemAuditLog::where('partition_key', now()->format('Y-m'))->count(),
            $verifyActive['count']
        );
    }

    public function test_audit_verify_integrity_command_supports_month_option(): void
    {
        $actor = User::factory()->create(['status_account' => true]);
        UnifiedAuditLogger::recordSync(
            stream: SystemAuditLog::STREAM_USER_ACTIVITY,
            action: 'report.viewed',
            module: 'reports',
            actor: $actor,
        );

        $exitCode = Artisan::call('audit:verify-integrity', [
            '--month' => now()->format('Y-m'),
        ]);

        $this->assertSame(0, $exitCode);
    }

    public function test_my_activity_log_is_strictly_scoped_to_authenticated_actor(): void
    {
        $userA = User::factory()->create(['name' => 'User Alpha', 'status_account' => true]);
        $userA->assignRole('USER');

        $userB = User::factory()->create(['name' => 'User Bravo', 'status_account' => true]);
        $userB->assignRole('USER');

        UnifiedAuditLogger::recordSync(
            stream: SystemAuditLog::STREAM_USER_ACTIVITY,
            action: 'alpha.personal_action',
            module: 'account',
            actor: $userA,
        );

        UnifiedAuditLogger::recordSync(
            stream: SystemAuditLog::STREAM_USER_ACTIVITY,
            action: 'bravo.secret_action',
            module: 'account',
            actor: $userB,
        );

        $this->actingAs($userA)
            ->get(route('admin.account.my-activity'))
            ->assertOk();

        Livewire::actingAs($userA)
            ->test(MyActivityLog::class)
            ->assertSee('alpha.personal_action')
            ->assertDontSee('bravo.secret_action');

        // Even if userA knows userB's log ID, viewDetail must not load it
        $bravoLog = SystemAuditLog::query()->where('action', 'bravo.secret_action')->firstOrFail();

        Livewire::actingAs($userA)
            ->test(MyActivityLog::class)
            ->call('viewDetail', $bravoLog->id)
            ->assertSet('selectedLogId', null)
            ->assertSet('showDetailModal', false);
    }

    public function test_auditable_model_trait_and_encrypted_field_audit_integration(): void
    {
        $admin = User::factory()->create(['status_account' => true]);
        $admin->assignRole('SUPER-ADMIN');
        $this->actingAs($admin);

        // User uses AuditableModel (via Auditable proxy) and hides password/remember_token
        $created = User::factory()->create([
            'name' => 'Audited Subject',
            'password' => bcrypt('TopSecretPass!'),
        ]);

        $auditRow = SystemAuditLog::query()
            ->where('stream', SystemAuditLog::STREAM_DATA_DIFF)
            ->where('action', 'created')
            ->where('subject_id', (string) $created->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($auditRow);
        $this->assertSame(AuditPiiRedactor::REDACTED, $auditRow->new_values['password'] ?? null);

        // Verify named-parameter call compatible with EncryptedFieldService
        app(UnifiedAuditLogger::class)->record(
            action: 'sensitive_field.revealed',
            stream: SystemAuditLog::STREAM_SENSITIVE_ACCESS,
            module: 'security',
            status: 'success',
            severity: 'warning',
            subjectType: User::class,
            subjectId: (string) $created->id,
            subjectLabel: 'phone_e164',
            metadata: ['domain' => 'pii'],
            actor: $admin,
        );

        $this->assertDatabaseHas('system_audit_logs', [
            'stream' => SystemAuditLog::STREAM_SENSITIVE_ACCESS,
            'action' => 'sensitive_field.revealed',
            'subject_type' => User::class,
            'subject_id' => (string) $created->id,
            'subject_label' => 'phone_e164',
        ]);
    }

    public function test_async_export_dispatches_tracked_job(): void
    {
        Queue::fake();

        $superAdmin = User::factory()->create(['status_account' => true]);
        $superAdmin->assignRole('SUPER-ADMIN');

        Livewire::actingAs($superAdmin)
            ->test(UnifiedAuditExplorer::class)
            ->call('exportAsync', 'csv')
            ->assertSet('jobProgress.status', 'running');

        Queue::assertPushed(ExportAuditLogsJob::class);
    }

    public function test_unified_audit_explorer_stream_filter_diff_modal_and_dark_mode(): void
    {
        $superAdmin = User::factory()->create(['status_account' => true]);
        $superAdmin->assignRole('SUPER-ADMIN');

        UnifiedAuditLogger::recordSync(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'role.updated',
            subject: $superAdmin,
            oldValues: ['role' => 'USER'],
            newValues: ['role' => 'ADMIN'],
            module: 'iam',
            actor: $superAdmin,
        );

        $log = SystemAuditLog::query()->where('action', 'role.updated')->firstOrFail();

        Livewire::actingAs($superAdmin)
            ->test(UnifiedAuditExplorer::class)
            ->call('switchStream', 'IAM')
            ->assertSet('activeStream', 'IAM')
            ->assertSee('role.updated')
            ->call('viewDiff', $log->id)
            ->assertSet('showDiffModal', true)
            ->assertSet('selectedLogId', (int) $log->id)
            ->call('verifyIntegrity')
            ->assertSet('integritySummary.valid', true);

        $this->actingAs($superAdmin)
            ->withCookies(['trezo_theme' => 'dark'])
            ->get(route('admin.system.audit.index'))
            ->assertOk()
            ->assertSee('dark-mode', false);
    }

    public function test_page_user_detail_renders_from_system_audit_logs_and_login_listeners_record_events(): void
    {
        $superAdmin = User::factory()->create(['status_account' => true]);
        $superAdmin->assignRole('SUPER-ADMIN');

        $target = User::factory()->create(['status_account' => true]);
        $target->assignRole('USER');

        event(new Login('web', $target, false));
        event(new Failed('web', $target, ['email' => $target->email]));
        event(new Logout('web', $target));

        $this->assertDatabaseHas('system_audit_logs', [
            'action' => 'login_success',
            'actor_id' => $target->id,
        ]);

        $this->assertDatabaseHas('system_audit_logs', [
            'stream' => SystemAuditLog::STREAM_SECURITY,
            'action' => 'login_failed',
            'actor_id' => $target->id,
        ]);

        $this->assertDatabaseHas('system_audit_logs', [
            'action' => 'logout',
            'actor_id' => $target->id,
        ]);

        $this->actingAs($superAdmin)
            ->get(route('admin.users.show', ['id' => encrypt($target->id)]))
            ->assertOk()
            ->assertSee('Unified Audit Trail');
    }

    public function test_export_audit_logs_job_sanitizes_csv_formulas(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $actor = User::factory()->create(['name' => '=CMD|calc', 'status_account' => true]);

        UnifiedAuditLogger::recordSync(
            stream: SystemAuditLog::STREAM_USER_ACTIVITY,
            action: '=HYPERLINK("http://evil")',
            module: 'export_test',
            actor: $actor,
        );

        $token = (string) Str::uuid();
        (new ExportAuditLogsJob(['stream' => 'USER_ACTIVITY'], 'csv', $token))->handle();

        $progress = JobProgress::get($token);
        $this->assertSame('done', $progress['status'] ?? null);
        $this->assertStringStartsWith('DOWNLOAD:', (string) ($progress['message'] ?? ''));

        $path = str_replace('DOWNLOAD:', '', (string) $progress['message']);
        $this->assertFileExists($path);
        $csvContent = (string) file_get_contents($path);
        $this->assertStringContainsString("'=HYPERLINK", $csvContent);
        $this->assertStringContainsString("'=CMD|calc", $csvContent);
        @unlink($path);
    }
}
