<?php

namespace Tests\Feature\System;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DarkModeTargetPagesTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web']);

        $this->adminUser = User::factory()->create([
            'name' => 'Admin Target Theme Tester',
            'status_account' => true,
        ]);
        $this->adminUser->syncRoles(['SUPER-ADMIN']);
    }

    public function test_custom_css_contains_complete_dark_mode_rules_for_target_pages(): void
    {
        $customCss = file_get_contents(resource_path('css/custom.css'));

        // 1. Petugas IPAL Action Buttons
        $this->assertStringContainsString('html.dark-mode .user-action-btn', $customCss);
        $this->assertStringContainsString('.user-action-btn.action-btn-view', $customCss);
        $this->assertStringContainsString('.user-action-btn.action-btn-edit', $customCss);
        $this->assertStringContainsString('.user-action-btn.action-btn-more', $customCss);
        $this->assertStringContainsString('.user-action-btn.text-info', $customCss);

        // 2. WhatsApp Template Manager Canvas & Mockup
        $this->assertStringContainsString('.canvas-scroll-container', $customCss);
        $this->assertStringContainsString('.flow-node-card', $customCss);
        $this->assertStringContainsString('.wa-phone-container', $customCss);
        $this->assertStringContainsString('.wa-bubble', $customCss);

        // 3. Kepala UPT Digital Signature & QRIS Kas Daerah
        $this->assertStringContainsString('.signature-canvas-pad', $customCss);
        $this->assertStringContainsString('.paper-mockup-document', $customCss);
        $this->assertStringContainsString('.qris-acrylic-mockup', $customCss);
    }

    public function test_letter_format_index_renders_clean_dark_mode_in_dark_theme(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this
            ->withCookies(['trezo_theme' => 'dark'])
            ->get(route('admin.system.letter-formats.index'));

        $response->assertOk();
        $content = $response->getContent();

        // Must have dark mode root and body
        $this->assertMatchesRegularExpression('/<html[^>]*class="[^"]*dark-mode[^"]*"/', $content);
        $this->assertMatchesRegularExpression('/<body[^>]*class="[^"]*dark-mode[^"]*"/', $content);
    }

    public function test_wa_template_manager_renders_clean_dark_mode_in_dark_theme(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this
            ->withCookies(['trezo_theme' => 'dark'])
            ->get(route('admin.system.whatsapp-templates.index'));

        $response->assertOk();
        $content = $response->getContent();

        // Must have dark mode root
        $this->assertMatchesRegularExpression('/<html[^>]*class="[^"]*dark-mode[^"]*"/', $content);
        $this->assertMatchesRegularExpression('/<body[^>]*class="[^"]*dark-mode[^"]*"/', $content);
    }

    public function test_admin_dashboard_renders_clean_dark_mode_in_dark_theme(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this
            ->withCookies(['trezo_theme' => 'dark'])
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $content = $response->getContent();

        // Must have dark mode root
        $this->assertMatchesRegularExpression('/<html[^>]*class="[^"]*dark-mode[^"]*"/', $content);
        $this->assertMatchesRegularExpression('/<body[^>]*class="[^"]*dark-mode[^"]*"/', $content);
    }
}
