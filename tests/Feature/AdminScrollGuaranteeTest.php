<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminScrollGuaranteeTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web']);

        $this->adminUser = User::factory()->create([
            'name' => 'Admin Scroll Test',
            'status_account' => true,
        ]);
        $this->adminUser->syncRoles(['ADMIN']);
    }

    public function test_admin_base_layout_contains_universal_scroll_guarantee_and_anti_lockup_css(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.dashboard'));

        $response->assertStatus(200);

        $content = $response->getContent();

        // 1. Root viewport scroll guarantee
        $this->assertStringContainsString('overflow-y: auto !important;', $content);
        $this->assertStringContainsString('overflow-x: hidden !important;', $content);

        // 2. Anti-lockup across all breakpoints (nav-shown, toggle-shown, swal2-shown)
        $this->assertStringContainsString('body.nav-shown', $content);
        $this->assertStringContainsString('body.swal2-shown', $content);

        // 3. CSS :has() fail-safe for orphaned modal-open
        $this->assertStringContainsString('body.modal-open:not(:has(.modal.show))', $content);

        // 4. Self-healing JS supervisor & active wheel listener
        $this->assertStringContainsString('purgeOrphanedBackdrops', $content);
        $this->assertStringContainsString("window.addEventListener('wheel'", $content);
    }

    public function test_custom_scripts_configures_sweetalert_with_scrollbar_protection(): void
    {
        $customScriptsPath = public_path('assets/js/custom/custom-scripts.js');
        $myScriptPath = public_path('assets/js/custom/myscript.js');

        $this->assertFileExists($customScriptsPath);
        $this->assertFileExists($myScriptPath);

        $customScriptsContent = file_get_contents($customScriptsPath);
        $myScriptContent = file_get_contents($myScriptPath);

        $this->assertStringContainsString('scrollbarPadding: false', $customScriptsContent);
        $this->assertStringContainsString('didClose:', $customScriptsContent);

        $this->assertStringContainsString('scrollbarPadding: false', $myScriptContent);
        $this->assertStringContainsString('didClose:', $myScriptContent);
    }
}
