<?php

declare(strict_types=1);

namespace Tests\Feature\Cleanup;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PublicCleanupAndAssetsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_root_redirects_guest_to_login_and_authenticated_users_to_dashboard(): void
    {
        $this->get('/')->assertRedirect(route('login'));

        $regularUser = User::factory()->create(['status_account' => 1]);
        $regularUser->syncRoles(['USER']);

        $this->actingAs($regularUser)
            ->get('/')
            ->assertRedirect('/dashboard');

        $adminUser = User::factory()->create(['status_account' => 1]);
        $adminUser->syncRoles(['ADMIN']);

        $this->actingAs($adminUser)
            ->get('/')
            ->assertRedirect('/dashboard');
    }

    public function test_login_and_dashboard_render_http_200_for_all_roles_without_route_errors(): void
    {
        $this->get('/login')->assertStatus(200);

        $regularUser = User::factory()->create(['status_account' => 1]);
        $regularUser->syncRoles(['USER']);

        $this->actingAs($regularUser)
            ->get('/dashboard')
            ->assertStatus(200);

        $adminUser = User::factory()->create(['status_account' => 1]);
        $adminUser->syncRoles(['ADMIN']);

        $this->actingAs($adminUser)
            ->get('/dashboard')
            ->assertStatus(200);
    }

    public function test_shared_vendor_assets_and_vite_manifest_exist_on_disk(): void
    {
        $requiredFiles = [
            public_path('assets/vendor/maplibre/maplibre-gl.css'),
            public_path('assets/vendor/maplibre/maplibre-gl.js'),
            public_path('assets/vendor/maplibre/map-picker-v2.js'),
            public_path('assets/css/editors/quill.css'),
            public_path('assets/js/libs/editors/quill.js'),
            public_path('assets/js/quill.min.js'),
            resource_path('js/components/quill-editor.js'),
            resource_path('css/quill.snow.css'),
            public_path('assets/images/logo-default.svg'),
            public_path('build/manifest.json'),
        ];

        foreach ($requiredFiles as $file) {
            $this->assertFileExists($file, "Required shared asset missing on disk: {$file}");
        }
    }

    public function test_legacy_public_cms_and_faq_routes_are_removed(): void
    {
        $this->get('/superapp/faq')->assertStatus(404);

        $this->assertFalse(Route::has('public.home'));
        $this->assertFalse(Route::has('public.faq.index'));
        $this->assertFalse(Route::has('admin.faq.index'));
        $this->assertFalse(Route::has('admin.cms.services.index'));
    }
}
