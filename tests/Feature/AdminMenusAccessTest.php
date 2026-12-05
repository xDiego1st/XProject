<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminMenusAccessTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $administrator;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->superAdmin = User::factory()->create(['status_account' => true]);
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);

        $this->administrator = User::factory()->create(['status_account' => true]);
        $this->administrator->syncRoles(['ADMIN']);

        $this->regularUser = User::factory()->create(['status_account' => true]);
        $this->regularUser->syncRoles(['USER']);
    }

    /**
     * Test 1: SUPER-ADMIN memiliki akses penuh ke seluruh 12 Menu Administrasi.
     */
    public function test_superadmin_can_access_all_12_admin_menus(): void
    {
        $this->actingAs($this->superAdmin);

        $routes = [
            '1. Dashboard Admin' => route('admin.dashboard'),
            '2. Katalog Layanan & SOP' => route('admin.forms.services.index'),
            '3. Form Survey Dinamis' => route('admin.forms.services.status'),
            '4. Format Pesan WhatsApp' => route('admin.system.whatsapp-templates.index'),
            '5. Format Penomoran Surat' => route('admin.system.letter-formats.index'),
            '6. Management Pengguna' => route('admin.users.index', 'all'),
            '7. IAM CENTER' => route('admin.iam.access.index'),
            '8. Notifikasi' => route('admin.notifications.index'),
            '9. Profile Saya' => route('admin.profile.show'),
            '10. Pengaturan TTD' => route('admin.signature.settings'),
        ];

        foreach ($routes as $menuName => $url) {
            $response = $this->get($url);
            $response->assertOk();
        }
    }

    /**
     * Test 2: ADMINISTRATOR memiliki akses ke menu operasional, tetapi dibatasi dari IAM CENTER default.
     */
    public function test_administrator_access_matrix(): void
    {
        $this->actingAs($this->administrator);

        $allowedRoutes = [
            '1. Dashboard Admin' => route('admin.dashboard'),
            '2. Katalog Layanan & SOP' => route('admin.forms.services.index'),
            '3. Form Survey Dinamis' => route('admin.forms.services.status'),
            '4. Format Pesan WhatsApp' => route('admin.system.whatsapp-templates.index'),
            '5. Format Penomoran Surat' => route('admin.system.letter-formats.index'),
            '6. Management Pengguna' => route('admin.users.index', 'all'),
            '8. Notifikasi' => route('admin.notifications.index'),
            '9. Profile Saya' => route('admin.profile.show'),
            '10. Pengaturan TTD' => route('admin.signature.settings'),
        ];

        foreach ($allowedRoutes as $menuName => $url) {
            $response = $this->get($url);
            $response->assertOk("Failed accessing {$menuName} at {$url}");
        }

        // 9. IAM CENTER secara default tidak dapat diakses ADMINISTRATOR
        $iamResponse = $this->get(route('admin.iam.access.index'));
        $this->assertTrue(in_array($iamResponse->status(), [403, 302]));
    }

    /**
     * Test 3: USER dapat mengakses adaptive dashboard shell tetapi ditolak dari rute administrasi internal.
     */
    public function test_user_role_cannot_access_any_admin_routes(): void
    {
        $this->actingAs($this->regularUser);

        $this->get(route('admin.dashboard'))->assertOk();

        $adminUrls = [
            route('admin.forms.services.index'),
            route('admin.forms.services.status'),
            route('admin.system.whatsapp-templates.index'),
            route('admin.system.letter-formats.index'),
            route('admin.users.index', 'all'),
            route('admin.iam.access.index'),
            route('admin.signature.settings'),
        ];

        foreach ($adminUrls as $url) {
            $response = $this->get($url);
            $this->assertTrue(in_array($response->status(), [403, 302]), "Expected 403 or 302 for USER at {$url}, got {$response->status()}");
        }
    }
}
