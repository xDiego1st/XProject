<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Livewire\Platform\Audit\MyActivityLog;
use App\Livewire\Platform\Audit\UnifiedAuditExplorer;
use App\Models\System\SystemAuditLog;
use App\Models\User;
use App\Platform\Audit\ActivityLog;
use App\Platform\Audit\AuditableModel;
use App\Platform\Audit\AuditPiiRedactor;
use App\Platform\Audit\CorrelationContextMiddleware;
use App\Platform\Audit\RecordAuditEventJob;
use App\Platform\Audit\UnifiedAuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class UnifiedAuditLedgerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'], ['level' => 100]);
        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web'], ['level' => 80]);
        Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web'], ['level' => 10]);

        Permission::firstOrCreate(['name' => 'audit.logs.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'audit.logs.export', 'guard_name' => 'web']);
    }

    public function test_cross_stream_logging_and_correlation_id_propagation(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('SUPER-ADMIN');
        $this->actingAs($admin);

        $correlationUuid = (string) Str::uuid();
        $request = Request::create('/system/audit-probe', 'POST', [], [], [], [
            'HTTP_X_CORRELATION_ID' => $correlationUuid,
            'REMOTE_ADDR' => '203.0.113.42',
            'HTTP_USER_AGENT' => 'AuditTestAgent/1.0',
        ]);

        $middleware = new CorrelationContextMiddleware;
        $response = $middleware->handle($request, function () use ($admin): Response {
            $logger = app(UnifiedAuditLogger::class);
            $logger->log(SystemAuditLog::STREAM_AUTH, 'login_success', $admin, module: 'auth');
            $logger->log(SystemAuditLog::STREAM_IAM, 'role.assigned', $admin, module: 'iam');
            $logger->log(SystemAuditLog::STREAM_SECURITY, 'csp.check', $admin, module: 'security');
            $logger->log(SystemAuditLog::STREAM_SENSITIVE_ACCESS, 'field.revealed', $admin, module: 'crypto');
            $logger->log(SystemAuditLog::STREAM_WORKFLOW, 'transition.approved', $admin, module: 'workflow');
            $logger->log(SystemAuditLog::STREAM_SYSTEM, 'config.reloaded', $admin, module: 'system');

            return response('ok', 200);
        });

        $this->assertSame($correlationUuid, $response->headers->get('X-Correlation-ID'));

        $logs = SystemAuditLog::query()
            ->where('correlation_id', $correlationUuid)
            ->orderBy('chain_seq')
            ->get();

        $this->assertCount(6, $logs);
        $this->assertSame(
            ['AUTH', 'IAM', 'SECURITY', 'SENSITIVE_ACCESS', 'WORKFLOW', 'SYSTEM'],
            $logs->pluck('stream')->all()
        );

        $firstSeq = (int) $logs->first()->chain_seq;
        $this->assertGreaterThanOrEqual(1, $firstSeq);

        foreach ($logs as $index => $log) {
            $this->assertSame($correlationUuid, $log->correlation_id);
            $this->assertSame($firstSeq + $index, (int) $log->chain_seq);
            $this->assertSame(64, strlen((string) $log->row_hmac));
            $this->assertSame(64, strlen((string) $log->prev_hmac));
        }
    }

    public function test_invalid_correlation_header_is_replaced_with_valid_uuid(): void
    {
        $request = Request::create('/probe', 'GET', [], [], [], [
            'HTTP_X_CORRELATION_ID' => 'not-a-valid-uuid-value',
        ]);

        $middleware = new CorrelationContextMiddleware;
        $response = $middleware->handle($request, fn () => response('ok', 200));

        $header = (string) $response->headers->get('X-Correlation-ID');
        $this->assertTrue(Str::isUuid($header));
        $this->assertNotSame('not-a-valid-uuid-value', $header);
    }

    public function test_correlation_id_propagates_to_queued_job_and_audit_record(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('SUPER-ADMIN');
        $this->actingAs($admin);

        Queue::fake();
        Config::set('queue.default', 'database');

        $correlationUuid = (string) Str::uuid();
        $request = Request::create('/system/audit-queued', 'POST', [], [], [], [
            'HTTP_X_CORRELATION_ID' => $correlationUuid,
        ]);

        $middleware = new CorrelationContextMiddleware;
        $capturedContextId = null;

        $response = $middleware->handle($request, function (Request $req) use ($admin, &$capturedContextId): Response {
            $capturedContextId = Context::get('correlation_id');
            $this->assertSame($req->attributes->get('correlation_id'), $capturedContextId);

            app(UnifiedAuditLogger::class)->log(
                stream: SystemAuditLog::STREAM_SECURITY,
                action: 'queued.correlation.probe',
                subject: $admin,
                module: 'security',
            );

            return response('queued', 202);
        });

        $this->assertSame($correlationUuid, $response->headers->get('X-Correlation-ID'));
        $this->assertSame($correlationUuid, $capturedContextId);

        Queue::assertPushedOn(
            (string) config('platform.audit.queue', 'audit'),
            RecordAuditEventJob::class,
            function (RecordAuditEventJob $job) use ($correlationUuid): bool {
                return ($job->payload['correlation_id'] ?? null) === $correlationUuid
                    && ($job->payload['action'] ?? null) === 'queued.correlation.probe';
            }
        );

        // Execute the pushed job payload to verify persistence into system_audit_logs
        $pushed = Queue::pushed(RecordAuditEventJob::class);
        $this->assertCount(1, $pushed);
        $pushed[0]->handle();

        $this->assertDatabaseHas('system_audit_logs', [
            'correlation_id' => $correlationUuid,
            'stream' => SystemAuditLog::STREAM_SECURITY,
            'action' => 'queued.correlation.probe',
        ]);
    }

    public function test_pii_and_secrets_are_recursively_redacted(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('SUPER-ADMIN');
        $this->actingAs($admin);

        $input = [
            'username' => 'jdoe',
            'password' => 'SuperSecret123!',
            'password_confirmation' => 'SuperSecret123!',
            'nested' => [
                'api_token' => 'tok_live_98765',
                'client_secret' => 'sec_abc',
                'otp_code' => '123456',
                'two_factor_secret' => 'TOTPBASE32',
                'recovery_codes' => ['code-1', 'code-2'],
                'api_key_primary' => 'key_xyz',
                'credentials' => ['user' => 'u', 'pass' => 'p'],
                'encrypted_nik' => 'enc:v1:dGVzdGNpcGhlcnRleHQ=',
                'safe_note' => 'visible-note',
            ],
            'custom_secret_col' => 'should-hide-via-auditRedact',
        ];

        $redacted = AuditPiiRedactor::redact($input, ['custom_secret_col']);
        $this->assertNotNull($redacted);
        $this->assertSame('jdoe', $redacted['username']);
        $this->assertSame('[REDACTED]', $redacted['password']);
        $this->assertSame('[REDACTED]', $redacted['password_confirmation']);
        $this->assertSame('[REDACTED]', $redacted['nested']['api_token']);
        $this->assertSame('[REDACTED]', $redacted['nested']['client_secret']);
        $this->assertSame('[REDACTED]', $redacted['nested']['otp_code']);
        $this->assertSame('[REDACTED]', $redacted['nested']['two_factor_secret']);
        $this->assertSame('[REDACTED]', $redacted['nested']['recovery_codes']);
        $this->assertSame('[REDACTED]', $redacted['nested']['api_key_primary']);
        $this->assertSame('[REDACTED]', $redacted['nested']['credentials']);
        $this->assertSame('[REDACTED]', $redacted['nested']['encrypted_nik']);
        $this->assertSame('visible-note', $redacted['nested']['safe_note']);
        $this->assertSame('[REDACTED]', $redacted['custom_secret_col']);

        app(UnifiedAuditLogger::class)->log(
            stream: SystemAuditLog::STREAM_DATA_DIFF,
            action: 'redaction.probe',
            subject: $admin,
            oldValues: ['password' => 'old-pass', 'name' => 'Old'],
            newValues: ['password' => 'new-pass', 'cipher' => 'enc:v1:abc123', 'name' => 'New'],
            metadata: ['otp_token' => '999888', 'detail' => 'ok'],
        );

        $row = SystemAuditLog::query()->where('action', 'redaction.probe')->latest('id')->first();
        $this->assertNotNull($row);
        $this->assertSame('[REDACTED]', $row->old_values['password']);
        $this->assertSame('Old', $row->old_values['name']);
        $this->assertSame('[REDACTED]', $row->new_values['password']);
        $this->assertSame('[REDACTED]', $row->new_values['cipher']);
        $this->assertSame('[REDACTED]', $row->metadata['otp_token']);
        $this->assertSame('ok', $row->metadata['detail']);
    }

    public function test_auditable_model_trait_records_lifecycle_and_skips_user_login_noise(): void
    {
        Schema::create('audit_test_items', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('internal_secret')->nullable();
            $table->string('hidden_pin')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        $actor = User::factory()->create();
        $this->actingAs($actor);

        $itemClass = new class extends Model
        {
            use AuditableModel;
            use SoftDeletes;

            protected $table = 'audit_test_items';

            protected $fillable = ['title', 'internal_secret', 'hidden_pin'];

            protected $hidden = ['hidden_pin'];

            /** @var array<int, string> */
            public array $auditRedact = ['internal_secret'];
        };

        $model = $itemClass::create([
            'title' => 'Alpha',
            'internal_secret' => 'top-secret',
            'hidden_pin' => '4321',
        ]);

        $model->update(['title' => 'Beta']);
        $model->delete();
        $model->restore();

        $events = SystemAuditLog::query()
            ->where('stream', SystemAuditLog::STREAM_DATA_DIFF)
            ->where('subject_type', $model::class)
            ->where('subject_id', (string) $model->id)
            ->orderBy('id')
            ->get();

        $actions = $events->pluck('action')->all();
        $this->assertContains('created', $actions);
        $this->assertContains('updated', $actions);
        $this->assertContains('deleted', $actions);
        $this->assertContains('restored', $actions);
        $this->assertSame('[REDACTED]', $events[0]->new_values['internal_secret']);
        $this->assertSame('[REDACTED]', $events[0]->new_values['hidden_pin']);
        $this->assertSame('Alpha', $events[1]->old_values['title']);
        $this->assertSame('Beta', $events[1]->new_values['title']);

        // Noise-only updates on User should NOT produce DATA_DIFF audit logs
        $beforeNoiseCount = SystemAuditLog::query()
            ->where('stream', SystemAuditLog::STREAM_DATA_DIFF)
            ->where('subject_type', User::class)
            ->where('subject_id', (string) $actor->id)
            ->count();

        $actor->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => '10.0.0.5',
            'last_seen' => now(),
            'remember_token' => Str::random(10),
        ])->save();

        $afterNoiseCount = SystemAuditLog::query()
            ->where('stream', SystemAuditLog::STREAM_DATA_DIFF)
            ->where('subject_type', User::class)
            ->where('subject_id', (string) $actor->id)
            ->count();

        $this->assertSame($beforeNoiseCount, $afterNoiseCount);

        // Meaningful update on User SHOULD produce DATA_DIFF audit log
        $actor->forceFill(['name' => 'Updated Actor Name'])->save();

        $afterRealUpdateCount = SystemAuditLog::query()
            ->where('stream', SystemAuditLog::STREAM_DATA_DIFF)
            ->where('subject_type', User::class)
            ->where('subject_id', (string) $actor->id)
            ->count();

        $this->assertSame($beforeNoiseCount + 1, $afterRealUpdateCount);

        Schema::dropIfExists('audit_test_items');
    }

    public function test_activity_log_record_writes_to_system_audit_logs(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('SUPER-ADMIN');
        $this->actingAs($admin);

        ActivityLog::record('report.downloaded', $admin, ['report' => 'monthly_summary']);

        $this->assertDatabaseHas('system_audit_logs', [
            'stream' => SystemAuditLog::STREAM_USER_ACTIVITY,
            'module' => 'business',
            'action' => 'report.downloaded',
            'actor_id' => $admin->id,
        ]);

        // SystemAuditLog is append-only: Eloquent update/delete outside archival must throw LogicException
        $log = SystemAuditLog::query()->where('action', 'report.downloaded')->firstOrFail();

        $updateBlocked = false;
        try {
            $log->update(['action' => 'tampered']);
        } catch (\LogicException) {
            $updateBlocked = true;
        }
        $this->assertTrue($updateBlocked);

        $deleteBlocked = false;
        try {
            $log->delete();
        } catch (\LogicException) {
            $deleteBlocked = true;
        }
        $this->assertTrue($deleteBlocked);
    }

    public function test_no_clear_logs_or_truncate_exists_in_audit_ui(): void
    {
        $this->assertFalse(method_exists(UnifiedAuditExplorer::class, 'clearLogs'));

        $explorerBlade = file_get_contents(resource_path('views/livewire/platform/audit/unified-audit-explorer.blade.php'));

        $this->assertIsString($explorerBlade);
        $this->assertStringNotContainsString('clearLogs', $explorerBlade);
        $this->assertDoesNotMatchRegularExpression('/\bTRUNCATE\s+TABLE\b|->truncate\s*\(/i', $explorerBlade);
    }

    public function test_audit_verify_integrity_detects_tampering_at_exact_partition_and_chain_seq(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $logger = app(UnifiedAuditLogger::class);
        $logger->log(SystemAuditLog::STREAM_SYSTEM, 'step.one', $admin, newValues: ['v' => 1]);
        $logger->log(SystemAuditLog::STREAM_SYSTEM, 'step.two', $admin, newValues: ['v' => 2]);
        $logger->log(SystemAuditLog::STREAM_SYSTEM, 'step.three', $admin, newValues: ['v' => 3]);

        $exitOk = Artisan::call('audit:verify-integrity');
        $this->assertSame(0, $exitOk);

        $secondRow = SystemAuditLog::query()->where('action', 'step.two')->firstOrFail();
        $expectedPartition = (string) $secondRow->partition_key;
        $expectedSeq = (int) $secondRow->chain_seq;

        // Tamper directly in DB bypassing model/HMAC
        DB::table('system_audit_logs')
            ->where('id', $secondRow->id)
            ->update(['action' => 'step.tampered']);

        $exitTampered = Artisan::call('audit:verify-integrity');
        $output = Artisan::output();

        $this->assertSame(1, $exitTampered);
        $this->assertStringContainsString("partition_key={$expectedPartition}", $output);
        $this->assertStringContainsString("chain_seq={$expectedSeq}", $output);
    }

    public function test_audit_archive_exports_encrypted_jsonl_gz_with_sha256_and_preserves_active_month(): void
    {
        Storage::fake('private');

        $admin = User::factory()->create();
        $this->actingAs($admin);

        // Create 2 chained entries in a past partition (> 180 days old)
        $oldTime = now()->subDays(210)->utc()->startOfSecond();
        $oldPartition = $oldTime->format('Y-m');
        $prevHmac = SystemAuditLog::genesisPrevHmac();

        foreach ([1, 2] as $seq) {
            $attrs = [
                'correlation_id' => (string) Str::uuid(),
                'stream' => SystemAuditLog::STREAM_SYSTEM,
                'module' => 'archive_test',
                'action' => "aged.event.{$seq}",
                'status' => 'success',
                'severity' => 'info',
                'actor_id' => $admin->id,
                'subject_type' => User::class,
                'subject_id' => (string) $admin->id,
                'old_values' => null,
                'new_values' => ['seq' => $seq],
                'metadata' => ['source' => 'archive_test'],
                'partition_key' => $oldPartition,
                'chain_seq' => $seq,
                'prev_hmac' => $prevHmac,
                'occurred_at' => $oldTime->format('Y-m-d H:i:s'),
            ];
            $attrs['row_hmac'] = SystemAuditLog::computeRowHmac($attrs, $prevHmac);
            SystemAuditLog::create($attrs);
            $prevHmac = $attrs['row_hmac'];
        }

        // Create active month chained entries
        app(UnifiedAuditLogger::class)->log(SystemAuditLog::STREAM_SYSTEM, 'active.month.event.1', $admin);
        app(UnifiedAuditLogger::class)->log(SystemAuditLog::STREAM_SYSTEM, 'active.month.event.2', $admin);

        $exitCode = Artisan::call('audit:archive', ['--days' => 180]);
        $this->assertSame(0, $exitCode);

        $files = Storage::disk('private')->files('audit-archives');
        $archiveFile = collect($files)->first(fn (string $f): bool => str_ends_with($f, '.jsonl.gz'));
        $manifestFile = collect($files)->first(fn (string $f): bool => str_ends_with($f, '.jsonl.gz.sha256'));

        $this->assertNotNull($archiveFile);
        $this->assertNotNull($manifestFile);

        $encryptedBytes = (string) Storage::disk('private')->get($archiveFile);
        $manifestContent = trim((string) Storage::disk('private')->get($manifestFile));
        $expectedSha = hash('sha256', $encryptedBytes);

        $this->assertStringStartsWith($expectedSha, $manifestContent);

        $gzBytes = base64_decode(Crypt::decryptString($encryptedBytes), true);
        $this->assertIsString($gzBytes);
        $jsonl = gzdecode($gzBytes);
        $this->assertIsString($jsonl);
        $this->assertStringContainsString('aged.event.1', $jsonl);
        $this->assertStringContainsString('aged.event.2', $jsonl);
        $this->assertStringNotContainsString('active.month.event.1', $jsonl);

        // Aged rows deleted, active month rows preserved & chain intact
        $this->assertDatabaseMissing('system_audit_logs', ['action' => 'aged.event.1']);
        $this->assertDatabaseMissing('system_audit_logs', ['action' => 'aged.event.2']);
        $this->assertDatabaseHas('system_audit_logs', ['action' => 'active.month.event.1']);
        $this->assertDatabaseHas('system_audit_logs', ['action' => 'active.month.event.2']);

        $this->assertSame(0, Artisan::call('audit:verify-integrity'));
    }

    public function test_unified_audit_explorer_authorization_and_export_boundary(): void
    {
        $regularUser = User::factory()->create();
        $regularUser->assignRole('USER');

        Livewire::actingAs($regularUser)
            ->test(UnifiedAuditExplorer::class)
            ->assertForbidden();

        $auditorRole = Role::firstOrCreate(['name' => 'AUDITOR', 'guard_name' => 'web'], ['level' => 60]);
        $auditorRole->syncPermissions(['audit.logs.view']);

        $viewer = User::factory()->create();
        $viewer->assignRole($auditorRole);

        Livewire::actingAs($viewer)
            ->test(UnifiedAuditExplorer::class)
            ->assertOk()
            ->call('switchStream', 'IAM')
            ->assertSet('activeStream', 'IAM')
            ->call('exportCsv')
            ->assertForbidden();

        $admin = User::factory()->create();
        $admin->assignRole('SUPER-ADMIN');

        app(UnifiedAuditLogger::class)->log(SystemAuditLog::STREAM_IAM, 'policy.checked', $admin, actor: $admin);

        Livewire::actingAs($admin)
            ->test(UnifiedAuditExplorer::class)
            ->assertOk()
            ->assertSee('policy.checked')
            ->call('exportCsv')
            ->assertFileDownloaded();

        $this->actingAs($regularUser)
            ->get(route('admin.system.audit.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.system.audit.index'))
            ->assertOk();

        $this->actingAs($regularUser)
            ->get(route('admin.account.my-activity'))
            ->assertOk();
    }

    public function test_my_activity_log_strictly_isolates_to_authenticated_actor(): void
    {
        $userA = User::factory()->create();
        $userA->assignRole('USER');

        $userB = User::factory()->create();
        $userB->assignRole('USER');

        $logger = app(UnifiedAuditLogger::class);
        $logger->log(SystemAuditLog::STREAM_USER_ACTIVITY, 'user_a.own.action', $userA, actor: $userA);
        $logger->log(SystemAuditLog::STREAM_USER_ACTIVITY, 'user_b.private.action', $userB, actor: $userB);

        $userBLog = SystemAuditLog::query()->where('action', 'user_b.private.action')->firstOrFail();

        Livewire::actingAs($userA)
            ->test(MyActivityLog::class)
            ->assertOk()
            ->assertSee('user_a.own.action')
            ->assertDontSee('user_b.private.action')
            ->call('viewDetail', $userBLog->id)
            ->assertSet('showDetailModal', false)
            ->assertSet('selectedLogId', null);
    }

    public function test_unified_audit_explorer_filters_iam_stream_from_system_audit_logs(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('SUPER-ADMIN');
        $this->actingAs($admin);

        app(UnifiedAuditLogger::class)->log(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'role.permission_synced',
            subject: $admin,
            metadata: ['description' => 'Synced permissions for ADMIN'],
            module: 'iam',
            actor: $admin,
        );

        Livewire::actingAs($admin)
            ->test(UnifiedAuditExplorer::class)
            ->call('switchStream', 'IAM')
            ->assertOk()
            ->assertSee('role.permission_synced');
    }

    public function test_drop_legacy_audit_tables_migration_drops_all_six_tables(): void
    {
        $legacyTables = [
            'audit_logs',
            'advanced_audit_logs',
            'iam_audit_logs',
            'security_events',
            'iam_login_history',
            'lltt_security_audits',
        ];

        foreach ($legacyTables as $table) {
            if (! Schema::hasTable($table)) {
                Schema::create($table, function (Blueprint $blueprint): void {
                    $blueprint->id();
                });
            }
            $this->assertTrue(Schema::hasTable($table));
        }

        $migration = require database_path('migrations/2026_12_04_000002_drop_legacy_audit_tables.php');
        $migration->up();

        foreach ($legacyTables as $table) {
            $this->assertFalse(Schema::hasTable($table), "Legacy table {$table} should have been dropped.");
        }
    }
}
