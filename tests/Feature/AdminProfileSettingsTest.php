<?php

namespace Tests\Feature;

use App\Livewire\Page\Login\ProfileSettings;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminProfileSettingsTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        Gate::before(fn () => true);

        $superRole = Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web']);
        $adminRole = Role::firstOrCreate(['name' => 'ADMINISTRATOR', 'guard_name' => 'web']);

        $this->superAdmin = User::first() ?? User::factory()->create();
        $this->superAdmin->assignRole($superRole);

        $this->adminUser = User::factory()->create();
        $this->adminUser->assignRole($adminRole);
    }

    public function test_login_activity_link_or_tab_sessions_directly_activates_device_sessions_tab(): void
    {
        Auth::login($this->superAdmin);

        Livewire::withQueryParams(['tab' => 'sessions'])
            ->test(ProfileSettings::class)
            ->assertSet('activeTab', 'sessions')
            ->assertSee('Sesi Browser Aktif')
            ->assertSee('Sesi Perangkat');
    }

    public function test_api_token_tab_is_only_visible_and_accessible_to_super_admin(): void
    {
        // 1. Super Admin: Memiliki tab Kunci API Token
        Auth::login($this->superAdmin);
        Livewire::test(ProfileSettings::class)
            ->assertSee('Kunci API Token')
            ->call('setTab', 'api')
            ->assertSet('activeTab', 'api');

        // 2. Non-Super Admin (Administrator): Tidak memiliki tab Kunci API Token dan fallback ke profile
        Auth::login($this->adminUser);
        Livewire::test(ProfileSettings::class)
            ->assertDontSee('Kunci API Token')
            ->call('setTab', 'api')
            ->assertSet('activeTab', 'profile');

        // Bila memaksakan URL ?tab=api
        Livewire::withQueryParams(['tab' => 'api'])
            ->test(ProfileSettings::class)
            ->assertSet('activeTab', 'profile');
    }

    public function test_two_factor_auth_form_renders_modern_view_and_confirms_password(): void
    {
        Auth::login($this->superAdmin);

        Livewire::withQueryParams(['tab' => 'security'])
            ->test(ProfileSettings::class)
            ->assertSet('activeTab', 'security')
            ->assertSee('Autentikasi Dua Faktor (2FA)')
            ->assertSee('Konfirmasi Keamanan Password');
    }
}
