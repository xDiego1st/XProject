<?php

namespace Tests\Feature;

use App\Http\Responses\LoginResponse;
use App\Models\User;
use App\Services\Sidebar\SidebarService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserRoleVisibilityScopingTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $administrator;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        (new RolesAndPermissionsSeeder)->run();

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);

        $this->administrator = User::factory()->create();
        $this->administrator->syncRoles(['ADMIN']);

        $this->regularUser = User::factory()->create();
        $this->regularUser->syncRoles(['USER']);
    }

    /**
     * Test 1: SUPER-ADMIN dapat melihat SEMUA children menu role pada Management Pengguna di Sidebar.
     */
    public function test_super_admin_can_see_all_roles_in_sidebar_dynamic_children(): void
    {
        Auth::login($this->superAdmin);

        $sidebar = app(SidebarService::class)->build();
        $userMenu = collect($sidebar)->firstWhere('label', 'Management Pengguna');

        $this->assertNotNull($userMenu);
        $childrenLabels = collect($userMenu['children'] ?? [])->pluck('label')->toArray();

        $this->assertContains('Semua Pengguna', $childrenLabels);
        $this->assertContains('Super Administrator', $childrenLabels);
        $this->assertContains('Administrator', $childrenLabels);
        $this->assertContains('Pengguna', $childrenLabels);
    }

    /**
     * Test 2: ADMINISTRATOR TIDAK DAPAT melihat children menu role ADMINISTRATOR atau SUPER-ADMIN di Sidebar.
     */
    public function test_administrator_cannot_see_own_role_or_higher_in_sidebar(): void
    {
        Auth::login($this->administrator);

        $sidebar = app(SidebarService::class)->build();
        $userMenu = collect($sidebar)->firstWhere('label', 'Management Pengguna');

        $this->assertNotNull($userMenu);
        $childrenLabels = collect($userMenu['children'] ?? [])->pluck('label')->toArray();

        // Must NOT contain own role or higher role
        $this->assertNotContains('Administrator', $childrenLabels);
        $this->assertNotContains('Super Administrator', $childrenLabels);

        // MUST contain subordinate roles & Semua Pengguna
        $this->assertContains('Semua Pengguna', $childrenLabels);
        $this->assertContains('Pengguna', $childrenLabels);
    }

    /**
     * Test 3: ADMINISTRATOR dapat melihat daftar USER, tetapi ditolak melihat daftar SUPER-ADMIN.
     */
    public function test_administrator_can_view_user_list_but_forbidden_from_super_admin_list(): void
    {
        $this->actingAs($this->administrator);

        // Akses daftar role USER diperbolehkan
        $responseUser = $this->get(route('admin.users.index', ['role' => 'user']));
        $responseUser->assertOk();

        // Akses daftar role SUPER-ADMIN ditolak dan dialihkan ke dashboard dengan pesan error
        $responseSuper = $this->get(route('admin.users.index', ['role' => 'super-admin']));
        $responseSuper->assertRedirect(route('admin.dashboard'));
        $responseSuper->assertSessionHas('error');
    }

    /**
     * Test 4: ADMINISTRATOR tidak boleh mengedit atau menghapus akun SUPER-ADMIN.
     */
    public function test_administrator_cannot_delete_or_edit_super_admin(): void
    {
        $this->actingAs($this->administrator);

        $this->assertFalse($this->administrator->can('delete', $this->superAdmin));
        $this->assertFalse($this->administrator->can('update', $this->superAdmin));
    }

    /**
     * Test 5: LoginResponse mengarahkan staf administratif ke Dashboard Admin.
     */
    public function test_login_response_redirects_admin_to_dashboard(): void
    {
        $request = Request::create('/login', 'POST');
        $response = (new LoginResponse)->toResponse($request);

        Auth::login($this->administrator);
        $responseAdmin = (new LoginResponse)->toResponse($request);
        $this->assertTrue($responseAdmin->isRedirect(route('admin.dashboard')));
    }

    /**
     * Test 6: LoginResponse mengarahkan pengguna USER ke Dashboard (DEC-02).
     */
    public function test_login_response_redirects_regular_user_to_home(): void
    {
        $request = Request::create('/login', 'POST');

        Auth::login($this->regularUser);
        $responseUser = (new LoginResponse)->toResponse($request);
        $this->assertTrue($responseUser->isRedirect(route('admin.dashboard')));
    }
}
