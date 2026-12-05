<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MobileSidebarNavigationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web']);
    }

    public function test_mobile_sidebar_toggle_supervisor_is_loaded_on_admin_views(): void
    {
        $superAdmin = User::whereHas('roles', fn ($q) => $q->where('name', 'SUPER-ADMIN'))->first()
            ?? User::factory()->create(['name' => 'Super Admin Mobile Test']);
        if (! $superAdmin->hasRole('SUPER-ADMIN')) {
            $superAdmin->assignRole('SUPER-ADMIN');
        }

        Auth::login($superAdmin);

        $response = $this->get(route('admin.dashboard'));
        $response->assertOk();

        $content = $response->getContent();

        // 1. Verify delegated mobile & compact sidebar toggle supervisor script is loaded
        $this->assertStringContainsString('_sidebarToggleSupervisorBound', $content);
        $this->assertStringContainsString('toggleMobileSidebar', $content);
        $this->assertStringContainsString('toggleCompactSidebar', $content);
        $this->assertStringContainsString('closeMobileSidebar', $content);

        // 2. Verify mobile hamburger button exists in header with data-target="sidebarMenu"
        $this->assertStringContainsString('nk-nav-toggle', $content);
        $this->assertStringContainsString('data-target="sidebarMenu"', $content);

        // 3. Verify desktop compact toggle exists in header and sidebar
        $this->assertStringContainsString('nk-nav-compact', $content);

        // 4. Verify overlay management is present
        $this->assertStringContainsString('nk-sidebar-overlay', $content);
    }
}
