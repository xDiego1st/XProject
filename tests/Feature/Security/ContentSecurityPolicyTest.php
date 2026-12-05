<?php

namespace Tests\Feature\Security;

use App\Platform\Security\CspNonceService;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

class ContentSecurityPolicyTest extends TestCase
{
    public function test_nonce_is_generated_and_bound_to_container_and_vite(): void
    {
        $response = $this->get('/login');

        $response->assertSuccessful();

        $this->assertTrue(app()->has('csp-nonce'));
        $nonce = app('csp-nonce');
        $this->assertNotEmpty($nonce);
        $this->assertSame($nonce, Vite::cspNonce());
    }

    public function test_blade_nonce_directive_renders_valid_nonce_attribute(): void
    {
        app()->instance('csp-nonce', 'mocked-secret-nonce-12345');

        $compiled = Blade::render('<script @nonce>console.log("hello");</script>');

        $this->assertStringContainsString('nonce="mocked-secret-nonce-12345"', $compiled);

        $inlineNonce = Blade::render('nonce="@cspNonce"');
        $this->assertSame('nonce="mocked-secret-nonce-12345"', $inlineNonce);
    }

    public function test_csp_header_is_enforced_when_enabled(): void
    {
        Config::set('csp.enabled', true);
        Config::set('csp.report_only', false);

        $response = $this->get('/login');

        $response->assertSuccessful();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'geolocation=(self), microphone=(), camera=(self)');

        $cspHeader = $response->headers->get('Content-Security-Policy');
        $this->assertNotNull($cspHeader);

        $nonce = app('csp-nonce');
        $this->assertStringContainsString("'nonce-{$nonce}'", $cspHeader);
        $this->assertStringContainsString("'strict-dynamic'", $cspHeader);
        $this->assertStringContainsString('report-uri /api/csp-violations', $cspHeader);
    }

    public function test_csp_report_only_mode_sets_report_only_header(): void
    {
        Config::set('csp.enabled', true);
        Config::set('csp.report_only', true);

        $response = $this->get('/login');

        $response->assertSuccessful();
        $response->assertHeaderMissing('Content-Security-Policy');
        $response->assertHeader('Content-Security-Policy-Report-Only');

        $cspReportOnly = $response->headers->get('Content-Security-Policy-Report-Only');
        $this->assertNotNull($cspReportOnly);
        $this->assertStringContainsString('report-uri /api/csp-violations', $cspReportOnly);
    }

    public function test_csp_violation_reporting_endpoint_receives_and_logs_payload(): void
    {
        Log::shouldReceive('channel')
            ->with('single')
            ->once()
            ->andReturnSelf();

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                return $message === 'CSP Violation detected'
                    && ($context['blocked_uri'] ?? null) === 'eval'
                    && ($context['violated_directive'] ?? null) === 'script-src';
            });

        $payload = [
            'csp-report' => [
                'document-uri' => 'https://projectstarter.test/system/dashboard',
                'violated-directive' => 'script-src',
                'blocked-uri' => 'eval',
                'line-number' => 42,
                'source-file' => 'https://projectstarter.test/assets/js/app.js',
                'disposition' => 'enforce',
            ],
        ];

        $response = $this->postJson('/api/csp-violations', $payload);

        $response->assertNoContent();
    }

    public function test_csp_refactor_command_reports_all_templates_compliant(): void
    {
        $this->artisan('csp:refactor', ['--dry-run' => true])
            ->expectsOutputToContain('No CSP violations or un-nonced scripts detected! All templates compliant.')
            ->assertExitCode(0);
    }

    public function test_livewire_csp_safe_is_enabled_by_default_and_toastmagic_scripts_receive_nonce(): void
    {
        $this->assertTrue((bool) config('livewire.csp_safe'));

        Config::set('csp.enabled', true);
        Config::set('csp.report_only', false);

        $response = $this->get('/login');
        $response->assertSuccessful();

        $nonce = app('csp-nonce');
        $html = (string) $response->getContent();

        // Every executable <script> tag on the rendered login page (including Livewire & ToastMagic) MUST have the active nonce
        preg_match_all('/<script(\s+[^>]*?)?>/is', $html, $matches);
        $this->assertNotEmpty($matches[0]);

        foreach ($matches[0] as $scriptTag) {
            if (preg_match('/\btype=["\'](?:application\/(?:ld\+)?json|text\/(?:html|template))["\']/i', $scriptTag)) {
                continue;
            }
            $this->assertStringContainsString(
                'nonce="'.$nonce.'"',
                $scriptTag,
                "Executable script tag missing active CSP nonce: {$scriptTag}"
            );
        }

        // Verify CspNonceService::injectNonceIntoScriptTags preserves JSON scripts and already-nonced scripts
        $service = app(CspNonceService::class);
        $sample = '<script src="/a.js"></script><script type="application/json">{"a":1}</script><script nonce="existing">1</script>';
        $processed = $service->injectNonceIntoScriptTags($sample, 'test-nonce');

        $this->assertStringContainsString('<script nonce="test-nonce" src="/a.js"></script>', $processed);
        $this->assertStringContainsString('<script type="application/json">{"a":1}</script>', $processed);
        $this->assertStringContainsString('<script nonce="existing">1</script>', $processed);
    }
}
