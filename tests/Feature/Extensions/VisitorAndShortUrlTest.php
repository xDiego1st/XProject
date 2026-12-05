<?php

declare(strict_types=1);

namespace Tests\Feature\Extensions;

use App\Extensions\VisitorAndShortUrl\Jobs\RecordVisitorVisitJob;
use App\Extensions\VisitorAndShortUrl\Models\WebAnalyticsVisit;
use App\Extensions\VisitorAndShortUrl\ShortUrlExtension;
use App\Extensions\VisitorAndShortUrl\VisitorAnalyticsExtension;
use App\Http\Middleware\AsyncVisitorTrackerMiddleware;
use App\Livewire\System\VisitorDeviceCenter;
use App\Livewire\System\VisitorManagement\VisitorList;
use App\Models\ShortUrl;
use App\Models\User;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\Iam\IamFeatureFlag;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Services\ShortUrlService;
use App\Services\System\VisitorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use Livewire\Livewire;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VisitorAndShortUrlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'], ['level' => 100]);
        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web'], ['level' => 80]);
        Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web'], ['level' => 10]);

        Permission::firstOrCreate(['name' => 'visitor.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'visitor.manage', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'short_urls.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'short_urls.manage', 'guard_name' => 'web']);

        config()->set('platform.extensions.visitor_analytics.enabled', true);
        config()->set('platform.extensions.short_urls.enabled', true);
    }

    public function test_extension_classes_implement_platform_extension_contract(): void
    {
        $visitorExt = app(VisitorAnalyticsExtension::class);
        $shortUrlExt = app(ShortUrlExtension::class);

        $this->assertInstanceOf(PlatformExtensionContract::class, $visitorExt);
        $this->assertSame('visitor_analytics', $visitorExt->key());
        $this->assertTrue($visitorExt->isEnabled());
        $this->assertNotEmpty($visitorExt->permissions());

        $this->assertInstanceOf(PlatformExtensionContract::class, $shortUrlExt);
        $this->assertSame('short_urls', $shortUrlExt->key());
        $this->assertTrue($shortUrlExt->isEnabled());
        $this->assertNotEmpty($shortUrlExt->permissions());
    }

    public function test_async_visitor_tracker_middleware_dispatches_job_for_get_pages_and_excludes_internal_paths(): void
    {
        Queue::fake();

        Route::middleware(AsyncVisitorTrackerMiddleware::class)->group(function (): void {
            Route::get('/test-landing', fn () => response('ok'));
            Route::post('/test-landing', fn () => response('posted'));
            Route::get('/livewire/update', fn () => response('lw'));
            Route::get('/api/ping', fn () => response('pong'));
            Route::get('/up', fn () => response('up'));
            Route::get('/up/ready', fn () => response('ready'));
            Route::get('/_debugbar/open', fn () => response('dbg'));
            Route::get('/telescope/requests', fn () => response('tel'));
        });

        // 1. Normal GET page -> dispatches RecordVisitorVisitJob
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X) AppleWebKit/537.36 Chrome/120.0'])
            ->get('/test-landing')
            ->assertOk();

        Queue::assertPushed(RecordVisitorVisitJob::class, function (RecordVisitorVisitJob $job): bool {
            return $job->payload['method'] === 'GET'
                && $job->payload['path'] === '/test-landing';
        });

        // 2. Excluded routes & non-GET methods -> MUST NOT dispatch
        Queue::fake();
        $this->post('/test-landing')->assertOk();
        $this->get('/livewire/update')->assertOk();
        $this->get('/api/ping')->assertOk();
        $this->get('/up')->assertOk();
        $this->get('/up/ready')->assertOk();
        $this->get('/_debugbar/open')->assertOk();
        $this->get('/telescope/requests')->assertOk();
        $this->withHeaders(['X-Livewire' => 'true'])->get('/test-landing')->assertOk();

        Queue::assertNothingPushed();
    }

    public function test_async_visitor_tracker_middleware_skips_when_extension_or_feature_flag_disabled(): void
    {
        Queue::fake();

        $middleware = app(AsyncVisitorTrackerMiddleware::class);
        $request = Request::create('/dashboard', 'GET');

        // Disabled via config
        config()->set('platform.extensions.visitor_analytics.enabled', false);
        $middleware->handle($request, fn () => response('ok'));
        Queue::assertNothingPushed();

        // Re-enable config, disable via FeatureFlagService
        config()->set('platform.extensions.visitor_analytics.enabled', true);
        IamFeatureFlag::query()->updateOrCreate(
            ['key' => 'module.visitor_analytics'],
            ['display_name' => 'Extension: Visitor Analytics', 'is_enabled' => false]
        );
        app(FeatureFlagService::class)->invalidateAllCache();

        $middleware->handle($request, fn () => response('ok'));
        Queue::assertNothingPushed();
    }

    public function test_record_visitor_visit_job_persists_safely_with_truncation_and_prune(): void
    {
        $user = User::factory()->create(['status_account' => 1]);
        $longPath = '/'.str_repeat('a', 600);

        $job = new RecordVisitorVisitJob([
            'method' => 'GET_VERY_LONG_METHOD_NAME',
            'path' => $longPath,
            'url' => 'https://example.com'.$longPath,
            'referer' => '   ',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/124.0.0.0 Safari/537.36',
            'ip_address' => '203.0.113.42',
            'user_id' => $user->id,
            'visited_at' => now()->toIso8601String(),
        ]);

        $job->handle();

        $visit = WebAnalyticsVisit::query()->first();
        $this->assertNotNull($visit);
        $this->assertSame(16, strlen((string) $visit->method));
        $this->assertSame(500, strlen((string) $visit->path));
        $this->assertNull($visit->referer);
        $this->assertSame('Windows', $visit->platform);
        $this->assertSame('Google Chrome', $visit->browser);
        $this->assertSame('Desktop', $visit->device);
        $this->assertSame('203.0.113.42', $visit->ip_address);
        $this->assertSame($user->id, $visit->user_id);

        // Old visit for pruning
        WebAnalyticsVisit::query()->create([
            'method' => 'GET',
            'path' => '/old-page',
            'url' => 'https://example.com/old-page',
            'ip_address' => '198.51.100.10',
            'visited_at' => now()->subDays(120),
        ]);

        $this->assertSame(2, WebAnalyticsVisit::query()->count());
        Artisan::call('visitors:prune', ['--days' => 90]);
        $this->assertSame(1, WebAnalyticsVisit::query()->count());
        $this->assertSame('/'.str_repeat('a', 499), WebAnalyticsVisit::query()->first()->path);
    }

    public function test_visitor_device_center_renders_metrics_and_enforces_authorization(): void
    {
        WebAnalyticsVisit::query()->create([
            'method' => 'GET',
            'path' => '/dashboard',
            'url' => 'https://example.com/dashboard',
            'device' => 'Desktop',
            'platform' => 'macOS',
            'browser' => 'Apple Safari',
            'ip_address' => '198.51.100.1',
            'visited_at' => now(),
        ]);
        WebAnalyticsVisit::query()->create([
            'method' => 'GET',
            'path' => '/forms',
            'url' => 'https://example.com/forms',
            'device' => 'Mobile',
            'platform' => 'Android',
            'browser' => 'Google Chrome',
            'ip_address' => '198.51.100.2',
            'visited_at' => now(),
        ]);

        // Unauthorized regular user -> 403
        $regularUser = User::factory()->create(['status_account' => 1]);
        $regularUser->syncRoles(['USER']);

        Livewire::actingAs($regularUser)
            ->test(VisitorDeviceCenter::class)
            ->assertForbidden();

        Livewire::actingAs($regularUser)
            ->test(VisitorList::class)
            ->assertForbidden();

        // User with visitor.view -> can view metrics & list, CANNOT clear logs (403)
        $viewer = User::factory()->create(['status_account' => 1]);
        $viewer->syncRoles(['ADMIN']);
        $viewerRole = Role::findByName('ADMIN');
        $viewerRole->givePermissionTo('visitor.view');
        app(UnifiedAuthorizationService::class)->invalidateCache($viewer);

        app(VisitorService::class)->flushCache();

        Livewire::actingAs($viewer)
            ->test(VisitorDeviceCenter::class)
            ->assertOk()
            ->assertSee('Total Visitors')
            ->assertSee('2')
            ->call('executeClearLogs')
            ->assertForbidden();

        Livewire::actingAs($viewer)
            ->test(VisitorList::class)
            ->assertOk()
            ->assertSee('198.51.100.1')
            ->assertSee('198.51.100.2');

        // SUPER-ADMIN -> can view and clear logs
        $superAdmin = User::factory()->create(['status_account' => 1]);
        $superAdmin->syncRoles(['SUPER-ADMIN']);

        Livewire::actingAs($superAdmin)
            ->test(VisitorDeviceCenter::class)
            ->assertOk()
            ->call('executeClearLogs')
            ->assertOk();

        $this->assertSame(0, WebAnalyticsVisit::query()->count());
    }

    public function test_visitor_service_computes_portable_analytics_package(): void
    {
        WebAnalyticsVisit::query()->create([
            'method' => 'GET',
            'path' => '/home',
            'url' => 'https://example.com/home',
            'device' => 'Desktop',
            'platform' => 'Linux',
            'browser' => 'Mozilla Firefox',
            'ip_address' => '203.0.113.50',
            'visited_at' => now(),
        ]);

        $service = app(VisitorService::class);
        $packageDay = $service->getAnalyticsPackage(1, true);
        $packageMonth = $service->getAnalyticsPackage(30, true);

        $this->assertSame(1, $packageDay['summary']['total_visits']);
        $this->assertSame(1, $packageDay['summary']['unique_visitors']);
        $this->assertCount(24, $packageDay['trend']['categories']);
        $this->assertSame(1, $packageMonth['summary']['total_visits']);
        $this->assertSame(['Mozilla Firefox'], $packageMonth['browsers']['labels']);
        $this->assertSame(['Linux'], $packageMonth['platforms']['labels']);
    }

    public function test_short_url_service_rejects_xss_and_ssrf_targets_on_creation_and_resolution(): void
    {
        $unsafeUrls = [
            'javascript:alert(1)',
            'data:text/html,<script>alert(1)</script>',
            'vbscript:msgbox(1)',
            'http://127.0.0.1/admin',
            'https://127.0.0.1/admin',
            'http://localhost/admin',
            'http://169.254.169.254/latest/meta-data',
            'http://10.0.0.1/internal',
            'http://192.168.1.1/router',
            '//evil.example.com/phish',
        ];

        foreach ($unsafeUrls as $unsafeUrl) {
            try {
                ShortUrlService::shorten($unsafeUrl);
                $this->fail("Expected ShortUrlService::shorten() to reject unsafe URL [{$unsafeUrl}].");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }

        // Also test tampered / legacy unsafe DB rows on resolve()
        $xssRow = ShortUrl::query()->create([
            'code' => 'xss001',
            'original_url' => 'javascript:alert(1)',
            'clicks_count' => 0,
        ]);
        $ssrfRow = ShortUrl::query()->create([
            'code' => 'ssrf01',
            'original_url' => 'http://169.254.169.254/latest/meta-data',
            'clicks_count' => 0,
        ]);

        $this->assertNull(ShortUrlService::resolve('xss001'));
        $this->assertNull(ShortUrlService::resolve('ssrf01'));
        $this->assertSame(0, $xssRow->fresh()->clicks_count);
        $this->assertSame(0, $ssrfRow->fresh()->clicks_count);
    }

    public function test_short_url_service_resolves_safe_urls_increments_clicks_and_respects_expiry_and_flags(): void
    {
        $shortUrl = ShortUrlService::shorten('https://8.8.8.8/docs');
        $code = basename((string) parse_url($shortUrl, PHP_URL_PATH));

        $this->assertSame('https://8.8.8.8/docs', ShortUrlService::resolve($code));
        $this->assertSame(1, ShortUrl::query()->where('code', $code)->value('clicks_count'));

        // Relative internal safe path
        $internalShort = ShortUrlService::shorten('/dashboard');
        $internalCode = basename((string) parse_url($internalShort, PHP_URL_PATH));
        $this->assertSame('/dashboard', ShortUrlService::resolve($internalCode));

        // Expired link returns null
        ShortUrl::query()->create([
            'code' => 'exp001',
            'original_url' => 'https://8.8.8.8/expired',
            'clicks_count' => 0,
            'expires_at' => now()->subMinute(),
        ]);
        $this->assertNull(ShortUrlService::resolve('exp001'));

        // Disabled via FeatureFlagService returns null on resolve
        IamFeatureFlag::query()->updateOrCreate(
            ['key' => 'module.short_urls'],
            ['display_name' => 'Extension: Short URLs', 'is_enabled' => false]
        );
        app(FeatureFlagService::class)->invalidateAllCache();
        $this->assertNull(ShortUrlService::resolve($code));

        // Re-enable flag, disable via config returns null on resolve and throws on shorten
        IamFeatureFlag::query()->where('key', 'module.short_urls')->update(['is_enabled' => true]);
        app(FeatureFlagService::class)->invalidateAllCache();

        config()->set('platform.extensions.short_urls.enabled', false);
        $this->assertNull(ShortUrlService::resolve($code));

        $this->expectException(RuntimeException::class);
        ShortUrlService::shorten('https://8.8.8.8/new');
    }
}
