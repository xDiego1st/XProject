<?php

declare(strict_types=1);

namespace Tests\Feature\Localization;

use App\Livewire\Page\Login\ProfileSettings;
use App\Models\User;
use App\Platform\Settings\UserPreferenceService;
use App\Services\DashboardService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\App;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LocaleSwitchingAndPersistenceTest extends TestCase
{
    use DatabaseTransactions;

    private function createSuperAdmin(): User
    {
        $role = Role::firstOrCreate(
            ['name' => 'SUPER-ADMIN', 'guard_name' => 'web'],
            ['level' => 100]
        );

        $user = User::factory()->create([
            'status_account' => 1,
            'email_verified_at' => now(),
            'alamat' => 'Jl. Pengujian No. 1',
            'phone_e164' => '+6281234567890',
        ]);
        $user->assignRole($role);

        return $user->fresh();
    }

    public function test_guest_can_switch_locale_via_post_locale_and_persist_via_session_and_cookie(): void
    {
        $response = $this->from(route('login'))
            ->post(route('locale.switch'), ['locale' => 'en']);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('app_locale', 'en');
        $response->assertCookie(UserPreferenceService::LOCALE_COOKIE, 'en');

        $loginEn = $this->withSession(['app_locale' => 'en'])
            ->get(route('login'));

        $loginEn->assertOk();
        $loginEn->assertSee('<html lang="en"', false);
        $loginEn->assertSee('Sign In to Your Account');

        $this->from(route('login'))
            ->post(route('locale.switch'), ['locale' => 'id'])
            ->assertRedirect(route('login'))
            ->assertCookie(UserPreferenceService::LOCALE_COOKIE, 'id');

        $loginId = $this->withSession(['app_locale' => 'id'])
            ->get(route('login'));

        $loginId->assertOk();
        $loginId->assertSee('<html lang="id"', false);
        $loginId->assertSee('Masuk ke Akun');
    }

    public function test_authenticated_locale_switch_persists_to_db_renders_english_ui_and_survives_logout_cookie(): void
    {
        $admin = $this->createSuperAdmin();

        $switch = $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->post(route('locale.switch'), ['locale' => 'en']);

        $switch->assertRedirect(route('admin.dashboard'));
        $switch->assertCookie(UserPreferenceService::LOCALE_COOKIE, 'en');

        $admin->refresh();
        $this->assertSame('en', $admin->preferredLocale());
        $this->assertSame('en', app(UserPreferenceService::class)->get($admin)['locale']);

        $dashboard = $this->actingAs($admin)->get(route('admin.dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('<html lang="en"', false);
        $dashboard->assertSee('EXECUTIVE COMMAND CENTER');
        $dashboard->assertSee('EN — English');
        $dashboard->assertSee('Sign Out');

        // Simulate post-logout guest landing on /login carrying the app_locale cookie
        auth()->logout();
        $this->flushSession();

        $guestAfterLogout = $this->withCookie(UserPreferenceService::LOCALE_COOKIE, 'en')
            ->get(route('login'));
        $guestAfterLogout->assertOk();
        $guestAfterLogout->assertSee('<html lang="en"', false);
        $guestAfterLogout->assertSee('Sign In to Your Account');
    }

    public function test_dashboard_analytics_cache_is_isolated_by_locale(): void
    {
        $admin = $this->createSuperAdmin();
        $service = app(DashboardService::class);

        $previousLocale = App::getLocale();
        try {
            App::setLocale('id');
            Carbon::setLocale('id');
            $idShortcuts = $service->getAuthorizedShortcuts($admin);

            App::setLocale('en');
            Carbon::setLocale('en');
            $enShortcuts = $service->getAuthorizedShortcuts($admin);

            $idLabels = array_column($idShortcuts['quickLinks'], 'label');
            $enLabels = array_column($enShortcuts['quickLinks'], 'label');

            $this->assertContains('Manajemen Pengguna', $idLabels);
            $this->assertContains('User Management', $enLabels);
        } finally {
            App::setLocale($previousLocale);
        }
    }

    public function test_profile_settings_preferences_tab_uses_select2_and_redirects_on_locale_change(): void
    {
        $admin = $this->createSuperAdmin();

        Livewire::actingAs($admin)
            ->test(ProfileSettings::class)
            ->call('setTab', 'preferences')
            ->assertSee('dinamis-select2-wrap', false)
            ->set('prefLocale', 'en')
            ->call('savePreferences')
            ->assertRedirect(route('admin.profile.show', ['tab' => 'preferences']));

        $this->assertSame('en', $admin->fresh()->preferredLocale());
    }

    public function test_api_error_envelopes_respect_accept_language_header(): void
    {
        $idResponse = $this->getJson('/api/nonexistent-localization-endpoint');
        $idResponse->assertStatus(404);
        $idResponse->assertJsonPath('message', 'Endpoint API tidak ditemukan.');

        $enResponse = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/nonexistent-localization-endpoint');
        $enResponse->assertStatus(404);
        $enResponse->assertJsonPath('message', 'API endpoint not found.');
    }
}
