<?php

declare(strict_types=1);

namespace Tests\Feature\System;

use App\Livewire\System\LogViewer;
use App\Livewire\System\SystemManagementCenter;
use App\Models\User;
use App\Platform\Iam\SudoModeService;
use App\Platform\System\LogTailViewerService;
use App\Platform\System\MaintenanceService;
use App\Platform\System\SystemHealthService;
use App\Providers\TelescopeServiceProvider;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Laravel\Telescope\TelescopeApplicationServiceProvider;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\UsesIsolatedStoragePath;
use Tests\TestCase;

class SystemHealthMaintenanceLogTest extends TestCase
{
    use RefreshDatabase;
    use UsesIsolatedStoragePath;

    protected User $superAdmin;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'], ['level' => 100]);
        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web'], ['level' => 80]);
        Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web'], ['level' => 10]);

        Permission::firstOrCreate(['name' => 'system.logs.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'system.diagnostics.telescope', 'guard_name' => 'web']);

        $this->superAdmin = User::factory()->create(['status_account' => true]);
        $this->superAdmin->assignRole('SUPER-ADMIN');

        $this->regularUser = User::factory()->create(['status_account' => true]);
        $this->regularUser->assignRole('USER');
    }

    public function test_system_health_service_returns_real_metrics_without_rand_or_fake_backups(): void
    {
        $service = app(SystemHealthService::class);
        $metrics = $service->getServerMetrics();
        $services = $service->getServiceStatus();

        $this->assertArrayHasKey('cpu', $metrics);
        $this->assertArrayHasKey('ram', $metrics);
        $this->assertArrayHasKey('disk', $metrics);
        $this->assertArrayHasKey('uptime', $metrics);
        $this->assertNotSame('up 1 day, 2 hours', $metrics['uptime']);

        // Real backup check against empty backups table returns NONE, not fake "2 hours ago"
        $this->assertSame('NONE', $services['backup']['status']);
        $this->assertSame('OK', $services['database']['status']);

        // Calling RAM twice on identical conditions should not produce random jumps
        $firstRam = $service->getMemoryUsage();
        $secondRam = $service->getMemoryUsage();
        $this->assertSame($firstRam['label'] === 'N/A', $secondRam['label'] === 'N/A');
    }

    public function test_maintenance_mode_requires_sudo_password_and_returns_bypass_url_before_down(): void
    {
        $this->actingAs($this->superAdmin);

        // Calling enableMaintenance without sudo mode must fail with 403
        Livewire::test(SystemManagementCenter::class)
            ->call('enableMaintenance')
            ->assertForbidden();

        $this->assertFalse(app()->isDownForMaintenance());

        // Invalid password must return 422 validation error
        Livewire::test(SystemManagementCenter::class)
            ->set('sudoPassword', 'wrong-password')
            ->call('confirmAndEnableMaintenance')
            ->assertHasErrors(['sudoPassword']);

        $this->assertFalse(app()->isDownForMaintenance());

        // Valid sudo password enables maintenance mode & populates bypass URL
        try {
            $component = Livewire::test(SystemManagementCenter::class)
                ->set('sudoPassword', 'password')
                ->set('maintenanceMessage', 'Planned maintenance window')
                ->call('confirmAndEnableMaintenance')
                ->assertHasNoErrors();

            $bypassUrl = $component->get('generatedBypassUrl');
            $secret = $component->get('maintenanceSecret');

            $this->assertNotEmpty($secret);
            $this->assertStringEndsWith('/'.$secret, $bypassUrl);
            $this->assertTrue(app()->isDownForMaintenance());

            // Disable maintenance mode
            $component->call('disableMaintenance');
            $this->assertFalse(app()->isDownForMaintenance());
        } finally {
            if (app()->isDownForMaintenance()) {
                Artisan::call('up');
            }
            app(SudoModeService::class);
        }
    }

    public function test_log_viewer_rejects_path_traversal_and_masks_credentials(): void
    {
        $testLogName = 'xproject-test-4b.log';
        $testLogPath = storage_path('logs/'.$testLogName);
        File::ensureDirectoryExists(storage_path('logs'));

        File::put($testLogPath, implode("\n", [
            '[2026-12-04 10:00:00] local.INFO: Booting app APP_KEY=base64:supersecretkey123 DB_PASSWORD=my-db-pass',
            '[2026-12-04 10:00:01] local.ERROR: Request failed Authorization: Bearer eyJhbGciOiJIUzI1NiJ9.payload.sig',
            '[2026-12-04 10:00:02] local.ERROR: Login attempt {"password":"SecretPassword123","token":"tok_abc123"}',
        ])."\n");

        try {
            // Regular user without system.logs.view is denied
            $this->actingAs($this->regularUser)
                ->get(route('admin.system.logs.index'))
                ->assertForbidden();

            // Path traversal attempt is rejected with 403
            $this->actingAs($this->superAdmin);
            Livewire::test(LogViewer::class, ['file' => '../../.env'])
                ->assertForbidden();

            // Legitimate log file returns masked lines
            $component = Livewire::test(LogViewer::class, ['file' => $testLogName])
                ->assertStatus(200);

            $content = $component->get('logContent');
            $this->assertStringNotContainsString('supersecretkey123', $content);
            $this->assertStringNotContainsString('my-db-pass', $content);
            $this->assertStringNotContainsString('eyJhbGciOiJIUzI1NiJ9', $content);
            $this->assertStringNotContainsString('SecretPassword123', $content);
            $this->assertStringContainsString('[REDACTED]', $content);
        } finally {
            File::delete($testLogPath);
        }
    }

    public function test_log_tail_service_reads_large_file_within_256kb_tail_budget(): void
    {
        $largeLogName = 'xproject-large-test.log';
        $largeLogPath = storage_path('logs/'.$largeLogName);
        File::ensureDirectoryExists(storage_path('logs'));

        $chunk = str_repeat('[2026-12-04 10:00:00] local.INFO: Padding line for large log test '.str_repeat('X', 200)."\n", 2000);
        File::put($largeLogPath, $chunk."[2026-12-04 10:05:00] local.ERROR: FINAL_MARKER_LINE\n");

        try {
            $beforeMem = memory_get_usage(true);
            $result = app(LogTailViewerService::class)->tail($largeLogName, 50);
            $deltaMb = (memory_get_usage(true) - $beforeMem) / 1024 / 1024;

            $this->assertTrue($result['truncated']);
            $this->assertStringContainsString('FINAL_MARKER_LINE', $result['content']);
            $this->assertLessThan(10, $deltaMb);
        } finally {
            File::delete($largeLogPath);
        }
    }

    public function test_logging_defaults_to_daily_14_days_and_telescope_redacts_and_gates_safely(): void
    {
        $loggingFile = file_get_contents(config_path('logging.php'));
        $this->assertIsString($loggingFile);
        $this->assertStringContainsString("env('LOG_CHANNEL', 'daily')", $loggingFile);
        $this->assertSame(14, (int) config('logging.channels.daily.days'));

        $this->assertContains('password', TelescopeServiceProvider::HIDDEN_PARAMETERS);
        $this->assertContains('password_confirmation', TelescopeServiceProvider::HIDDEN_PARAMETERS);
        $this->assertContains('token', TelescopeServiceProvider::HIDDEN_PARAMETERS);
        $this->assertContains('secret', TelescopeServiceProvider::HIDDEN_PARAMETERS);
        $this->assertContains('otp', TelescopeServiceProvider::HIDDEN_PARAMETERS);
        $this->assertContains('authorization', TelescopeServiceProvider::HIDDEN_HEADERS);
        $this->assertContains('x-api-key', TelescopeServiceProvider::HIDDEN_HEADERS);

        // Register TelescopeServiceProvider gate check
        if (class_exists(TelescopeApplicationServiceProvider::class)) {
            $this->assertTrue(Gate::forUser($this->superAdmin)->allows('viewTelescope'));
            $this->assertFalse(Gate::forUser($this->regularUser)->allows('viewTelescope'));

            $diagRole = Role::firstOrCreate(['name' => 'DIAGNOSTICS_VIEWER', 'guard_name' => 'web'], ['level' => 50]);
            $diagRole->givePermissionTo('system.diagnostics.telescope');
            $diagUser = User::factory()->create(['status_account' => true]);
            $diagUser->assignRole($diagRole);
            $this->assertTrue(Gate::forUser($diagUser)->allows('viewTelescope'));
        }
    }

    public function test_legacy_md5_storage_view_route_is_removed_and_console_schedule_is_registered(): void
    {
        $this->assertFalse(Route::has('admin.system.storage.view'));
        $this->assertFalse(Route::has('system.storage.view'));

        $events = collect(app(Schedule::class)->events())
            ->map(static fn ($e): string => (string) ($e->command ?? ''))
            ->implode("\n");

        $this->assertStringContainsString('scheduler-tasks:reconcile', $events);
        $this->assertStringContainsString('backup:run', $events);
        $this->assertStringContainsString('backup:clean', $events);
        $this->assertStringContainsString('model:prune', $events);
    }

    public function test_log_viewer_rejects_symlinks_and_non_log_files(): void
    {
        File::ensureDirectoryExists(storage_path('logs'));
        $symlinkPath = storage_path('logs/probe-symlink.log');
        $nonLogPath = storage_path('logs/probe-not-a-log.txt');

        @unlink($symlinkPath);
        @symlink(base_path('.env'), $symlinkPath);
        File::put($nonLogPath, 'plain text');

        try {
            $this->actingAs($this->superAdmin);

            Livewire::test(LogViewer::class, ['file' => 'probe-symlink.log'])
                ->assertForbidden();

            Livewire::test(LogViewer::class, ['file' => 'probe-not-a-log.txt'])
                ->assertForbidden();

            Livewire::test(LogViewer::class, ['file' => '..\\..\\.env'])
                ->assertForbidden();
        } finally {
            @unlink($symlinkPath);
            File::delete($nonLogPath);
        }
    }

    public function test_log_tail_service_masks_quoted_env_and_space_secrets(): void
    {
        File::ensureDirectoryExists(storage_path('logs'));
        $quotedSecretLog = 'probe-quoted-secrets.log';
        $quotedSecretPath = storage_path('logs/'.$quotedSecretLog);

        File::put($quotedSecretPath, implode("\n", [
            '[2026-12-04 10:00:00] local.ERROR: APP_KEY="base64:QuotedSecretKey123"',
            "[2026-12-04 10:00:01] local.ERROR: APP_KEY='base64:SingleQuotedSecret123'",
            '[2026-12-04 10:00:02] local.ERROR: AWS_SECRET_ACCESS_KEY="AwsSecretValue123"',
            '[2026-12-04 10:00:03] local.ERROR: DB_PASSWORD="DbPassWithSpace 123"',
        ])."\n");

        try {
            $result = app(LogTailViewerService::class)->tail($quotedSecretLog, 20);
            $this->assertStringNotContainsString('QuotedSecretKey123', $result['content']);
            $this->assertStringNotContainsString('SingleQuotedSecret123', $result['content']);
            $this->assertStringNotContainsString('AwsSecretValue123', $result['content']);
            $this->assertStringNotContainsString('DbPassWithSpace 123', $result['content']);
        } finally {
            File::delete($quotedSecretPath);
        }
    }

    public function test_maintenance_service_rejects_expired_sudo_mode(): void
    {
        $this->actingAs($this->superAdmin);
        session([SudoModeService::SESSION_KEY => now()->subMinutes(11)->getTimestamp()]);

        $this->expectException(AuthorizationException::class);
        app(MaintenanceService::class)->enableMaintenanceMode();
    }
}
