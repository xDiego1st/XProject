<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicForms;

use App\Extensions\DynamicForms\DynamicFormsExtension;
use App\Extensions\DynamicForms\Models\FormSubmissionValue;
use App\Extensions\DynamicForms\Services\FormSchemaService;
use App\Extensions\DynamicForms\Services\FormSubmissionService;
use App\Livewire\Extensions\DynamicForms\FormBuilder;
use App\Livewire\Extensions\DynamicForms\FormSubmissions;
use App\Livewire\Extensions\DynamicForms\Jobs\ExportFormSubmissionsJob;
use App\Livewire\System\DinamisForm\Service\ServiceSchemaBuilder;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormField;
use App\Models\ServiceCatalog;
use App\Models\User;
use App\Platform\Contracts\CustomFieldTypeRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DynamicFormVersioningAndBuilderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $userA;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'], ['level' => 100]);
        $adminRole = Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web'], ['level' => 80]);
        Role::firstOrCreate(['name' => 'MANAGER', 'guard_name' => 'web'], ['level' => 50]);
        $userRole = Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web'], ['level' => 10]);

        foreach ([
            'forms.view',
            'forms.manage',
            'forms.publish',
            'forms.submissions.view',
            'forms.submissions.create',
            'forms.submissions.manage',
            'forms.submissions.export',
            'forms.reports.view',
            'services.view',
            'services.manage',
            'formanswer.create',
        ] as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
            $adminRole->givePermissionTo($perm);
        }

        $userRole->givePermissionTo('formanswer.create');

        $this->admin = User::factory()->create(['status_account' => 1]);
        $this->admin->syncRoles(['ADMIN']);

        $this->userA = User::factory()->create(['status_account' => 1]);
        $this->userA->syncRoles(['USER']);
    }

    public function test_extensions_auto_boot_and_standalone_dynamic_form_routes_and_api_gating_work(): void
    {
        // Gap 1: DynamicFormsExtension must be registered in config/platform.php so PlatformExtensionsServiceProvider boots it automatically
        $registry = app(CustomFieldTypeRegistry::class);
        $this->assertTrue($registry->has('number'), 'CustomFieldTypeRegistry harus otomatis ter-register saat boot tanpa memanggil DynamicFormsExtension::boot() manual.');
        $this->assertTrue($registry->has('toggle'));
        $this->assertTrue($registry->has('date'));

        // Gap 2: Standalone DynamicForms routes (/system/forms*) must be registered (DEC-06)
        $this->assertTrue(Route::has('admin.forms.index'), 'Route admin.forms.index harus terdaftar.');
        $this->assertTrue(Route::has('admin.forms.builder'), 'Route admin.forms.builder harus terdaftar.');
        $this->assertTrue(Route::has('admin.forms.submissions'), 'Route admin.forms.submissions harus terdaftar.');
        $this->assertTrue(Route::has('admin.forms.report'), 'Route admin.forms.report harus terdaftar.');

        // Gap 3: Api\FormController must be gated when dynamic_forms extension is disabled
        Form::create([
            'name' => 'Form API Terkendali',
            'slug' => 'form-api-terkendali',
            'status' => Form::STATUS_PUBLISHED,
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);

        config()->set('platform.extensions.dynamic_forms.enabled', false);
        $response = $this->getJson('/api/forms/form-api-terkendali');
        $this->assertTrue(
            in_array($response->getStatusCode(), [403, 404], true),
            "Endpoint API form harus menolak akses (403/404) saat dynamic_forms dinonaktifkan, aktual: {$response->getStatusCode()}."
        );
    }

    public function test_form_builder_edit_label_and_reorder_preserves_rules_conditions_depends_on_and_uuid(): void
    {
        app(DynamicFormsExtension::class)->boot();

        $form = Form::create([
            'name' => 'Formulir Kompleks AUD-FRM-11',
            'slug' => 'formulir-kompleks-aud-frm-11',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);

        $conditionsAndOr = [
            [
                'action' => 'show',
                'logic_operator' => 'OR',
                'rules' => [
                    ['target_field' => 'kategori_pemohon', 'operator' => '=', 'value' => 'korporasi'],
                    ['target_field' => 'skor_risiko', 'operator' => '>=', 'value' => 75],
                ],
            ],
            [
                'action' => 'require_when',
                'logic_operator' => 'AND',
                'rules' => [
                    ['target_field' => 'kategori_pemohon', 'operator' => '=', 'value' => 'korporasi'],
                ],
            ],
        ];

        $schemaService = app(FormSchemaService::class);
        $schemaService->upsertStructure($form, [
            [
                'title' => 'Data Utama',
                'ordering' => 1,
                'fields' => [
                    [
                        'field_key' => 'kategori_pemohon',
                        'input_name' => 'Kategori Pemohon',
                        'input_type' => 'select',
                        'rules' => 'required',
                        'options' => [
                            ['label' => 'Individu', 'value' => 'individu'],
                            ['label' => 'Korporasi', 'value' => 'korporasi'],
                        ],
                    ],
                    [
                        'field_key' => 'kode_registrasi',
                        'input_name' => 'Kode Registrasi',
                        'input_type' => 'text',
                        'rules' => 'nullable|min:4|max:20|regex:/^(REG|CORP)-[0-9]+$/',
                        'depends_on' => 'kategori_pemohon',
                        'custom_conditions' => $conditionsAndOr,
                        'is_sensitive' => true,
                    ],
                ],
            ],
        ], $this->admin->id);

        $kodeField = FormField::where('field_key', 'kode_registrasi')->firstOrFail();
        $originalUuid = $kodeField->field_uuid;
        $this->assertNotEmpty($originalUuid);

        // Reload in FormBuilder, edit first field label, reorder kode_registrasi before kategori_pemohon, and re-save
        Livewire::actingAs($this->admin)
            ->test(FormBuilder::class, ['id' => $form->id])
            ->assertOk()
            ->set('sections.0.fields.0.input_name', 'Jenis Pemohon Diperbarui')
            ->call('moveField', 0, 1, -1)
            ->call('saveDraftSchema')
            ->assertHasNoErrors();

        $reloadedKode = FormField::findOrFail($kodeField->id);
        $this->assertSame($originalUuid, $reloadedKode->field_uuid);
        $this->assertSame(1, $reloadedKode->ordering);
        $this->assertSame('nullable|min:4|max:20|regex:/^(REG|CORP)-[0-9]+$/', $reloadedKode->rules);
        $this->assertSame('kategori_pemohon', $reloadedKode->depends_on);
        $this->assertSame($conditionsAndOr, $reloadedKode->custom_conditions);
        $this->assertTrue((bool) $reloadedKode->is_sensitive);

        $reloadedKategori = FormField::where('field_key', 'kategori_pemohon')->firstOrFail();
        $this->assertSame('Jenis Pemohon Diperbarui', $reloadedKategori->input_name);
        $this->assertSame(2, $reloadedKategori->ordering);
    }

    public function test_builders_preserve_pipe_regex_and_non_editor_rule_tokens_during_partial_edits(): void
    {
        app(DynamicFormsExtension::class)->boot();

        $form = Form::create([
            'name' => 'Form Rules Integrity',
            'slug' => 'form-rules-integrity',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);

        app(FormSchemaService::class)->upsertStructure($form, [
            [
                'title' => 'Bagian Satu',
                'ordering' => 1,
                'fields' => [
                    [
                        'field_key' => 'kode_berpola',
                        'input_name' => 'Kode Berpola',
                        'input_type' => 'text',
                        'rules' => 'nullable|min:4|max:20|regex:/^(a|required|b)$/|string',
                        'depends_on' => 'induk',
                    ],
                ],
            ],
        ], $this->admin->id);

        $field = FormField::where('field_key', 'kode_berpola')->firstOrFail();

        // Bug 1: FormBuilder validationEditor drops non-editor tokens like `string` when updating `min`
        Livewire::actingAs($this->admin)
            ->test(FormBuilder::class, ['id' => $form->id])
            ->call('selectTarget', '0.fields.0')
            ->set('validationEditor.min', '5')
            ->call('saveDraftSchema');

        $afterFormBuilder = FormField::findOrFail($field->id)->rules;
        $this->assertStringContainsString('string', (string) $afterFormBuilder, 'FormBuilder validationEditor tidak boleh menghapus token rule lain seperti `string`.');
        $this->assertStringContainsString('regex:/^(a|required|b)$/', (string) $afterFormBuilder);

        // Reset exact rule to test ServiceSchemaBuilder required toggle
        $field->update(['rules' => 'nullable|min:4|max:20|regex:/^(a|required|b)$/']);

        $service = ServiceCatalog::create([
            'name' => 'Layanan Rules Integrity',
            'type' => 'sub_layanan',
            'form_id' => $form->id,
            'is_active' => true,
        ]);

        // Bug 2: ServiceSchemaBuilder misdetects `required` inside regex via str_contains() and corrupts pipe-regex via explode('|')
        Livewire::actingAs($this->admin)
            ->test(ServiceSchemaBuilder::class, ['id' => $service->id])
            ->set('sections.0.fields.0.required', true)
            ->call('saveSchema');

        $afterServiceBuilder = FormField::findOrFail($field->id)->rules;
        $this->assertStringStartsWith('required|', (string) $afterServiceBuilder, 'Toggle required di ServiceSchemaBuilder harus mengubah nullable menjadi required meski regex mengandung kata required.');
        $this->assertStringContainsString('regex:/^(a|required|b)$/', (string) $afterServiceBuilder, 'ServiceSchemaBuilder tidak boleh merusak pola regex yang mengandung |.');
    }

    public function test_immutable_v1_submission_survives_v2_field_removal_and_export_preserves_v1_columns(): void
    {
        app(DynamicFormsExtension::class)->boot();

        $schemaService = app(FormSchemaService::class);
        $submissionService = app(FormSubmissionService::class);

        $form = Form::create([
            'name' => 'Formulir Berversi',
            'slug' => 'formulir-berversi',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);

        $schemaService->upsertStructure($form, [
            [
                'title' => 'Data Pemohon',
                'fields' => [
                    ['field_key' => 'nama_lama', 'input_name' => 'Nama Lama', 'input_type' => 'text', 'rules' => 'required', 'is_searchable' => true],
                    ['field_key' => 'field_dihapus', 'input_name' => 'Field Dihapus', 'input_type' => 'text', 'rules' => 'required', 'is_searchable' => true],
                ],
            ],
        ], $this->admin->id);

        $v1 = $schemaService->publishVersion($form, $this->admin->id);
        $v1Submission = $submissionService->submit($form->fresh(), [
            'nama_lama' => 'Budi Santoso',
            'field_dihapus' => 'Nilai Historis V1',
        ], $this->userA);

        // Edit form: rename nama_lama -> nama_baru and remove field_dihapus, then publish v2
        $section = $form->sections()->firstOrFail();
        $schemaService->upsertStructure($form, [
            [
                'id' => $section->id,
                'title' => 'Data Pemohon',
                'fields' => [
                    ['field_key' => 'nama_baru', 'input_name' => 'Nama Baru', 'input_type' => 'text', 'rules' => 'required', 'is_searchable' => true],
                ],
            ],
        ], $this->admin->id);

        $v2 = $schemaService->publishVersion($form->fresh(), $this->admin->id);
        $this->assertSame(2, $v2->version_number);

        // Verify v1 snapshot and submission remain 100% intact & readable via v1
        $v1Fields = collect($v1->fresh()->schema_snapshot['sections'][0]['fields'])->pluck('field_key')->all();
        $this->assertSame(['nama_lama', 'field_dihapus'], $v1Fields);
        $this->assertSame(['nama_lama' => 'Budi Santoso', 'field_dihapus' => 'Nilai Historis V1'], $v1Submission->fresh()->answers);

        $validatedHistorical = $submissionService->validateAgainstHistoricalVersion($v1Submission, [
            'nama_lama' => 'Budi Revisi',
            'field_dihapus' => 'Nilai Historis V1 Revisi',
        ]);
        $this->assertSame('Nilai Historis V1 Revisi', $validatedHistorical['field_dihapus']);

        $inspector = Livewire::actingAs($this->admin)
            ->test(FormSubmissions::class, ['id' => $form->id])
            ->call('inspectSubmission', $v1Submission->id);
        $inspectedKeys = collect($inspector->get('inspectingDetail')['sections'][0]['rows'][0]['fields'])->pluck('field_key')->all();
        $this->assertSame(['nama_lama', 'field_dihapus'], $inspectedKeys);

        // Gap: Exporting submissions when v1 rows exist must preserve v1 historical field values removed/renamed in v2
        Storage::fake('private');
        $job = new ExportFormSubmissionsJob($form->id, [], 'csv', true, 'tok-v1-export');
        $job->handle();

        $files = Storage::disk('private')->files('exports/forms');
        $this->assertNotEmpty($files);
        $csvContent = Storage::disk('private')->get($files[0]);
        $this->assertStringContainsString('Nilai Historis V1', $csvContent, 'Ekspor submission harus menyertakan nilai field historis v1 yang dihapus/diubah di v2.');
        $this->assertStringContainsString('Budi Santoso', $csvContent);
    }

    public function test_conditional_logic_strips_hidden_ignores_required_enforces_require_when_and_populates_hybrid_storage_columns(): void
    {
        app(DynamicFormsExtension::class)->boot();

        $form = Form::create([
            'name' => 'Form Kondisional & Hybrid',
            'slug' => 'form-kondisional-hybrid',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);

        $schemaService = app(FormSchemaService::class);
        $schemaService->upsertStructure($form, [
            [
                'title' => 'Utama',
                'fields' => [
                    ['field_key' => 'mode', 'input_name' => 'Mode', 'input_type' => 'select', 'rules' => 'required', 'is_searchable' => true],
                    [
                        'field_key' => 'hidden_required_field',
                        'input_name' => 'Field Tersembunyi Wajib',
                        'input_type' => 'text',
                        'rules' => 'required',
                        'is_searchable' => true,
                        'custom_conditions' => [
                            [
                                'action' => 'show',
                                'logic_operator' => 'AND',
                                'rules' => [
                                    ['target_field' => 'mode', 'operator' => '=', 'value' => 'tampilkan'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'field_key' => 'require_when_field',
                        'input_name' => 'Field Wajib Kondisional',
                        'input_type' => 'text',
                        'rules' => 'nullable',
                        'is_searchable' => true,
                        'custom_conditions' => [
                            [
                                'action' => 'require_when',
                                'logic_operator' => 'AND',
                                'rules' => [
                                    ['target_field' => 'mode', 'operator' => '=', 'value' => 'ketat'],
                                ],
                            ],
                        ],
                    ],
                    ['field_key' => 'nominal', 'input_name' => 'Nominal', 'input_type' => 'number', 'rules' => 'required', 'is_searchable' => true],
                    ['field_key' => 'tanggal_acuan', 'input_name' => 'Tanggal Acuan', 'input_type' => 'date', 'rules' => 'required', 'is_searchable' => true],
                    ['field_key' => 'konfirmasi', 'input_name' => 'Konfirmasi', 'input_type' => 'toggle', 'rules' => 'required', 'is_searchable' => true],
                ],
            ],
        ], $this->admin->id);
        $schemaService->publishVersion($form, $this->admin->id);

        $submissionService = app(FormSubmissionService::class);

        // 1. Direct submit with hidden field value injected -> hidden value stripped & `required` ignored
        $direct = $submissionService->submit($form->fresh(), [
            'mode' => 'standar',
            'hidden_required_field' => 'NILAI_HARUS_TERBUANG',
            'nominal' => '150.75',
            'tanggal_acuan' => '2026-12-04',
            'konfirmasi' => false,
        ], $this->userA);

        $this->assertArrayNotHasKey('hidden_required_field', $direct->answers);

        $directValues = FormSubmissionValue::where('submission_id', $direct->id)->get()->keyBy('field_key');
        $this->assertSame('standar', $directValues['mode']->value_string);
        $this->assertEquals(150.75, (float) $directValues['nominal']->value_number);
        $this->assertSame('2026-12-04', $directValues['tanggal_acuan']->value_date?->format('Y-m-d'));
        $this->assertFalse((bool) $directValues['konfirmasi']->value_boolean);

        // 2. Draft -> Submit transition: draft has 0 projected values; require_when enforced on submit; final submit projects all 4 value_* columns
        $draft = $submissionService->saveDraft($form->fresh(), ['mode' => 'ketat'], $this->userA);
        $this->assertSame(0, FormSubmissionValue::where('submission_id', $draft->id)->count());

        try {
            $submissionService->submit($form->fresh(), [
                'mode' => 'ketat',
                'nominal' => 25,
                'tanggal_acuan' => '2026-12-05',
                'konfirmasi' => true,
            ], $this->userA, $draft);
            $this->fail('Expected ValidationException when require_when condition is triggered.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('require_when_field', $e->errors());
        }

        $finalized = $submissionService->submit($form->fresh(), [
            'mode' => 'ketat',
            'require_when_field' => 'Terpenuhi',
            'nominal' => 25,
            'tanggal_acuan' => '2026-12-05',
            'konfirmasi' => true,
        ], $this->userA, $draft);

        $this->assertFalse($finalized->is_draft);
        $finalValues = FormSubmissionValue::where('submission_id', $finalized->id)->get()->keyBy('field_key');
        $this->assertSame('Terpenuhi', $finalValues['require_when_field']->value_string);
        $this->assertEquals(25.0, (float) $finalValues['nominal']->value_number);
        $this->assertSame('2026-12-05', $finalValues['tanggal_acuan']->value_date?->format('Y-m-d'));
        $this->assertTrue((bool) $finalValues['konfirmasi']->value_boolean);
    }
}
