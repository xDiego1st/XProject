<?php

namespace Tests\Feature;

use App\Extensions\ServiceCatalog\ServiceCatalogExtension;
use App\Livewire\Modals\ServiceFormPreviewModal;
use App\Models\DinamisForm\Form;
use App\Models\ServiceCatalog;
use App\Models\User;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\Iam\IamFeatureFlag;
use App\Platform\Iam\IamUserOverride;
use App\Platform\Iam\UnifiedAuthorizationService;
use Database\Seeders\DinamisFormStatusSeeder;
use Database\Seeders\FormSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ServiceFormPreviewModalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(FormSeeder::class);
        $this->seed(DinamisFormStatusSeeder::class);
        $this->seed(ServiceCatalogSeeder::class);

        app(ServiceCatalogExtension::class)->boot();
    }

    public function test_service_form_preview_modal_loads_sections_and_inputs_correctly(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('SUPER-ADMIN');
        $this->actingAs($admin);

        $form = Form::where('slug', 'data-warga-pku')->firstOrFail();
        $service = ServiceCatalog::where('name', 'Survei & Validasi Lapangan Faktual')->firstOrFail();

        Livewire::test(ServiceFormPreviewModal::class)
            ->call('openModal', $service->id)
            ->assertSet('serviceName', 'Survei & Validasi Lapangan Faktual')
            ->assertSee('Informasi Bangunan')
            ->assertSee('Jenis Bangunan')
            ->assertSee('Sub Jenis Bangunan')
            ->assertSee('Status Hunian')
            ->assertSee('Verifikasi Data Utilitas')
            ->assertSee('Verifikasi Data PBB')
            ->assertSee('Informasi Alamat')
            ->assertSee('Verifikasi Surveyor')
            ->assertDispatched('open-modal');
    }

    public function test_service_form_preview_modal_rejects_unauthorized_users_and_override_deny_and_disabled_flag(): void
    {
        $service = ServiceCatalog::where('name', 'Survei & Validasi Lapangan Faktual')->firstOrFail();

        $superAdmin = User::factory()->create(['status_account' => 1]);
        $superAdmin->assignRole('SUPER-ADMIN');

        // 1. Plain USER without services.view / services.manage is forbidden
        $plainUser = User::factory()->create(['status_account' => 1]);
        $plainUser->assignRole('USER');

        Livewire::actingAs($plainUser)
            ->test(ServiceFormPreviewModal::class)
            ->call('openModal', $service->id)
            ->assertForbidden();

        // 2. MANAGER with services.view is allowed
        $viewer = User::factory()->create(['status_account' => 1]);
        $viewer->assignRole('MANAGER');

        Livewire::actingAs($viewer)
            ->test(ServiceFormPreviewModal::class)
            ->call('openModal', $service->id)
            ->assertOk()
            ->assertDispatched('open-modal');

        // 3. ADMIN with IamUserOverride DENY on services.view & services.manage is forbidden
        $admin = User::factory()->create(['status_account' => 1]);
        $admin->assignRole('ADMIN');

        foreach (['services.view', 'services.manage'] as $permName) {
            $perm = Permission::where('name', $permName)->firstOrFail();
            IamUserOverride::create([
                'user_id' => $admin->id,
                'permission_id' => $perm->id,
                'effect' => 'deny',
                'reason' => 'Preview modal deny override test',
                'granted_by' => $superAdmin->id,
                'is_active' => true,
            ]);
        }
        app(UnifiedAuthorizationService::class)->invalidateCache($admin);

        Livewire::actingAs($admin)
            ->test(ServiceFormPreviewModal::class)
            ->call('openModal', $service->id)
            ->assertForbidden();

        // 4. Disabled module.service_catalog feature flag forbids even SUPER-ADMIN
        IamFeatureFlag::updateOrCreate(
            ['key' => 'module.service_catalog'],
            ['display_name' => 'Service Catalog', 'is_enabled' => false, 'category' => 'extension']
        );
        app(FeatureFlagService::class)->invalidateAllCache();

        Livewire::actingAs($superAdmin)
            ->test(ServiceFormPreviewModal::class)
            ->call('openModal', $service->id)
            ->assertForbidden();

        IamFeatureFlag::where('key', 'module.service_catalog')->update(['is_enabled' => true]);
        app(FeatureFlagService::class)->invalidateAllCache();
    }
}
