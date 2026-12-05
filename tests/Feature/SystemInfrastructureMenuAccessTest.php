<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Sidebar\SidebarService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SystemInfrastructureMenuAccessTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $administrator;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->superAdmin = User::factory()->create(['status_account' => true]);
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);

        $this->administrator = User::factory()->create(['status_account' => true]);
        $this->administrator->syncRoles(['ADMIN']);

        $this->regularUser = User::factory()->create(['status_account' => true]);
        $this->regularUser->syncRoles(['USER']);
    }

    public function test_sidebar_includes_full_system_infrastructure_for_superadmin(): void
    {
        Auth::login($this->superAdmin);

        $sidebar = app(SidebarService::class)->build();
        $headings = array_values(array_filter(array_map(fn ($m) => $m['heading'] ?? null, $sidebar)));

        $this->assertContains('Pusat Sistem & Infrastruktur', $headings, 'Heading must exist for SUPER-ADMIN');

        $labels = array_values(array_filter(array_map(fn ($m) => $m['label'] ?? null, $sidebar)));
        $this->assertContains('System Center', $labels);
        $this->assertContains('Security Center', $labels);
        $this->assertContains('Cloud Storage Center', $labels);
        $this->assertContains('Pengaturan Web', $labels);

        // Check System Center children
        $systemCenter = collect($sidebar)->firstWhere('label', 'System Center');
        $this->assertNotNull($systemCenter);
        $systemChildrenLabels = collect($systemCenter['children'] ?? [])->pluck('label')->toArray();

        $this->assertContains('System Overview', $systemChildrenLabels);
        $this->assertContains('Queue Monitor', $systemChildrenLabels);
        $this->assertContains('Scheduler Monitor', $systemChildrenLabels);
        $this->assertContains('Notification Center', $systemChildrenLabels);
        $this->assertContains('Database Monitor', $systemChildrenLabels);
        $this->assertContains('Backup Center', $systemChildrenLabels);
        $this->assertContains('Storage Center', $systemChildrenLabels);
        $this->assertContains('Visitor & Devices', $systemChildrenLabels);
        $this->assertContains('Access Key Management', $systemChildrenLabels);

        // Check Security Center children
        $securityCenter = collect($sidebar)->firstWhere('label', 'Security Center');
        $this->assertNotNull($securityCenter);
        $securityChildrenLabels = collect($securityCenter['children'] ?? [])->pluck('label')->toArray();

        $this->assertNotContains('Log Aktivitas Pengguna', $securityChildrenLabels);
        $this->assertContains('Pusat Audit Trail Sistem', $securityChildrenLabels);
        $this->assertContains('Security Center & Threat Defense', $securityChildrenLabels);

        // Check Cloud Storage Center children
        $cloudStorage = collect($sidebar)->firstWhere('label', 'Cloud Storage Center');
        $this->assertNotNull($cloudStorage);
        $cloudChildrenLabels = collect($cloudStorage['children'] ?? [])->pluck('label')->toArray();

        $this->assertContains('Dashboard', $cloudChildrenLabels);
        $this->assertContains('Providers', $cloudChildrenLabels);
        $this->assertContains('Upload Queue', $cloudChildrenLabels);
        $this->assertContains('Cloud Browser', $cloudChildrenLabels);
    }

    public function test_sidebar_does_not_show_system_infrastructure_for_administrator_or_user(): void
    {
        foreach ([$this->administrator, $this->regularUser] as $actor) {
            Auth::login($actor);

            $sidebar = app(SidebarService::class)->build();
            $headings = array_values(array_filter(array_map(fn ($m) => $m['heading'] ?? null, $sidebar)));

            $this->assertNotContains('Pusat Sistem & Infrastruktur', $headings);

            $labels = array_values(array_filter(array_map(fn ($m) => $m['label'] ?? null, $sidebar)));
            $this->assertNotContains('System Center', $labels);
            $this->assertNotContains('Cloud Storage Center', $labels);
            $this->assertNotContains('Pengaturan Web', $labels);
        }
    }

    public function test_superadmin_can_access_all_system_center_and_storage_routes(): void
    {
        $this->actingAs($this->superAdmin);

        $routes = [
            'System Overview' => route('admin.system.overview'),
            'Queue Monitor' => route('admin.system.queue.index'),
            'Scheduler Monitor' => route('admin.system.scheduler.index'),
            'Notification Center' => route('admin.system.notifications.index'),
            'Database Monitor' => route('admin.system.database.index'),
            'Backup Center' => route('admin.system.backup.index'),
            'Storage Center' => route('admin.system.storage.index'),
            'Security Center' => route('admin.system.security.index'),
            'Pusat Audit Trail' => route('admin.system.audit.index'),
            'Visitor & Devices' => route('admin.system.visitor-device.index'),
            'Access Key Management' => route('admin.system.access-keys.index'),
            'Cloud Storage Dashboard' => route('admin.system.storage.dashboard'),
            'Cloud Storage Providers' => route('admin.system.storage.providers.index'),
            'Cloud Storage Queue' => route('admin.system.storage.queue.index'),
            'Cloud Storage Browser' => route('admin.system.storage.browser.index'),
            'Pengaturan Web' => route('admin.settings.index'),
        ];

        foreach ($routes as $name => $url) {
            $response = $this->get($url);
            $this->assertTrue(
                $response->isOk(),
                "Super Admin failed accessing [{$name}] at [{$url}]. Status: {$response->status()}"
            );
        }
    }

    public function test_administrator_is_denied_from_web_settings(): void
    {
        $this->actingAs($this->administrator);

        $response = $this->get(route('admin.settings.index'));
        $response->assertRedirect(route('admin.dashboard'));
    }
}
