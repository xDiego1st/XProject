<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicForms;

use App\Extensions\DynamicForms\DynamicFormsExtension;
use App\Extensions\DynamicForms\FieldTypes\CoreFieldCatalog;
use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Extensions\DynamicForms\Services\FormSchemaService;
use App\Extensions\DynamicForms\Services\FormSubmissionService;
use App\Http\Controllers\Controller;
use App\Livewire\Components\FormBuilderEditor;
use App\Livewire\Extensions\DynamicForms\FormBuilder;
use App\Livewire\Extensions\DynamicForms\FormIndex;
use App\Livewire\Extensions\DynamicForms\FormReport;
use App\Livewire\Extensions\DynamicForms\FormSubmissions;
use App\Livewire\Extensions\DynamicForms\Jobs\ExportFormSubmissionsJob;
use App\Livewire\Form\PageDinamisForm;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormField;
use App\Models\User;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\TaskQueue\JobProgress;
use App\Traits\DinamisForm\HasFormSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Livewire\Component;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DynamicFormsUiAndApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'], ['level' => 100]);
        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web'], ['level' => 80]);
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
            'formanswer.create',
            'security.sensitive.reveal',
            'security.sensitive.export',
        ] as $permName) {
            Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
        }

        $userRole->givePermissionTo(['forms.submissions.create', 'formanswer.create']);

        app(DynamicFormsExtension::class)->boot();
        app(UnifiedAuthorizationService::class)->invalidateAllCache();
    }

    /**
     * @param  array<int, string>  $permissions
     */
    private function makeUserWithPermissions(array $permissions, string $rolePrefix = 'TEST_ROLE'): User
    {
        $role = Role::firstOrCreate(['name' => $rolePrefix.'_'.uniqid(), 'guard_name' => 'web'], ['level' => 60]);
        $role->syncPermissions($permissions);

        $user = User::factory()->create(['status_account' => 1]);
        $user->syncRoles([$role->name]);
        app(UnifiedAuthorizationService::class)->invalidateCache($user);

        return $user;
    }

    public function test_form_index_enforces_permissions_and_supports_crud_duplicate_publish_and_archive(): void
    {
        $plainUser = User::factory()->create(['status_account' => 1]);
        $plainUser->assignRole('USER');

        Livewire::actingAs($plainUser)
            ->test(FormIndex::class)
            ->assertForbidden();

        $viewer = $this->makeUserWithPermissions(['forms.view'], 'VIEWER');

        Livewire::actingAs($viewer)
            ->test(FormIndex::class)
            ->assertOk()
            ->set('formName', 'Formulir Illegal')
            ->set('formSlug', 'formulir-illegal')
            ->call('saveForm')
            ->assertForbidden();

        $admin = $this->makeUserWithPermissions(['forms.view', 'forms.manage', 'forms.publish'], 'FORMS_ADMIN');

        Livewire::actingAs($admin)
            ->test(FormIndex::class)
            ->assertOk()
            ->set('formName', 'Formulir Permohonan Umum')
            ->set('formSlug', 'formulir-permohonan-umum')
            ->set('formDescription', 'Formulir generik layanan')
            ->set('formStatus', Form::STATUS_DRAFT)
            ->call('saveForm')
            ->assertHasNoErrors();

        $form = Form::where('slug', 'formulir-permohonan-umum')->firstOrFail();
        $this->assertSame(Form::STATUS_DRAFT, $form->status);

        // Publish v1 -> v2
        Livewire::actingAs($admin)
            ->test(FormIndex::class)
            ->call('publishVersion', $form->id)
            ->call('publishVersion', $form->id);

        $form->refresh();
        $this->assertSame(Form::STATUS_PUBLISHED, $form->status);
        $this->assertSame(2, $form->versions()->count());
        $this->assertSame(2, $form->publishedVersion?->version_number);

        // Duplicate
        Livewire::actingAs($admin)
            ->test(FormIndex::class)
            ->call('prepareDuplicate', $form->id)
            ->set('duplicateName', 'Salinan Permohonan')
            ->set('duplicateSlug', 'salinan-permohonan')
            ->call('duplicateForm')
            ->assertHasNoErrors();

        $clone = Form::where('slug', 'salinan-permohonan')->firstOrFail();
        $this->assertSame(Form::STATUS_DRAFT, $clone->status);

        // Archive & Soft Delete
        Livewire::actingAs($admin)
            ->test(FormIndex::class)
            ->call('archiveForm', $clone->id)
            ->call('deleteForm', $clone->id);

        $this->assertDatabaseMissing('forms', [
            'id' => $clone->id,
            'deleted_at' => null,
        ]);

        // HTTP route access coverage for /system/forms & legacy /system/dinamis-form redirect
        $this->actingAs($plainUser)->get(route('admin.forms.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.forms.index'))->assertOk()->assertSee('Dynamic Forms Studio');
        $this->actingAs($admin)->get('/system/dinamis-form')->assertRedirect(route('admin.forms.index'));
    }

    public function test_form_builder_supports_21_types_validation_configurator_conditional_logic_and_non_destructive_upsert(): void
    {
        $admin = $this->makeUserWithPermissions(['forms.view', 'forms.manage', 'forms.publish'], 'BUILDER_ADMIN');

        $form = Form::create([
            'name' => 'Formulir Studio',
            'slug' => 'formulir-studio',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $schemaService = app(FormSchemaService::class);
        $schemaService->upsertStructure($form, [
            [
                'title' => 'Data Utama',
                'ordering' => 1,
                'fields' => [
                    [
                        'field_key' => 'kategori',
                        'input_name' => 'Kategori',
                        'input_type' => 'select',
                        'rules' => 'required',
                        'is_searchable' => true,
                        'options' => [
                            ['label' => 'Individu', 'value' => 'individu'],
                            ['label' => 'Instansi', 'value' => 'instansi'],
                        ],
                    ],
                    [
                        'field_key' => 'nilai_skor',
                        'input_name' => 'Nilai Skor',
                        'input_type' => 'number',
                        'rules' => 'required|numeric|min:10|max:100',
                        'depends_on' => 'kategori',
                        'is_sensitive' => true,
                        'is_searchable' => false,
                        'layout_config' => ['width_percentage' => 50],
                        'custom_conditions' => [
                            [
                                'action' => 'show',
                                'logic_operator' => 'OR',
                                'rules' => [
                                    ['target_field' => 'kategori', 'operator' => '=', 'value' => 'instansi'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ], $admin->id);

        $originalScoreField = FormField::where('field_key', 'nilai_skor')->firstOrFail();
        $originalUuid = $originalScoreField->field_uuid;

        $component = Livewire::actingAs($admin)
            ->test(FormBuilderEditor::class, ['formId' => $form->id, 'canManage' => true, 'canPublish' => true])
            ->assertOk();

        // Ensure all 21+ core field types are available in catalog
        $availableTypes = collect($component->get('availableFieldTypes'))->pluck('type')->all();
        foreach (CoreFieldCatalog::types() as $coreType) {
            $this->assertContains($coreType, $availableTypes);
        }

        // Edit field 0 label, add a new field, configure validation & conditional logic on new field, save draft
        $component
            ->set('sections.0.fields.0.input_name', 'Kategori Pengaju')
            ->call('addField', 0, 'text')
            ->call('applyValidationConfigToField', '0.fields.2', [
                'required' => true,
                'min' => '5',
                'max' => '50',
                'unique_in_form' => true,
            ])
            ->call('addConditionGroup', '0.fields.2', 'require_when', 'OR')
            ->call('saveDraftSchema')
            ->call('publishNewVersion');

        $reloadedScoreField = FormField::where('field_key', 'nilai_skor')->firstOrFail();
        $this->assertSame($originalUuid, $reloadedScoreField->field_uuid);
        $this->assertSame('required|numeric|min:10|max:100', $reloadedScoreField->rules);
        $this->assertSame('kategori', $reloadedScoreField->depends_on);
        $this->assertTrue($reloadedScoreField->is_sensitive);
        $this->assertNotEmpty($reloadedScoreField->custom_conditions);

        $newField = FormField::where('form_section_id', $form->sections()->first()->id)
            ->where('ordering', 3)
            ->firstOrFail();
        $this->assertStringContainsString('required', (string) $newField->rules);
        $this->assertStringContainsString('unique_in_form', (string) $newField->rules);
        $this->assertSame('OR', $newField->custom_conditions[0]['logic_operator'] ?? null);
        $this->assertSame('require_when', $newField->custom_conditions[0]['action'] ?? null);

        $this->assertSame(1, $form->fresh()->publishedVersion?->version_number);

        // HTTP route access for FormBuilder
        $this->actingAs($admin)->get(route('admin.forms.builder', $form->id))->assertOk()->assertSee('Formulir Studio');
    }

    public function test_dinamis_field_has_zero_septic_logic_and_renders_all_core_field_types_csp_safe(): void
    {
        $bladeContent = (string) file_get_contents(resource_path('views/components/custom/forms/dinamis-field.blade.php'));
        $pageDinamisContent = (string) file_get_contents(app_path('Livewire/Form/PageDinamisForm.php'));

        $this->assertStringNotContainsString('tangki_septik', $bladeContent);
        $this->assertStringNotContainsString('septik', $bladeContent);
        $this->assertStringNotContainsString('estimasi_limbah', $bladeContent);
        $this->assertStringNotContainsString('ipalWarning', $bladeContent);
        $this->assertStringNotContainsString('@js(', $bladeContent);
        $this->assertStringNotContainsString('data-warga-pku', $pageDinamisContent);

        $dinamisFormContent = (string) file_get_contents(resource_path('views/components/custom/forms/dinamis-form.blade.php'));
        $this->assertStringNotContainsString('leaflet@1.9.4', $dinamisFormContent);
        $this->assertStringNotContainsString('Str::slug($section_name', $dinamisFormContent);
        $this->assertStringContainsString('Str::snake(', $dinamisFormContent);
        $this->assertStringContainsString('[data-bs-theme="dark"]', $dinamisFormContent);

        foreach (CoreFieldCatalog::types() as $type) {
            $fieldObj = (object) [
                'field_key' => "fld_{$type}",
                'name' => "fld_{$type}",
                'label' => "Label {$type}",
                'type' => $type,
                'input_type' => $type,
                'class' => 'col-12 mb-3',
                'data_select' => [['value' => 'a', 'label' => 'Pilihan A']],
                'children' => [],
            ];

            // 1. Anonymous Blade::render() outside Livewire must never throw `$this` errors
            $anonymousHtml = Blade::render(
                '<x-custom.forms.dinamis-field :field="$field" :fieldName="$name" :model="$model" />',
                ['field' => $fieldObj, 'name' => "fld_{$type}", 'model' => "formdata.sec.fld_{$type}"]
            );
            $this->assertNotEmpty(trim($anonymousHtml), "Anonymous Blade::render() failed for field type [{$type}].");
            $this->assertStringNotContainsString('@js(', $anonymousHtml);

            // 2. Livewire host component rendering
            $lwHost = new class extends Component
            {
                public array $formdata = ['sec' => []];

                public array $selectOptions = [['value' => 'a', 'label' => 'Pilihan A']];

                public ?object $fieldObj = null;

                public string $fieldKey = '';

                public string $modelPath = '';

                public function mount(object $fieldObj, string $fieldKey, string $modelPath): void
                {
                    $this->fieldObj = $fieldObj;
                    $this->fieldKey = $fieldKey;
                    $this->modelPath = $modelPath;
                    $this->formdata['sec'][$fieldKey] = $fieldObj->type === 'repeater' ? [[]] : null;
                }

                public function render(): string
                {
                    return '<div><x-custom.forms.dinamis-field :field="$fieldObj" :fieldName="$fieldKey" :model="$modelPath" /></div>';
                }
            };

            $lw = Livewire::test($lwHost::class, [
                'fieldObj' => $fieldObj,
                'fieldKey' => "fld_{$type}",
                'modelPath' => "formdata.sec.fld_{$type}",
            ])->assertOk();

            $rendered = $lw->html();
            $this->assertNotEmpty(trim($rendered), "Field type [{$type}] failed to render.");
            $this->assertStringNotContainsString('@js(', $rendered);
        }

        // Verify dinamis-form aligns section keys via Str::snake()
        $renderedForm = Blade::render(
            '<x-custom.forms.dinamis-form :fields="$fields" :fieldDetails="$details" :formdata="$formdata" :showSubmit="false" />',
            [
                'fields' => [
                    'Data Utama' => [
                        'description' => 'Sekolah / Instansi',
                        'fields' => ['judul' => 'required'],
                        'repeatable' => false,
                    ],
                ],
                'details' => [
                    'judul' => [
                        'field_key' => 'judul',
                        'name' => 'judul',
                        'label' => 'Judul',
                        'type' => 'text',
                        'class' => 'col-12 mb-3',
                    ],
                ],
                'formdata' => ['data_utama' => ['judul' => 'Uji Snake']],
            ]
        );
        $this->assertStringContainsString('formdata.data_utama.judul', $renderedForm);
    }

    public function test_submissions_historical_version_masking_reveal_export_and_cross_db_reporting(): void
    {
        Queue::fake();

        $admin = $this->makeUserWithPermissions([
            'forms.view',
            'forms.manage',
            'forms.publish',
            'forms.submissions.view',
            'forms.submissions.manage',
            'forms.submissions.export',
            'forms.reports.view',
            'security.sensitive.reveal',
        ], 'SUB_ADMIN');

        $submitter = User::factory()->create(['status_account' => 1]);
        $submitter->assignRole('USER');

        $form = Form::create([
            'name' => 'Formulir Evaluasi Laporan',
            'slug' => 'evaluasi-laporan',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
        ]);

        $schemaService = app(FormSchemaService::class);
        $schemaService->upsertStructure($form, [
            [
                'title' => 'Utama',
                'fields' => [
                    [
                        'field_key' => 'kategori',
                        'input_name' => 'Kategori',
                        'input_type' => 'select',
                        'rules' => 'required',
                        'is_searchable' => true,
                    ],
                    [
                        'field_key' => 'skor',
                        'input_name' => 'Skor',
                        'input_type' => 'number',
                        'rules' => 'required|numeric|min:1|max:10',
                        'is_searchable' => true,
                    ],
                    [
                        'field_key' => 'kode_rahasia',
                        'input_name' => 'Kode Rahasia',
                        'input_type' => 'text',
                        'rules' => 'nullable',
                        'is_sensitive' => true,
                    ],
                ],
            ],
        ], $admin->id);

        $v1 = $schemaService->publishVersion($form->fresh(), $admin->id);

        $submission = app(FormSubmissionService::class)->submit($form->fresh(), [
            'kategori' => 'Prioritas',
            'skor' => 9,
            'kode_rahasia' => 'RAHASIA-2026-XYZ',
        ], $submitter);

        // Mutate form to v2 (remove `kategori`, add `catatan`)
        $sec = $form->sections()->firstOrFail();
        $schemaService->upsertStructure($form->fresh(), [
            [
                'id' => $sec->id,
                'title' => 'Utama',
                'fields' => [
                    ['field_key' => 'catatan_baru', 'input_name' => 'Catatan Baru', 'input_type' => 'text', 'rules' => 'required'],
                ],
            ],
        ], $admin->id);
        $schemaService->publishVersion($form->fresh(), $admin->id);

        // Inspect historical v1 submission: must still display v1's `kategori`, mask `kode_rahasia`, and allow authorized reveal
        $subUi = Livewire::actingAs($admin)
            ->test(FormSubmissions::class, ['id' => $form->id])
            ->call('inspectSubmission', $submission->id)
            ->assertSet('inspectingDetail.version_number', $v1->version_number)
            ->assertSee('Prioritas')
            ->assertDontSee('RAHASIA-2026-XYZ')
            ->call('revealSensitiveField', 'kode_rahasia')
            ->assertSee('RAHASIA-2026-XYZ');

        // Export dispatches TrackedJob ExportFormSubmissionsJob
        $subUi->call('exportSubmissions', 'csv');
        Queue::assertPushed(ExportFormSubmissionsJob::class);

        // Execute ExportFormSubmissionsJob directly to verify CSV generation in private storage
        $jobToken = 'test-export-token-'.uniqid();
        JobProgress::init($jobToken, 1, ['user_id' => $admin->id, 'title' => 'Test Export']);
        $job = new ExportFormSubmissionsJob($form->id, [], 'csv', false, $jobToken);
        $job->handle();
        $progress = JobProgress::get($jobToken);
        $this->assertSame('done', $progress['status']);
        $this->assertTrue((bool) $progress['has_download']);
        $this->assertFileExists((string) $progress['download_path']);
        $csvContent = (string) file_get_contents((string) $progress['download_path']);
        $this->assertStringNotContainsString('RAHASIA-2026-XYZ', $csvContent);
        @unlink((string) $progress['download_path']);

        // FormReport renders cross-DB on SQLite without SQL errors
        Livewire::actingAs($admin)
            ->test(FormReport::class, ['id' => $form->id])
            ->assertOk()
            ->assertSee('1');

        // HTTP route access for FormSubmissions and FormReport
        $this->actingAs($admin)->get(route('admin.forms.submissions', $form->id))->assertOk()->assertSee('Evaluasi Laporan');
        $this->actingAs($admin)->get(route('admin.forms.report', $form->id))->assertOk()->assertSee('Evaluasi Laporan');

        // HasFormSummary::summary() works cross-DB on SQLite without MySQL JSON functions
        $controller = new class extends Controller
        {
            use HasFormSummary;
        };
        $resp = $controller->summary(Request::create('/api/evaluasi-laporan/summary', 'GET'), 'evaluasi-laporan');
        $this->assertSame(200, $resp->getStatusCode());
        $json = $resp->getData(true);
        $this->assertTrue($json['success']);
        $this->assertSame(1, $json['data']['overview']['submitted']);
    }

    public function test_api_form_controller_enforces_validation_422_and_idor_403(): void
    {
        $admin = User::factory()->create(['status_account' => 1]);
        $admin->assignRole('ADMIN');

        $userA = User::factory()->create(['status_account' => 1]);
        $userA->assignRole('USER');

        $userB = User::factory()->create(['status_account' => 1]);
        $userB->assignRole('USER');

        $form = Form::create([
            'name' => 'Formulir API Hardened',
            'slug' => 'formulir-api-hardened',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
        ]);

        $schemaService = app(FormSchemaService::class);
        $schemaService->upsertStructure($form, [
            [
                'title' => 'Data',
                'fields' => [
                    [
                        'field_key' => 'skor',
                        'input_name' => 'Skor',
                        'input_type' => 'number',
                        'rules' => 'required|numeric|min:10|max:100',
                    ],
                    [
                        'field_key' => 'keterangan',
                        'input_name' => 'Keterangan',
                        'input_type' => 'text',
                        'rules' => 'required',
                        'custom_conditions' => [
                            [
                                'action' => 'show',
                                'logic_operator' => 'AND',
                                'rules' => [
                                    ['target_field' => 'skor', 'operator' => '<', 'value' => 50],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ], $admin->id);
        $schemaService->publishVersion($form->fresh(), $admin->id);

        // 1. Invalid payload (skor = 5 < min:10) -> HTTP 422
        Sanctum::actingAs($userA);
        $this->postJson('/api/forms/formulir-api-hardened/create', [
            'skor' => 5,
            'keterangan' => 'Rendah',
        ])->assertStatus(422);

        // 2. Valid payload (skor = 80 >= 50 so `keterangan` is hidden and stripped!) -> HTTP 200
        $createResp = $this->postJson('/api/forms/formulir-api-hardened/create', [
            'skor' => 80,
            'keterangan' => 'HARUS_DIBERSIHKAN',
        ])->assertOk();

        $submissionId = $createResp->json('data.id');
        $this->assertNotNull($submissionId);
        $submission = FormSubmission::findOrFail($submissionId);
        $this->assertArrayNotHasKey('keterangan', $submission->answers);

        // 3. IDOR protection: User B cannot view, update, or delete User A's submission -> HTTP 403
        Sanctum::actingAs($userB);
        $this->getJson("/api/forms/formulir-api-hardened/detail/{$submissionId}")->assertStatus(403);
        $this->postJson("/api/forms/formulir-api-hardened/update/{$submissionId}", ['skor' => 90])->assertStatus(403);
        $this->deleteJson("/api/forms/formulir-api-hardened/delete/{$submissionId}")->assertStatus(403);

        // 4. Owner User A can view finalized submission; draft submission update succeeds; forms.submissions.manage can update finalized submission
        Sanctum::actingAs($userA);
        $this->getJson("/api/forms/formulir-api-hardened/detail/{$submissionId}")->assertOk();

        $draftSubmission = app(FormSubmissionService::class)->saveDraft($form->fresh(), ['skor' => 60], $userA);
        $this->postJson("/api/forms/formulir-api-hardened/update/{$draftSubmission->id}", ['skor' => 75])->assertOk();
        $this->assertEquals(75, $draftSubmission->fresh()->answers['skor']);

        $subManager = $this->makeUserWithPermissions(['forms.submissions.view', 'forms.submissions.manage'], 'API_SUB_MGR');
        Sanctum::actingAs($subManager);
        $this->postJson("/api/forms/formulir-api-hardened/update/{$submissionId}", ['skor' => 95])->assertOk();
        $this->assertEquals(95, $submission->fresh()->answers['skor']);

        // 5. Feature gating: when dynamic_forms.enabled = false, API endpoints return 403/404
        config()->set('platform.extensions.dynamic_forms.enabled', false);
        Sanctum::actingAs($userA);
        $gatedGet = $this->getJson('/api/forms/formulir-api-hardened');
        $this->assertTrue(in_array($gatedGet->getStatusCode(), [403, 404], true));
        $gatedPost = $this->postJson('/api/forms/formulir-api-hardened/create', ['skor' => 80]);
        $this->assertTrue(in_array($gatedPost->getStatusCode(), [403, 404], true));
        config()->set('platform.extensions.dynamic_forms.enabled', true);
    }

    public function test_page_dinamis_form_can_save_draft_and_submit_via_form_submission_service(): void
    {
        $user = User::factory()->create(['status_account' => 1]);
        $user->assignRole('USER');

        $form = Form::create([
            'name' => 'Formulir Web Livewire',
            'slug' => 'formulir-web-livewire',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
        ]);

        $schemaService = app(FormSchemaService::class);
        $schemaService->upsertStructure($form, [
            [
                'title' => 'Umum',
                'fields' => [
                    ['field_key' => 'perihal', 'input_name' => 'Perihal', 'input_type' => 'text', 'rules' => 'required|min:3'],
                ],
            ],
        ]);
        $schemaService->publishVersion($form->fresh());

        $component = Livewire::actingAs($user)
            ->test(PageDinamisForm::class, ['slug' => 'formulir-web-livewire'])
            ->set('formdata.umum.perihal', 'Draft Awal')
            ->call('saveSubmissionDraft');

        $draft = FormSubmission::where('form_id', $form->id)->where('submitted_by', $user->id)->firstOrFail();
        $this->assertTrue($draft->is_draft);

        $component
            ->set('formdata.umum.perihal', 'Pengajuan Final')
            ->call('onSave');

        $draft->refresh();
        $this->assertFalse($draft->is_draft);
        $this->assertSame('Pengajuan Final', $draft->answers['umum']['perihal'] ?? null);

        // HTTP route access for admin.forms.fill (PageDinamisForm) & feature gating
        $this->actingAs($user)->get(route('admin.forms.fill', $form->slug))->assertOk()->assertSee('Perihal');

        config()->set('platform.extensions.dynamic_forms.enabled', false);
        $gatedFill = $this->actingAs($user)->get(route('admin.forms.fill', $form->slug));
        $this->assertTrue(in_array($gatedFill->getStatusCode(), [403, 404], true));
        config()->set('platform.extensions.dynamic_forms.enabled', true);
    }
}
