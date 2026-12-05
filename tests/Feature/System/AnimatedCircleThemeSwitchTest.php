<?php

namespace Tests\Feature\System;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AnimatedCircleThemeSwitchTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web']);

        $this->adminUser = User::factory()->create([
            'name' => 'Admin Theme Switcher',
            'status_account' => true,
        ]);
        $this->adminUser->syncRoles(['ADMIN']);
    }

    public function test_navigation_transitions_guard_script_exists_and_contains_livewire_hooks(): void
    {
        $guardPath = resource_path('js/ui/navigation-transitions.js');
        $this->assertFileExists($guardPath);

        $code = file_get_contents($guardPath);
        $this->assertStringContainsString('livewire:navigating', $code);
        $this->assertStringContainsString('livewire:navigated', $code);
        $this->assertStringContainsString('transition-duration: 0s !important', $code);
        $this->assertStringContainsString('pagehide', $code);
    }

    public function test_view_transitions_css_reset_is_present(): void
    {
        $cssPath = resource_path('css/app.css');
        $css = file_get_contents($cssPath);

        $this->assertStringContainsString('::view-transition-old(root)', $css);
        $this->assertStringContainsString('::view-transition-new(root)', $css);
        $this->assertStringContainsString('animation: none;', $css);
        $this->assertStringContainsString('mix-blend-mode: normal;', $css);
        $this->assertStringContainsString('background: transparent;', $css);
    }

    public function test_alpine_theme_toggle_controller_is_registered_in_app_js(): void
    {
        $appJs = file_get_contents(resource_path('js/app.js'));
        $themeJs = file_get_contents(resource_path('js/theme-manager.js'));
        $allJs = $appJs.$themeJs;

        $this->assertStringContainsString("import './theme-manager';", $appJs);
        $this->assertStringContainsString("Alpine.data('themeToggle'", $appJs);
        $this->assertStringContainsString('startViewTransition', $allJs);
        $this->assertStringContainsString('circle(0px at', $allJs);
        $this->assertStringContainsString('Math.hypot', $allJs);
        $this->assertStringContainsString('trezo_theme', $allJs);
        $this->assertStringContainsString('dashlite_theme', $allJs);
        $this->assertStringContainsString('app_theme', $allJs);
    }

    public function test_theme_toggle_component_renders_in_admin_header(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this->get(route('admin.dashboard'));
        $response->assertOk();

        $content = $response->getContent();
        // Check for themeToggle alpine component
        $this->assertStringContainsString('x-data="themeToggle"', $content);
        $this->assertStringContainsString('id="switch-toggle"', $content);
        $this->assertStringContainsString('theme-toggle-sun', $content);
        $this->assertStringContainsString('theme-toggle-moon', $content);
        $this->assertStringContainsString('@click="toggle($event)"', $content);
    }

    public function test_dashboard_renders_successfully(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->syncRoles(['SUPER-ADMIN']);
        $response = $this->actingAs($superAdmin)->get('/dashboard');
        $response->assertOk();
    }

    public function test_dashboard_dark_mode_does_not_collapse_body_display(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->syncRoles(['SUPER-ADMIN']);

        $response = $this->actingAs($superAdmin)
            ->withCookie('trezo_theme', 'dark')
            ->get('/dashboard');

        $response->assertOk();
        $content = $response->getContent();

        // 1. Must have dark-mode class on html & body
        $this->assertStringContainsString('dark-mode', $content);
        $this->assertStringContainsString('data-theme="dark"', $content);

        // 2. Must NOT set standalone 'dark' class on body which conflicts with Trezo [data-theme=dark] .dark { display: none }
        $this->assertStringNotContainsString('class="nk-body bg-lighter npc-default has-sidebar dark-mode dark"', $content);

        // 3. style.css must not have loose [data-theme=dark] .dark { display: none; }
        $styleCss = file_get_contents(resource_path('css/style.css'));
        $this->assertStringNotContainsString("[data-theme=dark] .dark {\n    display: none;\n}", $styleCss);

        // 4. app.css must defensively protect body display
        $appCss = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('body,', $appCss);
        $this->assertStringContainsString('display: block !important;', $appCss);
    }
}
