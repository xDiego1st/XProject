<?php

namespace Tests\Feature\Iam;

use App\Models\Iam\IamUserOverride;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Iam\AuthorizationService;
use App\Services\Sidebar\SidebarService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SidebarAuthorizationEnforcementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sidebar_respects_deny_override_and_hides_menu_item(): void
    {
        $role = Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web']);
        $perm = Permission::firstOrCreate(['name' => 'users.view', 'guard_name' => 'web']);

        $role->givePermissionTo($perm);

        $user = User::factory()->create();
        $user->syncRoles(['ADMIN']);

        AuthorizationService::flushAllCache();

        $sidebarService = app(SidebarService::class);

        // 1. Awalnya user bisa melihat menu Management Pengguna
        $this->actingAs($user);
        $menusBefore = $sidebarService->build();
        $userMenuVisibleBefore = collect($menusBefore)->contains(function ($menu) {
            return ($menu['label'] ?? '') === 'Management Pengguna';
        });
        $this->assertTrue($userMenuVisibleBefore, 'Menu Management Pengguna seharusnya tampil sebelum deny override.');

        // 2. Berikan Deny Override pada users.view dan users.manage
        $permManage = Permission::firstOrCreate(['name' => 'users.manage', 'guard_name' => 'web']);

        IamUserOverride::create([
            'user_id' => $user->id,
            'permission_id' => $perm->id,
            'effect' => 'deny',
            'is_active' => true,
            'reason' => 'Testing sidebar menu suppression users.view',
        ]);
        IamUserOverride::create([
            'user_id' => $user->id,
            'permission_id' => $permManage->id,
            'effect' => 'deny',
            'is_active' => true,
            'reason' => 'Testing sidebar menu suppression users.manage',
        ]);
        AuthorizationService::flushUserCache($user);

        // 3. Setelah deny override, user tidak lagi dapat melihat menu Management Pengguna
        $menusAfter = $sidebarService->build();
        $userMenuVisibleAfter = collect($menusAfter)->contains(function ($menu) {
            return ($menu['label'] ?? '') === 'Management Pengguna';
        });
        $this->assertFalse($userMenuVisibleAfter, 'Menu Management Pengguna harus tersembunyi setelah deny override.');
    }
}
