<?php

declare(strict_types=1);

namespace Tests\Feature\Stage3;

use App\Extensions\Campaigns\CampaignService;
use App\Extensions\ImportExport\Reconcilers\RoleLookupReconciler;
use App\Extensions\OrganizationScope\Models\OrganizationUnit;
use App\Livewire\Data\TableUserList;
use App\Livewire\Extensions\ShortUrls\ShortUrlManager;
use App\Livewire\Page\System\User\PageUserDetail;
use App\Livewire\Partials\Sidebar;
use App\Livewire\System\Iam\IamRoleList;
use App\Models\Iam\IamUserOverride;
use App\Models\Permission;
use App\Models\Role;
use App\Models\ShortUrl;
use App\Models\User;
use App\Platform\Contracts\LookupReconciliationContract;
use App\Platform\Iam\IamUserScope;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\Settings\SidebarService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class Step1AdminUxAndContractsTest extends TestCase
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

    private function grantOverride(User $user, string $permissionName): void
    {
        $perm = Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
        IamUserOverride::updateOrCreate(
            ['user_id' => $user->id, 'permission_id' => $perm->id],
            ['effect' => 'allow', 'is_active' => true, 'reason' => 'Test grant']
        );
        app(UnifiedAuthorizationService::class)->invalidateCache($user);
    }

    public function test_super_admin_can_suspend_and_activate_user_in_table_and_detail_with_session_revocation(): void
    {
        $superAdmin = $this->createUserWithRole('SUPER-ADMIN');
        $target = $this->createUserWithRole('USER');

        // Seed an active API token to verify revocation on suspend
        $target->createToken('test-device');
        $this->assertSame(1, $target->tokens()->count());

        // Self-suspend must be denied even for SUPER-ADMIN
        $this->assertTrue(Gate::forUser($superAdmin)->denies('toggleStatus', $superAdmin));

        Livewire::actingAs($superAdmin)
            ->test(TableUserList::class, ['role' => 'ALL'])
            ->call('toggleStatus', $target->id);

        $target->refresh();
        $this->assertSame(0, (int) $target->status_account);
        $this->assertSame(0, $target->tokens()->count());

        // Reactivate from PageUserDetail
        Livewire::actingAs($superAdmin)
            ->test(PageUserDetail::class, ['id' => encrypt($target->id)])
            ->call('toggleAccountStatus');

        $target->refresh();
        $this->assertSame(1, (int) $target->status_account);
    }

    public function test_create_role_mandiri_enforces_hierarchy_and_creates_custom_role(): void
    {
        $superAdmin = $this->createUserWithRole('SUPER-ADMIN');
        $roleName = 'AUDITOR_TEST_'.strtoupper(Str::random(5));

        Livewire::actingAs($superAdmin)
            ->test(IamRoleList::class)
            ->call('openCreateRoleModal')
            ->set('newRoleName', $roleName)
            ->set('newRoleLevel', 35)
            ->set('newRoleDescription', 'Custom internal auditor role')
            ->call('createRole')
            ->assertHasNoErrors();

        $created = Role::where('name', $roleName)->first();
        $this->assertNotNull($created);
        $this->assertSame(35, (int) $created->level);
        $this->assertFalse((bool) $created->is_system);

        // Non-SUPER-ADMIN with iam.manage cannot create role at or above their own level
        $admin = $this->createUserWithRole('ADMIN');
        $this->grantOverride($admin, 'iam.manage');
        $this->grantOverride($admin, 'iam.view');

        Livewire::actingAs($admin)
            ->test(IamRoleList::class)
            ->call('openCreateRoleModal')
            ->set('newRoleName', 'ESCALATED_'.strtoupper(Str::random(4)))
            ->set('newRoleLevel', 80)
            ->call('createRole')
            ->assertHasErrors(['newRoleLevel']);
    }

    public function test_self_service_access_request_feature_is_removed_and_override_expiry_command_works(): void
    {
        $user = $this->createUserWithRole('USER');
        $perm = Permission::firstOrCreate(['name' => 'forms.view', 'guard_name' => 'web']);

        // Self-service access request routes and sidebar entry must be completely removed
        $this->assertFalse(Route::has('admin.account.access-requests'));
        $this->assertFalse(Route::has('admin.iam.access-requests.index'));
        $this->assertFalse(Route::has('admin.iam.access-requests.show'));

        $this->actingAs($user)
            ->get('/account/access-requests')
            ->assertNotFound();

        $this->actingAs($user)
            ->get('/system/iam/access-requests')
            ->assertNotFound();

        $sidebarJson = (string) json_encode(app(SidebarService::class)->build());
        $this->assertStringNotContainsString('Pengajuan Akses Saya', $sidebarJson);
        $this->assertStringNotContainsString('admin.account.access-requests', $sidebarJson);

        // Expired IAM override is automatically deactivated by artisan iam:expire-overrides
        $override = IamUserOverride::create([
            'user_id' => $user->id,
            'permission_id' => $perm->id,
            'effect' => 'allow',
            'reason' => 'Temporary expired grant',
            'expires_at' => now()->subHour(),
            'is_active' => true,
        ]);

        $this->artisan('iam:expire-overrides')->assertSuccessful();
        $this->assertFalse((bool) $override->fresh()->is_active);
    }

    public function test_sidebar_renders_profile_and_notification_menus_without_duplicates(): void
    {
        $superAdmin = $this->createUserWithRole('SUPER-ADMIN');

        $html = Livewire::actingAs($superAdmin)
            ->test(Sidebar::class)
            ->assertOk()
            ->html();

        $this->assertSame(
            1,
            substr_count($html, 'href="'.route('admin.profile.show').'"'),
            'Profil Saya link must appear exactly once in the sidebar.'
        );
        $this->assertSame(
            1,
            substr_count($html, 'href="'.route('admin.notifications.index').'"'),
            'Notifikasi link must appear exactly once in the sidebar.'
        );
        $this->assertStringNotContainsString('Akun & Sistem', $html);
    }

    public function test_short_url_manager_crud_ssrf_guard_and_policy(): void
    {
        $superAdmin = $this->createUserWithRole('SUPER-ADMIN');
        $basicUser = $this->createUserWithRole('USER');

        // Unauthorized user receives 403
        $this->actingAs($basicUser)
            ->get(route('admin.system.short-urls.index'))
            ->assertForbidden();

        // Authorized SUPER-ADMIN sees deferred placeholder cleanly
        Livewire::actingAs($superAdmin)
            ->test(ShortUrlManager::class, ['forceDeferInTests' => true])
            ->assertSet('readyToLoad', false)
            ->call('loadDataInit')
            ->assertSet('readyToLoad', true);

        // SSRF internal IP is blocked
        Livewire::actingAs($superAdmin)
            ->test(ShortUrlManager::class)
            ->call('openCreateModal')
            ->set('originalUrl', 'http://169.254.169.254/latest/meta-data/')
            ->set('customCode', 'ssrf-test')
            ->call('save')
            ->assertHasErrors(['originalUrl']);

        // Valid internal safe path succeeds
        $code = 't-'.strtolower(Str::random(6));
        Livewire::actingAs($superAdmin)
            ->test(ShortUrlManager::class)
            ->call('openCreateModal')
            ->set('originalUrl', '/dashboard')
            ->set('customCode', $code)
            ->call('save')
            ->assertHasNoErrors();

        $record = ShortUrl::where('code', $code)->firstOrFail();
        $this->assertFalse($record->isExpired());

        // Toggle expiration & delete
        Livewire::actingAs($superAdmin)
            ->test(ShortUrlManager::class)
            ->call('toggleExpiration', $record->id);
        $this->assertTrue($record->fresh()->isExpired());

        Livewire::actingAs($superAdmin)
            ->test(ShortUrlManager::class)
            ->call('deleteShortUrl', $record->id);
        $this->assertNull(ShortUrl::find($record->id));
    }

    public function test_platform_contracts_lookup_reconciler_audience_extension_and_has_data_scope(): void
    {
        // 1. LookupReconciliationContract & RoleLookupReconciler
        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'], ['level' => 100]);
        $reconciler = new RoleLookupReconciler;
        $this->assertInstanceOf(LookupReconciliationContract::class, $reconciler);

        $exact = $reconciler->reconcile('super-admin');
        $this->assertTrue($exact['matched']);
        $this->assertSame('SUPER-ADMIN', $exact['resolved_value']);

        $options = $reconciler->lookupOptions();
        $this->assertNotEmpty($options);
        $this->assertArrayHasKey('value', $options[0]);
        $this->assertArrayHasKey('label', $options[0]);

        // 2. NotificationAudienceExtensionContract & HasDataScope on OrganizationUnit
        if (! Schema::hasTable('organization_units') || ! Schema::hasTable('iam_user_scopes')) {
            $this->markTestSkipped('Organization scope tables not migrated.');
        }

        $rootCode = 'ORG_'.strtoupper(Str::random(5));
        $childCode = 'SUB_'.strtoupper(Str::random(5));
        $otherCode = 'OTH_'.strtoupper(Str::random(5));

        $root = OrganizationUnit::create(['code' => $rootCode, 'name' => 'Root Org', 'type' => 'organization', 'is_active' => true]);
        $child = OrganizationUnit::create(['parent_id' => $root->id, 'code' => $childCode, 'name' => 'Child Unit', 'type' => 'unit', 'is_active' => true]);
        $other = OrganizationUnit::create(['code' => $otherCode, 'name' => 'Other Org', 'type' => 'organization', 'is_active' => true]);

        $scopedUser = $this->createUserWithRole('MANAGER');
        $childUser = $this->createUserWithRole('USER');

        IamUserScope::create([
            'user_id' => $scopedUser->id,
            'scope_type' => IamUserScope::TYPE_ORGANIZATION_UNIT,
            'scope_value' => $root->code,
            'is_active' => true,
        ]);
        IamUserScope::create([
            'user_id' => $childUser->id,
            'scope_type' => IamUserScope::TYPE_ORGANIZATION_UNIT,
            'scope_value' => $child->code,
            'is_active' => true,
        ]);

        // HasDataScope on OrganizationUnit restricts query to root + child (not other)
        $visibleIds = OrganizationUnit::query()->applyUserScope($scopedUser)->pluck('id')->all();
        $this->assertContains($root->id, $visibleIds);
        $this->assertContains($child->id, $visibleIds);
        $this->assertNotContains($other->id, $visibleIds);

        // OrganizationUnitAudienceExtension auto-registered on CampaignService
        $campaignService = app(CampaignService::class);
        $this->assertArrayHasKey('organization_unit', $campaignService->audienceExtensions());

        $resolved = $campaignService->resolveAudienceUsers([
            'audience_extension' => 'organization_unit',
            'unit_codes' => [$root->code],
            'include_descendants' => true,
        ]);

        $resolvedIds = $resolved->pluck('id')->all();
        $this->assertContains($scopedUser->id, $resolvedIds);
        $this->assertContains($childUser->id, $resolvedIds);
        $this->assertCount(2, $scopedUser->iamScopes()->get()->merge($childUser->iamScopes()->get()));
    }
}
