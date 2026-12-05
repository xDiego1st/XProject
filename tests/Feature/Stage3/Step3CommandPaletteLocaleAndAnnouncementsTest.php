<?php

declare(strict_types=1);

namespace Tests\Feature\Stage3;

use App\Livewire\Page\Login\ProfileSettings;
use App\Livewire\Platform\Announcements\AnnouncementBanner;
use App\Livewire\Platform\Announcements\AnnouncementManager;
use App\Livewire\Platform\Search\GlobalCommandPalette;
use App\Models\Role;
use App\Models\User;
use App\Platform\Announcements\AnnouncementService;
use App\Platform\Announcements\SystemAnnouncement;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\Search\GlobalSearchRegistry;
use App\Platform\Settings\UserPreferenceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class Step3CommandPaletteLocaleAndAnnouncementsTest extends TestCase
{
    use DatabaseTransactions;

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['level' => (int) config("platform.role_scale.{$roleName}", 10)]
        );

        $user = User::factory()->create([
            'email_verified_at' => now(),
            'status_account' => 1,
        ]);
        $user->syncRoles([$role->name]);
        app(UnifiedAuthorizationService::class)->invalidateCache($user);

        return $user;
    }

    public function test_global_command_palette_respects_authorization_per_provider(): void
    {
        $registry = app(GlobalSearchRegistry::class);
        $this->assertTrue($registry->has('core.menus'));
        $this->assertTrue($registry->has('core.users'));
        $this->assertTrue($registry->has('core.audit'));
        $this->assertTrue($registry->has('ext.forms'));

        $superAdmin = $this->createUserWithRole('SUPER-ADMIN');
        $basicUser = $this->createUserWithRole('USER');
        $uniqueName = 'PaletteTarget_'.Str::random(6);
        $targetUser = User::factory()->create(['name' => $uniqueName, 'status_account' => 1]);

        // SUPER-ADMIN can search users via Command Palette
        Livewire::actingAs($superAdmin)
            ->test(GlobalCommandPalette::class)
            ->call('open')
            ->assertSet('isOpen', true)
            ->set('query', $uniqueName)
            ->assertSee($uniqueName);

        // Basic USER cannot see UserSearchProvider results
        $userResults = $registry->search($uniqueName, $basicUser);
        $providerKeys = array_column($userResults, 'key');
        $this->assertNotContains('core.users', $providerKeys);
        $this->assertNotContains('core.audit', $providerKeys);

        // Ensure target user exists and was not leaked
        $this->assertNotNull($targetUser->id);
    }

    public function test_user_preferences_and_locale_switcher_persist_and_apply_middleware(): void
    {
        $user = $this->createUserWithRole('USER');

        // Quick locale switch via POST /account/locale
        $this->actingAs($user)
            ->post(route('admin.account.locale.update'), ['locale' => 'en'])
            ->assertRedirect();

        $user->refresh();
        $prefs = app(UserPreferenceService::class)->get($user);
        $this->assertSame('en', $prefs['locale']);

        // Invalid locale is rejected
        $this->actingAs($user)
            ->post(route('admin.account.locale.update'), ['locale' => 'fr'])
            ->assertSessionHasErrors(['locale']);

        // Middleware applies stored locale on authenticated request
        $this->actingAs($user)
            ->get(route('admin.account.access-requests'))
            ->assertOk();
        $this->assertSame('en', app()->getLocale());

        // ProfileSettings preferences tab persists timezone, date format & density
        Livewire::actingAs($user)
            ->test(ProfileSettings::class)
            ->call('setTab', 'preferences')
            ->set('prefLocale', 'id')
            ->set('prefTimezone', 'Asia/Makassar')
            ->set('prefDateFormat', 'Y-m-d')
            ->set('prefTableDensity', 'compact')
            ->call('savePreferences');

        $updated = app(UserPreferenceService::class)->get($user->fresh());
        $this->assertSame('id', $updated['locale']);
        $this->assertSame('Asia/Makassar', $updated['timezone']);
        $this->assertSame('Y-m-d', $updated['date_format']);
        $this->assertSame('compact', $updated['table_density']);
    }

    public function test_announcement_center_scheduling_sanitization_role_targeting_and_dismissal(): void
    {
        $superAdmin = $this->createUserWithRole('SUPER-ADMIN');
        $basicUser = $this->createUserWithRole('USER');

        // Unauthorized user blocked from manager
        $this->actingAs($basicUser)
            ->get(route('admin.system.announcements.index'))
            ->assertForbidden();

        // Admin creates announcement with XSS attempt -> sanitized on save
        $title = 'Maintenance Window '.Str::random(5);
        Livewire::actingAs($superAdmin)
            ->test(AnnouncementManager::class)
            ->call('openCreateModal')
            ->set('title', $title)
            ->set('body', '<p>Sistem akan <strong>maintenance</strong>.<script>alert(1)</script></p>')
            ->set('severity', 'warning')
            ->set('targetRoles', ['USER'])
            ->set('isDismissible', true)
            ->set('isActive', true)
            ->call('save')
            ->assertHasNoErrors();

        $announcement = SystemAnnouncement::where('title', $title)->firstOrFail();
        $this->assertStringNotContainsString('<script>', $announcement->body);
        $this->assertStringContainsString('<strong>maintenance</strong>', $announcement->body);

        // Targeted role USER sees it; SUPER-ADMIN does not
        $this->assertTrue(app(AnnouncementService::class)->activeForUser($basicUser)->contains('id', $announcement->id));
        $this->assertFalse(app(AnnouncementService::class)->activeForUser($superAdmin)->contains('id', $announcement->id));

        // USER sees banner & dismisses it persistently
        Livewire::actingAs($basicUser)
            ->test(AnnouncementBanner::class)
            ->assertSee($title)
            ->call('dismiss', $announcement->id)
            ->assertDontSee($title);

        $this->assertFalse(app(AnnouncementService::class)->activeForUser($basicUser)->contains('id', $announcement->id));
    }
}
