<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Modals\SystemSettingModal;
use App\Livewire\Page\Login\WebSettings as WebSettingsLivewire;
use App\Livewire\Partials\SidebarCounterBadge;
use App\Livewire\Platform\Settings\SmartNavigationSettings;
use App\Models\User;
use App\Models\WebSettings;
use App\Platform\Contracts\SidebarCounterRegistry;
use App\Platform\Iam\SidebarMenuRegistry;
use App\Platform\Settings\SidebarService;
use App\Platform\Settings\SmartNavigationService;
use App\Platform\Settings\TypedWebSettingsRepository;
use App\Providers\PlatformExtensionsServiceProvider;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsAndSmartNavAuthzTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $admin;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->superAdmin = User::factory()->create(['status_account' => true]);
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);

        $this->admin = User::factory()->create(['status_account' => true]);
        $this->admin->syncRoles(['ADMIN']);

        $this->regularUser = User::factory()->create(['status_account' => true]);
        $this->regularUser->syncRoles(['USER']);
    }

    public function test_typed_web_settings_repository_bulk_caches_casts_and_invalidates(): void
    {
        $repo = app(TypedWebSettingsRepository::class);
        $repo->forgetCache();

        $repo->set('test_bool_key', 'true', 'boolean', 'system', true);
        $repo->set('test_int_key', '42', 'integer', 'system', false);
        $repo->set('test_json_key', ['a' => 1, 'b' => 2], 'json', 'system', false);
        $repo->set('test_secret_key', 'top-secret-token', 'encrypted', 'security', false);

        $repo->forgetCache();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->assertTrue($repo->bool('test_bool_key'));
        $this->assertSame(42, $repo->int('test_int_key'));
        $this->assertSame(['a' => 1, 'b' => 2], $repo->json('test_json_key'));
        $this->assertSame('top-secret-token', $repo->get('test_secret_key'));
        $this->assertArrayNotHasKey('test_secret_key', $repo->publicSafe());

        $selectQueries = collect(DB::getQueryLog())
            ->filter(static fn (array $q): bool => str_contains(strtolower($q['query']), 'from "web_settings"') || str_contains(strtolower($q['query']), 'from `web_settings`') || str_contains(strtolower($q['query']), 'from web_settings'));

        $this->assertLessThanOrEqual(1, $selectQueries->count(), 'Bulk load must execute at most 1 web_settings query per request.');
        DB::disableQueryLog();

        // Model update invalidates repository cache cleanly
        $repo->set('test_int_key', '99', 'integer', 'system', false);
        $this->assertSame(99, WebSettings::int('test_int_key'));
    }

    public function test_system_setting_modal_enforces_authorization_and_rejects_svg_and_xss(): void
    {
        // Regular user and ADMIN (without settings.manage) cannot save settings
        $this->actingAs($this->regularUser);
        Livewire::test(SystemSettingModal::class)
            ->assertForbidden();

        $this->actingAs($this->admin);
        Livewire::test(SystemSettingModal::class)
            ->assertForbidden();

        // Direct save invocation by unauthorized user is blocked
        $this->actingAs($this->admin);
        $modal = new SystemSettingModal;
        $modal->name = 'app_name_short';
        $modal->type = 'value';
        $modal->data = 'HackedApp';
        $this->expectException(AuthorizationException::class);
        $modal->save();
    }

    public function test_system_setting_modal_rejects_svg_for_logos_and_sanitizes_login_notice(): void
    {
        $this->actingAs($this->superAdmin);

        // SVG URL / data URI rejected for logo keys (AUD-SEC-02)
        foreach (['app_icon', 'app_logo_light', 'app_logo_dark'] as $logoKey) {
            Livewire::test(SystemSettingModal::class)
                ->set('name', $logoKey)
                ->set('type', 'value')
                ->set('data', 'storage/logos/evil.svg')
                ->call('save')
                ->assertHasErrors(['data']);

            Livewire::test(SystemSettingModal::class)
                ->set('name', $logoKey)
                ->set('type', 'value')
                ->set('data', 'data:image/svg+xml;base64,PHN2ZyBvbmxvYWQ9YWxlcnQoMSk+PC9zdmc+')
                ->call('save')
                ->assertHasErrors(['data']);
        }

        // login_notice_message is sanitized before persisting
        Livewire::test(SystemSettingModal::class)
            ->set('name', 'login_notice_message')
            ->set('type', 'value')
            ->set('data', '<p onclick="alert(1)">Pengumuman Resmi</p><script>alert(2)</script>')
            ->call('save')
            ->assertHasNoErrors();

        $saved = (string) WebSettings::get('login_notice_message');
        $this->assertStringContainsString('Pengumuman Resmi', $saved);
        $this->assertStringNotContainsString('<script', $saved);
        $this->assertStringNotContainsString('onclick', $saved);
    }

    public function test_web_settings_gd_reencodes_raster_logos_and_rejects_svg_or_polyglot(): void
    {
        Storage::fake('public');
        $this->actingAs($this->superAdmin);

        // Reject SVG data URI
        Livewire::test(WebSettingsLivewire::class)
            ->call('updateLogoFromBase64', 'data:image/svg+xml;base64,'.base64_encode('<svg onload="alert(1)"></svg>'), 'app_icon')
            ->assertHasErrors(['logo']);

        // Reject PHP payload disguised as PNG
        Livewire::test(WebSettingsLivewire::class)
            ->call('updateLogoFromBase64', 'data:image/png;base64,'.base64_encode('<?php system($_GET["c"]); ?>'), 'app_logo_light')
            ->assertHasErrors(['logo']);

        // Valid raster PNG is GD-reencoded and stored safely
        $img = imagecreatetruecolor(32, 32);
        $bg = imagecolorallocate($img, 15, 98, 254);
        imagefill($img, 0, 0, $bg);
        ob_start();
        imagepng($img);
        $pngBytes = (string) ob_get_clean();
        unset($img);

        $dataUri = 'data:image/png;base64,'.base64_encode($pngBytes);

        Livewire::test(WebSettingsLivewire::class)
            ->call('updateLogoFromBase64', $dataUri, 'app_logo_light')
            ->assertHasNoErrors()
            ->call('updateLogoFromBase64', $dataUri, 'app_logo_dark')
            ->assertHasNoErrors()
            ->call('updateLogoFromBase64', $dataUri, 'app_icon')
            ->assertHasNoErrors();

        $lightPath = (string) WebSettings::get('app_logo_light');
        $darkPath = (string) WebSettings::get('app_logo_dark');
        $iconPath = (string) WebSettings::get('app_icon');

        $this->assertStringStartsWith('storage/logos/', $lightPath);
        $this->assertStringEndsWith('.png', $lightPath);
        $this->assertStringStartsWith('storage/logos/', $darkPath);
        $this->assertStringStartsWith('storage/logos/', $iconPath);

        $manifestPaths = app(TypedWebSettingsRepository::class)->collectManagedAssetPaths();
        $this->assertContains($lightPath, $manifestPaths);
        $this->assertContains($darkPath, $manifestPaths);
        $this->assertContains($iconPath, $manifestPaths);

        // Unauthorized ADMIN cannot call updateSettings directly
        $this->actingAs($this->admin);
        $component = new WebSettingsLivewire;
        $this->expectException(AuthorizationException::class);
        $component->updateSettings();
    }

    public function test_web_settings_saves_sanitized_notice_and_theme_skin_reflected_in_base_layout(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(WebSettingsLivewire::class)
            ->set('theme_skin', 'emerald')
            ->set('login_notice_enabled', true)
            ->set('login_notice_title', 'Info Pemeliharaan')
            ->set('login_notice_message', '<p>Sistem aktif.</p><script>evil()</script>')
            ->call('updateSettings')
            ->assertHasNoErrors()
            ->assertDispatched('app-skin-updated', skin: 'emerald');

        $this->assertSame('emerald', WebSettings::get('theme_skin'));
        $noticeHtml = (string) WebSettings::get('login_notice_message');
        $this->assertStringContainsString('Sistem aktif.', $noticeHtml);
        $this->assertStringNotContainsString('<script', $noticeHtml);

        $response = $this->get(route('admin.dashboard'));
        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('data-app-skin="emerald"', $content);
        $this->assertStringContainsString('smartNavigationModal', $content);
    }

    public function test_smart_navigation_prevents_open_redirect_enforces_authz_and_skips_parent_accordions(): void
    {
        // Open redirect & XSS scheme checks (NFR-SEC-008)
        $this->assertTrue(SmartNavigationService::isSafeDestination('/dashboard'));
        $this->assertTrue(SmartNavigationService::isSafeDestination(url('/system/overview')));
        $this->assertFalse(SmartNavigationService::isSafeDestination('https://evil.example/phish'));
        $this->assertFalse(SmartNavigationService::isSafeDestination('//evil.example/phish'));
        $this->assertFalse(SmartNavigationService::isSafeDestination('/\\evil.example'));
        $this->assertFalse(SmartNavigationService::isSafeDestination('javascript:alert(1)'));
        $this->assertFalse(SmartNavigationService::isSafeDestination('data:text/html,<script>alert(1)</script>'));

        // Unauthorized user cannot save rules
        $this->actingAs($this->regularUser);
        Livewire::test(SmartNavigationSettings::class)->assertForbidden();

        try {
            SmartNavigationService::saveRules(['admin.dashboard' => ['enabled' => true]]);
            $this->fail('Expected AuthorizationException for regular user.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        // SUPER-ADMIN can save rules, and enrichMenuItems never attaches modal to parent accordions
        $this->actingAs($this->superAdmin);
        SmartNavigationService::saveRules([
            'admin.system.overview' => [
                'enabled' => true,
                'layout' => 'fullscreen',
                'layout_name' => 'Monitor Penuh',
                'title' => 'System Overview',
                'desc' => 'Deskripsi aman.',
                'allow_new_tab' => true,
                'allow_same_tab' => true,
            ],
        ]);

        $menus = [
            [
                'label' => 'System Center',
                'route' => 'admin.system.overview',
                'children' => [
                    [
                        'label' => 'System Overview',
                        'route' => 'admin.system.overview',
                    ],
                ],
            ],
        ];

        SmartNavigationService::enrichMenuItems($menus);

        $this->assertArrayNotHasKey('navigation_confirm', $menus[0]);
        $this->assertTrue($menus[0]['children'][0]['navigation_confirm']['enabled']);
    }

    public function test_sidebar_counter_badge_uses_registry_and_flexible_cache(): void
    {
        $this->actingAs($this->superAdmin);
        Cache::flush();

        $registry = app(SidebarCounterRegistry::class);
        $registry->register('custom.test_counter', static fn (): int => 17);

        // Default lazy render shows shimmer placeholder
        Livewire::test(SidebarCounterBadge::class, [
            'counterConfig' => ['key' => 'custom.test_counter', 'badge_class' => 'badge-info'],
        ])
            ->assertStatus(200)
            ->assertSeeHtml('sidebar-badge-shimmer');

        // Hydrated render resolves count via SidebarCounterRegistry + Cache::flexible
        Livewire::withoutLazyLoading()
            ->test(SidebarCounterBadge::class, [
                'counterConfig' => ['key' => 'custom.test_counter', 'badge_class' => 'badge-info'],
            ])
            ->assertStatus(200)
            ->assertSee('17');
    }

    public function test_app_shell_respects_query_budget_on_warm_cache(): void
    {
        $this->actingAs($this->superAdmin);

        // Warm web_settings and permissions caches
        WebSettings::allCached();
        app(SidebarService::class)->build();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->get(route('admin.dashboard'));
        $response->assertOk();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $webSettingQueries = collect($queries)->filter(
            static fn (array $q): bool => str_contains(strtolower($q['query']), 'web_settings')
        );

        $this->assertSame(0, $webSettingQueries->count(), 'Warm web_settings cache must trigger 0 DB queries during App-Shell render.');
        $this->assertStringContainsString('smartNavigationModal', $response->getContent());
    }

    public function test_system_setting_modal_and_web_settings_block_polyglot_onerror_xss_and_unauthorized_calls(): void
    {
        // Regular user calling SystemSettingModal::save() directly is blocked
        $this->actingAs($this->regularUser);
        $modal = new SystemSettingModal;
        $modal->name = 'app_name_short';
        $modal->type = 'value';
        $modal->data = 'UnauthorizedChange';
        try {
            $modal->save();
            $this->fail('Expected AuthorizationException for regular user.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        // Unauthorized ADMIN calling WebSettings::updateLogoFromBase64() is blocked
        $this->actingAs($this->admin);
        try {
            (new WebSettingsLivewire)->updateLogoFromBase64('data:image/png;base64,iVBORw0KGgo=', 'app_logo');
            $this->fail('Expected AuthorizationException for unauthorized admin.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        // SUPER-ADMIN: PNG+PHP polyglot is rejected and <img onerror>/<svg onload>/javascript: href are stripped
        $this->actingAs($this->superAdmin);
        Storage::fake('public');

        $img = imagecreatetruecolor(16, 16);
        ob_start();
        imagepng($img);
        $pngBytes = (string) ob_get_clean();
        unset($img);

        $polyglotDataUri = 'data:image/png;base64,'.base64_encode($pngBytes.'<?php system($_GET["c"]); ?>');
        Livewire::test(WebSettingsLivewire::class)
            ->call('updateLogoFromBase64', $polyglotDataUri, 'app_logo_light')
            ->assertHasErrors(['logo']);

        Livewire::test(SystemSettingModal::class)
            ->set('name', 'login_notice_message')
            ->set('type', 'value')
            ->set('data', '<img src="x" onerror="alert(1)"><svg onload="alert(2)"></svg><a href="javascript:alert(3)">Klik</a><p>Aman</p>')
            ->call('save')
            ->assertHasNoErrors();

        $saved = (string) WebSettings::get('login_notice_message');
        $this->assertStringContainsString('<p>Aman</p>', $saved);
        $this->assertStringNotContainsString('onerror', $saved);
        $this->assertStringNotContainsString('<svg', $saved);
        $this->assertStringNotContainsString('javascript:', $saved);
    }

    public function test_smart_navigation_blocks_additional_open_redirect_vectors_and_unauthorized_mutations(): void
    {
        foreach ([
            '///evil.com',
            '////evil.com',
            'https://localhost@evil.com',
            'http://evil.com\\@localhost',
            'vbscript:msgbox(1)',
        ] as $unsafeUrl) {
            $this->assertFalse(
                SmartNavigationService::isSafeDestination($unsafeUrl),
                "Expected unsafe URL to be blocked: {$unsafeUrl}"
            );
        }

        $this->actingAs($this->admin);
        foreach (['toggleStatus', 'openEdit'] as $method) {
            try {
                (new SmartNavigationSettings)->{$method}('admin.system.overview');
                $this->fail("Expected AuthorizationException on {$method}.");
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        try {
            SmartNavigationService::resetToDefaults();
            $this->fail('Expected AuthorizationException on resetToDefaults.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_web_settings_route_enforces_menu_access_and_delegates_maintenance_to_system_center(): void
    {
        SidebarMenuRegistry::syncAllRolesDefaults();
        SidebarMenuRegistry::flushAllCache();

        // USER & ADMIN without web_settings menu access are blocked at menu.access middleware
        $this->actingAs($this->regularUser)
            ->get(route('admin.settings.index'))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('admin.settings.index'))
            ->assertForbidden();

        // SUPER-ADMIN can access /web/settings and sees link to System Management Center
        $this->actingAs($this->superAdmin);
        $this->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee(route('admin.system.overview'));

        // WebSettings::updateSettings() must never silently run artisan down without SudoMode/Bypass URL
        Livewire::test(WebSettingsLivewire::class)
            ->set('maintenance_mode', true)
            ->call('updateSettings')
            ->assertHasNoErrors();

        $this->assertFalse(app()->isDownForMaintenance());
    }

    public function test_smart_navigation_settings_collects_extension_sidebar_items(): void
    {
        $this->actingAs($this->superAdmin);

        $originalProvider = app(PlatformExtensionsServiceProvider::class);
        $mockProvider = new class(app()) extends PlatformExtensionsServiceProvider
        {
            public function sidebarItems(): array
            {
                return [
                    [
                        'heading' => 'Ekstensi Uji',
                    ],
                    [
                        'label' => 'Peta Ekstensi',
                        'icon' => 'ni ni-map',
                        'route' => 'ext.custom.map',
                        'desc' => 'Halaman peta dari ekstensi',
                        'navigation_confirm' => [
                            'enabled' => true,
                            'layout' => 'map',
                            'layout_name' => 'Spatial Map Ekstensi',
                        ],
                    ],
                ];
            }
        };

        app()->instance(PlatformExtensionsServiceProvider::class, $mockProvider);

        try {
            $component = Livewire::test(SmartNavigationSettings::class);
            $sidebarItems = $component->get('sidebarItems');
            $rules = $component->get('rules');

            $this->assertArrayHasKey('ext.custom.map', $sidebarItems);
            $this->assertSame('Peta Ekstensi', $sidebarItems['ext.custom.map']['label']);
            $this->assertSame('Ekstensi Uji', $sidebarItems['ext.custom.map']['heading']);
            $this->assertTrue((bool) ($rules['ext.custom.map']['enabled'] ?? false));
            $this->assertSame('map', $rules['ext.custom.map']['layout'] ?? null);

            $component->call('toggleStatus', 'ext.custom.map')
                ->assertHasNoErrors();

            $updatedRules = SmartNavigationService::getAllRules();
            $this->assertFalse((bool) ($updatedRules['ext.custom.map']['enabled'] ?? true));
        } finally {
            app()->instance(PlatformExtensionsServiceProvider::class, $originalProvider);
        }
    }
}
