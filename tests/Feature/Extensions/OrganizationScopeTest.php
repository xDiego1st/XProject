<?php

declare(strict_types=1);

namespace Tests\Feature\Extensions;

use App\Extensions\OrganizationScope\Models\OrganizationUnit;
use App\Extensions\OrganizationScope\OrganizationScopeExtension;
use App\Extensions\OrganizationScope\Services\OrganizationScopeService;
use App\Extensions\OrganizationScope\Traits\HasDataScope as ExtensionHasDataScope;
use App\Livewire\Extensions\OrganizationScope\OrganizationUnitManager;
use App\Livewire\System\Iam\IamUserScopeManager;
use App\Models\Iam\IamFeatureFlag;
use App\Models\Iam\IamUserScope;
use App\Models\User;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Iam\IamCacheManager;
use App\Policies\OrganizationUnitPolicy;
use App\Traits\HasDataScope as ProxyHasDataScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrganizationScopeTest extends TestCase
{
    use RefreshDatabase;

    protected Role $superAdminRole;

    protected Role $adminRole;

    protected Role $userRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdminRole = Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'], ['level' => 100]);
        $this->adminRole = Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web'], ['level' => 80]);
        $this->userRole = Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web'], ['level' => 10]);

        foreach ([
            'organization_scope.view',
            'organization_scope.manage',
            'iam.scopes.view',
            'iam.scopes.manage',
            'iam.scopes.bypass',
            'iam.manage',
            'iam.view',
        ] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        config()->set('platform.extensions.organization_scope.enabled', true);
        IamCacheManager::invalidateAll();
        app(OrganizationScopeService::class)->invalidateAll();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('test_scoped_records');
        Schema::dropIfExists('test_coded_records');

        parent::tearDown();
    }

    protected function createTestScopedTables(): void
    {
        if (! Schema::hasTable('test_scoped_records')) {
            Schema::create('test_scoped_records', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('organization_unit_id')->nullable();
                $table->string('department')->nullable();
                $table->string('title');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('test_coded_records')) {
            Schema::create('test_coded_records', function (Blueprint $table): void {
                $table->id();
                $table->string('organization_unit_code')->nullable();
                $table->string('title');
                $table->timestamps();
            });
        }
    }

    public function test_extension_implements_contract_and_boots_policy_and_singleton(): void
    {
        $extension = app(OrganizationScopeExtension::class);

        $this->assertInstanceOf(PlatformExtensionContract::class, $extension);
        $this->assertSame('organization_scope', $extension->key());
        $this->assertTrue($extension->isEnabled());

        $permNames = array_column($extension->permissions(), 'name');
        $this->assertContains('organization_scope.view', $permNames);
        $this->assertContains('organization_scope.manage', $permNames);
        $this->assertContains('iam.scopes.manage', $permNames);
        $this->assertContains('iam.scopes.bypass', $permNames);

        $extension->boot();

        $this->assertTrue(app()->bound(OrganizationScopeService::class));
        $this->assertSame(OrganizationUnitPolicy::class, Gate::getPolicyFor(OrganizationUnit::class)::class);
    }

    public function test_organization_unit_hierarchy_and_descendant_resolution(): void
    {
        $root = OrganizationUnit::create(['code' => 'HQ', 'name' => 'Headquarters', 'type' => 'organization']);
        $divOps = OrganizationUnit::create(['parent_id' => $root->id, 'code' => 'DIV-OPS', 'name' => 'Operations Division', 'type' => 'division']);
        $divFin = OrganizationUnit::create(['parent_id' => $root->id, 'code' => 'DIV-FIN', 'name' => 'Finance Division', 'type' => 'division']);
        $deptIt = OrganizationUnit::create(['parent_id' => $divOps->id, 'code' => 'DEPT-IT', 'name' => 'IT Department', 'type' => 'department']);
        $inactiveTeam = OrganizationUnit::create(['parent_id' => $deptIt->id, 'code' => 'TEAM-OLD', 'name' => 'Archived Team', 'type' => 'team', 'is_active' => false]);

        $this->assertTrue($divOps->parent->is($root));
        $this->assertCount(2, $root->children);

        $allDescendants = $root->descendantIds();
        $this->assertEqualsCanonicalizing([$divOps->id, $divFin->id, $deptIt->id, $inactiveTeam->id], $allDescendants);

        $activeDescendants = $root->descendantIds(includeSelf: false, onlyActive: true);
        $this->assertEqualsCanonicalizing([$divOps->id, $divFin->id, $deptIt->id], $activeDescendants);
        $this->assertNotContains($inactiveTeam->id, $activeDescendants);

        $this->assertTrue($root->wouldCreateCycle($deptIt->id));
        $this->assertTrue($root->wouldCreateCycle($root->id));
        $this->assertFalse($divFin->wouldCreateCycle($root->id));

        $user = User::factory()->create();
        IamUserScope::create([
            'user_id' => $user->id,
            'scope_type' => IamUserScope::TYPE_ORGANIZATION_UNIT,
            'scope_value' => $divOps->code,
            'is_active' => true,
        ]);

        $this->assertCount(1, $divOps->scopes);
    }

    public function test_organization_scope_service_resolves_descendants_and_caches_without_tags(): void
    {
        config()->set('cache.default', 'file');
        Cache::setDefaultDriver('file');

        $root = OrganizationUnit::create(['code' => 'CORP', 'name' => 'Corporate', 'type' => 'organization']);
        $child = OrganizationUnit::create(['parent_id' => $root->id, 'code' => 'BR-1', 'name' => 'Branch 1', 'type' => 'branch']);
        $grandChild = OrganizationUnit::create(['parent_id' => $child->id, 'code' => 'UNIT-1A', 'name' => 'Unit 1A', 'type' => 'unit']);
        $otherBranch = OrganizationUnit::create(['parent_id' => $root->id, 'code' => 'BR-2', 'name' => 'Branch 2', 'type' => 'branch']);

        $user = User::factory()->create();
        $user->syncRoles(['USER']);

        $service = app(OrganizationScopeService::class);
        $this->assertSame([], $service->allowedUnitIds($user));

        $scope = IamUserScope::create([
            'user_id' => $user->id,
            'scope_type' => IamUserScope::TYPE_ORGANIZATION_UNIT,
            'scope_value' => $child->code,
            'is_active' => true,
        ]);

        // Cache automatically invalidated by IamUserScope::booted()
        $allowedIds = $service->allowedUnitIds($user);
        $allowedCodes = $service->allowedUnitCodes($user);

        $this->assertEqualsCanonicalizing([$child->id, $grandChild->id], $allowedIds);
        $this->assertEqualsCanonicalizing(['BR-1', 'UNIT-1A'], $allowedCodes);
        $this->assertNotContains($otherBranch->id, $allowedIds);
        $this->assertNotContains($root->id, $allowedIds);

        // Adding a new sub-unit invalidates cache automatically via OrganizationUnit::booted()
        $newSub = OrganizationUnit::create(['parent_id' => $grandChild->id, 'code' => 'TEAM-1A', 'name' => 'Team 1A', 'type' => 'team']);
        $this->assertContains($newSub->id, $service->allowedUnitIds($user));

        // Deactivating user scope revokes access immediately
        $scope->update(['is_active' => false]);
        $this->assertSame([], $service->allowedUnitIds($user));
    }

    public function test_has_data_scope_is_fail_closed_and_supports_hierarchy_and_bypass(): void
    {
        $this->createTestScopedTables();

        $root = OrganizationUnit::create(['code' => 'ORG-HQ', 'name' => 'HQ', 'type' => 'organization']);
        $divA = OrganizationUnit::create(['parent_id' => $root->id, 'code' => 'DIV-A', 'name' => 'Division A', 'type' => 'division']);
        $teamA1 = OrganizationUnit::create(['parent_id' => $divA->id, 'code' => 'TEAM-A1', 'name' => 'Team A1', 'type' => 'team']);
        $divB = OrganizationUnit::create(['parent_id' => $root->id, 'code' => 'DIV-B', 'name' => 'Division B', 'type' => 'division']);

        $recordClass = new class extends Model
        {
            use ExtensionHasDataScope;

            protected $table = 'test_scoped_records';

            protected $guarded = [];
        };

        $codedRecordClass = new class extends Model
        {
            use ProxyHasDataScope;

            protected $table = 'test_coded_records';

            protected $guarded = [];
        };

        $rRoot = $recordClass::create(['organization_unit_id' => $root->id, 'title' => 'Root Record']);
        $rDivA = $recordClass::create(['organization_unit_id' => $divA->id, 'title' => 'Div A Record']);
        $rTeamA1 = $recordClass::create(['organization_unit_id' => $teamA1->id, 'title' => 'Team A1 Record']);
        $rDivB = $recordClass::create(['organization_unit_id' => $divB->id, 'title' => 'Div B Record']);

        $cDivA = $codedRecordClass::create(['organization_unit_code' => 'DIV-A', 'title' => 'Coded Div A']);
        $cTeamA1 = $codedRecordClass::create(['organization_unit_code' => 'TEAM-A1', 'title' => 'Coded Team A1']);
        $cDivB = $codedRecordClass::create(['organization_unit_code' => 'DIV-B', 'title' => 'Coded Div B']);

        // 1. Unauthenticated guest -> 0 rows (fail-closed)
        auth()->logout();
        $this->assertCount(0, $recordClass::applyUserScope(null)->get());

        // 2. Non-SUPER-ADMIN user with 0 scopes -> 0 rows (fail-closed)
        $regularUser = User::factory()->create();
        $regularUser->syncRoles(['USER']);
        $this->assertCount(0, $recordClass::applyUserScope($regularUser)->get());
        $this->assertCount(0, $codedRecordClass::applyUserScope($regularUser)->get());

        // 3. Assign regularUser to DIV-A -> sees DIV-A + TEAM-A1, hides HQ & DIV-B
        IamUserScope::create([
            'user_id' => $regularUser->id,
            'scope_type' => IamUserScope::TYPE_ORGANIZATION_UNIT,
            'scope_value' => 'DIV-A',
            'is_active' => true,
        ]);

        $visibleIds = $recordClass::applyUserScope($regularUser)->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$rDivA->id, $rTeamA1->id], $visibleIds);
        $this->assertNotContains($rRoot->id, $visibleIds);
        $this->assertNotContains($rDivB->id, $visibleIds);

        $visibleCodedIds = $codedRecordClass::applyUserScope($regularUser)->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$cDivA->id, $cTeamA1->id], $visibleCodedIds);
        $this->assertNotContains($cDivB->id, $visibleCodedIds);

        // 4. Disable organization_scope extension -> fail-closed (0 rows for non-SUPER-ADMIN)
        config()->set('platform.extensions.organization_scope.enabled', false);
        $this->assertCount(0, $recordClass::applyUserScope($regularUser)->get());
        config()->set('platform.extensions.organization_scope.enabled', true);

        // 5. SUPER-ADMIN sees all rows
        $superAdmin = User::factory()->create();
        $superAdmin->syncRoles(['SUPER-ADMIN']);
        $this->assertCount(4, $recordClass::applyUserScope($superAdmin)->get());

        // 6. User with iam.scopes.bypass permission sees all rows
        $bypassUser = User::factory()->create();
        $bypassRole = Role::firstOrCreate(['name' => 'MANAGER', 'guard_name' => 'web'], ['level' => 50]);
        $bypassRole->givePermissionTo('iam.scopes.bypass');
        $bypassUser->syncRoles(['MANAGER']);
        IamCacheManager::invalidateAll();

        $this->assertCount(4, $recordClass::applyUserScope($bypassUser)->get());
    }

    public function test_organization_unit_policy_is_fail_closed(): void
    {
        $extension = app(OrganizationScopeExtension::class);
        $extension->boot();

        $unit = OrganizationUnit::create(['code' => 'UNIT-POL', 'name' => 'Policy Unit', 'type' => 'unit']);

        $user = User::factory()->create();
        $user->syncRoles(['USER']);

        $this->assertFalse(Gate::forUser($user)->allows('viewAny', OrganizationUnit::class));
        $this->assertFalse(Gate::forUser($user)->allows('create', OrganizationUnit::class));
        $this->assertFalse(Gate::forUser($user)->allows('update', $unit));
        $this->assertFalse(Gate::forUser($user)->allows('delete', $unit));

        $viewer = User::factory()->create();
        $viewer->syncRoles(['ADMIN']);
        $this->adminRole->givePermissionTo('organization_scope.view');
        IamCacheManager::invalidateAll();

        $this->assertTrue(Gate::forUser($viewer)->allows('viewAny', OrganizationUnit::class));
        $this->assertFalse(Gate::forUser($viewer)->allows('create', OrganizationUnit::class));

        $manager = User::factory()->create();
        $managerRole = Role::firstOrCreate(['name' => 'MANAGER', 'guard_name' => 'web'], ['level' => 50]);
        $managerRole->givePermissionTo('organization_scope.manage');
        $manager->syncRoles(['MANAGER']);
        IamCacheManager::invalidateAll();

        $this->assertTrue(Gate::forUser($manager)->allows('create', OrganizationUnit::class));
        $this->assertTrue(Gate::forUser($manager)->allows('delete', $unit));

        // Feature flag disabled -> fail-closed
        IamFeatureFlag::create([
            'key' => 'module.organization_scope',
            'display_name' => 'Organization Scope',
            'category' => 'module',
            'is_enabled' => false,
        ]);
        IamCacheManager::invalidateFeatureFlags();

        $this->assertFalse(Gate::forUser($manager)->allows('viewAny', OrganizationUnit::class));
        $this->assertFalse(Gate::forUser($manager)->allows('create', OrganizationUnit::class));
    }

    public function test_organization_unit_manager_livewire_crud_authorization_and_dark_mode(): void
    {
        $unauthorized = User::factory()->create();
        $unauthorized->syncRoles(['USER']);

        $this->actingAs($unauthorized);
        Livewire::test(OrganizationUnitManager::class)
            ->assertForbidden();

        $superAdmin = User::factory()->create();
        $superAdmin->syncRoles(['SUPER-ADMIN']);
        $this->actingAs($superAdmin);

        $component = Livewire::test(OrganizationUnitManager::class)
            ->assertOk()
            ->assertSee('.dark-mode .org-modal-content', false)
            ->assertSee('body.dark-mode .org-modal-content', false)
            ->assertSee('html.dark-mode .org-modal-content', false)
            ->assertSee('[data-theme="dark"] .org-modal-content', false)
            ->assertSee('[data-bs-theme="dark"] .org-modal-content', false)
            ->set('code', 'hq-main')
            ->set('name', 'Kantor Pusat')
            ->set('type', 'organization')
            ->set('isActive', true)
            ->call('saveUnit')
            ->assertHasNoErrors();

        $root = OrganizationUnit::where('code', 'HQ-MAIN')->firstOrFail();

        $component
            ->set('parentId', (string) $root->id)
            ->set('code', 'div-tech')
            ->set('name', 'Divisi Teknologi')
            ->set('type', 'division')
            ->call('saveUnit')
            ->assertHasNoErrors();

        $child = OrganizationUnit::where('code', 'DIV-TECH')->firstOrFail();
        $this->assertSame($root->id, $child->parent_id);

        // Cycle prevention: cannot set child as parent of root
        $component
            ->call('editUnit', $root->id)
            ->set('parentId', (string) $child->id)
            ->call('saveUnit')
            ->assertHasErrors(['parentId']);

        // Cannot delete parent while child exists
        $component
            ->call('deleteUnit', $root->id)
            ->assertHasErrors(['delete']);
        $this->assertDatabaseHas('organization_units', ['id' => $root->id, 'deleted_at' => null]);

        // Delete child leaf succeeds (soft delete)
        $component
            ->call('deleteUnit', $child->id)
            ->assertHasNoErrors();
        $this->assertSoftDeleted('organization_units', ['id' => $child->id]);
    }

    public function test_iam_user_scope_manager_livewire_crud_authorization_and_scope_type_validation(): void
    {
        $unit = OrganizationUnit::create([
            'code' => 'DIV-FIN',
            'name' => 'Divisi Keuangan',
            'type' => 'division',
            'is_active' => true,
        ]);

        $inactiveUnit = OrganizationUnit::create([
            'code' => 'DIV-DEAD',
            'name' => 'Divisi Nonaktif',
            'type' => 'division',
            'is_active' => false,
        ]);

        $targetUser = User::factory()->create();
        $targetUser->syncRoles(['USER']);

        // 1. Unauthorized user receives 403
        $unauthorized = User::factory()->create();
        $unauthorized->syncRoles(['USER']);
        $this->actingAs($unauthorized);

        Livewire::test(IamUserScopeManager::class)
            ->assertForbidden();

        // 2. User with iam.scopes.manage can view & manage scopes
        $scopeManager = User::factory()->create();
        $managerRole = Role::firstOrCreate(['name' => 'MANAGER', 'guard_name' => 'web'], ['level' => 50]);
        $managerRole->givePermissionTo('iam.scopes.manage');
        $scopeManager->syncRoles(['MANAGER']);
        IamCacheManager::invalidateAll();

        $this->actingAs($scopeManager);

        $lw = Livewire::test(IamUserScopeManager::class)
            ->assertOk()
            ->assertSee('.dark-mode .scope-modal-content', false)
            ->assertSee('body.dark-mode .scope-modal-content', false)
            ->assertSee('html.dark-mode .scope-modal-content', false)
            ->assertSee('[data-theme="dark"] .scope-modal-content', false)
            ->assertSee('[data-bs-theme="dark"] .scope-modal-content', false);

        // 3. Invalid legacy / arbitrary scope_type is rejected
        $lw->set('userId', (string) $targetUser->id)
            ->set('scopeType', 'wilayah_kecamatan')
            ->set('scopeValue', 'DIV-FIN')
            ->call('saveScope')
            ->assertHasErrors(['scopeType']);

        // 4. Inactive or unknown OrganizationUnit is rejected for organization_unit scope_type
        $lw->set('userId', (string) $targetUser->id)
            ->set('scopeType', IamUserScope::TYPE_ORGANIZATION_UNIT)
            ->set('scopeValue', $inactiveUnit->code)
            ->call('saveScope')
            ->assertHasErrors(['scopeValue']);

        // 5. Valid OrganizationUnit assignment succeeds and links metadata/label
        $lw->set('userId', (string) $targetUser->id)
            ->set('scopeType', IamUserScope::TYPE_ORGANIZATION_UNIT)
            ->set('scopeValue', $unit->code)
            ->set('reason', 'Kepala Divisi Keuangan')
            ->call('saveScope')
            ->assertHasNoErrors();

        $scope = IamUserScope::where('user_id', $targetUser->id)
            ->where('scope_type', IamUserScope::TYPE_ORGANIZATION_UNIT)
            ->where('scope_value', 'DIV-FIN')
            ->firstOrFail();

        $this->assertSame('Divisi Keuangan', $scope->scope_label);
        $this->assertSame($unit->id, $scope->metadata['organization_unit_id'] ?? null);

        // 6. Soft delete & re-assign same scope works cleanly without unique constraint crash
        $lw->call('removeScope', $scope->id);
        $this->assertSoftDeleted('iam_user_scopes', ['id' => $scope->id]);

        $lw->set('userId', (string) $targetUser->id)
            ->set('scopeType', IamUserScope::TYPE_ORGANIZATION_UNIT)
            ->set('scopeValue', $unit->code)
            ->call('saveScope')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('iam_user_scopes', [
            'id' => $scope->id,
            'user_id' => $targetUser->id,
            'scope_type' => IamUserScope::TYPE_ORGANIZATION_UNIT,
            'scope_value' => 'DIV-FIN',
            'deleted_at' => null,
        ]);
    }
}
