<?php

declare(strict_types=1);

namespace Tests\Feature\Extensions;

use App\Extensions\ImportExport\Adapters\UserImportAdapter;
use App\Extensions\ImportExport\Enums\ImportJobStatus;
use App\Extensions\ImportExport\Enums\ImportStrategy;
use App\Extensions\ImportExport\Models\ImportJob;
use App\Extensions\VisitorAndShortUrl\Jobs\RecordVisitorVisitJob;
use App\Http\Middleware\AsyncVisitorTrackerMiddleware;
use App\Models\Iam\IamFeatureFlag;
use App\Models\User;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\Iam\IamCacheManager;
use App\Platform\Iam\MenuAccessRegistry;
use App\Platform\Iam\SidebarMenuRegistry;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\Settings\SidebarService;
use App\Providers\PlatformExtensionsServiceProvider;
use Database\Seeders\IamDefaultSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Http\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExtensionsModularityAndAuthzTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $admin;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(IamDefaultSeeder::class);

        $this->superAdmin = User::factory()->create(['status_account' => true]);
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);

        $this->admin = User::factory()->create(['status_account' => true]);
        $this->admin->syncRoles(['ADMIN']);

        $this->regularUser = User::factory()->create(['status_account' => true]);
        $this->regularUser->syncRoles(['USER']);

        IamCacheManager::invalidateAll();
    }

    public function test_all_extensions_have_valid_classes_and_boot_cleanly_via_provider(): void
    {
        $extensions = config('platform.extensions', []);

        $expectedEnabledKeys = [
            'dynamic_forms',
            'service_catalog',
            'import_export',
            'campaigns',
            'organization_scope',
            'document_numbering',
            'digital_signature',
            'api_access_keys',
            'visitor_analytics',
            'short_urls',
            'workflow',
            'webhooks',
            'document_generation',
            'reporting',
        ];
        $expectedOptInKeys = [
            'sso_oidc',
            'ai_assistant',
        ];

        $this->assertCount(16, $extensions);
        foreach ($expectedEnabledKeys as $key) {
            $this->assertArrayHasKey($key, $extensions);
            $this->assertTrue((bool) ($extensions[$key]['enabled'] ?? false), "Extension [{$key}] must be enabled by default.");
            $this->assertNotEmpty($extensions[$key]['class'] ?? null, "Extension [{$key}] must register a 'class' binding.");
            $this->assertTrue(class_exists($extensions[$key]['class']));
            $this->assertTrue(
                is_subclass_of($extensions[$key]['class'], PlatformExtensionContract::class),
                "Extension [{$key}] class must implement PlatformExtensionContract."
            );
        }
        foreach ($expectedOptInKeys as $key) {
            $this->assertArrayHasKey($key, $extensions);
            $this->assertFalse((bool) ($extensions[$key]['enabled'] ?? true), "Opt-in extension [{$key}] must be disabled by default.");
            $this->assertTrue(is_subclass_of($extensions[$key]['class'], PlatformExtensionContract::class));
        }

        $provider = new PlatformExtensionsServiceProvider($this->app);
        $provider->register();
        $provider->boot();

        $permissionNames = collect($provider->permissions())
            ->map(static fn (string|array $item): string => is_array($item) ? (string) ($item['name'] ?? '') : $item)
            ->filter()
            ->values()
            ->all();

        foreach ([
            'import_export.view',
            'import_export.manage',
            'import_export.execute',
            'import_export.export',
            'organization_scope.view',
            'organization_scope.manage',
            'iam.scopes.view',
            'iam.scopes.manage',
            'iam.scopes.bypass',
            'letter-formats.view',
            'letter-formats.manage',
            'signature.view',
            'signature.manage',
            'access-keys.view',
            'access-keys.manage',
            'visitor.view',
            'visitor.manage',
            'short_urls.view',
            'short_urls.manage',
        ] as $expectedPermission) {
            $this->assertContains($expectedPermission, $permissionNames);
            $this->assertDatabaseHas('permissions', ['name' => $expectedPermission, 'guard_name' => 'web']);
        }
    }

    public function test_digital_signature_extension_registers_user_signatures_in_file_manifest_registry(): void
    {
        $userWithSig = User::factory()->create([
            'status_account' => true,
            'signature_path' => 'signatures/user-sig-001.png',
        ]);

        $registry = $this->app->make(RegisteredFileManifestRegistry::class);

        $this->assertTrue($registry->has('core.user_profile_photos'));
        $this->assertTrue($registry->has('extension.digital_signature.user_signatures'));
        $this->assertContains('signatures/user-sig-001.png', $registry->collectReferencedPaths());
        $this->assertNotNull($userWithSig->id);
    }

    public function test_disabling_extension_in_config_skips_migration_folder_loading(): void
    {
        $targetPath = database_path('migrations/extensions/organization_scope');
        $this->assertDirectoryExists($targetPath);

        $capturedPathsWhenDisabled = [];
        config()->set('platform.extensions.organization_scope.enabled', false);

        $disabledProvider = new class($this->app, $capturedPathsWhenDisabled) extends PlatformExtensionsServiceProvider
        {
            /** @var array<int, string> */
            public array $loadedPaths = [];

            public function __construct($app, &$ignored)
            {
                parent::__construct($app);
            }

            protected function loadMigrationsFrom($paths): void
            {
                foreach ((array) $paths as $path) {
                    $this->loadedPaths[] = (string) $path;
                }
            }

            public function exposeLoadExtensionMigrations(): void
            {
                $this->loadExtensionMigrations();
            }
        };

        $disabledProvider->exposeLoadExtensionMigrations();
        $this->assertNotContains($targetPath, $disabledProvider->loadedPaths);

        config()->set('platform.extensions.organization_scope.enabled', true);

        $enabledProvider = new class($this->app) extends PlatformExtensionsServiceProvider
        {
            /** @var array<int, string> */
            public array $loadedPaths = [];

            protected function loadMigrationsFrom($paths): void
            {
                foreach ((array) $paths as $path) {
                    $this->loadedPaths[] = (string) $path;
                }
            }

            public function exposeLoadExtensionMigrations(): void
            {
                $this->loadExtensionMigrations();
            }
        };

        $enabledProvider->exposeLoadExtensionMigrations();
        $this->assertContains($targetPath, $enabledProvider->loadedPaths);
    }

    public function test_two_tier_extension_control_gates_routes_and_sidebar_menus(): void
    {
        // All Phase 7 admin routes load cleanly with valid breadcrumbs for SUPER-ADMIN when enabled
        $this->actingAs($this->superAdmin);

        $phase7Routes = [
            'organization_scope' => [
                'route' => route('admin.system.organization-units.index'),
                'flag' => 'module.organization_scope',
            ],
            'document_numbering' => [
                'route' => route('admin.system.letter-formats.index'),
                'flag' => 'module.document_numbering',
            ],
            'digital_signature' => [
                'route' => route('admin.signature.settings'),
                'flag' => 'module.digital_signature',
            ],
            'api_access_keys' => [
                'route' => route('admin.system.access-keys.index'),
                'flag' => 'module.api_access_keys',
            ],
            'visitor_analytics' => [
                'route' => route('admin.system.visitor-device.index'),
                'flag' => 'module.visitor_analytics',
            ],
        ];

        foreach ($phase7Routes as $extKey => $info) {
            $this->get($info['route'])->assertOk();
        }
        $this->get(route('admin.iam.scopes.index'))->assertOk();

        // Sidebar contains Organization Units & Scopes under IAM CENTER for SUPER-ADMIN
        Auth::login($this->superAdmin);
        $sidebar = app(SidebarService::class)->build();
        $iamCenter = collect($sidebar)->firstWhere('label', 'IAM CENTER');
        $this->assertNotNull($iamCenter);
        $iamChildrenRoutes = collect($iamCenter['children'] ?? [])->pluck('route')->all();
        $this->assertContains('admin.system.organization-units.index', $iamChildrenRoutes);
        $this->assertContains('admin.iam.scopes.index', $iamChildrenRoutes);

        // Tier 1: Disabling each extension in config/platform.php blocks its route even for SUPER-ADMIN
        foreach ($phase7Routes as $extKey => $info) {
            config()->set("platform.extensions.{$extKey}.enabled", false);
            $this->get($info['route'])->assertForbidden();
            config()->set("platform.extensions.{$extKey}.enabled", true);
        }

        // Disabling organization_scope in config also blocks admin.iam.scopes.index and hides sidebar items
        config()->set('platform.extensions.organization_scope.enabled', false);
        $this->get(route('admin.iam.scopes.index'))->assertForbidden();

        $sidebarDisabled = app(SidebarService::class)->build();
        $iamCenterDisabled = collect($sidebarDisabled)->firstWhere('label', 'IAM CENTER');
        $disabledRoutes = collect($iamCenterDisabled['children'] ?? [])->pluck('route')->all();
        $this->assertNotContains('admin.system.organization-units.index', $disabledRoutes);
        $this->assertNotContains('admin.iam.scopes.index', $disabledRoutes);

        // Re-enable config (Tier 1), disable Tier 2 via IamFeatureFlag -> blocked + hidden
        config()->set('platform.extensions.organization_scope.enabled', true);
        IamFeatureFlag::query()->updateOrCreate(
            ['key' => 'module.organization_scope'],
            ['display_name' => 'Extension: Organization Scope', 'is_enabled' => false, 'category' => 'extension']
        );
        app(FeatureFlagService::class)->invalidateAllCache();

        $this->get(route('admin.system.organization-units.index'))->assertForbidden();
        $this->get(route('admin.iam.scopes.index'))->assertForbidden();

        $sidebarFlagOff = app(SidebarService::class)->build();
        $iamCenterFlagOff = collect($sidebarFlagOff)->firstWhere('label', 'IAM CENTER');
        $flagOffRoutes = collect($iamCenterFlagOff['children'] ?? [])->pluck('route')->all();
        $this->assertNotContains('admin.system.organization-units.index', $flagOffRoutes);
        $this->assertNotContains('admin.iam.scopes.index', $flagOffRoutes);
    }

    public function test_organization_units_route_enforces_menu_and_permission_authorization(): void
    {
        // Regular USER -> 403
        $this->actingAs($this->regularUser)
            ->get(route('admin.system.organization-units.index'))
            ->assertForbidden();

        // ADMIN without organization_scope.view/manage -> 403
        $this->actingAs($this->admin)
            ->get(route('admin.system.organization-units.index'))
            ->assertForbidden();

        // ADMIN granted organization_scope.view -> 200 OK
        $adminRole = Role::findByName('ADMIN');
        $adminRole->givePermissionTo(Permission::findByName('organization_scope.view'));
        app(UnifiedAuthorizationService::class)->invalidateAllCache();
        SidebarMenuRegistry::flushAllCache();
        IamCacheManager::invalidateAll();

        $this->actingAs($this->admin)
            ->get(route('admin.system.organization-units.index'))
            ->assertOk();

        // Registry mappings include all Phase 7 route keys
        $this->assertContains('organization_units', MenuAccessRegistry::getMenuKeysForRoute('admin.system.organization-units.index'));
        $this->assertContains('visitor_device', MenuAccessRegistry::getMenuKeysForRoute('admin.system.visitor-device.index'));
        $this->assertContains('access_keys', MenuAccessRegistry::getMenuKeysForRoute('admin.system.access-keys.index'));
        $this->assertContains('letter_formats', MenuAccessRegistry::getMenuKeysForRoute('admin.system.letter-formats.index'));
        $this->assertContains('signature_settings', MenuAccessRegistry::getMenuKeysForRoute('admin.signature.settings'));
    }

    public function test_internal_imports_download_route_enforces_policy_and_feature_gate(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $otherAdmin = User::factory()->create(['status_account' => true]);
        $otherAdmin->syncRoles(['ADMIN']);

        $job = ImportJob::create([
            'job_uuid' => (string) Str::uuid(),
            'adapter_key' => 'users',
            'status' => ImportJobStatus::Completed->value,
            'lookup_overrides' => [
                '_meta' => [
                    'strategy' => ImportStrategy::Upsert->value,
                    'schema_fingerprint' => app(UserImportAdapter::class)->fieldSchema()->fingerprint(),
                    'error_report_path' => 'exports/test-owner-report.xlsx',
                ],
            ],
            'created_by' => $this->admin->id,
        ]);

        Storage::disk('private')->put('exports/test-owner-report.xlsx', 'xlsx-binary-content');

        $url = route('internal.imports.download', [
            'jobUuid' => $job->job_uuid,
            'type' => 'error-report',
        ]);

        // Unauthenticated -> redirect to login
        $this->get($url)->assertRedirect(route('login'));

        // Regular USER -> 403
        $this->actingAs($this->regularUser)
            ->get($url)
            ->assertForbidden();

        // Another ADMIN who does NOT own the job -> 403 (anti-IDOR via ImportJobPolicy)
        $this->actingAs($otherAdmin)
            ->get($url)
            ->assertForbidden();

        // Owner ADMIN -> 200 OK with nosniff header
        $response = $this->actingAs($this->admin)->get($url);
        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');

        // Disabled import_export extension blocks download even for SUPER-ADMIN
        config()->set('platform.extensions.import_export.enabled', false);
        $this->actingAs($this->superAdmin)
            ->get($url)
            ->assertForbidden();
    }

    public function test_async_visitor_tracker_middleware_replaces_sync_log_visits_in_web_stack(): void
    {
        /** @var Kernel $kernel */
        $kernel = $this->app->make(HttpKernel::class);
        $middlewareGroups = $kernel->getMiddlewareGroups();
        $webGroup = $middlewareGroups['web'] ?? [];

        $this->assertContains(AsyncVisitorTrackerMiddleware::class, $webGroup);
        $this->assertNotContains('Shetabit\\Visitor\\Middlewares\\LogVisits', $webGroup);

        Queue::fake();

        $this->actingAs($this->superAdmin)
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X) Chrome/125.0'])
            ->get(route('admin.dashboard'))
            ->assertOk();

        Queue::assertPushed(RecordVisitorVisitJob::class);
    }
}
