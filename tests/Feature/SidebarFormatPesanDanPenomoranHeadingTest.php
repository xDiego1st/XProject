<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Sidebar\SidebarService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SidebarFormatPesanDanPenomoranHeadingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesAndPermissionsSeeder)->run();
    }

    public function test_sidebar_has_dedicated_format_pesan_and_penomoran_heading(): void
    {
        $superAdmin = User::whereHas('roles', fn ($q) => $q->where('name', 'SUPER-ADMIN'))->first()
            ?? User::factory()->create(['name' => 'Super Admin Test']);
        if (! $superAdmin->hasRole('SUPER-ADMIN')) {
            $superAdmin->assignRole('SUPER-ADMIN');
        }

        Auth::login($superAdmin);

        $sidebarService = app(SidebarService::class);
        $menus = $sidebarService->build();

        // 1. Verify heading exists
        $headings = array_values(array_filter(array_map(fn ($m) => $m['heading'] ?? null, $menus)));
        $formatHeadingIndex = array_search('Format & Template Sistem', $headings, true);

        $this->assertNotFalse($formatHeadingIndex, 'Heading "Format & Template Sistem" must exist in sidebar');

        // 2. Verify items under heading
        $capture = false;
        $itemsUnderHeading = [];
        foreach ($menus as $m) {
            if (isset($m['heading'])) {
                if ($m['heading'] === 'Format & Template Sistem') {
                    $capture = true;

                    continue;
                } elseif ($capture) {
                    break;
                }
            }
            if ($capture) {
                $itemsUnderHeading[] = $m['label'] ?? '';
            }
        }

        $this->assertContains('Format Pesan WhatsApp', $itemsUnderHeading);
        $this->assertContains('Format Penomoran Surat', $itemsUnderHeading);
    }

    public function test_administrator_role_can_see_format_heading_and_items(): void
    {
        $admin = User::whereHas('roles', fn ($q) => $q->where('name', 'ADMIN'))->first()
            ?? User::factory()->create(['name' => 'Admin Test']);
        if (! $admin->hasRole('ADMIN')) {
            $admin->assignRole('ADMIN');
        }

        Auth::login($admin);

        $sidebarService = app(SidebarService::class);
        $menus = $sidebarService->build();

        $headings = array_values(array_filter(array_map(fn ($m) => $m['heading'] ?? null, $menus)));
        $this->assertContains('Format & Template Sistem', $headings);

        $menuLabels = array_map(fn ($m) => $m['label'] ?? null, $menus);
        $this->assertContains('Format Pesan WhatsApp', $menuLabels);
        $this->assertContains('Format Penomoran Surat', $menuLabels);
    }
}
