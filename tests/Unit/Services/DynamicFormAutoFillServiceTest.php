<?php

namespace Tests\Unit\Services;

use App\Services\DinamisForm\DynamicFormAutoFillService;
use Tests\TestCase;

class DynamicFormAutoFillServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Pastikan env diset ke local untuk pengujian
        config(['app.env' => 'local']);
    }

    public function test_is_allowed_only_in_local_environment()
    {
        config(['app.env' => 'local']);
        $this->assertTrue(DynamicFormAutoFillService::isAllowed());

        config(['app.env' => 'production']);
        $this->assertFalse(DynamicFormAutoFillService::isAllowed());

        config(['app.env' => 'staging']);
        $this->assertFalse(DynamicFormAutoFillService::isAllowed());

        // Restore back to local
        config(['app.env' => 'local']);
    }

    public function test_generates_valid_smart_default_values()
    {
        $faker = DynamicFormAutoFillService::getFaker();

        // NIK
        $nik = DynamicFormAutoFillService::generateFieldValue('nik', ['type' => 'text'], $faker);
        $this->assertMatchesRegularExpression('/^\d{16}$/', $nik);

        // Nomor KK
        $kk = DynamicFormAutoFillService::generateFieldValue('no_kk', ['type' => 'text'], $faker);
        $this->assertMatchesRegularExpression('/^\d{16}$/', $kk);

        // Nomor Telepon / HP / WA
        $phone = DynamicFormAutoFillService::generateFieldValue('nomor_telepon', ['type' => 'text'], $faker);
        $this->assertStringStartsWith('08', $phone);

        // RT / RW
        $rt = DynamicFormAutoFillService::generateFieldValue('rt', ['type' => 'text'], $faker);
        $this->assertMatchesRegularExpression('/^\d{3}$/', $rt);

        // Share Location / Koordinat
        $loc = DynamicFormAutoFillService::generateFieldValue('share_location', ['type' => 'map'], $faker);
        $this->assertStringContainsString(',', $loc);
        $parts = explode(',', $loc);
        $lat = (float) $parts[0];
        $lng = (float) $parts[1];
        $this->assertGreaterThanOrEqual(-6.35, $lat);
        $this->assertLessThanOrEqual(-6.05, $lat);
        $this->assertGreaterThanOrEqual(106.70, $lng);
        $this->assertLessThanOrEqual(107.00, $lng);

        // Select option
        $selectVal = DynamicFormAutoFillService::generateFieldValue('jenis_bangunan', [
            'type' => 'select',
            'data_select' => [
                ['value' => 'rumah_tangga', 'label' => 'Rumah Tangga'],
                ['value' => 'komersil', 'label' => 'Komersil'],
            ],
        ], $faker);
        $this->assertContains($selectVal, ['rumah_tangga', 'komersil']);
    }

    public function test_fills_flat_section_correctly()
    {
        $faker = DynamicFormAutoFillService::getFaker();
        $secName = 'Informasi Pemohon';
        $secData = [
            'repeatable' => false,
            'fields' => [
                'nama_lengkap' => 'required',
                'nik' => 'required',
                'no_hp' => 'required',
                'email' => 'nullable',
            ],
        ];
        $details = [
            'nama_lengkap' => ['type' => 'text', 'label' => 'Nama Lengkap'],
            'nik' => ['type' => 'text', 'label' => 'NIK'],
            'no_hp' => ['type' => 'text', 'label' => 'No HP'],
            'email' => ['type' => 'email', 'label' => 'Email'],
        ];

        $formdata = [];
        $result = DynamicFormAutoFillService::fillSection($secName, $secData, $details, $formdata, $faker);

        $this->assertArrayHasKey('informasi_pemohon', $result);
        $sec = $result['informasi_pemohon'];
        $this->assertNotEmpty($sec['nama_lengkap']);
        $this->assertMatchesRegularExpression('/^\d{16}$/', $sec['nik']);
        $this->assertStringStartsWith('08', $sec['no_hp']);
        $this->assertStringContainsString('@', $sec['email']);
    }

    public function test_fills_repeatable_section()
    {
        $faker = DynamicFormAutoFillService::getFaker();
        $secName = 'Daftar Anggota Keluarga';
        $secData = [
            'repeatable' => true,
            'fields' => [
                'nama' => 'required',
                'hubungan' => 'required',
            ],
        ];
        $details = [
            'nama' => ['type' => 'text'],
            'hubungan' => ['type' => 'text'],
        ];

        $result = DynamicFormAutoFillService::fillSection($secName, $secData, $details, [], $faker);

        $this->assertArrayHasKey('daftar_anggota_keluarga', $result);
        $this->assertIsArray($result['daftar_anggota_keluarga']);
        $this->assertCount(1, $result['daftar_anggota_keluarga']);
        $this->assertNotEmpty($result['daftar_anggota_keluarga'][0]['nama']);
    }

    public function test_fills_deep_nested_repeaters_up_to_multiple_levels()
    {
        $faker = DynamicFormAutoFillService::getFaker();
        $secName = 'Spesifikasi Proyek';

        // Repeater level 1: Fasilitas
        // Repeater level 2 di dalam Fasilitas: Sub Komponen
        $secData = [
            'repeatable' => false,
            'fields' => [
                'nama_proyek' => 'required',
                'fasilitas' => 'required',
            ],
        ];

        $details = [
            'nama_proyek' => ['type' => 'text', 'label' => 'Nama Proyek'],
            'fasilitas' => [
                'type' => 'repeater',
                'label' => 'Daftar Fasilitas',
                'sub_fields' => [
                    'nama_fasilitas' => [
                        'type' => 'text',
                        'label' => 'Nama Fasilitas',
                    ],
                    'sub_komponen' => [
                        'type' => 'nested_repeater',
                        'label' => 'Sub Komponen Fasilitas',
                        'sub_fields' => [
                            'item_name' => ['type' => 'text', 'label' => 'Nama Item'],
                            'qty' => ['type' => 'number', 'label' => 'Jumlah'],
                        ],
                    ],
                ],
            ],
        ];

        $result = DynamicFormAutoFillService::fillSection($secName, $secData, $details, [], $faker);

        $sec = $result['spesifikasi_proyek'];
        $this->assertNotEmpty($sec['nama_proyek']);
        $this->assertIsArray($sec['fasilitas']);
        $this->assertCount(1, $sec['fasilitas']);

        // Level 1 assertion
        $firstFasilitas = $sec['fasilitas'][0];
        $this->assertNotEmpty($firstFasilitas['nama_fasilitas']);

        // Level 2 nested assertion
        $this->assertIsArray($firstFasilitas['sub_komponen']);
        $this->assertCount(1, $firstFasilitas['sub_komponen']);
        $this->assertNotEmpty($firstFasilitas['sub_komponen'][0]['item_name']);
        $this->assertIsNumeric($firstFasilitas['sub_komponen'][0]['qty']);
    }

    public function test_fills_public_booking_schema()
    {
        $faker = DynamicFormAutoFillService::getFaker();
        $schema = [
            (object) [
                'name' => 'nama_pemohon',
                'type' => 'text',
                'required' => true,
                'section' => 'Data Pelanggan',
            ],
            (object) [
                'name' => 'nik_pemohon',
                'type' => 'text',
                'required' => true,
                'section' => 'Data Pelanggan',
            ],
            (object) [
                'name' => 'share_location',
                'type' => 'map',
                'required' => true,
                'section' => 'Alamat dan Lokasi',
            ],
            (object) [
                'name' => 'jenis_pelanggan',
                'type' => 'select',
                'required' => true,
                'section' => 'Data Layanan',
                'options' => [
                    ['value' => 'umum', 'label' => 'Umum'],
                    ['value' => 'komersil', 'label' => 'Komersil'],
                ],
            ],
        ];

        $result = DynamicFormAutoFillService::fillPublicBooking($schema, [], $faker);

        $this->assertNotEmpty($result['nama_pemohon']);
        $this->assertMatchesRegularExpression('/^\d{16}$/', $result['nik_pemohon']);
        $this->assertStringContainsString(',', $result['share_location']);
        $this->assertContains($result['jenis_pelanggan'], ['umum', 'komersil']);
    }
}
