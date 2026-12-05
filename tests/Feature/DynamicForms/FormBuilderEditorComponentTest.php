<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicForms;

use App\Extensions\DynamicForms\DynamicFormsExtension;
use App\Extensions\DynamicForms\FieldTypes\CoreFieldCatalog;
use App\Extensions\DynamicForms\Services\FormSchemaService;
use App\Livewire\Components\FormBuilderEditor;
use App\Livewire\Extensions\DynamicForms\FormBuilder;
use App\Livewire\System\DinamisForm\Service\ServiceSchemaBuilder;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormField;
use App\Models\ServiceCatalog;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FormBuilderEditorComponentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        app(DynamicFormsExtension::class)->boot();

        $this->admin = User::factory()->create(['status_account' => 1]);
        $this->admin->assignRole('SUPER-ADMIN');
    }

    public function test_standalone_component_supports_create_mode_nested_fields_bulk_options_and_save(): void
    {
        $component = Livewire::actingAs($this->admin)
            ->test(FormBuilderEditor::class, [
                'formId' => null,
                'canManage' => true,
                'canPublish' => true,
                'context' => 'service',
                'initialName' => 'Formulir Pendaftaran Cepat',
                'initialDescription' => 'Deskripsi singkat pendaftaran',
            ])
            ->assertOk()
            ->assertSet('formName', 'Formulir Pendaftaran Cepat');

        // Verify all 21+ core field types are exposed in the catalog
        $availableTypes = collect($component->get('availableFieldTypes'))->pluck('type')->all();
        foreach (CoreFieldCatalog::types() as $coreType) {
            $this->assertContains($coreType, $availableTypes);
        }

        // Add select field with bulk pasted options, plus a 2-level nested repeater field
        $component
            ->call('addField', 0, 'select')
            ->set('sections.0.fields.0.input_name', 'Jenis Pengajuan')
            ->set('sections.0.fields.0.field_key', 'jenis_pengajuan')
            ->set('bulkOptionsInput', "Baru, Perpanjangan\nPerubahan")
            ->call('importBulkOptions', '0.fields.0')
            ->call('addField', 0, 'repeater')
            ->set('sections.0.fields.1.input_name', 'Daftar Anggota')
            ->set('sections.0.fields.1.field_key', 'daftar_anggota')
            ->call('addChildField', '0.fields.1', 'text')
            ->set('sections.0.fields.1.children.0.input_name', 'Nama Anggota')
            ->set('sections.0.fields.1.children.0.field_key', 'nama_anggota')
            ->call('addChildField', '0.fields.1.children.0', 'number')
            ->set('sections.0.fields.1.children.0.children.0.input_name', 'Usia')
            ->set('sections.0.fields.1.children.0.children.0.field_key', 'usia')
            ->call('saveDraftSchema')
            ->assertDispatched('form-builder-saved');

        $savedFormId = $component->get('formId');
        $this->assertNotNull($savedFormId);

        $this->assertDatabaseHas('forms', [
            'id' => $savedFormId,
            'name' => 'Formulir Pendaftaran Cepat',
        ]);

        $selectField = FormField::where('field_key', 'jenis_pengajuan')->firstOrFail();
        $this->assertCount(5, (array) $selectField->options); // 2 default + 3 bulk imported

        $parentRepeater = FormField::where('field_key', 'daftar_anggota')->firstOrFail();
        $level1Child = FormField::where('field_key', 'nama_anggota')->firstOrFail();
        $level2Child = FormField::where('field_key', 'usia')->firstOrFail();

        $this->assertSame($parentRepeater->id, $level1Child->parent_field_id);
        $this->assertSame($level1Child->id, $level2Child->parent_field_id);
    }

    public function test_component_normalizes_legacy_field_types_and_preserves_pipe_regex_rules(): void
    {
        $form = Form::create([
            'name' => 'Form Legacy Normalization',
            'slug' => 'form-legacy-normalization',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);

        app(FormSchemaService::class)->upsertStructure($form, [
            [
                'title' => 'Data Utama',
                'ordering' => 1,
                'fields' => [
                    [
                        'field_key' => 'kode_berpola',
                        'input_name' => 'Kode Berpola',
                        'input_type' => 'text',
                        'rules' => 'nullable|min:4|max:20|regex:/^(a|required|b)$/|string',
                    ],
                    [
                        'field_key' => 'foto_bukti',
                        'input_name' => 'Foto Bukti',
                        'input_type' => 'photo',
                        'max_rows' => 3,
                    ],
                    [
                        'field_key' => 'lokasi_peta',
                        'input_name' => 'Lokasi Peta',
                        'input_type' => 'map',
                    ],
                ],
            ],
        ], $this->admin->id);

        $field = FormField::where('field_key', 'kode_berpola')->firstOrFail();

        Livewire::actingAs($this->admin)
            ->test(FormBuilderEditor::class, [
                'formId' => $form->id,
                'canManage' => true,
                'canPublish' => true,
            ])
            ->assertOk()
            ->assertSet('sections.0.fields.1.input_type', 'image')
            ->assertSet('sections.0.fields.1.layout_config.max_files', 3)
            ->assertSet('sections.0.fields.2.input_type', 'coordinate')
            ->call('selectTarget', '0.fields.0')
            ->set('validationEditor.required', true)
            ->set('validationEditor.min', '5')
            ->call('saveDraftSchema');

        $afterRules = (string) FormField::findOrFail($field->id)->rules;
        $this->assertStringStartsWith('required|', $afterRules);
        $this->assertStringContainsString('string', $afterRules);
        $this->assertStringContainsString('regex:/^(a|required|b)$/', $afterRules);
    }

    public function test_host_pages_embed_reusable_form_builder_editor_and_link_service_on_save(): void
    {
        $form = Form::create([
            'name' => 'Form Studio Host',
            'slug' => 'form-studio-host',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);

        // 1. Studio host page embeds FormBuilderEditor
        Livewire::actingAs($this->admin)
            ->test(FormBuilder::class, ['id' => $form->id])
            ->assertOk()
            ->assertSeeLivewire(FormBuilderEditor::class);

        // 2. Service host page embeds FormBuilderEditor & links form_id when form-builder-saved arrives
        $service = ServiceCatalog::create([
            'name' => 'Layanan Terpadu',
            'type' => 'sub_layanan',
            'form_id' => null,
            'is_active' => true,
        ]);

        Livewire::actingAs($this->admin)
            ->test(ServiceSchemaBuilder::class, ['id' => $service->id])
            ->assertOk()
            ->assertSeeLivewire(FormBuilderEditor::class)
            ->dispatch('form-builder-saved', formId: $form->id, formName: $form->name, action: 'draft', versionNumber: null)
            ->assertSet('selectedFormId', $form->id);

        $this->assertSame($form->id, $service->fresh()->form_id);
    }

    public function test_deferred_inline_validation_and_lazy_panels_reconcile_cleanly_on_save(): void
    {
        $form = Form::create([
            'name' => 'Form Deferred Validation',
            'slug' => 'form-deferred-validation',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);

        app(FormSchemaService::class)->upsertStructure($form, [
            [
                'title' => 'Bagian Utama',
                'ordering' => 1,
                'fields' => [
                    [
                        'field_key' => 'nik_pemohon',
                        'input_name' => 'NIK Pemohon',
                        'input_type' => 'text',
                        'rules' => 'nullable|digits:16|string',
                    ],
                ],
            ],
        ], $this->admin->id);

        $field = FormField::where('field_key', 'nik_pemohon')->firstOrFail();

        $component = Livewire::actingAs($this->admin)
            ->test(FormBuilderEditor::class, [
                'formId' => $form->id,
                'canManage' => true,
            ])
            ->assertOk()
            // Advanced panel is lazy-mounted (closed by default -> Compiled Rules input absent from DOM)
            ->assertDontSee('Compiled Rules String')
            ->call('toggleAdvancedPanel', (string) $field->field_uuid)
            ->assertSee('Compiled Rules String')
            // Mutate deferred inline validation & width without triggering live validationEditor
            ->set('sections.0.fields.0.validation.required', true)
            ->set('sections.0.fields.0.validation.unique_in_form', true)
            ->set('sections.0.fields.0.layout_config.width_percentage', 50)
            ->call('saveDraftSchema');

        $reloaded = FormField::findOrFail($field->id);
        $this->assertStringStartsWith('required|', (string) $reloaded->rules);
        $this->assertStringContainsString('digits:16', (string) $reloaded->rules);
        $this->assertStringContainsString('unique_in_form', (string) $reloaded->rules);
        $this->assertStringContainsString('string', (string) $reloaded->rules);
        $this->assertSame('col-md-6 mb-3', $reloaded->layout_config['class'] ?? null);
    }

    public function test_unified_builder_templates_comply_with_global_ui_ux_standards(): void
    {
        $files = [
            resource_path('views/livewire/components/form-builder-editor.blade.php'),
            resource_path('views/livewire/components/form-builder/quick-guide.blade.php'),
            resource_path('views/livewire/components/form-builder/canvas-field-node.blade.php'),
            resource_path('views/livewire/components/form-builder/conditional-logic-editor.blade.php'),
            resource_path('views/livewire/components/form-builder/live-preview.blade.php'),
            resource_path('views/livewire/components/form-builder/versions-history.blade.php'),
            resource_path('views/livewire/extensions/dynamic-forms/form-builder.blade.php'),
            resource_path('views/livewire/system/dinamis-form/service/service-schema-builder.blade.php'),
        ];

        foreach ($files as $path) {
            $content = (string) file_get_contents($path);
            $basename = basename($path);

            $this->assertStringNotContainsString('wire:confirm', $content, "{$basename} must not use wire:confirm (use SweetAlert2 \$confirmAction).");
            $this->assertStringNotContainsString('window.confirm', $content, "{$basename} must not use window.confirm.");
            $this->assertStringNotContainsString('<select', $content, "{$basename} must not contain raw <select> (use <x-custom.forms.select2>).");
            $this->assertStringNotContainsString('reinitSelect2', $content, "{$basename} must not dispatch banned global reinitSelect2.");
            $this->assertStringNotContainsString('<style', $content, "{$basename} must not contain inline <style> blocks.");
            $this->assertStringNotContainsString('<script', $content, "{$basename} must not contain inline <script> blocks.");
        }
    }
}
