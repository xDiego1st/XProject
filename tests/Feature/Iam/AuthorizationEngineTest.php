<?php

namespace Tests\Feature\Iam;

use App\Models\Iam\IamUserOverride;
use App\Models\User;
use App\Services\Iam\AuthorizationService;
use Database\Seeders\IamDefaultSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthorizationEngineTest extends TestCase
{
    use DatabaseTransactions;

    protected AuthorizationService $service;

    protected Role $adminRole;

    protected Role $operatorRole;

    protected Role $userRole;

    protected User $userA;

    protected User $userB;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(IamDefaultSeeder::class);

        $this->service = app(AuthorizationService::class);
        $this->service->invalidateAllCache();

        $this->adminRole = Role::where('name', 'ADMIN')->first();
        $this->userRole = Role::where('name', 'USER')->first();
        $this->operatorRole = Role::firstOrCreate(['name' => 'MANAGER', 'guard_name' => 'web'], ['level' => 50]);

        // Ensure operatorRole has users.delete for testing
        $deletePerm = Permission::where('name', 'users.delete')->first();
        if ($deletePerm && ! $this->operatorRole->hasPermissionTo($deletePerm)) {
            $this->operatorRole->givePermissionTo($deletePerm);
        }

        $this->userA = User::factory()->create();
        $this->userA->syncRoles([$this->adminRole->name]);

        $this->userB = User::factory()->create();
        $this->userB->syncRoles([$this->adminRole->name]);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);
    }

    /**
     * Test 1: Global Role Permission bekerja normal untuk user tanpa override.
     */
    public function test_global_role_permissions_granted_by_default(): void
    {
        $this->assertTrue($this->service->hasPermission($this->userA, 'users.view'));
        $this->assertTrue($this->service->hasPermission($this->userA, 'users.delete'));
        $this->assertTrue($this->userA->can('users.delete'));
        $this->assertTrue($this->userA->checkPermissionTo('users.delete'));
    }

    /**
     * Test 2: User-Specific Deny Override membatalkan permission tertentu pada user tertentu,
     * tanpa mempengaruhi pengguna lain dengan role yang sama.
     */
    public function test_user_specific_deny_override_blocks_permission_for_target_user_only(): void
    {
        $deletePerm = Permission::where('name', 'users.delete')->first();

        // Beri deny override ke User B via iam_user_overrides
        IamUserOverride::create([
            'user_id' => $this->userB->id,
            'permission_id' => $deletePerm->id,
            'effect' => 'deny',
            'reason' => 'Pelatihan kepatuhan belum selesai',
            'granted_by' => $this->superAdmin->id,
            'is_active' => true,
        ]);

        // User B: users.delete DENIED, tetapi permission lain tetap ALLOW
        $this->assertTrue($this->service->hasPermission($this->userB, 'users.view'));
        $this->assertTrue($this->service->hasPermission($this->userB, 'users.create'));
        $this->assertFalse($this->service->hasPermission($this->userB, 'users.delete'));

        // Gate & Spatie Integration untuk User B
        $this->assertFalse($this->userB->can('users.delete'));
        $this->assertFalse($this->userB->checkPermissionTo('users.delete'));
        $this->assertFalse(Gate::forUser($this->userB)->allows('users.delete'));

        // User A (role ADMIN yang sama) TIDAK terpengaruh dan tetap memiliki users.delete
        $this->assertTrue($this->service->hasPermission($this->userA, 'users.delete'));
        $this->assertTrue($this->userA->can('users.delete'));
        $this->assertTrue(Gate::forUser($this->userA)->allows('users.delete'));
    }

    /**
     * Test 3: Resolusi Konflik Multi-Role + User-Level Deny Override:
     * EffectivePermission(User, P) = (Union(Role Grants) + Allow Overrides) - Deny Overrides
     */
    public function test_multi_role_conflict_resolution_respects_role_scoped_denies(): void
    {
        $deletePerm = Permission::where('name', 'users.delete')->first();

        // User C memiliki DUA role: ADMIN dan MANAGER (keduanya memiliki grant users.delete)
        $userC = User::factory()->create();
        $userC->syncRoles([$this->adminRole->name, $this->operatorRole->name]);

        // Awalnya: users.delete = ALLOW (dari kedua role)
        $this->assertTrue($this->service->hasPermission($userC, 'users.delete'));

        // Pasang User-Level Deny Override -> memblokir izin di level user meski memiliki 2 role
        $userOverride = IamUserOverride::create([
            'user_id' => $userC->id,
            'permission_id' => $deletePerm->id,
            'effect' => 'deny',
            'reason' => 'Pembatasan akses pengguna',
            'is_active' => true,
        ]);

        // Hasil: users.delete DENIED dan sumber breakdown merefleksikan deny override pada semua role
        $this->assertFalse($this->service->hasPermission($userC, 'users.delete'));
        $this->assertFalse($userC->can('users.delete'));

        $sources = $this->service->getPermissionSources($userC, 'users.delete');
        $this->assertEquals('DENY', $sources['effective_result']);

        $adminBreakdown = collect($sources['role_breakdown'])->firstWhere('role_name', 'ADMIN');
        $this->assertTrue($adminBreakdown['has_global_grant']);
        $this->assertTrue($adminBreakdown['has_deny_override']);
        $this->assertEquals('DENY', $adminBreakdown['role_result']);

        $managerBreakdown = collect($sources['role_breakdown'])->firstWhere('role_name', 'MANAGER');
        $this->assertTrue($managerBreakdown['has_global_grant']);
        $this->assertTrue($managerBreakdown['has_deny_override']);
        $this->assertEquals('DENY', $managerBreakdown['role_result']);

        // Cabut override -> izin kembali ALLOW dari kedua role
        $userOverride->forceDelete();

        $this->assertTrue($this->service->hasPermission($userC, 'users.delete'));
        $this->assertTrue($userC->can('users.delete'));
    }

    /**
     * Test 4: SUPER-ADMIN kebal terhadap deny overrides (Level 1 Protection).
     */
    public function test_super_admin_has_full_access_and_bypasses_overrides(): void
    {
        $deletePerm = Permission::where('name', 'users.delete')->first();

        // Coba pasang override untuk SUPER-ADMIN (seharusnya diabaikan oleh engine)
        IamUserOverride::create([
            'user_id' => $this->superAdmin->id,
            'permission_id' => $deletePerm->id,
            'effect' => 'deny',
            'reason' => 'Percobaan override ilegal',
            'is_active' => true,
        ]);

        $this->assertTrue($this->service->hasPermission($this->superAdmin, 'users.delete'));
        $this->assertTrue($this->superAdmin->can('users.delete'));
        $this->assertTrue(Gate::forUser($this->superAdmin)->allows('users.delete'));
    }

    /**
     * Test 5: Role USER tidak boleh mengakses TTD (Tanda Tangan Elektronik) PRD Section 2.2.
     */
    public function test_user_role_is_strictly_forbidden_from_signature_permissions(): void
    {
        $regularUser = User::factory()->create();
        $regularUser->syncRoles(['USER']);

        $this->assertFalse($this->service->hasPermission($regularUser, 'signature.view'));
        $this->assertFalse($this->service->hasPermission($regularUser, 'signature.manage'));
        $this->assertFalse($regularUser->can('signature.manage'));
    }

    /**
     * Test 6: Invalidation Cache Otomatis saat Override dibuat atau dihapus.
     */
    public function test_cache_invalidates_instantly_on_override_mutation(): void
    {
        $deletePerm = Permission::where('name', 'users.delete')->first();

        // 1. Hitung pertama kali (cache terbentuk)
        $this->assertTrue($this->service->hasPermission($this->userA, 'users.delete'));

        // 2. Buat override
        $override = IamUserOverride::create([
            'user_id' => $this->userA->id,
            'permission_id' => $deletePerm->id,
            'effect' => 'deny',
            'reason' => 'Investigasi audit sementara',
            'is_active' => true,
        ]);

        // Cache harus otomatis ter-invalidasi, sehingga bernilai false seketika
        $this->assertFalse($this->service->hasPermission($this->userA, 'users.delete'));

        // 3. Hapus override
        $override->forceDelete();

        // Cache kembali ter-invalidasi, mengembalikan izin users.delete
        $this->assertTrue($this->service->hasPermission($this->userA, 'users.delete'));
    }
}
