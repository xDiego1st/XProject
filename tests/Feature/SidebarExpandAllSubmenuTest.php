<?php

namespace Tests\Feature;

use App\Livewire\Partials\Sidebar;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SidebarExpandAllSubmenuTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $administrator;

    protected function setUp(): void
    {
        parent::setUp();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'], ['level' => 100]);
        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web'], ['level' => 80]);

        $this->superAdmin = User::role('SUPER-ADMIN')->first() ?? User::factory()->create();
        if (! $this->superAdmin->hasRole('SUPER-ADMIN')) {
            $this->superAdmin->assignRole('SUPER-ADMIN');
        }

        $this->administrator = User::role('ADMIN')->first() ?? User::factory()->create();
        if (! $this->administrator->hasRole('ADMIN')) {
            $this->administrator->assignRole('ADMIN');
        }
    }

    /**
     * Test 1: Sidebar renders the expand/collapse all toggle button with correct attributes and markup.
     */
    public function test_sidebar_renders_expand_all_toggle_button_with_proper_markup(): void
    {
        Auth::login($this->superAdmin);

        $component = Livewire::test(Sidebar::class);

        // Verify container flex structure
        $component->assertSeeHtml('sidebar-search-container d-flex align-items-center gap-1');

        // Verify search input field exists
        $component->assertSeeHtml('id="sidebarMenuSearchInput"');

        // Verify toggle button element and attributes
        $component->assertSeeHtml('id="sidebarExpandAllToggleBtn"');
        $component->assertSeeHtml('class="btn btn-sm btn-icon sidebar-expand-toggle-btn flex-shrink-0"');
        $component->assertSeeHtml('data-bs-toggle="tooltip"');
        $component->assertSeeHtml('data-bs-placement="bottom"');
        $component->assertSeeHtml('title="Buka Semua Sub-Menu"');
        $component->assertSeeHtml('aria-label="Buka Semua Sub-Menu"');
        $component->assertSeeHtml('aria-pressed="false"');

        // Verify default icon
        $component->assertSeeHtml('ni-unfold-more expand-toggle-icon');
    }

    /**
     * Test 2: Sidebar includes required CSS styles and JavaScript controller for Expand/Collapse All.
     */
    public function test_sidebar_includes_controller_script_and_styles(): void
    {
        Auth::login($this->superAdmin);

        $component = Livewire::test(Sidebar::class);

        // Check compiled CSS styling presence (extracted from inline sidebar <style> into Vite bundle)
        $sidebarCss = file_get_contents(resource_path('css/components/sidebar.css'));
        $vendorCss = file_get_contents(resource_path('css/vendor.css'));
        $this->assertIsString($sidebarCss);
        $this->assertIsString($vendorCss);
        $this->assertStringContainsString('./components/sidebar.css', $vendorCss);
        $this->assertStringContainsString('.sidebar-expand-toggle-btn', $sidebarCss);
        $this->assertStringContainsString('.sidebar-expand-toggle-btn.is-expanded', $sidebarCss);

        // Check JavaScript controller presence
        $component->assertSeeHtml('app_sidebar_expand_all');
        $component->assertSeeHtml('initSidebarSubmenuToggle');
        $component->assertSeeHtml('livewire:navigated');
    }

    /**
     * Test 3: Sidebar view renders cleanly without errors for Administrator.
     */
    public function test_sidebar_renders_cleanly_for_administrator(): void
    {
        Auth::login($this->administrator);

        $component = Livewire::test(Sidebar::class);

        $component->assertSeeHtml('id="sidebarExpandAllToggleBtn"');
        $component->assertSeeHtml('title="Buka Semua Sub-Menu"');
        $component->assertSeeHtml('sidebarMenuSearchInput');
    }
}
