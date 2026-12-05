<?php

declare(strict_types=1);

namespace Tests\Feature\Stage3;

use App\Livewire\Page\Login\Dashboard;
use App\Models\Iam\IamFeatureFlag;
use App\Models\Iam\IamUserOverride;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Platform\Contracts\DashboardWidgetRegistry;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\Iam\UnifiedAuthorizationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class Step2DashboardWidgetsTest extends TestCase
{
    use DatabaseTransactions;

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['level' => (int) config("platform.role_scale.{$roleName}", 10)]
        );

        $user = User::factory()->create([
            'email_verified_at' => now(),
            'status_account' => 1,
        ]);
        $user->syncRoles([$role->name]);
        app(UnifiedAuthorizationService::class)->invalidateCache($user);

        return $user;
    }

    public function test_dashboard_widget_registry_registers_core_and_extension_widgets_in_order(): void
    {
        $registry = app(DashboardWidgetRegistry::class);

        $this->assertTrue($registry->has('core.user_stats'));
        $this->assertTrue($registry->has('core.security_posture'));
        $this->assertTrue($registry->has('core.queue_health'));
        $this->assertTrue($registry->has('core.audit_overview'));
        $this->assertTrue($registry->has('ext.forms_activity'));
        $this->assertTrue($registry->has('ext.visitor_trend'));

        $superAdmin = $this->createUserWithRole('SUPER-ADMIN');
        $widgets = $registry->all($superAdmin);
        $keys = array_map(static fn ($w): string => $w->key(), $widgets);

        $this->assertSame([
            'core.user_stats',
            'core.security_posture',
            'core.queue_health',
            'core.audit_overview',
            'ext.forms_activity',
            'ext.visitor_trend',
        ], array_slice($keys, 0, 6));
    }

    public function test_widgets_enforce_iam_permissions_and_extension_feature_flags(): void
    {
        $registry = app(DashboardWidgetRegistry::class);
        $basicUser = $this->createUserWithRole('USER');

        // Unprivileged USER sees 0 admin telemetry widgets
        $this->assertSame([], $registry->all($basicUser));

        // Grant only user.view -> sees only core.user_stats
        $perm = Permission::firstOrCreate(['name' => 'user.view', 'guard_name' => 'web']);
        IamUserOverride::updateOrCreate(
            ['user_id' => $basicUser->id, 'permission_id' => $perm->id],
            ['effect' => 'allow', 'is_active' => true, 'reason' => 'Widget test']
        );
        app(UnifiedAuthorizationService::class)->invalidateCache($basicUser);

        $visibleKeys = array_map(static fn ($w): string => $w->key(), $registry->all($basicUser));
        $this->assertSame(['core.user_stats'], $visibleKeys);

        // Disabling Tier-2 flag for dynamic_forms hides ext.forms_activity even for SUPER-ADMIN
        $superAdmin = $this->createUserWithRole('SUPER-ADMIN');
        IamFeatureFlag::query()->updateOrCreate(
            ['key' => 'module.dynamic_forms'],
            ['display_name' => 'Dynamic Forms', 'is_enabled' => false, 'category' => 'extension']
        );
        app(FeatureFlagService::class)->invalidateAllCache();

        $superKeys = array_map(static fn ($w): string => $w->key(), $registry->all($superAdmin));
        $this->assertNotContains('ext.forms_activity', $superKeys);
        $this->assertContains('core.user_stats', $superKeys);
    }

    public function test_dashboard_livewire_renders_modular_widgets_after_deferred_load(): void
    {
        $superAdmin = $this->createUserWithRole('SUPER-ADMIN');

        Livewire::actingAs($superAdmin)
            ->test(Dashboard::class, ['forceDeferInTests' => true])
            ->assertSet('readyToLoad', false)
            ->assertDontSee('Modular Telemetry Widgets')
            ->call('loadDataInit')
            ->assertSet('readyToLoad', true)
            ->assertSee('Modular Telemetry Widgets')
            ->assertSee('Ringkasan Identitas & Akun')
            ->assertSee('Postur Keamanan & Sesi');
    }
}
