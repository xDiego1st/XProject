<?php

declare(strict_types=1);

namespace Tests\Feature\Stage3;

use App\Extensions\OrganizationScope\Models\OrganizationUnit;
use App\Models\DinamisForm\Form;
use App\Models\LetterFormat;
use App\Models\Notification;
use App\Models\ServiceCatalog;
use App\Models\ShortUrl;
use App\Platform\Announcements\SystemAnnouncement;
use App\Platform\Logging\StructuredJsonLogFormatter;
use App\Platform\TaskQueue\AnomalyAlertService;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Monolog\Level;
use Monolog\LogRecord;
use Tests\TestCase;

class Step4ObservabilityDoctorAndScaffolderTest extends TestCase
{
    use DatabaseTransactions;

    public function test_structured_json_log_formatter_redacts_secrets_and_includes_metadata(): void
    {
        $formatter = new StructuredJsonLogFormatter;
        $record = new LogRecord(
            datetime: new DateTimeImmutable,
            channel: 'json_structured',
            level: Level::Warning,
            message: 'Auth attempt check',
            context: [
                'email' => 'ops@example.com',
                'password' => 'SuperSecret123!',
                'api_key' => 'sk_live_secret',
                'nested' => ['client_secret' => 'hidden'],
            ],
        );

        $json = $formatter->format($record);
        $decoded = json_decode($json, true);

        $this->assertIsArray($decoded);
        $this->assertSame('WARNING', $decoded['level']);
        $this->assertSame('Auth attempt check', $decoded['message']);
        $this->assertSame('[REDACTED]', $decoded['context']['password']);
        $this->assertSame('[REDACTED]', $decoded['context']['api_key']);
        $this->assertSame('[REDACTED]', $decoded['context']['nested']['client_secret']);
        $this->assertSame('ops@example.com', $decoded['context']['email']);
    }

    public function test_prometheus_metrics_endpoint_enforces_token_and_exports_metrics(): void
    {
        config()->set('observability.metrics.enabled', true);
        config()->set('observability.metrics.token', 'test-metrics-secret-token');

        // Missing token -> 401
        $this->get(route('observability.metrics'))->assertUnauthorized();

        // Wrong token -> 401
        $this->withToken('wrong-token')->get(route('observability.metrics'))->assertUnauthorized();

        // Valid token -> 200 Prometheus text exposition
        $response = $this->withToken('test-metrics-secret-token')
            ->get(route('observability.metrics'))
            ->assertOk();

        $this->assertStringContainsString('text/plain', (string) $response->headers->get('Content-Type'));
        $response->assertSee('xproject_app_up 1', false);
        $response->assertSee('xproject_database_up 1', false);
        $response->assertSee('xproject_users_total', false);
        $response->assertSee('xproject_queue_failed_jobs', false);
    }

    public function test_anomaly_alert_service_dispatches_signed_webhook_when_configured(): void
    {
        Http::fake([
            'https://1.1.1.1/*' => Http::response(['ok' => true], 200),
            'http://127.0.0.1/*' => Http::response(['ok' => true], 200),
        ]);

        // SSRF private loopback URL must never be dispatched
        config()->set('observability.alert_webhook.url', 'http://127.0.0.1/internal');
        config()->set('observability.alert_webhook.secret', 'webhook-signing-secret');
        $service = app(AnomalyAlertService::class);
        $fpSsrf = 'test_webhook_ssrf_'.uniqid();
        $service->clearCooldown($fpSsrf);
        $service->alertSuperAdmins($fpSsrf, 'SSRF Test', 'Should not reach loopback.', [], 60);
        Http::assertNothingSent();

        // Public HTTPS URL dispatches with HMAC-SHA-256 signature header
        config()->set('observability.alert_webhook.url', 'https://1.1.1.1/alerts');
        $fp = 'test_webhook_'.uniqid();
        $service->clearCooldown($fp);

        $sent = $service->alertSuperAdmins($fp, 'Queue Backlog Alert', 'Queue pending exceeded threshold.', ['pending' => 500], 60);
        $this->assertTrue($sent);

        Http::assertSent(static function ($request): bool {
            $sig = $request->header('X-Platform-Alert-Signature');

            return $request->url() === 'https://1.1.1.1/alerts'
                && isset($sig[0])
                && str_starts_with((string) $sig[0], 'sha256=');
        });
    }

    public function test_platform_doctor_command_runs_cleanly_in_json_mode_without_leaking_secrets(): void
    {
        $exitCode = Artisan::call('platform:doctor', ['--json' => true]);
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $decoded = json_decode($output, true);
        $this->assertIsArray($decoded);
        $this->assertTrue($decoded['ok']);
        $this->assertSame(0, $decoded['summary']['fail']);
        $this->assertStringNotContainsString((string) config('app.key'), $output);
    }

    public function test_platform_scaffolder_cli_commands_support_dry_run_cleanly(): void
    {
        $this->artisan('make:platform-extension', ['name' => 'SampleInventory', '--dry-run' => true])
            ->expectsOutputToContain('app/Extensions/SampleInventory/SampleInventoryExtension.php')
            ->expectsOutputToContain('app/Policies/SampleInventoryPolicy.php')
            ->assertSuccessful();

        $this->artisan('make:platform-module', ['name' => 'FleetDispatch', '--dry-run' => true])
            ->expectsOutputToContain('app/Modules/FleetDispatch/Models/FleetDispatch.php')
            ->expectsOutputToContain('app/Modules/FleetDispatch/Livewire/FleetDispatchIndex.php')
            ->assertSuccessful();
    }

    public function test_new_model_factories_create_valid_records(): void
    {
        $this->assertNotNull(Notification::factory()->create()->id);
        $this->assertNotNull(ShortUrl::factory()->create()->id);
        $this->assertNotNull(SystemAnnouncement::factory()->create()->id);
        $this->assertNotNull(OrganizationUnit::factory()->create()->id);
        $this->assertNotNull(LetterFormat::factory()->create()->id);
        $this->assertNotNull(Form::factory()->create()->id);
        $this->assertNotNull(ServiceCatalog::factory()->create()->id);
    }
}
