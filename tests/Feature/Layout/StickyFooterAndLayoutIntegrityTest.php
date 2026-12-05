<?php

namespace Tests\Feature\Layout;

use App\Livewire\System\LetterFormat\LetterFormatIndex;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StickyFooterAndLayoutIntegrityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_layout_base_contains_sticky_footer_and_full_flex_structure(): void
    {
        $baseContent = file_get_contents(resource_path('views/layouts/base.blade.php'));
        $footerContent = file_get_contents(resource_path('views/partials/footer.blade.php'));
        $cssContent = file_get_contents(resource_path('css/app.css'));

        // Check flex container nesting in base layout
        $this->assertStringContainsString('class="nk-wrap d-flex flex-column min-vh-100"', $baseContent);
        $this->assertStringContainsString('class="nk-content flex-grow-1 d-flex flex-column"', $baseContent);

        // Check footer partial uses responsive Flexbox bottom-footer layout (never obstructs mobile viewports)
        $this->assertStringContainsString('nk-footer mt-auto app-admin-footer', $footerContent);
        $this->assertStringNotContainsString('position: sticky;', $footerContent);

        // Check app.css rules enforce Flexbox bottom positioning + 5 Quad-Ancestor Dark Mode
        $this->assertStringContainsString('.nk-footer', $cssContent);
        $this->assertStringContainsString('margin-top: auto !important;', $cssContent);
        $this->assertStringContainsString('position: relative !important;', $cssContent);
        $this->assertStringContainsString('[data-theme="dark"] .nk-footer', $cssContent);
        $this->assertStringContainsString('[data-bs-theme="dark"] .nk-footer', $cssContent);
    }

    public function test_key_system_views_have_balanced_div_tags(): void
    {
        $viewsToCheck = [
            'views/livewire/system/letter-format/letter-format-index.blade.php',
            'views/livewire/page/login/dashboard.blade.php',
            'views/livewire/platform/audit/unified-audit-explorer.blade.php',
            'views/livewire/platform/audit/my-activity-log.blade.php',
            'views/livewire/system/database-monitor.blade.php',
        ];

        foreach ($viewsToCheck as $viewRelPath) {
            $path = resource_path($viewRelPath);
            $this->assertFileExists($path);

            $content = file_get_contents($path);
            $content = preg_replace('/{{--.*?--}}/s', '', $content);

            preg_match_all('/(<\/?div\b[^>]*>)/i', $content, $matches);
            $stack = 0;
            foreach ($matches[1] as $tag) {
                if (str_starts_with($tag, '</')) {
                    $stack--;
                } else {
                    $stack++;
                }
            }

            $this->assertEquals(0, $stack, "View {$viewRelPath} has unbalanced <div> tags (net stack: {$stack})");
        }
    }

    public function test_letter_format_index_renders_with_balanced_html(): void
    {
        $role = Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $component = Livewire::actingAs($user)->test(LetterFormatIndex::class);
        $html = $component->html();

        $opens = substr_count($html, '<div');
        $closes = substr_count($html, '</div>');

        $this->assertEquals($opens, $closes, "Rendered LetterFormatIndex HTML has unbalanced <div> tags: {$opens} opens vs {$closes} closes.");
    }
}
