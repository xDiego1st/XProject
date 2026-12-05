<?php

namespace Tests\Feature\Iam;

use App\Livewire\System\Iam\IamAccessManager;
use App\Livewire\System\Iam\IamFeatureFlagDetail;
use App\Livewire\System\Iam\IamFeatureFlagList;
use App\Livewire\System\Iam\IamSimulator;
use App\Livewire\System\Iam\IamUserOverrideManager;
use App\Models\Iam\IamFeatureFlag;
use App\Models\Iam\IamPermissionGroup;
use App\Models\Iam\IamPermissionGroupItem;
use App\Models\Iam\IamUserOverride;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Iam\AuthorizationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class IamCenterUiTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdminUser;

    protected User $adminUser;

    protected User $targetUser;

    protected Role $adminRole;

    protected Role $userRole;

    protected Permission $testPerm;

    protected Permission $signaturePerm;

    protected function setUp(): void
    {
        parent::setUp();

        AuthorizationService::flushAllCache();

        $this->adminRole = Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web']);
        $this->userRole = Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web']);

        $this->testPerm = Permission::firstOrCreate(['name' => 'test.ui_perm', 'guard_name' => 'web']);
        $this->signaturePerm = Permission::firstOrCreate(['name' => 'signature.sign', 'guard_name' => 'web']);

        $group = IamPermissionGroup::firstOrCreate([
            'name' => 'General',
        ], [
            'display_name' => 'General Permissions',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        if (Schema::hasTable('iam_permission_group_items')) {
            IamPermissionGroupItem::firstOrCreate([
                'group_id' => $group->id,
                'permission_id' => $this->testPerm->id,
            ], [
                'sort_order' => 1,
            ]);
        } else {
            $this->testPerm->update(['group_id' => $group->id]);
        }

        $this->superAdminUser = User::factory()->create();
        $this->superAdminUser->syncRoles(['SUPER-ADMIN']);

        $this->adminUser = User::factory()->create();
        $this->adminUser->syncRoles(['ADMIN']);

        $this->targetUser = User::factory()->create();
        $this->targetUser->syncRoles(['ADMIN']);
    }

    public function test_access_manager_renders_role_cards_and_saves_permissions(): void
    {
        $this->actingAs($this->superAdminUser);

        Livewire::test(IamAccessManager::class)
            ->call('selectRole', $this->adminRole->id)
            ->call('togglePermission', $this->testPerm->name)
            ->call('savePermissions')
            ->assertDispatched('sweet-alert')
            ->assertDispatched('toastMagic');

        $this->assertTrue($this->adminRole->hasPermissionTo($this->testPerm->name));
    }

    public function test_access_manager_prevents_user_role_from_receiving_signature_permissions(): void
    {
        $this->actingAs($this->superAdminUser);

        Livewire::test(IamAccessManager::class)
            ->call('selectRole', $this->userRole->id)
            ->call('togglePermission', $this->signaturePerm->name)
            ->assertDispatched('sweet-alert');

        $this->assertFalse($this->userRole->hasPermissionTo($this->signaturePerm->name));
    }

    public function test_access_manager_supports_client_side_alpine_editor_and_saves_batch_permissions(): void
    {
        $this->actingAs($this->superAdminUser);

        $test = Livewire::test(IamAccessManager::class)
            ->call('selectRole', $this->adminRole->id)
            ->assertSee('iamAccessEditor')
            ->assertSee('togglePerm')
            ->assertDontSee('wire:click="togglePermission');

        // Test client-side batch array submission
        $test->call('savePermissions', [$this->testPerm->name])
            ->assertDispatched('permissions-saved')
            ->assertDispatched('sweet-alert')
            ->assertDispatched('toastMagic');

        $this->assertTrue($this->adminRole->fresh()->hasPermissionTo($this->testPerm->name));
    }

    public function test_iam_styles_contain_quad_ancestor_dark_mode_rules(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->syncRoles(['SUPER-ADMIN']);

        $response = $this->actingAs($superAdmin)->get(route('admin.iam.access.index'));
        $response->assertStatus(200);

        // Quad-ancestor selector checks for dark mode standard
        $content = $response->getContent();
        $this->assertStringContainsString('.dark-mode .sec-stat-card', $content);
        $this->assertStringContainsString('body.dark-mode .sec-stat-card', $content);
        $this->assertStringContainsString('[data-theme="dark"] .sec-stat-card', $content);
        $this->assertStringContainsString('[data-bs-theme="dark"] .sec-stat-card', $content);
        $this->assertStringContainsString('.dark-mode .perm-card-compact', $content);
    }

    public function test_user_override_manager_can_add_and_remove_deny_override(): void
    {
        $this->actingAs($this->superAdminUser);

        // Berikan izin global ke role
        $this->adminRole->givePermissionTo($this->testPerm);
        AuthorizationService::flushAllCache();

        $this->assertTrue($this->targetUser->hasPermissionTo($this->testPerm->name));

        // Buka modal dan toggle deny override
        Livewire::test(IamUserOverrideManager::class)
            ->call('openManageModal', $this->targetUser->id)
            ->set("denyReasons.{$this->testPerm->id}", 'Testing Deny Override UI')
            ->call('toggleDenyOverride', $this->testPerm->id)
            ->assertDispatched('sweet-alert');

        // Verifikasi database dan engine
        $this->assertDatabaseHas('iam_user_overrides', [
            'user_id' => $this->targetUser->id,
            'permission_id' => $this->testPerm->id,
            'effect' => 'deny',
        ]);

        $this->assertFalse($this->targetUser->hasPermissionTo($this->testPerm->name));

        // Pulihkan (cabut deny override)
        Livewire::test(IamUserOverrideManager::class)
            ->call('openManageModal', $this->targetUser->id)
            ->call('toggleDenyOverride', $this->testPerm->id)
            ->assertDispatched('sweet-alert');

        $this->assertDatabaseMissing('iam_user_overrides', [
            'user_id' => $this->targetUser->id,
            'permission_id' => $this->testPerm->id,
        ]);

        $this->assertTrue($this->targetUser->hasPermissionTo($this->testPerm->name));
    }

    public function test_access_simulator_computes_trace_correctly(): void
    {
        $this->actingAs($this->superAdminUser);

        $this->adminRole->givePermissionTo($this->testPerm);
        AuthorizationService::flushAllCache();

        // 1. Uji kondisi awal (ALLOW)
        Livewire::test(IamSimulator::class)
            ->set('selectedUserId', $this->targetUser->id)
            ->set('selectedPermission', $this->testPerm->name)
            ->call('simulate')
            ->assertSet('simulationResult.effective_result', 'ALLOW');

        // 2. Pasang Deny Override
        IamUserOverride::create([
            'user_id' => $this->targetUser->id,
            'permission_id' => $this->testPerm->id,
            'effect' => 'deny',
            'reason' => 'Simulator test deny',
            'is_active' => true,
        ]);
        AuthorizationService::flushAllCache();

        // 3. Uji kembali (DENIED)
        Livewire::test(IamSimulator::class)
            ->set('selectedUserId', $this->targetUser->id)
            ->set('selectedPermission', $this->testPerm->name)
            ->call('simulate')
            ->assertSet('simulationResult.effective_result', 'DENY');
    }

    public function test_feature_flag_list_renders_modern_ui_and_metrics(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->syncRoles(['SUPER-ADMIN']);
        $this->actingAs($superAdmin);

        $flag = IamFeatureFlag::create([
            'key' => 'test_feature_key_modern',
            'display_name' => 'Fitur Pengujian Modern',
            'description' => 'Deskripsi testing modern UI',
            'category' => 'module',
            'is_enabled' => true,
            'created_by' => $superAdmin->id,
        ]);

        Livewire::test(IamFeatureFlagList::class)
            ->assertSee('Feature Flags & Runtime Toggles')
            ->assertSee('sec-hero-banner')
            ->assertSee('sec-stat-card')
            ->assertSee('Fitur Pengujian Modern')
            ->assertSee('test_feature_key_modern')
            ->assertSee('ON (Aktif)')
            ->call('toggleFlag', $flag->id)
            ->assertDispatched('sweet-alert');

        $this->assertFalse($flag->fresh()->is_enabled);
    }

    public function test_feature_flag_detail_renders_properly_with_target_override(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->syncRoles(['SUPER-ADMIN']);
        $this->actingAs($superAdmin);

        $flag = IamFeatureFlag::create([
            'key' => 'test_feature_detail_flag',
            'display_name' => 'Fitur Detail Testing',
            'description' => 'Detail test',
            'category' => 'security',
            'is_enabled' => false,
            'created_by' => $superAdmin->id,
        ]);

        Livewire::test(IamFeatureFlagDetail::class, ['id' => $flag->id])
            ->assertSee('Fitur Detail Testing')
            ->assertSee('GLOBAL OFF')
            ->assertSee('sec-hero-banner')
            ->assertSee('sec-section-card')
            ->set('targetType', 'role')
            ->set('targetId', $this->adminRole->id)
            ->set('targetIsEnabled', true)
            ->set('targetReason', 'Beta override for administrator')
            ->call('addTarget')
            ->assertDispatched('sweet-alert');

        $this->assertDatabaseHas('iam_feature_flag_targets', [
            'feature_flag_id' => $flag->id,
            'target_type' => 'role',
            'target_id' => $this->adminRole->id,
            'is_enabled' => true,
        ]);
    }

    public function test_dashboard_apexcharts_have_wire_ignore(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->syncRoles(['SUPER-ADMIN']);
        $this->actingAs($superAdmin);

        $response = $this->get(route('admin.dashboard'));
        $response->assertStatus(200);

        // Verify wire:ignore on all 8 ApexCharts containers
        $response->assertSee('wire:ignore id="chart-visitor-trend"', false);
        $response->assertSee('wire:ignore id="chart-service-velocity"', false);
        $response->assertSee('wire:ignore id="chart-service-categories"', false);
        $response->assertSee('wire:ignore id="chart-system-activity"', false);
        $response->assertSee('wire:ignore id="chart-device-platforms"', false);
        $response->assertSee('wire:ignore id="chart-revenue-stream"', false);
        $response->assertSee('wire:ignore id="chart-district-rankings"', false);
        $response->assertSee('wire:ignore id="chart-sla-radar"', false);
        $response->assertSee('SVG NaN Shield', false);
    }
}
