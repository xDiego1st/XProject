<?php

namespace Tests\Feature;

use App\Livewire\Partials\SidebarCounterBadge;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SidebarStabilityAndPersistenceTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web']);
    }

    public function test_base_layout_has_critical_css_and_persistent_sidebar(): void
    {
        $superAdmin = User::whereHas('roles', fn ($q) => $q->where('name', 'SUPER-ADMIN'))->first()
            ?? User::factory()->create(['name' => 'Super Admin Test']);
        if (! $superAdmin->hasRole('SUPER-ADMIN')) {
            $superAdmin->assignRole('SUPER-ADMIN');
        }

        Auth::login($superAdmin);

        $response = $this->get(route('admin.dashboard'));
        $response->assertOk();

        $content = $response->getContent();

        // 1. Verify persist wrapper is present in rendered HTML
        $this->assertStringContainsString('x-persist="sidebar"', $content);

        // 2. Verify critical anti-CLS styles are present in head
        $this->assertStringContainsString('id="anti-fouc-critical"', $content);
        $this->assertStringContainsString('.nk-sidebar-element.nk-sidebar-head', $content);
        $this->assertStringContainsString('.app-logo-full', $content);
        $this->assertStringContainsString('height: 38px !important;', $content);
        $this->assertStringContainsString('min-height: 64px !important;', $content);

        // 3. Verify layout bridge for persisted sidebar
        $this->assertStringContainsString('[x-persist="sidebar"]', $content);
        $this->assertStringContainsString('padding-left: 320px;', $content);

        // 4. Verify logo has explicit HTML dimensions and inline style
        $this->assertStringContainsString('height="38"', $content);
        $this->assertStringContainsString('width="149"', $content);
        $this->assertStringContainsString('height: 38px;', $content);

        // 5. Verify wire:navigate is attached to sidebar links
        $this->assertStringContainsString('wire:navigate', $content);

        // 6. Verify vendor scripts have data-navigate-once to prevent duplicate execution
        $this->assertStringContainsString('assets/js/bundle.js" data-navigate-once', $content);
        $this->assertStringContainsString('assets/js/scripts.js', $content);

        // 7. Verify document scrollability guarantee and overscroll contain
        $this->assertStringContainsString('overflow-y: auto !important;', $content);
        $this->assertStringContainsString('overscroll-behavior: contain !important;', $content);

        // 8. Verify delegated submenu toggle supervisor is loaded
        $this->assertStringContainsString('_sidebarMenuToggleBound', $content);
    }

    public function test_sidebar_counter_badge_reacts_to_events(): void
    {
        $superAdmin = User::whereHas('roles', fn ($q) => $q->where('name', 'SUPER-ADMIN'))->first()
            ?? User::factory()->create(['name' => 'Super Admin Test']);
        if (! $superAdmin->hasRole('SUPER-ADMIN')) {
            $superAdmin->assignRole('SUPER-ADMIN');
        }

        Auth::login($superAdmin);

        $config = [
            'model' => User::class,
            'badge_class' => 'badge-primary',
        ];

        Livewire::test(SidebarCounterBadge::class, ['counterConfig' => $config])
            ->assertStatus(200)
            ->dispatch('refresh-sidebar-counters')
            ->assertStatus(200)
            ->dispatch('reloadTable')
            ->assertStatus(200);
    }
}
