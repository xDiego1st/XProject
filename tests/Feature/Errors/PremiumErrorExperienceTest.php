<?php

declare(strict_types=1);

namespace Tests\Feature\Errors;

use App\Models\User;
use App\Platform\Audit\CorrelationContextMiddleware;
use App\Platform\Support\ErrorExperienceCatalog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PremiumErrorExperienceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_all_fifteen_error_views_render_with_unique_context_and_xbot_expressions(): void
    {
        $expectedHeadlines = [
            400 => "Something Doesn't Look Right",
            401 => 'Your Session Needs Attention',
            402 => 'Activation Is Required to Continue',
            403 => 'This Area Is Restricted',
            404 => 'Lost in the Digital Space?',
            405 => "This Action Isn't Supported",
            408 => 'The Request Timed Out',
            419 => 'Your Session Has Expired',
            422 => "We Couldn't Process That Request",
            429 => "Let's Take a Little Break",
            500 => 'Something Went Wrong',
            501 => 'This Capability Is Not Available Yet',
            502 => 'We Lost Connection Somewhere',
            503 => "We'll Be Back Shortly",
            504 => 'That Took Longer Than Expected',
        ];

        $definitions = ErrorExperienceCatalog::definitions();

        foreach ($expectedHeadlines as $status => $headline) {
            $exception = new HttpException($status);
            $html = View::make("errors.{$status}", ['exception' => $exception])->render();

            $this->assertStringContainsString("data-error-status=\"{$status}\"", $html);
            $this->assertStringContainsString((string) $status, $html);
            $this->assertStringContainsString(e($headline), $html);
            $this->assertStringContainsString('xp-mascot-svg', $html);
            $this->assertStringContainsString(
                'data-mascot-expression="'.$definitions[$status]['mascot'].'"',
                $html
            );
            $this->assertStringContainsString('role="main"', $html);
            $this->assertStringContainsString('aria-labelledby="xp-err-headline"', $html);
            $this->assertStringNotContainsString('onclick=', $html);
        }
    }

    public function test_smart_recovery_actions_adapt_between_guest_and_authenticated_users(): void
    {
        $guest404 = View::make('errors.404', ['exception' => new HttpException(404)])->render();
        $this->assertStringContainsString('Ke Beranda', $guest404);
        $this->assertStringNotContainsString('Buka Dasbor', $guest404);

        $guest401 = View::make('errors.401', ['exception' => new HttpException(401)])->render();
        $this->assertStringContainsString('Masuk (Sign In)', $guest401);
        $this->assertStringContainsString(route('login'), $guest401);

        $user = User::factory()->create();
        $this->actingAs($user);

        $auth404 = View::make('errors.404', ['exception' => new HttpException(404)])->render();
        $this->assertStringContainsString('Buka Dasbor', $auth404);
        $this->assertStringContainsString(route('admin.dashboard'), $auth404);
    }

    public function test_rate_limit_429_displays_only_real_retry_after_and_never_fabricates_countdown(): void
    {
        $withoutHeader = View::make('errors.429', ['exception' => new HttpException(429)])->render();
        $this->assertStringNotContainsString('data-retry-after=', $withoutHeader);

        $withHeader = View::make('errors.429', [
            'exception' => new HttpException(429, '', null, ['Retry-After' => '45']),
        ])->render();
        $this->assertStringContainsString('data-retry-after="45"', $withHeader);
        $this->assertStringContainsString('data-retry-countdown>45</span>', $withHeader);
    }

    public function test_maintenance_503_renders_safely_without_exception_and_sanitizes_messages(): void
    {
        $clean503 = View::make('errors.503')->render();
        $this->assertStringContainsString('We&#039;ll Be Back Shortly', $clean503);
        $this->assertStringContainsString('data-mascot-expression="maintenance"', $clean503);

        $withSafeNotice = View::make('errors.503', [
            'exception' => new HttpException(503, 'Pemeliharaan sistem terjadwal hingga pukul 04.00 WIB.'),
        ])->render();
        $this->assertStringContainsString('Pemeliharaan sistem terjadwal hingga pukul 04.00 WIB.', $withSafeNotice);

        $withUnsafeNotice = View::make('errors.503', [
            'exception' => new HttpException(503, 'SQLSTATE[08006] DB_PASSWORD=secret /var/www/app.php'),
        ])->render();
        $this->assertStringNotContainsString('SQLSTATE', $withUnsafeNotice);
        $this->assertStringNotContainsString('DB_PASSWORD', $withUnsafeNotice);
        $this->assertStringNotContainsString('/var/www/app.php', $withUnsafeNotice);
    }

    public function test_sensitive_exception_details_are_never_exposed_in_error_pages(): void
    {
        $sensitiveMessage = 'SQLSTATE[42P01]: SELECT * FROM users WHERE password = DB_PASSWORD=TopSecret123 in /Users/dev/app/Models/User.php APP_KEY=base64:LeakKey Stack trace #0';

        foreach ([403, 500, 502, 504] as $status) {
            $html = View::make("errors.{$status}", [
                'exception' => new HttpException($status, $sensitiveMessage),
            ])->render();

            $this->assertStringNotContainsString('SQLSTATE', $html);
            $this->assertStringNotContainsString('SELECT * FROM users', $html);
            $this->assertStringNotContainsString('TopSecret123', $html);
            $this->assertStringNotContainsString('/Users/dev/app/Models/User.php', $html);
            $this->assertStringNotContainsString('LeakKey', $html);
            $this->assertStringNotContainsString('Stack trace', $html);
        }
    }

    public function test_browser_404_renders_premium_html_with_real_correlation_reference_id(): void
    {
        $response = $this->get('/halaman-tidak-ditemukan-uji-xbot-404');

        $response->assertStatus(404);
        $response->assertHeader(CorrelationContextMiddleware::HEADER_NAME);

        $correlationId = (string) $response->headers->get(CorrelationContextMiddleware::HEADER_NAME);
        $this->assertNotSame('', $correlationId);

        $response->assertSee('Lost in the Digital Space?', false);
        $response->assertSee('data-mascot-expression="explorer"', false);
        $response->assertSee('data-copy-ref="'.$correlationId.'"', false);
    }

    public function test_api_and_json_requests_keep_json_error_responses_instead_of_html(): void
    {
        $apiNotFound = $this->get('/api/endpoint-yang-tidak-ada-uji-error');
        $apiNotFound->assertStatus(404);
        $apiNotFound->assertHeader('content-type', 'application/json');
        $apiNotFound->assertJson(['success' => false]);
        $this->assertStringNotContainsString('xp-mascot-svg', $apiNotFound->getContent());

        $apiMethodNotAllowed = $this->delete('/api/login');
        $apiMethodNotAllowed->assertStatus(405);
        $apiMethodNotAllowed->assertHeader('content-type', 'application/json');
        $apiMethodNotAllowed->assertJson(['success' => false]);
        $this->assertStringNotContainsString('xp-mascot-svg', $apiMethodNotAllowed->getContent());

        $ajaxWebNotFound = $this->getJson('/halaman-tidak-ditemukan-ajax-404');
        $ajaxWebNotFound->assertStatus(404);
        $ajaxWebNotFound->assertHeader('content-type', 'application/json');
        $this->assertStringNotContainsString('xp-mascot-svg', $ajaxWebNotFound->getContent());

        $browserMethodNotAllowed = $this->delete('/up');
        $browserMethodNotAllowed->assertStatus(405);
        $browserMethodNotAllowed->assertSee('This Action Isn&#039;t Supported', false);
        $browserMethodNotAllowed->assertSee('data-mascot-expression="method"', false);
    }

    public function test_error_layout_synchronizes_light_and_dark_theme_cookies_and_accessibility_contracts(): void
    {
        $darkResponse = $this->withUnencryptedCookie('trezo_theme', 'dark')
            ->get('/halaman-uji-dark-mode-404');

        $darkResponse->assertStatus(404);
        $darkResponse->assertSee('data-theme="dark"', false);
        $darkResponse->assertSee('data-bs-theme="dark"', false);
        $darkResponse->assertSee('class="dark-mode"', false);
        $darkResponse->assertSee('prefers-reduced-motion', false);
        $darkResponse->assertSee('xp-skip-link', false);
        $darkResponse->assertSee('data-xp-theme-toggle', false);

        $lightResponse = $this->withUnencryptedCookie('trezo_theme', 'light')
            ->get('/halaman-uji-light-mode-404');

        $lightResponse->assertStatus(404);
        $lightResponse->assertSee('data-theme="light"', false);
        $lightResponse->assertSee('data-bs-theme="light"', false);
    }

    public function test_forbidden_403_html_does_not_leak_internal_permission_or_role_names(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get('/system/iam/access');

        $response->assertStatus(403);
        $response->assertSee('This Area Is Restricted', false);
        $response->assertSee('data-mascot-expression="guardian"', false);
        $response->assertDontSee('iam.access.manage');
    }

    public function test_error_pages_execute_zero_database_queries_during_rendering(): void
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            foreach ([400, 401, 403, 404, 419, 429, 500, 502, 503, 504] as $status) {
                $html = View::make("errors.{$status}", ['exception' => new HttpException($status)])->render();
                $this->assertNotSame('', trim($html));
            }

            $queries = DB::getQueryLog();
            $this->assertSame([], $queries, 'Error pages must not depend on database queries during rendering.');
        } finally {
            DB::disableQueryLog();
        }
    }
}
