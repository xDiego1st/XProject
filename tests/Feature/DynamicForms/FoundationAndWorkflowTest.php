<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicForms;

use App\Extensions\DynamicForms\DynamicFormsExtension;
use App\Extensions\DynamicForms\FieldTypes\CoreFieldCatalog;
use App\Extensions\DynamicForms\Models\FormSubmissionValue;
use App\Extensions\DynamicForms\Services\ConditionalLogicEvaluator;
use App\Extensions\DynamicForms\Services\FormReportingService;
use App\Extensions\DynamicForms\Services\FormSchemaService;
use App\Extensions\DynamicForms\Services\FormSubmissionService;
use App\Extensions\DynamicForms\Services\FormValidationCompiler;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormAnswer;
use App\Models\DinamisForm\FormField;
use App\Models\User;
use App\Platform\Contracts\CustomFieldTypeRegistry;
use App\Services\DinamisForm\DynamicFormRuleParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FoundationAndWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'], ['level' => 100]);
        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web'], ['level' => 80]);
        Role::firstOrCreate(['name' => 'MANAGER', 'guard_name' => 'web'], ['level' => 50]);
        $userRole = Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web'], ['level' => 10]);
        $userRole->givePermissionTo(Permission::firstOrCreate(['name' => 'formanswer.create', 'guard_name' => 'web']));

        app(DynamicFormsExtension::class)->boot();
    }

    public function test_core_field_types_are_registered_and_form_answer_uses_private_disk(): void
    {
        $registry = app(CustomFieldTypeRegistry::class);

        $expectedTypes = [
            'text', 'textarea', 'number', 'email', 'phone', 'url',
            'date', 'time', 'datetime', 'select', 'multi_select',
            'radio', 'checkbox', 'toggle', 'file', 'image',
            'signature', 'coordinate', 'repeater', 'heading', 'description_block',
        ];

        $this->assertGreaterThanOrEqual(21, count(CoreFieldCatalog::all()));
        foreach ($expectedTypes as $type) {
            $this->assertTrue($registry->has($type), "Core field type [{$type}] should be registered.");
        }

        $answer = new FormAnswer;
        $answer->registerMediaCollections();
        $collection = collect($answer->getRegisteredMediaCollections())->firstWhere('name', 'form_uploads');

        $this->assertNotNull($collection);
        $this->assertSame('private', $collection->diskName);
    }

    public function test_non_destructive_upsert_preserves_field_uuids_rules_and_conditional_logic(): void
    {
        $admin = User::factory()->create(['status_account' => 1]);
        $admin->assignRole('ADMIN');

        $form = Form::create([
            'name' => 'Formulir Pengajuan Layanan',
            'slug' => 'formulir-pengajuan-layanan',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $schemaService = app(FormSchemaService::class);

        $schemaService->upsertStructure($form, [
            [
                'title' => 'Data Pemohon',
                'ordering' => 1,
                'fields' => [
                    [
                        'field_key' => 'jenis_pemohon',
                        'input_name' => 'Jenis Pemohon',
                        'input_type' => 'select',
                        'rules' => 'required',
                        'is_searchable' => true,
                        'options' => [
                            ['label' => 'Perorangan', 'value' => 'perorangan'],
                            ['label' => 'Badan Usaha', 'value' => 'badan_usaha'],
                        ],
                    ],
                    [
                        'field_key' => 'nama_perusahaan',
                        'input_name' => 'Nama Perusahaan',
                        'input_type' => 'text',
                        'rules' => 'required|min:3|max:120',
                        'depends_on' => 'jenis_pemohon',
                        'is_sensitive' => true,
                        'is_searchable' => false,
                        'layout_config' => ['width_percentage' => 50],
                        'custom_conditions' => [
                            [
                                'action' => 'show',
                                'logic_operator' => 'AND',
                                'rules' => [
                                    ['target_field' => 'jenis_pemohon', 'operator' => '=', 'value' => 'badan_usaha'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ], $admin->id);

        $form->refresh();
        $section = $form->sections()->firstOrFail();
        $field1 = FormField::where('form_section_id', $section->id)->where('field_key', 'jenis_pemohon')->firstOrFail();
        $field2 = FormField::where('form_section_id', $section->id)->where('field_key', 'nama_perusahaan')->firstOrFail();

        $this->assertNotEmpty($field1->field_uuid);
        $this->assertNotEmpty($field2->field_uuid);

        $originalField2Id = $field2->id;
        $originalField2Uuid = $field2->field_uuid;

        // Reorder fields and edit ONLY field1's label; omit field2's advanced properties to prove non-destructive preservation
        $schemaService->upsertStructure($form, [
            [
                'id' => $section->id,
                'title' => 'Data Pemohon',
                'ordering' => 1,
                'fields' => [
                    [
                        'field_uuid' => $originalField2Uuid,
                        'input_name' => 'Nama Perusahaan',
                        'ordering' => 1,
                    ],
                    [
                        'field_uuid' => $field1->field_uuid,
                        'input_name' => 'Kategori Pemohon',
                        'ordering' => 2,
                    ],
                ],
            ],
        ], $admin->id);

        $reloadedField2 = FormField::findOrFail($originalField2Id);
        $reloadedField1 = FormField::findOrFail($field1->id);

        $this->assertSame($originalField2Uuid, $reloadedField2->field_uuid);
        $this->assertSame(1, $reloadedField2->ordering);
        $this->assertSame('required|min:3|max:120', $reloadedField2->rules);
        $this->assertSame('jenis_pemohon', $reloadedField2->depends_on);
        $this->assertTrue($reloadedField2->is_sensitive);
        $this->assertSame(['width_percentage' => 50], $reloadedField2->layout_config);
        $this->assertNotEmpty($reloadedField2->custom_conditions);

        $this->assertSame('Kategori Pemohon', $reloadedField1->input_name);
        $this->assertSame(2, $reloadedField1->ordering);
        $this->assertTrue($reloadedField1->is_searchable);
        $this->assertCount(2, $reloadedField1->options);
    }

    public function test_form_versioning_isolates_historical_v1_submissions_from_v2_changes_and_supports_duplicate_archive(): void
    {
        $admin = User::factory()->create(['status_account' => 1]);
        $user = User::factory()->create(['status_account' => 1]);

        $schemaService = app(FormSchemaService::class);
        $submissionService = app(FormSubmissionService::class);

        $form = Form::create([
            'name' => 'Formulir Evaluasi',
            'slug' => 'formulir-evaluasi',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
        ]);

        $schemaService->upsertStructure($form, [
            [
                'title' => 'Utama',
                'fields' => [
                    [
                        'field_key' => 'judul',
                        'input_name' => 'Judul',
                        'input_type' => 'text',
                        'rules' => 'required|min:3',
                        'is_searchable' => true,
                    ],
                ],
            ],
        ], $admin->id);

        $v1 = $schemaService->publishVersion($form, $admin->id);
        $this->assertSame(1, $v1->version_number);
        $this->assertSame(Form::STATUS_PUBLISHED, $form->fresh()->status);

        $v1Submission = $submissionService->submit($form->fresh(), ['judul' => 'Laporan Triwulan 1'], $user);
        $this->assertSame($v1->id, $v1Submission->form_version_id);

        // Now add a new required field in Draft Builder and publish v2
        $section = $form->sections()->firstOrFail();
        $existingField = $section->fields()->firstOrFail();

        $schemaService->upsertStructure($form, [
            [
                'id' => $section->id,
                'title' => 'Utama',
                'fields' => [
                    [
                        'field_uuid' => $existingField->field_uuid,
                        'input_name' => 'Judul',
                        'ordering' => 1,
                    ],
                    [
                        'field_key' => 'kode_anggaran',
                        'input_name' => 'Kode Anggaran',
                        'input_type' => 'text',
                        'rules' => 'required|min:4',
                        'ordering' => 2,
                    ],
                ],
            ],
        ], $admin->id);

        $v2 = $schemaService->publishVersion($form->fresh(), $admin->id);
        $this->assertSame(2, $v2->version_number);
        $this->assertSame($v2->id, $form->fresh()->current_published_version_id);

        // Historical v1 submission must STILL validate & resubmit cleanly against v1 without needing `kode_anggaran`
        $validatedV1 = $submissionService->validateAgainstHistoricalVersion($v1Submission, ['judul' => 'Revisi Triwulan 1']);
        $this->assertSame(['judul' => 'Revisi Triwulan 1'], $validatedV1);

        $resubmittedV1 = $submissionService->resubmit($v1Submission, ['judul' => 'Revisi Triwulan 1']);
        $this->assertSame($v1->id, $resubmittedV1->form_version_id);

        // New submission against v2 MUST fail without `kode_anggaran`
        try {
            $submissionService->submit($form->fresh(), ['judul' => 'Laporan Baru'], $user);
            $this->fail('Expected ValidationException when missing v2 required field kode_anggaran.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('kode_anggaran', $e->errors());
        }

        // Duplicate & Archive
        $duplicated = $schemaService->duplicateForm($form->fresh(), 'Formulir Evaluasi Salinan', 'formulir-evaluasi-salinan', $admin->id);
        $this->assertSame(Form::STATUS_DRAFT, $duplicated->status);
        $this->assertNull($duplicated->current_published_version_id);
        $this->assertCount(2, $duplicated->sections->first()->fields);

        $archived = $schemaService->archiveForm($duplicated, $admin->id);
        $this->assertSame(Form::STATUS_ARCHIVED, $archived->status);
        $this->assertFalse($archived->is_active);
    }

    public function test_rule_parser_conditional_logic_and_validation_compiler_ignore_hidden_required_and_strip_hidden_values(): void
    {
        $parsed = DynamicFormRuleParser::parse('required|numeric|decimal:0,2|regex:/^(A|B)-[0-9]+$/|date_before:2030-01-01|unique_in_form|mimes:pdf,png|max_size:2048');
        $this->assertTrue($parsed['is_required']);
        $this->assertTrue($parsed['is_numeric']);
        $this->assertTrue($parsed['is_decimal']);
        $this->assertTrue($parsed['is_unique_in_form']);
        $this->assertSame('/^(A|B)-[0-9]+$/', $parsed['regex']);
        $this->assertSame('2030-01-01', $parsed['date_before']);
        $this->assertSame(['pdf', 'png'], $parsed['mimes']);
        $this->assertSame(2048, $parsed['max_size']);

        $evaluator = app(ConditionalLogicEvaluator::class);
        $orResult = $evaluator->evaluate([
            [
                'action' => 'show',
                'logic_operator' => 'OR',
                'rules' => [
                    ['target_field' => 'status', 'operator' => '=', 'value' => 'VIP'],
                    ['target_field' => 'skor', 'operator' => '>', 'value' => 80],
                ],
            ],
        ], ['status' => 'REGULER', 'skor' => 90]);
        $this->assertTrue($orResult['visible']);

        $form = Form::create([
            'name' => 'Formulir Kondisional',
            'slug' => 'formulir-kondisional',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
        ]);

        $schemaService = app(FormSchemaService::class);
        $schemaService->upsertStructure($form, [
            [
                'title' => 'Bagian Utama',
                'ordering' => 1,
                'fields' => [
                    [
                        'field_key' => 'punya_npwp',
                        'input_name' => 'Punya NPWP',
                        'input_type' => 'radio',
                        'rules' => 'required|in:Ya,Tidak',
                        'is_searchable' => true,
                    ],
                    [
                        'field_key' => 'nomor_npwp',
                        'input_name' => 'Nomor NPWP',
                        'input_type' => 'text',
                        'rules' => 'required|digits:15|unique_in_form',
                        'is_searchable' => true,
                        'custom_conditions' => [
                            [
                                'action' => 'show',
                                'logic_operator' => 'AND',
                                'rules' => [
                                    ['target_field' => 'punya_npwp', 'operator' => '=', 'value' => 'Ya'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Bagian Khusus',
                'ordering' => 2,
                'custom_conditions' => [
                    [
                        'action' => 'show',
                        'logic_operator' => 'AND',
                        'rules' => [
                            ['target_field' => 'punya_npwp', 'operator' => '=', 'value' => 'Ya'],
                        ],
                    ],
                ],
                'fields' => [
                    [
                        'field_key' => 'catatan_pajak',
                        'input_name' => 'Catatan Pajak',
                        'input_type' => 'text',
                        'rules' => 'required',
                    ],
                ],
            ],
        ]);

        $version = $schemaService->publishVersion($form);
        $compiler = app(FormValidationCompiler::class);

        // When punya_npwp == 'Tidak', both `nomor_npwp` and section `Bagian Khusus` are hidden:
        // required rules are skipped AND injected hidden values are stripped cleanly.
        $sanitized = $compiler->compileAndValidate($version, [
            'punya_npwp' => 'Tidak',
            'nomor_npwp' => 'SHOULD_BE_STRIPPED',
            'catatan_pajak' => 'ALSO_STRIPPED',
        ]);

        $this->assertSame(['punya_npwp' => 'Tidak'], $sanitized);

        // When punya_npwp == 'Ya', `nomor_npwp` is visible and enforced (must be 15 digits & unique_in_form)
        $submissionService = app(FormSubmissionService::class);
        $user = User::factory()->create(['status_account' => 1]);
        $submissionService->submit($form->fresh(), [
            'punya_npwp' => 'Ya',
            'nomor_npwp' => '123456789012345',
            'catatan_pajak' => 'Aktif',
        ], $user);

        // Duplicate unique_in_form value must fail validation
        $this->expectException(ValidationException::class);
        $submissionService->submit($form->fresh(), [
            'punya_npwp' => 'Ya',
            'nomor_npwp' => '123456789012345',
            'catatan_pajak' => 'Aktif lagi',
        ], $user);
    }

    public function test_hybrid_storage_drafts_sensitive_redaction_cross_db_reporting_and_submission_idor_policy(): void
    {
        $userA = User::factory()->create(['status_account' => 1]);
        $userA->assignRole('USER');
        $userB = User::factory()->create(['status_account' => 1]);
        $userB->assignRole('USER');
        $managerRole = Role::firstOrCreate(['name' => 'MANAGER', 'guard_name' => 'web'], ['level' => 50]);
        $perm = Permission::firstOrCreate(['name' => 'forms.submissions.view', 'guard_name' => 'web']);
        $managerRole->givePermissionTo($perm);

        $manager = User::factory()->create(['status_account' => 1]);
        $manager->syncRoles(['MANAGER']);

        $form = Form::create([
            'name' => 'Formulir Survei Kepuasan',
            'slug' => 'survei-kepuasan',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
        ]);

        $schemaService = app(FormSchemaService::class);
        $schemaService->upsertStructure($form, [
            [
                'title' => 'Penilaian',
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
                        'rules' => 'required|min:1|max:10',
                        'is_searchable' => true,
                    ],
                    [
                        'field_key' => 'fasilitas',
                        'input_name' => 'Fasilitas',
                        'input_type' => 'multi_select',
                        'rules' => 'nullable',
                        'is_searchable' => true,
                    ],
                    [
                        'field_key' => 'kode_rahasia',
                        'input_name' => 'Kode Rahasia',
                        'input_type' => 'text',
                        'rules' => 'nullable',
                        'is_sensitive' => true,
                        'is_searchable' => true,
                    ],
                ],
            ],
        ]);
        $schemaService->publishVersion($form);

        $submissionService = app(FormSubmissionService::class);

        // Save draft with missing required fields
        $draft = $submissionService->saveDraft($form->fresh(), ['kategori' => 'Umum'], $userA);
        $this->assertTrue($draft->is_draft);
        $this->assertNull($draft->submitted_at);
        $this->assertSame(0, FormSubmissionValue::where('submission_id', $draft->id)->count());

        // Finalize draft for User A
        $subA = $submissionService->submit($form->fresh(), [
            'kategori' => 'Umum',
            'skor' => 8,
            'fasilitas' => ['Parkir', 'Ruang Tunggu'],
            'kode_rahasia' => 'SECRET-999',
        ], $userA, $draft);

        $this->assertFalse($subA->is_draft);
        $this->assertNotNull($subA->submitted_at);

        // Sensitive field must appear in getAuditRedactFields() and NOT be projected in form_submission_values
        $this->assertContains('kode_rahasia', $subA->getAuditRedactFields());
        $this->assertSame(0, FormSubmissionValue::where('submission_id', $subA->id)->where('field_key', 'kode_rahasia')->count());
        $this->assertDatabaseHas('form_submission_values', [
            'submission_id' => $subA->id,
            'field_key' => 'skor',
            'value_number' => 8.0,
        ]);

        // Second finalized submission + one separate draft
        $submissionService->submit($form->fresh(), [
            'kategori' => 'Prioritas',
            'skor' => 10,
            'fasilitas' => ['Parkir'],
        ], $userB);
        $submissionService->saveDraft($form->fresh(), ['kategori' => 'Draft'], $userB);

        // Cross-DB portable reporting
        $reporting = app(FormReportingService::class);
        $summary = $reporting->summary($form->fresh());
        $this->assertSame(3, $summary['total']);
        $this->assertSame(2, $summary['submitted']);
        $this->assertSame(1, $summary['drafts']);

        $dist = $reporting->fieldDistribution($form->fresh(), 'fasilitas');
        $distMap = collect($dist)->pluck('count', 'value')->all();
        $this->assertSame(2, $distMap['Parkir'] ?? 0);
        $this->assertSame(1, $distMap['Ruang Tunggu'] ?? 0);

        $numSummary = $reporting->numericSummary($form->fresh(), 'skor');
        $this->assertSame(2, $numSummary['count']);
        $this->assertEquals(18.0, $numSummary['sum']);
        $this->assertEquals(9.0, $numSummary['avg']);
        $this->assertEquals(8.0, $numSummary['min']);
        $this->assertEquals(10.0, $numSummary['max']);

        // Policy IDOR checks: User B cannot view/update/delete User A's submission
        $this->assertTrue(Gate::forUser($userA)->allows('view', $subA));
        $this->assertFalse(Gate::forUser($userB)->allows('view', $subA));
        $this->assertFalse(Gate::forUser($userB)->allows('update', $subA));
        $this->assertFalse(Gate::forUser($userB)->allows('delete', $subA));
        $this->assertTrue(Gate::forUser($manager)->allows('view', $subA));

        // FormAnswerPolicy::store works cleanly without undefined variable errors
        $this->assertTrue(Gate::forUser($userA)->allows('store', [FormAnswer::class, ['created_by' => $userA->id]]));
        $this->assertFalse(Gate::forUser($userB)->allows('store', [FormAnswer::class, ['created_by' => $userA->id]]));
    }
}
