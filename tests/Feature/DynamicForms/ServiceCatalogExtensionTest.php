<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicForms;

use App\Extensions\DynamicForms\DynamicFormsExtension;
use App\Extensions\DynamicForms\Services\FormSchemaService;
use App\Extensions\ServiceCatalog\ServiceCatalogExtension;
use App\Helpers\StatusHelper;
use App\Jobs\Tracked\BulkDeleteServiceCatalogJob;
use App\Livewire\Components\FormBuilderEditor;
use App\Livewire\System\DinamisForm\Service\ServiceForm;
use App\Livewire\System\DinamisForm\Service\ServiceIndex;
use App\Livewire\System\DinamisForm\Service\ServiceSchemaBuilder;
use App\Livewire\System\DinamisForm\Service\ServiceStatusManager;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormField;
use App\Models\DinamisForm\FormSection;
use App\Models\DinamisForm\FormStatus;
use App\Models\ServiceCatalog;
use App\Models\User;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\Iam\IamFeatureFlag;
use App\Platform\Iam\IamUserOverride;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Policies\ServiceCatalogPolicy;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ServiceCatalogExtensionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        app(DynamicFormsExtension::class)->boot();
        app(ServiceCatalogExtension::class)->boot();
    }

    public function test_service_catalog_extension_exposes_clean_contract_metadata(): void
    {
        $extension = app(ServiceCatalogExtension::class);

        $this->assertInstanceOf(PlatformExtensionContract::class, $extension);
        $this->assertSame('service_catalog', $extension->key());
        $this->assertSame('Service Catalog', $extension->name());
        $this->assertSame('module.service_catalog', $extension->featureFlagKey());

        $permissionNames = array_column($extension->permissions(), 'name');
        $this->assertSame(['services.view', 'services.manage'], $permissionNames);

        $this->assertTrue($extension->isEnabled());

        config()->set('platform.extensions.service_catalog.enabled', false);
        $this->assertFalse($extension->isEnabled());
        config()->set('platform.extensions.service_catalog.enabled', true);

        $registry = new RegisteredFileManifestRegistry;
        $extension->registerFileManifests($registry);
        $this->assertSame([], $registry->keys());
    }

    public function test_service_catalog_model_and_table_have_no_legacy_tariff_columns(): void
    {
        $columns = Schema::getColumnListing('service_catalogs');

        $this->assertNotContains('price_umum', $columns);
        $this->assertNotContains('price_komersil', $columns);

        $model = new ServiceCatalog;
        $this->assertNotContains('price_umum', $model->getFillable());
        $this->assertNotContains('price_komersil', $model->getFillable());
        $this->assertSame(
            ['parent_id', 'form_id', 'name', 'type', 'is_active', 'created_by', 'updated_by'],
            $model->getFillable()
        );
    }

    public function test_service_catalog_authorization_and_feature_flag_gating(): void
    {
        $regularUser = User::factory()->create(['status_account' => 1]);
        $regularUser->syncRoles(['USER']);

        $viewer = User::factory()->create(['status_account' => 1]);
        $viewer->syncRoles(['MANAGER']); // Has services.view, does NOT have services.manage

        $manager = User::factory()->create(['status_account' => 1]);
        $manager->syncRoles(['ADMIN']); // Has services.view and services.manage

        $service = ServiceCatalog::create([
            'name' => 'Layanan Pengujian',
            'type' => 'kategori',
            'is_active' => true,
        ]);

        // 1. USER without services.* permissions is denied everywhere
        $this->actingAs($regularUser);
        $this->get(route('admin.forms.services.index'))->assertForbidden();
        Livewire::test(ServiceIndex::class)->assertForbidden();
        Livewire::test(ServiceStatusManager::class)->assertForbidden();
        Livewire::test(ServiceSchemaBuilder::class, ['id' => $service->id])->assertForbidden();
        Livewire::test(ServiceForm::class)->call('create')->assertForbidden();

        // 2. User with services.view can read, but cannot mutate
        $this->actingAs($viewer);
        Livewire::test(ServiceIndex::class)
            ->assertOk()
            ->assertSee('Layanan Pengujian')
            ->call('deleteService', $service->id)
            ->assertForbidden();

        Livewire::test(ServiceForm::class)->call('create')->assertForbidden();
        Livewire::test(ServiceStatusManager::class)
            ->assertOk()
            ->call('createStatus')
            ->assertForbidden();
        Livewire::test(ServiceSchemaBuilder::class, ['id' => $service->id])
            ->assertOk()
            ->call('saveSchema')
            ->assertForbidden();

        // 3. Feature flag disabled denies even ADMIN
        $this->actingAs($manager);
        config()->set('platform.extensions.service_catalog.enabled', false);
        $this->get(route('admin.forms.services.index'))->assertForbidden();
        Livewire::test(ServiceIndex::class)->assertForbidden();
        config()->set('platform.extensions.service_catalog.enabled', true);
    }

    public function test_service_form_and_index_crud_manage_clean_metadata(): void
    {
        $admin = User::factory()->create(['status_account' => 1]);
        $admin->syncRoles(['ADMIN']);
        $this->actingAs($admin);

        $form = Form::create([
            'name' => 'Formulir Mandiri A',
            'slug' => 'formulir-mandiri-a',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        // Create category without linking a Form (form_id is optional)
        Livewire::test(ServiceForm::class)
            ->call('create')
            ->set('formdata.informasi_layanan_baru.name', 'Kategori Umum')
            ->set('formdata.informasi_layanan_baru.type', 'kategori')
            ->set('formdata.informasi_layanan_baru.form_id', '')
            ->set('formdata.informasi_layanan_baru.is_active', true)
            ->call('submit')
            ->assertHasNoErrors();

        $category = ServiceCatalog::where('name', 'Kategori Umum')->firstOrFail();
        $this->assertNull($category->form_id);
        $this->assertSame('kategori', $category->type);
        $this->assertTrue($category->is_active);

        // Create child sub-service linked to standalone Form
        Livewire::test(ServiceForm::class)
            ->call('create', $category->id)
            ->set('formdata.informasi_layanan_baru.name', 'Sub Layanan Mandiri')
            ->set('formdata.informasi_layanan_baru.type', 'sub_layanan')
            ->set('formdata.informasi_layanan_baru.form_id', (string) $form->id)
            ->set('formdata.informasi_layanan_baru.is_active', true)
            ->call('submit')
            ->assertHasNoErrors();

        $subService = ServiceCatalog::where('name', 'Sub Layanan Mandiri')->firstOrFail();
        $this->assertSame($category->id, $subService->parent_id);
        $this->assertSame($form->id, $subService->form_id);

        // Update via ServiceForm::edit
        Livewire::test(ServiceForm::class)
            ->call('edit', $subService->id)
            ->set('formdata.informasi_layanan_baru.name', 'Sub Layanan Terbarui')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('service_catalogs', [
            'id' => $subService->id,
            'name' => 'Sub Layanan Terbarui',
            'form_id' => $form->id,
        ]);

        // ServiceIndex renders clean hierarchy without tariff labels and supports delete
        Livewire::test(ServiceIndex::class)
            ->assertOk()
            ->assertSee('Kategori Umum')
            ->assertDontSee('Tarif Umum')
            ->assertDontSee('Tarif Komersil')
            ->call('deleteService', $category->id);

        $this->assertSoftDeleted('service_catalogs', ['id' => $category->id]);
        $this->assertSoftDeleted('service_catalogs', ['id' => $subService->id]);
    }

    public function test_service_status_manager_crud_and_generic_reset_workflow(): void
    {
        $admin = User::factory()->create(['status_account' => 1]);
        $admin->syncRoles(['ADMIN']);
        $this->actingAs($admin);

        $form = Form::create([
            'name' => 'Formulir Permohonan Umum',
            'slug' => 'formulir-permohonan-umum',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $service = ServiceCatalog::create([
            'name' => 'Layanan Surat',
            'type' => 'sub_layanan',
            'form_id' => $form->id,
            'is_active' => true,
        ]);

        $superAdmin = User::factory()->create(['status_account' => 1]);
        $superAdmin->syncRoles(['SUPER-ADMIN']);

        $component = Livewire::test(ServiceStatusManager::class, ['id' => $service->id])
            ->assertOk()
            ->assertSet('formId', $form->id);

        // SUPER-ADMIN must never appear in selectable roleOptions (always authorized by default)
        $roleValues = array_column($component->get('roleOptions'), 'value');
        $this->assertNotContains('SUPER-ADMIN', $roleValues);

        $component
            ->call('createStatus')
            ->set('statusKey', 'MENUNGGU_TTD')
            ->set('statusCategory', 'diproses')
            ->set('statusLabel', 'Menunggu Tanda Tangan')
            ->set('statusDesc', 'Berkas menunggu pengesahan pimpinan.')
            ->set('statusColor', 'info')
            ->set('statusIcon', 'fas fa-signature')
            ->set('statusOrder', 7)
            ->set('statusSlaHours', 36)
            ->set('statusAllowedRoles', ['SUPER-ADMIN', 'ADMIN'])
            ->set('statusAllowedFromKeys', ['DIVERIFIKASI', 'MENUNGGU_TTD'])
            ->set('statusAllowRequester', false)
            ->set('statusAllowRevision', true)
            ->set('statusNotifyApplicant', false)
            ->set('statusRequiresNote', true)
            ->call('saveStatus')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('form_statuses', [
            'form_id' => $form->id,
            'key' => 'MENUNGGU_TTD',
            'label' => 'Menunggu Tanda Tangan',
            'sla_hours' => 36,
            'requires_note' => true,
            'allow_requester' => false,
            'allow_revision' => true,
            'notify_applicant' => false,
        ]);

        $this->assertSame(36, StatusHelper::getSlaHours('MENUNGGU_TTD', $form->id));
        $this->assertTrue(StatusHelper::requiresNote('MENUNGGU_TTD', $form->id));
        $this->assertSame(['ADMIN'], StatusHelper::getAllowedRoles('MENUNGGU_TTD', $form->id));
        $this->assertSame(['DIVERIFIKASI'], StatusHelper::getAllowedFromKeys('MENUNGGU_TTD', $form->id));
        $this->assertFalse(StatusHelper::allowsRequester('MENUNGGU_TTD', $form->id));
        $this->assertTrue(StatusHelper::allowsRevision('MENUNGGU_TTD', $form->id));
        $this->assertFalse(StatusHelper::shouldNotifyApplicant('MENUNGGU_TTD', $form->id));
        $this->assertTrue(StatusHelper::canActorTransitionTo($admin, 'MENUNGGU_TTD', $form->id));
        $this->assertTrue(StatusHelper::canActorTransitionTo($superAdmin, 'MENUNGGU_TTD', $form->id));

        Livewire::test(ServiceStatusManager::class, ['id' => $service->id])
            ->call('resetToDefaultWorkflow')
            ->assertDispatched('toastMagic');

        $this->assertDatabaseMissing('form_statuses', [
            'form_id' => $form->id,
            'key' => 'MENUNGGU_TTD',
        ]);
        $this->assertGreaterThanOrEqual(4, FormStatus::where('form_id', $form->id)->count());
    }

    public function test_service_status_manager_can_clone_sop_workflow_from_another_service(): void
    {
        $admin = User::factory()->create(['status_account' => 1]);
        $admin->syncRoles(['ADMIN']);
        $this->actingAs($admin);

        $sourceForm = Form::create([
            'name' => 'Formulir Sumber SOP',
            'slug' => 'formulir-sumber-sop',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);
        $targetForm = Form::create([
            'name' => 'Formulir Target SOP',
            'slug' => 'formulir-target-sop',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        StatusHelper::seedDefaultStatusesForForm($sourceForm->id);
        FormStatus::create([
            'form_id' => $sourceForm->id,
            'key' => 'PERLU_REVISI',
            'category' => 'cancel',
            'label' => 'Perlu Revisi Berkas',
            'desc' => 'Pemohon wajib melengkapi lampiran.',
            'color' => 'warning',
            'icon' => 'fas fa-edit',
            'order' => 5,
            'sla_hours' => 48,
            'allowed_roles' => ['ADMIN'],
            'requires_note' => true,
            'allowed_from_keys' => ['DIAJUKAN', 'DIVERIFIKASI'],
            'allow_requester' => false,
            'allow_revision' => true,
            'notify_applicant' => true,
        ]);

        $sourceService = ServiceCatalog::create([
            'name' => 'Layanan Sumber SOP',
            'type' => 'sub_layanan',
            'form_id' => $sourceForm->id,
            'is_active' => true,
        ]);
        $targetService = ServiceCatalog::create([
            'name' => 'Layanan Target SOP',
            'type' => 'sub_layanan',
            'form_id' => $targetForm->id,
            'is_active' => true,
        ]);

        $component = Livewire::test(ServiceStatusManager::class, ['id' => $targetService->id])
            ->assertOk()
            ->call('openCloneModal')
            ->assertSet('showCloneModal', true);

        $cloneValues = array_column($component->get('cloneSourceOptions'), 'value');
        $this->assertContains((string) $sourceService->id, $cloneValues);

        $component
            ->set('cloneSourceServiceId', (string) $sourceService->id)
            ->call('cloneFromService')
            ->assertHasNoErrors()
            ->assertSet('showCloneModal', false)
            ->assertDispatched('toastMagic');

        $cloned = FormStatus::where('form_id', $targetForm->id)->where('key', 'PERLU_REVISI')->first();
        $this->assertNotNull($cloned);
        $this->assertSame(['DIAJUKAN', 'DIVERIFIKASI'], $cloned->allowed_from_keys);
        $this->assertTrue((bool) $cloned->allow_revision);
        $this->assertTrue((bool) $cloned->notify_applicant);
        $this->assertSame(['ADMIN'], $cloned->allowed_roles);
    }

    public function test_service_schema_builder_saves_non_destructively_via_form_schema_service(): void
    {
        $admin = User::factory()->create(['status_account' => 1]);
        $admin->syncRoles(['ADMIN']);
        $this->actingAs($admin);

        $form = Form::create([
            'name' => 'Formulir Kompleks',
            'slug' => 'formulir-kompleks',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $sectionConditions = [
            [
                'action' => 'show',
                'logic_operator' => 'AND',
                'rules' => [
                    ['target_field' => 'jenis_pemohon', 'operator' => '=', 'value' => 'badan_usaha'],
                ],
            ],
        ];

        $fieldConditions = [
            [
                'action' => 'show',
                'logic_operator' => 'AND',
                'rules' => [
                    ['target_field' => 'jenis_pemohon', 'operator' => '=', 'value' => 'badan_usaha'],
                ],
            ],
        ];

        app(FormSchemaService::class)->upsertStructure($form, [
            [
                'title' => 'Data Badan Usaha',
                'ordering' => 1,
                'custom_conditions' => $sectionConditions,
                'fields' => [
                    [
                        'field_key' => 'jenis_pemohon',
                        'input_name' => 'Jenis Pemohon',
                        'input_type' => 'select2',
                        'rules' => 'required',
                        'options' => [
                            ['label' => 'Perorangan', 'value' => 'perorangan'],
                            ['label' => 'Badan Usaha', 'value' => 'badan_usaha'],
                        ],
                    ],
                    [
                        'field_key' => 'nama_perusahaan',
                        'input_name' => 'Nama Perusahaan',
                        'input_type' => 'text',
                        'input_desc' => 'Sesuai akta pendirian',
                        'rules' => 'required|min:3|max:120',
                        'depends_on' => 'jenis_pemohon',
                        'is_sensitive' => true,
                        'is_searchable' => true,
                        'custom_conditions' => $fieldConditions,
                        'layout_config' => ['class' => 'col-md-6 mb-3', 'width_percentage' => 50],
                    ],
                ],
            ],
        ], $admin->id);

        $section = FormSection::where('form_id', $form->id)->firstOrFail();
        $protectedField = FormField::where('form_section_id', $section->id)
            ->where('field_key', 'nama_perusahaan')
            ->firstOrFail();

        $originalUuid = $protectedField->field_uuid;
        $this->assertNotEmpty($originalUuid);

        $service = ServiceCatalog::create([
            'name' => 'Layanan Izin Usaha',
            'type' => 'sub_layanan',
            'form_id' => $form->id,
            'is_active' => true,
        ]);

        // Edit only the first field label and add a new field via unified FormBuilderEditor in service context
        Livewire::test(FormBuilderEditor::class, ['formId' => $form->id, 'canManage' => true, 'context' => 'service'])
            ->assertOk()
            ->set('sections.0.fields.0.input_name', 'Kategori Pemohon')
            ->call('addField', 0, 'textarea')
            ->set('sections.0.fields.2.field_key', 'catatan_tambahan')
            ->set('sections.0.fields.2.input_name', 'Catatan Tambahan')
            ->call('saveDraftSchema')
            ->assertDispatched('form-builder-saved');

        $section->refresh();
        $protectedField->refresh();

        // Non-destructive verification: UUID, rules, custom_conditions, depends_on, and metadata are intact
        $this->assertSame($originalUuid, $protectedField->field_uuid);
        $this->assertSame('required|min:3|max:120', $protectedField->rules);
        $this->assertSame('jenis_pemohon', $protectedField->depends_on);
        $this->assertSame($fieldConditions, $protectedField->custom_conditions);
        $this->assertSame('Sesuai akta pendirian', $protectedField->input_desc);
        $this->assertTrue((bool) $protectedField->is_sensitive);
        $this->assertTrue((bool) $protectedField->is_searchable);
        $this->assertSame($sectionConditions, $section->custom_conditions);

        $this->assertDatabaseHas('form_fields', [
            'form_section_id' => $section->id,
            'field_key' => 'jenis_pemohon',
            'input_name' => 'Kategori Pemohon',
        ]);
        $this->assertDatabaseHas('form_fields', [
            'form_section_id' => $section->id,
            'field_key' => 'catatan_tambahan',
            'input_name' => 'Catatan Tambahan',
        ]);
    }

    public function test_service_catalog_policy_and_sidebar_menu_key_and_override_deny(): void
    {
        $extension = app(ServiceCatalogExtension::class);
        $this->assertInstanceOf(ServiceCatalogPolicy::class, Gate::getPolicyFor(ServiceCatalog::class));

        // Temporarily clear config('sidebar') to inspect extension fallback sidebarItems()
        $originalSidebar = config('sidebar');
        config()->set('sidebar', []);
        $items = $extension->sidebarItems();
        config()->set('sidebar', $originalSidebar);

        $this->assertNotEmpty($items);
        $this->assertSame('services_catalog', $items[0]['menu_key'] ?? null);

        $superAdmin = User::factory()->create(['status_account' => 1]);
        $superAdmin->syncRoles(['SUPER-ADMIN']);

        $admin = User::factory()->create(['status_account' => 1]);
        $admin->syncRoles(['ADMIN']);

        $viewer = User::factory()->create(['status_account' => 1]);
        $viewer->syncRoles(['MANAGER']); // services.view only

        $plainUser = User::factory()->create(['status_account' => 1]);
        $plainUser->syncRoles(['USER']);

        $service = ServiceCatalog::create([
            'name' => 'Layanan Policy Uji',
            'type' => 'kategori',
            'is_active' => true,
        ]);

        // USER denied everywhere
        foreach (['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete'] as $ability) {
            $arg = in_array($ability, ['viewAny', 'create'], true) ? ServiceCatalog::class : $service;
            $this->assertFalse(Gate::forUser($plainUser)->allows($ability, $arg), "Plain USER must be denied [{$ability}]");
        }

        // MANAGER (services.view) can viewAny/view, denied create/update/delete
        $this->assertTrue(Gate::forUser($viewer)->allows('viewAny', ServiceCatalog::class));
        $this->assertTrue(Gate::forUser($viewer)->allows('view', $service));
        $this->assertFalse(Gate::forUser($viewer)->allows('create', ServiceCatalog::class));
        $this->assertFalse(Gate::forUser($viewer)->allows('update', $service));
        $this->assertFalse(Gate::forUser($viewer)->allows('delete', $service));

        // ADMIN can manage until IamUserOverride DENY blocks services.view & services.manage
        $this->assertTrue(Gate::forUser($admin)->allows('viewAny', ServiceCatalog::class));
        $this->assertTrue(Gate::forUser($admin)->allows('delete', $service));

        foreach (['services.view', 'services.manage'] as $permName) {
            $perm = Permission::where('name', $permName)->firstOrFail();
            IamUserOverride::create([
                'user_id' => $admin->id,
                'permission_id' => $perm->id,
                'effect' => 'deny',
                'reason' => 'Deny override for service catalog policy test',
                'granted_by' => $superAdmin->id,
                'is_active' => true,
            ]);
        }
        app(UnifiedAuthorizationService::class)->invalidateCache($admin);

        $this->assertFalse(Gate::forUser($admin)->allows('viewAny', ServiceCatalog::class));
        $this->assertFalse(Gate::forUser($admin)->allows('create', ServiceCatalog::class));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $service));

        // Disabled feature flag denies MANAGER & delete even when role grants exist
        IamFeatureFlag::updateOrCreate(
            ['key' => 'module.service_catalog'],
            ['display_name' => 'Service Catalog', 'is_enabled' => false, 'category' => 'extension']
        );
        app(FeatureFlagService::class)->invalidateAllCache();

        $this->assertFalse(Gate::forUser($viewer)->allows('viewAny', ServiceCatalog::class));
        $this->assertFalse(Gate::forUser($superAdmin)->allows('delete', $service));

        IamFeatureFlag::where('key', 'module.service_catalog')->update(['is_enabled' => true]);
        app(FeatureFlagService::class)->invalidateAllCache();
    }

    public function test_service_status_manager_read_only_mount_does_not_mutate_service_or_statuses(): void
    {
        $viewer = User::factory()->create(['status_account' => 1]);
        $viewer->syncRoles(['MANAGER']); // services.view ONLY (no services.manage)

        $form = Form::create([
            'name' => 'Form Default Standar',
            'slug' => 'form-default-standar',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
        ]);

        // Service without linked form_id and form without statuses
        $service = ServiceCatalog::create([
            'name' => 'Layanan Tanpa Form',
            'type' => 'kategori',
            'form_id' => null,
            'is_active' => true,
        ]);

        $this->assertNull($service->form_id);
        $this->assertSame(0, FormStatus::where('form_id', $form->id)->count());

        Livewire::actingAs($viewer)
            ->test(ServiceStatusManager::class, ['id' => $service->id])
            ->assertOk()
            ->assertSet('formId', $form->id);

        // Read-only mount MUST NOT mutate service_catalogs.form_id or insert form_statuses
        $this->assertNull($service->fresh()->form_id);
        $this->assertSame(0, FormStatus::where('form_id', $form->id)->count());
    }

    public function test_service_index_uses_select2_filters_deferred_shimmer_empty_state_and_async_bulk_delete_job(): void
    {
        $admin = User::factory()->create(['status_account' => 1]);
        $admin->syncRoles(['ADMIN']);

        // Verify filterFields use select2
        $component = Livewire::actingAs($admin)->test(ServiceIndex::class);
        $fields = collect($component->instance()->filterFields())->keyBy('key');
        $this->assertSame('select2', $fields['filter_status']['type'] ?? null);
        $this->assertSame('select2', $fields['filter_type']['type'] ?? null);

        // Verify empty state component renders when no services match
        $component->assertSee('Belum ada data layanan pada katalog');

        // Verify deferred shimmer when forceDeferInTests = true
        $deferred = Livewire::actingAs($admin)->test(ServiceIndex::class, ['forceDeferInTests' => true]);
        $deferred->assertSet('readyToLoad', false);
        $deferred->call('loadDataInit')->assertSet('readyToLoad', true);

        // Create 3 root services and verify Queue::fake() async dispatch + execution with excluded_ids
        $s1 = ServiceCatalog::create(['name' => 'Layanan Satu', 'type' => 'kategori', 'is_active' => true]);
        $s2 = ServiceCatalog::create(['name' => 'Layanan Dua', 'type' => 'kategori', 'is_active' => true]);
        $s3 = ServiceCatalog::create(['name' => 'Layanan Tiga', 'type' => 'kategori', 'is_active' => true]);
        $childOfS1 = ServiceCatalog::create(['parent_id' => $s1->id, 'name' => 'Sub Satu', 'type' => 'sub_layanan', 'is_active' => true]);

        Queue::fake();

        Livewire::actingAs($admin)
            ->test(ServiceIndex::class)
            ->call('selectAllMatchingRecords')
            ->set('excludedIds', [(string) $s2->id])
            ->set('bulkAction', 'delete')
            ->call('bulkButton')
            ->assertHasNoErrors();

        Queue::assertPushed(BulkDeleteServiceCatalogJob::class, function (BulkDeleteServiceCatalogJob $job) use ($s2): bool {
            return $job->isAllMatching === true
                && in_array((string) $s2->id, array_map('strval', $job->filterCriteria['excluded_ids'] ?? []), true);
        });

        // Execute the job synchronously to verify excluded_ids survival & hierarchy soft-delete
        $job = new BulkDeleteServiceCatalogJob(
            ids: [],
            isAllMatching: true,
            filterCriteria: ['excluded_ids' => [(string) $s2->id]],
            actorId: $admin->id,
            token: 'test-token-service-bulk'
        );
        $job->handle();

        $this->assertSoftDeleted('service_catalogs', ['id' => $s1->id]);
        $this->assertSoftDeleted('service_catalogs', ['id' => $childOfS1->id]);
        $this->assertSoftDeleted('service_catalogs', ['id' => $s3->id]);
        $this->assertDatabaseHas('service_catalogs', ['id' => $s2->id, 'deleted_at' => null]);
    }

    public function test_clearing_selected_form_resets_live_preview_and_builder_and_unlinks_on_save(): void
    {
        $role = Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole($role);
        $this->actingAs($admin);

        $form = Form::create([
            'name' => 'Form Template Sebelumnya',
            'slug' => 'form-template-sebelumnya',
            'description' => 'Deskripsi lama',
            'status' => Form::STATUS_PUBLISHED,
            'is_active' => true,
        ]);

        app(FormSchemaService::class)->upsertStructure($form, [
            [
                'title' => 'Seksi Lama',
                'ordering' => 1,
                'fields' => [
                    [
                        'field_key' => 'nama_lengkap',
                        'input_name' => 'Nama Lengkap',
                        'input_type' => 'text',
                        'rules' => 'required',
                    ],
                ],
            ],
        ], $admin->id);

        $service = ServiceCatalog::create([
            'name' => 'Layanan Tes Unlink',
            'type' => 'sub_layanan',
            'form_id' => $form->id,
            'is_active' => true,
        ]);

        $component = Livewire::test(ServiceSchemaBuilder::class, ['id' => $service->id])
            ->assertOk()
            ->assertSet('selectedFormId', $form->id)
            ->assertSee('Seksi Lama')
            ->assertSee('Nama Lengkap');

        // Simulate clicking the Select2 clear (×) button -> sets selectedFormId to empty string
        $component
            ->set('selectedFormId', '')
            ->assertSet('selectedFormId', null)
            ->assertSet('isUnlinked', true)
            ->assertSet('creatingCustomForm', false)
            ->assertDontSee('Seksi Lama')
            ->assertSee('Tautan Formulir Dilepas');

        // Clicking save must persist form_id = null on service_catalogs
        $component
            ->call('saveSchema')
            ->assertRedirect(route('admin.forms.services.index'));

        $this->assertNull($service->fresh()->form_id);
    }
}
