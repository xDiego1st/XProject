<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Form\PageDinamisForm;
use App\Services\DinamisForm\DynamicFormAutoFillService;
use App\Services\DinamisForm\DynamicFormDummyMediaService;
use App\Services\DinamisForm\DynamicFormRuleParser;
use Database\Seeders\FormSeeder;
use Livewire\Livewire;
use Tests\TestCase;

class UniversalDynamicFormAutoFillTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (new FormSeeder)->run();
    }

    /**
     * Test bahwa DynamicFormRuleParser mengekstrak batasan validasi dengan benar.
     */
    public function test_dynamic_form_rule_parser_extracts_rules_correctly(): void
    {
        $rules = 'required|numeric|min:2|max:10|in:OptionA,OptionB';
        $parsed = DynamicFormRuleParser::parse($rules);

        $this->assertTrue($parsed['is_required']);
        $this->assertTrue($parsed['is_numeric']);
        $this->assertSame(2, $parsed['min']);
        $this->assertSame(10, $parsed['max']);
        $this->assertSame(['OptionA', 'OptionB'], $parsed['in_options']);
    }

    /**
     * Test bahwa generator auto-fill mematuhi parsed rules dan layout_config autofill.
     */
    public function test_autofill_service_respects_layout_config_and_rules(): void
    {
        $faker = DynamicFormAutoFillService::getFaker();

        $fieldDetail = [
            'type' => 'number',
            'layout_config' => [
                'autofill' => [
                    'range' => [3, 5],
                ],
            ],
        ];

        $val = (int) DynamicFormAutoFillService::generateValueForField(
            'jumlah_anggota_keluarga',
            $fieldDetail,
            $faker,
            ['required', 'numeric', 'min:1', 'max:10']
        );

        $this->assertGreaterThanOrEqual(3, $val);
        $this->assertLessThanOrEqual(5, $val);
    }

    /**
     * Test bahwa DynamicFormDummyMediaService men-generate berkas dinamis berdasarkan skema form.
     */
    public function test_dummy_media_service_generates_schema_driven_files(): void
    {
        $files = DynamicFormDummyMediaService::generateForAllDatabaseSchemas();

        $this->assertNotEmpty($files);

        foreach ($files as $name => $path) {
            $this->assertFileExists($path);
            $this->assertGreaterThan(50, filesize($path));
        }
    }

    /**
     * Test bahwa input bertipe file & camera otomatis diisi dengan dummy media yang dinamik sesuai skema.
     */
    public function test_autofill_supports_dynamic_file_and_camera_inputs(): void
    {
        $faker = DynamicFormAutoFillService::getFaker();

        // 1. Tipe Camera / Photo
        $cameraVal = DynamicFormAutoFillService::generateValueForField('foto_ktp', ['type' => 'camera'], $faker, ['required']);
        $this->assertTrue(str_starts_with($cameraVal, 'data:image') || str_contains($cameraVal, 'dummy_'));

        // 2. Tipe File Dokumen (PDF)
        $fileVal = DynamicFormAutoFillService::generateValueForField('bukti_dukung_ktp', ['type' => 'file'], $faker, ['required', 'mimes:pdf']);
        $this->assertStringContainsString('dummy_', $fileVal);
    }

    /**
     * Test bahwa select bersarang / dependen otomatis memilih opsi yang valid sesuai nilai parent.
     */
    public function test_autofill_resolves_dependent_select_options_matching_parent_value(): void
    {
        $faker = DynamicFormAutoFillService::getFaker();

        $nestedOptions = [
            'Hunian' => [
                ['label' => 'Rumah Tinggal', 'value' => 'Rumah Tinggal'],
                ['label' => 'Kos', 'value' => 'Kos'],
                ['label' => 'Apartemen', 'value' => 'Apartemen'],
            ],
            'Usaha' => [
                ['label' => 'Toko', 'value' => 'Toko'],
                ['label' => 'Warung', 'value' => 'Warung'],
                ['label' => 'Restoran', 'value' => 'Restoran'],
            ],
        ];

        $fieldDetail = [
            'type' => 'select',
            'depends_on' => 'informasi_bangunan.jenis_bangunan',
            'data_select' => $nestedOptions,
        ];

        // 1. Parent value = 'Usaha'
        $currentFormData = [
            'informasi_bangunan' => [
                'jenis_bangunan' => 'Usaha',
            ],
        ];

        $extracted = DynamicFormAutoFillService::extractOptions($fieldDetail, $currentFormData, 'informasi_bangunan', 'sub_jenis_bangunan');
        $this->assertCount(3, $extracted);
        $this->assertSame('Toko', $extracted[0]['value']);

        $val = DynamicFormAutoFillService::generateValueForField('sub_jenis_bangunan', $fieldDetail, $faker, ['required'], $currentFormData, 'informasi_bangunan');
        $this->assertContains($val, ['Toko', 'Warung', 'Restoran']);
        $this->assertNotContains($val, ['Rumah Tinggal', 'Kos', 'Apartemen']);

        // 2. Parent value = 'Hunian'
        $currentFormData['informasi_bangunan']['jenis_bangunan'] = 'Hunian';
        $valHunian = DynamicFormAutoFillService::generateValueForField('sub_jenis_bangunan', $fieldDetail, $faker, ['required'], $currentFormData, 'informasi_bangunan');
        $this->assertContains($valHunian, ['Rumah Tinggal', 'Kos', 'Apartemen']);
        $this->assertNotContains($valHunian, ['Toko', 'Warung', 'Restoran']);
    }

    /**
     * Test autoFillSection pada PageDinamisForm data-warga-pku mengisi sub_jenis_bangunan secara konsisten dan men-dispatch event.
     */
    public function test_page_dinamis_form_autofill_section_selects_dependent_options(): void
    {
        Livewire::test(PageDinamisForm::class, ['slug' => 'data-warga-pku'])
            ->call('autoFillSection', 'informasi_bangunan')
            ->assertDispatched('refreshDynamicSelectbox2')
            ->assertSet('formdata.informasi_bangunan.sub_jenis_bangunan', function ($subVal) {
                return ! empty($subVal) && is_string($subVal);
            });
    }
}
