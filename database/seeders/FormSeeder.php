<?php

namespace Database\Seeders;

use App\Helpers\StatusHelper;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormField;
use App\Models\DinamisForm\FormSection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FormSeeder extends Seeder
{
    public function run(): void
    {
        // === 1️⃣ Survey utama ===
        $form = Form::updateOrCreate(
            ['slug' => 'data-warga-pku'],
            [
                'name' => 'Pendataan Terpadu & Formulir Dinamis',
                'description' => 'Pendataan lapangan terpadu mencakup kependudukan, alamat, bangunan, kepemilikan aset, dan verifikasi dokumen.',
                'is_active' => true,
            ]
        );

        $makeSection = fn ($title, $desc, $order, $repeatable = false, $customConditions = null) => FormSection::updateOrCreate(
            ['form_id' => $form->id, 'title' => $title],
            ['description' => $desc, 'ordering' => $order, 'is_repeatable' => $repeatable, 'custom_conditions' => $customConditions]
        );

        $secKK = $makeSection('Pendataan Kartu Keluarga', 'Data KK Beserta Anggota Keluarga Yang Terdapat di lokasi', 2, true, [
            [
                'action' => 'show',
                'logic_operator' => 'AND',
                'rules' => [
                    [
                        'target_field' => 'informasi_bangunan.status_hunian',
                        'operator' => '=',
                        'value' => 'Dihuni',
                    ],
                ],
            ],
        ]);
        $secAlamat = $makeSection('Informasi Alamat', 'Data alamat lengkap', 4);
        $secBangunan = $makeSection('Informasi Bangunan', 'Data fisik dan fungsi bangunan', 1);
        $secPBB = $makeSection('Verifikasi Data PBB', 'Data NOP dan kesesuaian wajib pajak ( Berikan Data NOP Jika Ada )', 3);
        $secUtilitas = $makeSection('Verifikasi Data Utilitas', 'Data pelanggan sambungan utilitas (opsional)', 2);
        $secSurveyor = $makeSection('Verifikasi Surveyor', 'Dokumentasi Surveyor', 5);

        // === 3️⃣ Fields ===
        // 1️⃣ Pendataan Kartu Keluarga
        $fieldsKK = [
            // ==================================================
            // NOMOR KK
            // ==================================================
            [
                'field' => [
                    'field_key' => 'no_kk',
                    'input_name' => 'Nomor Kartu Keluarga',
                    'rules' => 'required|digits:16',
                    'input_type' => 'number',
                    'field_type' => 'string',
                    'input_desc' => 'Nomor resmi Kartu Keluarga (KK) sesuai dokumen kependudukan yang berlaku.',
                    'is_searchable' => true,
                    'action_buttons' => [
                        [
                            'label' => 'Generate Sementara',
                            'url' => url('/api/forms/data-warga-pku/generate-kk'),
                            'method' => 'GET',
                            'action_type' => 'fill_input',
                            'target_field' => 'no_kk',
                            'position' => 'bottom-right',
                        ],
                        [
                            'label' => 'Cek KK',
                            'url' => url('/api/forms/data-warga-pku/cek-kk'),
                            'method' => 'GET',
                            'action_type' => 'show_alert',
                            'target_field' => '',
                            'position' => 'inline',
                        ],
                    ],
                ],
            ],
            // ==================================================
            // STATUS KEPALA KELUARGA
            // ==================================================
            [
                'field' => [
                    'field_key' => 'status_keberadaan_kepala_keluarga',
                    'input_name' => 'Status Keberadaan Kepala Keluarga',
                    'rules' => 'required|string|max:255',
                    'input_type' => 'select',
                    'field_type' => 'enum',
                    'input_desc' => 'Apakah kepala keluarga masih menetap sesuai KK?',
                    'options' => [
                        ['label' => 'Iya', 'value' => 'Iya'],
                        ['label' => 'Tidak', 'value' => 'Tidak'],
                    ],
                ],
            ],
            // ==================================================
            // ANGGOTA KELUARGA (JSON / ARRAY OF OBJECT)
            // ==================================================
            [
                'field' => [
                    'field_key' => 'anggota_keluarga',
                    'input_name' => 'Data Anggota Keluarga',
                    'rules' => 'nullable',
                    'input_type' => 'json',
                    'field_type' => 'json',
                    'input_desc' => 'Daftar lengkap seluruh anggota keluarga yang tercantum dalam Kartu Keluarga (KK).',
                    'is_repeatable' => true,
                    'min_rows' => 1,
                    'layout_config' => [
                        'width_percentage' => 100,
                        'margin_bottom' => 3,
                    ],
                ],
                'children' => [
                    // --------------------------
                    // IDENTITAS DASAR
                    // --------------------------
                    [
                        'field' => [
                            'field_key' => 'nik',
                            'input_name' => 'Nomor Induk Kependudukan (NIK)',
                            'rules' => 'nullable|digits:16|required_with_siblings',
                            'input_type' => 'number',
                            'field_type' => 'string',
                            'input_desc' => 'NIK sesuai KTP/KK',
                            'layout_config' => [
                                'width_percentage' => 100,
                                'margin_bottom' => 3,
                            ],
                            'is_searchable' => true,
                            'action_buttons' => [
                                [
                                    'label' => 'Generate Sementara',
                                    'url' => url('/api/forms/data-warga-pku/generate-nik'),
                                    'method' => 'GET',
                                    'action_type' => 'fill_input',
                                    'target_field' => 'nik',
                                    'position' => 'bottom-right',
                                ],
                                [
                                    'label' => 'Cek NIK',
                                    'url' => url('/api/forms/data-warga-pku/cek-nik'),
                                    'method' => 'GET',
                                    'action_type' => 'show_alert',
                                    'target_field' => '',
                                    'position' => 'inline',
                                ],
                            ],
                        ],
                    ],
                    [
                        'field' => [
                            'field_key' => 'status_domisili',
                            'input_name' => 'Status Domisili',
                            'rules' => 'nullable|required_with:nik|string|max:255',
                            'input_type' => 'select',
                            'field_type' => 'enum',
                            'input_desc' => 'Status Domisili Anggota Keluarga',
                            'layout_config' => [
                                'width_percentage' => 100,
                                'margin_bottom' => 3,
                            ],
                            'options' => [
                                ['label' => 'Domisili Lokal', 'value' => 'Domisili Lokal'],
                                ['label' => 'Non Domisili Lokal', 'value' => 'Non Domisili Lokal'],
                            ],
                        ],
                    ],
                    [
                        'field' => [
                            'field_key' => 'nama',
                            'input_name' => 'Nama Lengkap',
                            'rules' => 'nullable|required_with:nik|string|min:2|max:100',
                            'input_type' => 'text',
                            'field_type' => 'string',
                            'input_desc' => 'Nama lengkap anggota keluarga sesuai KTP',
                            'layout_config' => [
                                'width_percentage' => 100,
                                'margin_bottom' => 3,
                            ],
                            'is_searchable' => true,
                        ],
                    ],
                    [
                        'field' => [
                            'field_key' => 'jk',
                            'input_name' => 'Jenis Kelamin',
                            'rules' => 'nullable|required_with:nik|string|max:1',
                            'input_type' => 'select',
                            'field_type' => 'enum',
                            'input_desc' => 'Jenis kelamin sesuai KTP',
                            'layout_config' => [
                                'width_percentage' => 100,
                                'margin_bottom' => 3,
                            ],
                            'options' => [
                                ['label' => 'Laki-laki', 'value' => 'L'],
                                ['label' => 'Perempuan', 'value' => 'P'],
                            ],
                        ],
                    ],
                    [
                        'field' => [
                            'field_key' => 'tgl_lahir',
                            'input_name' => 'Tanggal Lahir',
                            'rules' => 'nullable|required_with:nik|date|before_or_equal:today',
                            'input_type' => 'date',
                            'field_type' => 'date',
                            'input_desc' => 'Tanggal lahir sesuai KTP',
                            'layout_config' => [
                                'width_percentage' => 100,
                                'margin_bottom' => 3,
                            ],
                        ],
                    ],
                    [
                        'field' => [
                            'field_key' => 'no_hp',
                            'input_name' => 'Nomor HP',
                            'rules' => 'nullable|string|max:16',
                            'input_type' => 'text',
                            'field_type' => 'string',
                            'input_desc' => 'Nomor HP aktif anggota keluarga (maks. 16 digit)',
                            'layout_config' => [
                                'width_percentage' => 100,
                                'margin_bottom' => 3,
                            ],
                        ],
                    ],
                    // --------------------------
                    // STATUS & SOSIAL
                    // --------------------------
                    [
                        'field' => [
                            'field_key' => 'status_hubungan',
                            'input_name' => 'Status Hubungan',
                            'rules' => 'nullable|required_with:nik|string|max:255',
                            'input_type' => 'select',
                            'field_type' => 'enum',
                            'input_desc' => 'Status hubungan dalam Kartu Keluarga',
                            'layout_config' => [
                                'width_percentage' => 100,
                                'margin_bottom' => 3,
                            ],
                            'options' => [
                                ['label' => 'Kepala Keluarga', 'value' => 'Kepala Keluarga'],
                                ['label' => 'Istri/Suami', 'value' => 'Istri/Suami'],
                                ['label' => 'Anak', 'value' => 'Anak'],
                                ['label' => 'Cucu', 'value' => 'Cucu'],
                                ['label' => 'Menantu', 'value' => 'Menantu'],
                                ['label' => 'Orang Tua', 'value' => 'Orang Tua'],
                                ['label' => 'Pembantu/Sopir', 'value' => 'Pembantu/Sopir'],
                                ['label' => 'Famili Lain', 'value' => 'Famili Lain'],
                            ],
                        ],
                    ],
                    [
                        'field' => [
                            'field_key' => 'agama',
                            'input_name' => 'Agama',
                            'rules' => 'nullable|required_with:nik|string|max:255',
                            'input_type' => 'select',
                            'field_type' => 'enum',
                            'input_desc' => 'Agama sesuai KTP',
                            'layout_config' => [
                                'width_percentage' => 100,
                                'margin_bottom' => 3,
                            ],
                            'options' => [
                                ['label' => 'Islam', 'value' => 'Islam'],
                                ['label' => 'Kristen', 'value' => 'Kristen'],
                                ['label' => 'Katolik', 'value' => 'Katolik'],
                                ['label' => 'Hindu', 'value' => 'Hindu'],
                                ['label' => 'Buddha', 'value' => 'Buddha'],
                                ['label' => 'Khonghucu', 'value' => 'Khonghucu'],
                            ],
                        ],
                    ],
                    // --------------------------
                    // PENDIDIKAN & PEKERJAAN
                    // --------------------------
                    [
                        'field' => [
                            'field_key' => 'pendidikan_terakhir',
                            'input_name' => 'Pendidikan Terakhir',
                            'rules' => 'nullable|string|max:255',
                            'input_type' => 'select',
                            'field_type' => 'enum',
                            'input_desc' => 'Pendidikan terakhir yang diselesaikan',
                            'layout_config' => [
                                'width_percentage' => 100,
                                'margin_bottom' => 3,
                            ],
                            'options' => [
                                ['label' => 'Tidak Ada', 'value' => 'Tidak Ada'],
                                ['label' => 'Paket A', 'value' => 'Paket A'],
                                ['label' => 'SDLB', 'value' => 'SDLB'],
                                ['label' => 'SD', 'value' => 'SD'],
                                ['label' => 'MI', 'value' => 'MI'],
                                ['label' => 'SPM/PDF Ula', 'value' => 'SPM/PDF Ula'],
                                ['label' => 'Paket B', 'value' => 'Paket B'],
                                ['label' => 'SMP', 'value' => 'SMP'],
                                ['label' => 'MTs', 'value' => 'MTs'],
                                ['label' => 'Paket C', 'value' => 'Paket C'],
                                ['label' => 'SM LB', 'value' => 'SM LB'],
                                ['label' => 'SMA', 'value' => 'SMA'],
                                ['label' => 'MA', 'value' => 'MA'],
                                ['label' => 'SMK', 'value' => 'SMK'],
                                ['label' => 'MAK', 'value' => 'MAK'],
                                ['label' => 'SPM/PDF Ulya', 'value' => 'SPM/PDF Ulya'],
                                ['label' => 'D1/D2/D3', 'value' => 'D1/D2/D3'],
                                ['label' => 'D4/S1', 'value' => 'D4/S1'],
                                ['label' => 'Profesi', 'value' => 'Profesi'],
                                ['label' => 'S2', 'value' => 'S2'],
                                ['label' => 'S3', 'value' => 'S3'],
                            ],
                        ],
                    ],
                    [
                        'field' => [
                            'field_key' => 'jurusan_terakhir',
                            'input_name' => 'Jurusan Terakhir',
                            'rules' => 'nullable|string|max:255',
                            'input_type' => 'text',
                            'field_type' => 'string',
                            'input_desc' => 'Jurusan sesuai pendidikan terakhir',
                            'layout_config' => [
                                'width_percentage' => 100,
                                'margin_bottom' => 3,
                            ],
                            'custom_conditions' => [
                                [
                                    'action' => 'hide',
                                    'logic_operator' => 'AND',
                                    'rules' => [
                                        [
                                            'target_field' => 'pendidikan_terakhir',
                                            'operator' => '=',
                                            'value' => 'Tidak Ada',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'field' => [
                            'field_key' => 'status_bekerja',
                            'input_name' => 'Status Bekerja',
                            'rules' => 'nullable|string|max:255',
                            'input_type' => 'select',
                            'field_type' => 'enum',
                            'input_desc' => 'Status bekerja saat ini',
                            'layout_config' => [
                                'width_percentage' => 100,
                                'margin_bottom' => 3,
                            ],
                            'options' => [
                                ['label' => 'Bekerja', 'value' => 'Bekerja'],
                                ['label' => 'Tidak Bekerja', 'value' => 'Tidak Bekerja'],
                                ['label' => 'Mahasiswa', 'value' => 'Mahasiswa'],
                                ['label' => 'Pensiunan', 'value' => 'Pensiunan'],
                                ['label' => 'Ibu Rumah Tangga', 'value' => 'Ibu Rumah Tangga'],
                            ],
                        ],
                    ],
                    [
                        'field' => [
                            'field_key' => 'jenis_pekerjaan',
                            'input_name' => 'Jenis Pekerjaan',
                            'rules' => 'nullable|string|max:255',
                            'input_type' => 'select',
                            'field_type' => 'enum',
                            'input_desc' => 'Jenis Pekerjaan utama saat ini',
                            'layout_config' => [
                                'width_percentage' => 100,
                                'margin_bottom' => 3,
                            ],
                            'custom_conditions' => [
                                [
                                    'action' => 'hide',
                                    'logic_operator' => 'AND',
                                    'rules' => [
                                        [
                                            'target_field' => 'status_bekerja',
                                            'operator' => '=',
                                            'value' => 'Tidak Bekerja',
                                        ],
                                    ],
                                ],
                            ],
                            'options' => [
                                // ['label' => 'Belum/Tidak Bekerja', 'value' => 'Belum/Tidak Bekerja'],
                                ['label' => 'Mengurus Rumah Tangga', 'value' => 'Mengurus Rumah Tangga'],
                                ['label' => 'Pelajar/Mahasiswa', 'value' => 'Pelajar/Mahasiswa'],
                                ['label' => 'Pensiunan', 'value' => 'Pensiunan'],
                                ['label' => 'Pegawai Negeri Sipil', 'value' => 'Pegawai Negeri Sipil'],
                                ['label' => 'Tentara Nasional Indonesia', 'value' => 'Tentara Nasional Indonesia'],
                                ['label' => 'Kepolisian RI', 'value' => 'Kepolisian RI'],
                                ['label' => 'Perdagangan', 'value' => 'Perdagangan'],
                                ['label' => 'Petani/Pekebun', 'value' => 'Petani/Pekebun'],
                                ['label' => 'Peternak', 'value' => 'Peternak'],
                                ['label' => 'Nelayan/Perikanan', 'value' => 'Nelayan/Perikanan'],
                                ['label' => 'Industri', 'value' => 'Industri'],
                                ['label' => 'Konstruksi', 'value' => 'Konstruksi'],
                                ['label' => 'Transportasi', 'value' => 'Transportasi'],
                                ['label' => 'Karyawan Swasta', 'value' => 'Karyawan Swasta'],
                                ['label' => 'Karyawan BUMN', 'value' => 'Karyawan BUMN'],
                                ['label' => 'Karyawan BUMD', 'value' => 'Karyawan BUMD'],
                                ['label' => 'Karyawan Honorer', 'value' => 'Karyawan Honorer'],
                                ['label' => 'Buruh Harian Lepas', 'value' => 'Buruh Harian Lepas'],
                                ['label' => 'Buruh Tani/Perkebunan', 'value' => 'Buruh Tani/Perkebunan'],
                                ['label' => 'Buruh Nelayan/Perikanan', 'value' => 'Buruh Nelayan/Perikanan'],
                                ['label' => 'Buruh Peternakan', 'value' => 'Buruh Peternakan'],
                                ['label' => 'Pembantu Rumah Tangga', 'value' => 'Pembantu Rumah Tangga'],
                                ['label' => 'Tukang Cukur', 'value' => 'Tukang Cukur'],
                                ['label' => 'Tukang Listrik', 'value' => 'Tukang Listrik'],
                                ['label' => 'Tukang Batu', 'value' => 'Tukang Batu'],
                                ['label' => 'Tukang Kayu', 'value' => 'Tukang Kayu'],
                                ['label' => 'Tukang Sol Sepatu', 'value' => 'Tukang Sol Sepatu'],
                                ['label' => 'Tukang Las/Pandai Besi', 'value' => 'Tukang Las/Pandai Besi'],
                                ['label' => 'Tukang Jahit', 'value' => 'Tukang Jahit'],
                                ['label' => 'Tukang Gigi', 'value' => 'Tukang Gigi'],
                                ['label' => 'Penata Rias', 'value' => 'Penata Rias'],
                                ['label' => 'Penata Busana', 'value' => 'Penata Busana'],
                                ['label' => 'Penata Rambut', 'value' => 'Penata Rambut'],
                                ['label' => 'Mekanik', 'value' => 'Mekanik'],
                                ['label' => 'Seniman', 'value' => 'Seniman'],
                                ['label' => 'Tabib', 'value' => 'Tabib'],
                                ['label' => 'Paraji', 'value' => 'Paraji'],
                                ['label' => 'Perancang Busana', 'value' => 'Perancang Busana'],
                                ['label' => 'Penerjemah', 'value' => 'Penerjemah'],
                                ['label' => 'Imam Masjid', 'value' => 'Imam Masjid'],
                                ['label' => 'Pendeta', 'value' => 'Pendeta'],
                                ['label' => 'Pastor', 'value' => 'Pastor'],
                                ['label' => 'Wartawan', 'value' => 'Wartawan'],
                                ['label' => 'Ustadz/Mubaligh', 'value' => 'Ustadz/Mubaligh'],
                                ['label' => 'Juru Masak', 'value' => 'Juru Masak'],
                                ['label' => 'Promotor Acara', 'value' => 'Promotor Acara'],
                                ['label' => 'Anggota DPR-RI', 'value' => 'Anggota DPR-RI'],
                                ['label' => 'Anggota DPD', 'value' => 'Anggota DPD'],
                                ['label' => 'Anggota BPK', 'value' => 'Anggota BPK'],
                                ['label' => 'Presiden', 'value' => 'Presiden'],
                                ['label' => 'Wakil Presiden', 'value' => 'Wakil Presiden'],
                                ['label' => 'Anggota Mahkamah Konstitusi', 'value' => 'Anggota Mahkamah Konstitusi'],
                                ['label' => 'Anggota Kabinet/Menteri', 'value' => 'Anggota Kabinet/Menteri'],
                                ['label' => 'Duta Besar', 'value' => 'Duta Besar'],
                                ['label' => 'Gubernur', 'value' => 'Gubernur'],
                                ['label' => 'Wakil Gubernur', 'value' => 'Wakil Gubernur'],
                                ['label' => 'Bupati', 'value' => 'Bupati'],
                                ['label' => 'Wakil Bupati', 'value' => 'Wakil Bupati'],
                                ['label' => 'Wali Kota', 'value' => 'Wali Kota'],
                                ['label' => 'Wakil Wali Kota', 'value' => 'Wakil Wali Kota'],
                                ['label' => 'Anggota DPRD Provinsi', 'value' => 'Anggota DPRD Provinsi'],
                                ['label' => 'Anggota DPRD Kab./Kota', 'value' => 'Anggota DPRD Kab./Kota'],
                                ['label' => 'Dosen', 'value' => 'Dosen'],
                                ['label' => 'Guru', 'value' => 'Guru'],
                                ['label' => 'Pilot', 'value' => 'Pilot'],
                                ['label' => 'Pengacara', 'value' => 'Pengacara'],
                                ['label' => 'Notaris', 'value' => 'Notaris'],
                                ['label' => 'Arsitek', 'value' => 'Arsitek'],
                                ['label' => 'Akuntan', 'value' => 'Akuntan'],
                                ['label' => 'Konsultan', 'value' => 'Konsultan'],
                                ['label' => 'Dokter', 'value' => 'Dokter'],
                                ['label' => 'Bidan', 'value' => 'Bidan'],
                                ['label' => 'Perawat', 'value' => 'Perawat'],
                                ['label' => 'Apoteker', 'value' => 'Apoteker'],
                                ['label' => 'Psikolog/Psikiater', 'value' => 'Psikolog/Psikiater'],
                                ['label' => 'Penyiar Televisi', 'value' => 'Penyiar Televisi'],
                                ['label' => 'Penyiar Radio', 'value' => 'Penyiar Radio'],
                                ['label' => 'Pelaut', 'value' => 'Pelaut'],
                                ['label' => 'Peneliti', 'value' => 'Peneliti'],
                                ['label' => 'Sopir', 'value' => 'Sopir'],
                                ['label' => 'Pialang', 'value' => 'Pialang'],
                                ['label' => 'Paranormal', 'value' => 'Paranormal'],
                                ['label' => 'Pedagang', 'value' => 'Pedagang'],
                                ['label' => 'Perangkat Desa', 'value' => 'Perangkat Desa'],
                                ['label' => 'Kepala Desa', 'value' => 'Kepala Desa'],
                                ['label' => 'Biarawati', 'value' => 'Biarawati'],
                                ['label' => 'Wiraswasta', 'value' => 'Wiraswasta'],
                                ['label' => 'Lainnya', 'value' => 'Lainnya'],
                            ],
                        ],
                    ],
                    // ==================================================
                    // PENGALAMAN KERJA (JSON DALAM JSON)
                    // ==================================================
                    [
                        'field' => [
                            'field_key' => 'pengalaman_kerja',
                            'input_name' => 'Riwayat Pengalaman Kerja',
                            'rules' => 'nullable',
                            'input_type' => 'json',
                            'field_type' => 'json',
                            'input_desc' => 'Riwayat pekerjaan anggota keluarga',
                            'is_repeatable' => true,
                            'layout_config' => [
                                'width_percentage' => 100,
                                'margin_bottom' => 3,
                            ],
                            'custom_conditions' => [
                                [
                                    'action' => 'show',
                                    'logic_operator' => 'AND',
                                    'rules' => [
                                        [
                                            'target_field' => 'tgl_lahir',
                                            'operator' => 'age_>',
                                            'value' => '10',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'children' => [
                            [
                                'field' => [
                                    'field_key' => 'nama_perusahaan',
                                    'input_name' => 'Nama Perusahaan',
                                    'input_desc' => 'Nama Perusahaan atau instansi tempat bekerja',
                                    'rules' => 'required|string|max:255',
                                    'input_type' => 'text',
                                    'field_type' => 'string',
                                    'layout_config' => [
                                        'width_percentage' => 100,
                                        'margin_bottom' => 3,
                                    ],
                                ],
                            ],
                            [
                                'field' => [
                                    'field_key' => 'jabatan',
                                    'input_name' => 'Jabatan',
                                    'input_desc' => 'Jabatan atau posisi saat bekerja',
                                    'rules' => 'required|string|max:150',
                                    'input_type' => 'text',
                                    'field_type' => 'string',
                                    'layout_config' => [
                                        'width_percentage' => 100,
                                        'margin_bottom' => 3,
                                    ],
                                ],
                            ],
                            [
                                'field' => [
                                    'field_key' => 'tahun_mulai',
                                    'input_name' => 'Tahun Mulai',
                                    'input_desc' => 'Tahun mulai bekerja di perusahaan tersebut',
                                    'rules' => 'required',
                                    'input_type' => 'number',
                                    'field_type' => 'integer',
                                    'layout_config' => [
                                        'width_percentage' => 100,
                                        'margin_bottom' => 3,
                                    ],
                                ],
                            ],
                            [
                                'field' => [
                                    'field_key' => 'tahun_selesai',
                                    'input_name' => 'Tahun Selesai',
                                    'input_desc' => 'Tahun selesai bekerja di perusahaan tersebut (isi jika sudah tidak bekerja di sana)',
                                    'rules' => 'nullable',
                                    'input_type' => 'number',
                                    'field_type' => 'integer',
                                    'layout_config' => [
                                        'width_percentage' => 100,
                                        'margin_bottom' => 3,
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'field' => [
                            'field_key' => 'riwayat_pelatihan',
                            'input_name' => 'Riwayat Sertifikasi Keahlian atau Profesi',
                            'input_desc' => 'Daftar pelatihan atau kursus keahlian yang pernah diikuti',
                            'rules' => 'nullable',
                            'input_type' => 'json',
                            'field_type' => 'json',
                            'input_desc' => 'Daftar pelatihan atau kursus keahlian yang pernah diikuti',
                            'is_repeatable' => true,
                            'layout_config' => [
                                'width_percentage' => 100,
                                'margin_bottom' => 3,
                            ],
                            'custom_conditions' => [
                                [
                                    'action' => 'show',
                                    'logic_operator' => 'AND',
                                    'rules' => [
                                        [
                                            'target_field' => 'tgl_lahir',
                                            'operator' => 'age_>',
                                            'value' => '10',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'children' => [
                            [
                                'field' => [
                                    'field_key' => 'nama_pelatihan',
                                    'input_name' => 'Nama Pelatihan',
                                    'input_desc' => 'Nama pelatihan atau kursus yang diikuti',
                                    'rules' => 'required|string|max:255',
                                    'input_type' => 'text',
                                    'field_type' => 'string',
                                    'input_desc' => 'Nama resmi pelatihan atau kursus',
                                    'layout_config' => [
                                        'width_percentage' => 100,
                                        'margin_bottom' => 3,
                                    ],
                                ],
                            ],
                            [
                                'field' => [
                                    'field_key' => 'penyelenggara',
                                    'input_name' => 'Penyelenggara',
                                    'input_desc' => 'Lembaga atau instansi yang menyelenggarakan pelatihan',
                                    'rules' => 'nullable|string|max:255',
                                    'input_type' => 'text',
                                    'field_type' => 'string',
                                    'input_desc' => 'Lembaga atau instansi penyelenggara',
                                    'layout_config' => [
                                        'width_percentage' => 100,
                                        'margin_bottom' => 3,
                                    ],
                                ],
                            ],
                            [
                                'field' => [
                                    'field_key' => 'tahun',
                                    'input_name' => 'Tahun Pelaksanaan',
                                    'input_desc' => 'Tahun pelaksanaan pelatihan',
                                    'rules' => 'required|integer|min:1970|max:'.date('Y'),
                                    'input_type' => 'number',
                                    'field_type' => 'integer',
                                    'input_desc' => 'Tahun pelaksanaan pelatihan',
                                    'layout_config' => [
                                        'width_percentage' => 100,
                                        'margin_bottom' => 3,
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'field' => [
                            'field_key' => 'riwayat_sertifikasi',
                            'input_name' => 'Riwayat Sertifikasi',
                            'input_desc' => 'Daftar sertifikasi resmi yang dimiliki',
                            'rules' => 'nullable',
                            'input_type' => 'json',
                            'field_type' => 'json',
                            'input_desc' => 'Daftar sertifikasi resmi yang dimiliki',
                            'is_repeatable' => true,
                            'layout_config' => [
                                'width_percentage' => 100,
                                'margin_bottom' => 3,
                            ],
                            'custom_conditions' => [
                                [
                                    'action' => 'show',
                                    'logic_operator' => 'AND',
                                    'rules' => [
                                        [
                                            'target_field' => 'tgl_lahir',
                                            'operator' => 'age_>',
                                            'value' => '10',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'children' => [
                            [
                                'field' => [
                                    'field_key' => 'nama_sertifikasi',
                                    'input_name' => 'Nama Sertifikasi',
                                    'input_desc' => 'Nama sertifikasi sesuai dokumen',
                                    'rules' => 'required|string|max:255',
                                    'input_type' => 'text',
                                    'field_type' => 'string',
                                    'input_desc' => 'Nama sertifikasi sesuai dokumen',
                                    'layout_config' => [
                                        'width_percentage' => 100,
                                        'margin_bottom' => 3,
                                    ],
                                ],
                            ],
                            [
                                'field' => [
                                    'field_key' => 'lembaga_penerbit',
                                    'input_name' => 'Lembaga Penerbit',
                                    'input_desc' => 'Institusi yang menerbitkan sertifikasi',
                                    'rules' => 'nullable|string|max:255',
                                    'input_type' => 'text',
                                    'field_type' => 'string',
                                    'input_desc' => 'Institusi penerbit sertifikasi',
                                    'layout_config' => [
                                        'width_percentage' => 100,
                                        'margin_bottom' => 3,
                                    ],
                                ],
                            ],
                            [
                                'field' => [
                                    'field_key' => 'tahun_terbit',
                                    'input_name' => 'Tahun Terbit',
                                    'input_desc' => 'Tahun sertifikasi diterbitkan',
                                    'rules' => 'required|integer|min:1970|max:'.date('Y'),
                                    'input_type' => 'number',
                                    'field_type' => 'integer',
                                    'input_desc' => 'Tahun sertifikasi diterbitkan',
                                    'layout_config' => [
                                        'width_percentage' => 100,
                                        'margin_bottom' => 3,
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        // 2️⃣ Informasi Dasar & Alamat
        $fieldsAlamat = [
            [
                'field' => [
                    'field_key' => 'rt',
                    'input_name' => 'RT',
                    'rules' => ['required', 'regex:/^[0-9]{3}$/'],
                    'input_type' => 'text',
                    'field_type' => 'string',
                    'input_desc' => 'Masukkan RT dalam 3 digit, contoh: 004',
                    'is_searchable' => false,
                ],
            ],
            [
                'field' => [
                    'field_key' => 'rw',
                    'input_name' => 'RW',
                    'rules' => ['required', 'regex:/^[0-9]{3}$/'],
                    'input_type' => 'text',
                    'field_type' => 'string',
                    'input_desc' => 'Masukkan RW dalam 3 digit, contoh: 001',
                    'is_searchable' => false,
                ],
            ],
            [
                'field' => [
                    'field_key' => 'kelurahan',
                    'input_name' => 'Kelurahan',
                    'rules' => 'nullable|string|max:150',
                    'input_type' => 'text',
                    'field_type' => 'string',
                    'input_desc' => 'Nama kelurahan tempat objek berada',
                    'is_searchable' => false,
                ],
            ],
            [
                'field' => [
                    'field_key' => 'kecamatan',
                    'input_name' => 'Kecamatan',
                    'rules' => 'nullable|string|max:150',
                    'input_type' => 'text',
                    'field_type' => 'string',
                    'input_desc' => 'Nama kecamatan tempat objek berada',
                    'is_searchable' => false,
                ],
            ],
            [
                'field' => [
                    'field_key' => 'koordinat',
                    'input_name' => 'Koordinat',
                    'rules' => 'required',
                    'input_type' => 'map',
                    'field_type' => 'string',
                    'input_desc' => 'Contoh: -0.496,101.451',
                    'layout_config' => [
                        'width_percentage' => 100,
                        'margin_bottom' => 3,
                    ],
                    'is_searchable' => false,
                ],
            ],
            [
                'field' => [
                    'field_key' => 'alamat_lengkap',
                    'input_name' => 'Alamat Lengkap',
                    'rules' => 'required|string|max:255',
                    'input_type' => 'textarea',
                    'field_type' => 'string',
                    'input_desc' => 'Alamat lengkap lokasi bangunan',
                    'is_searchable' => false,
                ],
            ],
            [
                'field' => [
                    'field_key' => 'keterangan_alamat',
                    'input_name' => 'Keterangan Alamat Lengkap',
                    'rules' => 'nullable|string|max:255',
                    'input_type' => 'textarea',
                    'field_type' => 'string',
                    'input_desc' => 'Detail tambahan: Gang, Blok, No, Kavling, dll',
                    'is_searchable' => false,
                ],
            ],
            // [
            //     'field' => [
            //         'field_key' => 'jumlah_keluarga',
            //         'input_name' => 'Jumlah Keluarga dalam satu rumah',
            //         'rules' => 'nullable|integer|min:0|max:100',
            //         'input_type' => 'number',
            //         'field_type' => 'integer',
            //         'input_desc' => 'Jumlah keluarga yang ada di alamat rumah ini',
            //         'is_searchable' => false,
            //     ],
            // ],
            // [
            //     'field' => [
            //         'field_key' => 'jumlah_penghuni',
            //         'input_name' => 'Jumlah Penghuni',
            //         'rules' => 'nullable|integer|min:0|max:100',
            //         'input_type' => 'number',
            //         'field_type' => 'integer',
            //         'input_desc' => 'Jumlah anggota keluarga yang tinggal',
            //         'is_searchable' => false,
            //         'options' => null,
            //     ],
            // ],
        ];

        // 3️⃣ Informasi Bangunan
        $fieldsBangunan = [
            [
                'field' => [
                    'field_key' => 'jenis_bangunan',
                    'input_name' => 'Jenis Bangunan',
                    'rules' => 'required|in:Hunian,Usaha,Fasilitas Umum,Lainnya',
                    'input_type' => 'select',
                    'field_type' => 'enum',
                    'input_desc' => 'Pilih Jenis Bangunan',
                    'is_searchable' => false,
                    'options' => [
                        ['label' => 'Hunian', 'value' => 'Hunian'],
                        ['label' => 'Usaha', 'value' => 'Usaha'],
                        ['label' => 'Fasilitas Umum', 'value' => 'Fasilitas Umum'],
                        ['label' => 'Lainnya', 'value' => 'Lainnya'],
                    ],
                ],
            ],
            [
                'field' => [
                    'field_key' => 'sub_jenis_bangunan',
                    'input_name' => 'Sub Jenis Bangunan',
                    'rules' => 'required|string|max:255',
                    'input_type' => 'select',
                    'field_type' => 'enum',
                    'input_desc' => 'Pilih Sub Jenis Bangunan',
                    'depends_on' => 'informasi_bangunan.jenis_bangunan',
                    'options' => [
                        // ================= HUNIAN =================
                        'Hunian' => [
                            ['label' => 'Rumah Tinggal', 'value' => 'Rumah Tinggal'],
                            ['label' => 'Kos', 'value' => 'Kos'],
                            ['label' => 'Kontrakan', 'value' => 'Kontrakan'],
                            ['label' => 'Asrama', 'value' => 'Asrama'],
                            ['label' => 'Apartemen', 'value' => 'Apartemen'],
                            ['label' => 'Rumah Susun', 'value' => 'Rumah Susun'],
                            ['label' => 'Ruko Hunian', 'value' => 'Ruko Hunian'],
                            ['label' => 'Lainnya', 'value' => 'Lainnya'],
                        ],
                        // ================= USAHA =================
                        'Usaha' => [
                            ['label' => 'Toko', 'value' => 'Toko'],
                            ['label' => 'Warung', 'value' => 'Warung'],
                            ['label' => 'Ruko', 'value' => 'Ruko'],
                            ['label' => 'Restoran', 'value' => 'Restoran'],
                            ['label' => 'Cafe', 'value' => 'Cafe'],
                            ['label' => 'Hotel', 'value' => 'Hotel'],
                            ['label' => 'Gudang', 'value' => 'Gudang'],
                            ['label' => 'Workshop', 'value' => 'Workshop'],
                            ['label' => 'Lainnya', 'value' => 'Lainnya'],
                        ],
                        // ============== FASILITAS UMUM ==============
                        'Fasilitas Umum' => [
                            ['label' => 'Masjid', 'value' => 'Masjid'],
                            ['label' => 'Musholla', 'value' => 'Musholla'],
                            ['label' => 'Gereja', 'value' => 'Gereja'],
                            ['label' => 'Pura', 'value' => 'Pura'],
                            ['label' => 'Vihara', 'value' => 'Vihara'],
                            ['label' => 'Rumah Sakit', 'value' => 'Rumah Sakit'],
                            ['label' => 'Klinik', 'value' => 'Klinik'],
                            ['label' => 'Puskesmas', 'value' => 'Puskesmas'],
                            ['label' => 'Sekolah', 'value' => 'Sekolah'],
                            ['label' => 'Perguruan Tinggi', 'value' => 'Perguruan Tinggi'],
                            ['label' => 'Kantor Pemerintah', 'value' => 'Kantor Pemerintah'],
                            ['label' => 'Lainnya', 'value' => 'Lainnya'],
                        ],
                        // ================= LAINNYA =================
                        'Lainnya' => [
                            ['label' => 'Lahan Kosong', 'value' => 'Lahan Kosong'],
                            ['label' => 'Bangunan Terbengkalai', 'value' => 'Bangunan Terbengkalai'],
                            ['label' => 'Bangunan Sementara', 'value' => 'Bangunan Sementara'],
                            ['label' => 'Infrastruktur', 'value' => 'Infrastruktur'],
                            ['label' => 'Lainnya', 'value' => 'Lainnya'],
                        ],
                    ],
                ],
            ],
            [
                'field' => [
                    'field_key' => 'status_hunian',
                    'input_name' => 'Status Hunian',
                    'rules' => 'nullable|required_if:jenis_bangunan,Hunian',
                    'input_type' => 'select',
                    'field_type' => 'enum',
                    'input_desc' => 'Status Hunian Bangunan yang ditempati',
                    'is_searchable' => false,
                    'options' => [
                        ['label' => 'Dihuni', 'value' => 'Dihuni'],
                        ['label' => 'Tidak Dihuni', 'value' => 'Tidak Dihuni'],
                    ],
                ],
            ],
            [
                'field' => [
                    'field_key' => 'status_kepemilikan_bangunan',
                    'input_name' => 'Status Kepemilikan Bangunan',
                    'rules' => 'required|string|max:255',
                    'input_type' => 'select',
                    'field_type' => 'enum',
                    'input_desc' => 'Status Kepemilikan Bangunan',
                    'is_searchable' => false,
                    'options' => [
                        ['label' => 'Milik Sendiri', 'value' => 'Milik Sendiri'],
                        ['label' => 'Kontrak/Sewa', 'value' => 'Kontrak/Sewa'],
                        ['label' => 'Lainnya', 'value' => 'Lainnya'],
                    ],
                ],
            ],
            [
                'field' => [
                    'field_key' => 'nik_kepemilikan_bangunan',
                    'input_name' => 'NIK Kepemilikan Bangunan',
                    'rules' => 'nullable|digits:16',
                    'input_type' => 'text',
                    'field_type' => 'string',
                    'input_desc' => 'NIK kepemilikan bangunan',
                    'is_searchable' => true,
                ],
            ],
            [
                'field' => [
                    'field_key' => 'nama_kepemilikan_bangunan',
                    'input_name' => 'Nama Kepemilikan Bangunan',
                    'rules' => 'nullable|string|max:255',
                    'input_type' => 'text',
                    'field_type' => 'string',
                    'input_desc' => 'Nama kepemilikan bangunan',
                    'is_searchable' => true,
                ],
            ],
            [
                'field' => [
                    'field_key' => 'status_kepemilikan_tanah',
                    'input_name' => 'Status Kepemilikan Lahan/Tanah',
                    'rules' => 'required',
                    'input_type' => 'select',
                    'field_type' => 'enum',
                    'input_desc' => 'Status kepemilikan Lahan/Tanah',
                    'is_searchable' => false,
                    'options' => [
                        ['label' => 'SHM', 'value' => 'SHM'],
                        ['label' => 'HGB', 'value' => 'HGB'],
                        ['label' => 'SKGR', 'value' => 'SKGR'],
                        ['label' => 'SPT', 'value' => 'SPT'],
                        ['label' => 'Lainnya', 'value' => 'Lainnya'],
                        ['label' => '-', 'value' => '-'],
                    ],
                ],
            ],
            [
                'field' => [
                    'field_key' => 'imb_pbg',
                    'input_name' => 'Kepemilikan IMB/PBG',
                    'rules' => 'required',
                    'input_type' => 'select',
                    'field_type' => 'enum',
                    'input_desc' => 'Apakah bangunan memiliki IMB/PBG?',
                    'is_searchable' => false,
                    'options' => [
                        ['label' => 'Ada', 'value' => 'Ada'],
                        ['label' => 'Tidak Ada', 'value' => 'Tidak Ada'],
                    ],
                ],
            ],
            // [
            //     'field' => [
            //         'key'           => 'jumlah_lantai',
            //         'nama_input'    => 'Jumlah Lantai',
            //         'rules'         => 'required|numeric|min:0',
            //         'tipe_input'    => 'number',
            //         'tipe_field'    => 'integer',
            //         'desc_field'    => 'Jumlah Lantai Yang Terdapat Pada Bangunan',
            //         'is_searchable' => false,
            //     ],
            // ],
            [
                'field' => [
                    'field_key' => 'luasan_bangunan',
                    'input_name' => 'Luasan Bangunan (m²)',
                    'rules' => 'required|numeric|min:0',
                    'input_type' => 'number',
                    'field_type' => 'integer',
                    'input_desc' => 'Perkiraan luas bangunan dalam meter persegi',
                    'is_searchable' => false,
                ],
            ],
            [
                'field' => [
                    'field_key' => 'luasan_tanah',
                    'input_name' => 'Luasan Tanah (m²)',
                    'rules' => 'required|numeric|min:0',
                    'input_type' => 'number',
                    'field_type' => 'integer',
                    'input_desc' => 'Perkiraan luas tanah dalam meter persegi',
                    'is_searchable' => false,
                ],
            ],
            [
                'field' => [
                    'field_key' => 'daya_listrik',
                    'input_name' => 'Total Daya Listrik Terpasang (VA)',
                    'rules' => 'required',
                    'input_type' => 'number',
                    'field_type' => 'integer',
                    'input_desc' => 'Total Daya Listrik yang terpasang (sesuai data PLN)',
                    'is_searchable' => false,
                    'options' => [],
                ],
            ],
            [
                'field' => [
                    'field_key' => 'kelayakan_bangunan',
                    'input_name' => 'Kelayakan Bangunan',
                    'rules' => 'nullable',
                    'input_type' => 'select',
                    'field_type' => 'enum',
                    'input_desc' => 'Tingkat kelayakan bangunan untuk dihuni',
                    'is_searchable' => false,
                    'custom_conditions' => [
                        [
                            'action' => 'hide',
                            'logic_operator' => 'AND',
                            'rules' => [
                                [
                                    'target_field' => 'jenis_bangunan',
                                    'operator' => '=',
                                    'value' => 'Lainnya',
                                ],
                            ],
                        ],
                    ],
                    'options' => [
                        ['label' => 'Layak', 'value' => 'Layak'],
                        ['label' => 'Tidak Layak', 'value' => 'Tidak Layak'],
                    ],
                ],
            ],
        ];
        // 5️⃣ Verifikasi Data PBB
        $fieldsPBB = [
            [
                'field' => [
                    'field_key' => 'nop',
                    'input_name' => 'Nomor Objek Pajak (NOP)',
                    'rules' => 'nullable|string|max:50',
                    'input_type' => 'text',
                    'field_type' => 'string',
                    'input_desc' => 'Masukkan NOP dari SPPT PBB',
                    'is_searchable' => true,
                ],
            ],
            [
                'field' => [
                    'field_key' => 'nama_wp',
                    'input_name' => 'Nama Wajib Pajak',
                    'rules' => 'nullable|required_with:nop|string|max:255',
                    'input_type' => 'text',
                    'input_desc' => 'Nama wajib pajak sesuai SPPT',
                    'is_searchable' => true,
                ],
            ],
            [
                'field' => [
                    'field_key' => 'keterangan_nop',
                    'input_name' => 'Keterangan NOP',
                    'rules' => 'nullable|string|max:255',
                    'input_type' => 'textarea',
                    'input_desc' => 'Keterangan NOP Terkait Pengamatan Surveyor',
                    'is_searchable' => true,
                    'layout_config' => [
                        'width_percentage' => 100,
                        'margin_bottom' => 3,
                    ],
                ],
            ],
        ];

        // 6️⃣ Verifikasi Data Utilitas
        $fieldsUtilitas = [
            [
                'field' => [
                    'field_key' => 'nomor_pelanggan_utilitas',
                    'input_name' => 'Nomor Pelanggan Utilitas',
                    'rules' => 'nullable|string|max:50',
                    'input_type' => 'text',
                    'input_desc' => 'Nomor pelanggan sambungan utilitas',
                    'is_searchable' => true,
                ],
            ],
            [
                'field' => [
                    'field_key' => 'nama_pemilik_sambungan',
                    'input_name' => 'Nama Pemilik Sambungan',
                    'rules' => 'nullable|required_with:nomor_pelanggan_utilitas|string|max:255',
                    'input_type' => 'text',
                    'is_searchable' => true,
                ],
            ],
        ];
        $fieldsSurveyor = [
            [
                'field' => [
                    'field_key' => 'nama_responden',
                    'input_name' => 'Nama Lengkap Responden ( Penanggung Jawab Terhadap Data Yang Diberikan ke surveyor ) ',
                    'rules' => 'required',
                    'input_type' => 'text',
                    'field_type' => 'string',
                    'input_desc' => 'Nama Responden',
                    'is_searchable' => true,
                    'layout_config' => [
                        'width_percentage' => 100,
                        'margin_bottom' => 3,
                    ],
                ],
            ],
            [
                'field' => [
                    'field_key' => 'foto_bersama_responden',
                    'layout_config' => [
                        'width_percentage' => 100,
                        'margin_bottom' => 3,
                    ],
                    'input_name' => 'Foto Bersama Responden',
                    'rules' => 'required|image|max:5120',
                    'input_type' => 'photo',
                    'field_type' => 'file',
                    'input_desc' => 'Ambil foto Bersama Responden langsung dari kamera perangkat Anda',
                ],
            ],
            [
                'field' => [
                    'field_key' => 'foto_bangunan_tampak_depan',
                    'layout_config' => [
                        'width_percentage' => 100,
                        'margin_bottom' => 3,
                    ],
                    'input_name' => 'Foto Bangunan Tampak Depan',
                    'rules' => 'required|image|max:5120',
                    'input_type' => 'photo',
                    'field_type' => 'file',
                    'input_desc' => 'Ambil foto Bangunan Tampak Depan langsung dari kamera perangkat Anda',
                ],
            ],
            [
                'field' => [
                    'field_key' => 'keluhan_warga',
                    'input_name' => 'Keluhan / Masukan Warga',
                    'rules' => 'nullable|string|max:255',
                    'input_type' => 'textarea',
                    'field_type' => 'string',
                    'input_desc' => 'Keluhan / Masukan Warga',
                    'layout_config' => [
                        'width_percentage' => 100,
                        'margin_bottom' => 3,
                    ],
                ],
            ],
        ];
        $this->seedFields($fieldsKK, $secKK->id);
        $this->seedFields($fieldsAlamat, $secAlamat->id);
        $this->seedFields($fieldsBangunan, $secBangunan->id);
        $this->seedFields($fieldsPBB, $secPBB->id);
        $this->seedFields($fieldsUtilitas, $secUtilitas->id);
        $this->seedFields($fieldsSurveyor, $secSurveyor->id);

        // Seed status form alur SOP default (6 tahapan sederhana & terpadu)
        StatusHelper::seedDefaultStatusesForForm($form->id);
    }

    private function parseActionButtons(?array $buttons, ?string $sectionSlug = null): ?array
    {
        if (empty($buttons)) {
            return null;
        }

        foreach ($buttons as &$button) {
            $targetField = $button['target_field'] ?? null;

            if ($targetField === '') {
                $button['target_field'] = null;
            } elseif ($targetField && $sectionSlug && ! str_contains((string) $targetField, '.')) {
                $button['target_field'] = "{$sectionSlug}.{$targetField}";
            }
        }

        return $buttons;
    }

    private function parseRulesToCustomConditions(string|array|null $rules, ?array $existingConditions = null, ?string $sectionSlug = null): ?array
    {
        $conditions = $existingConditions ?? [];

        if (empty($rules)) {
            return empty($conditions) ? null : $conditions;
        }

        $ruleArray = is_array($rules) ? $rules : explode('|', $rules);

        foreach ($ruleArray as $rule) {
            $rule = trim($rule);

            if (str_starts_with($rule, 'required_if:')) {
                $params = explode(',', substr($rule, 12));
                if (count($params) >= 2) {
                    $targetField = array_shift($params);
                    if ($sectionSlug && ! str_contains($targetField, '.')) {
                        $targetField = "{$sectionSlug}.{$targetField}";
                    }
                    $ruleBlock = [];
                    foreach ($params as $val) {
                        $ruleBlock[] = [
                            'target_field' => $targetField,
                            'operator' => '=',
                            'value' => $val,
                        ];
                    }
                    $conditions[] = [
                        'action' => 'require',
                        'logic_operator' => 'OR',
                        'rules' => $ruleBlock,
                    ];
                }
            } elseif (str_starts_with($rule, 'required_unless:')) {
                $params = explode(',', substr($rule, 16));
                if (count($params) >= 2) {
                    $targetField = array_shift($params);
                    if ($sectionSlug && ! str_contains($targetField, '.')) {
                        $targetField = "{$sectionSlug}.{$targetField}";
                    }
                    $ruleBlock = [];
                    foreach ($params as $val) {
                        $ruleBlock[] = [
                            'target_field' => $targetField,
                            'operator' => '!=',
                            'value' => $val,
                        ];
                    }
                    $conditions[] = [
                        'action' => 'require',
                        'logic_operator' => 'AND',
                        'rules' => $ruleBlock,
                    ];
                }
            } elseif (str_starts_with($rule, 'required_with:')) {
                $params = explode(',', substr($rule, 14));
                if (! empty($params)) {
                    $ruleBlock = [];
                    foreach ($params as $targetField) {
                        if ($sectionSlug && ! str_contains($targetField, '.')) {
                            $targetField = "{$sectionSlug}.{$targetField}";
                        }
                        $ruleBlock[] = [
                            'target_field' => $targetField,
                            'operator' => 'not_empty',
                        ];
                    }
                    $conditions[] = [
                        'action' => 'require',
                        'logic_operator' => 'OR',
                        'rules' => $ruleBlock,
                    ];
                }
            } elseif (str_starts_with($rule, 'required_without:')) {
                $params = explode(',', substr($rule, 17));
                if (! empty($params)) {
                    $ruleBlock = [];
                    foreach ($params as $targetField) {
                        if ($sectionSlug && ! str_contains($targetField, '.')) {
                            $targetField = "{$sectionSlug}.{$targetField}";
                        }
                        $ruleBlock[] = [
                            'target_field' => $targetField,
                            'operator' => 'empty',
                        ];
                    }
                    $conditions[] = [
                        'action' => 'require',
                        'logic_operator' => 'OR',
                        'rules' => $ruleBlock,
                    ];
                }
            }
        }

        return empty($conditions) ? null : $conditions;
    }

    private function seedFields(
        array $fields,
        ?int $sectionId = null,
        ?int $parentId = null,
        int $orderStart = 1,
        ?string $sectionSlug = null
    ) {
        $order = $orderStart;

        if ($sectionId && ! $sectionSlug) {
            $section = FormSection::find($sectionId);
            if ($section) {
                $sectionSlug = Str::snake((string) $section->title);
            }
        }

        foreach ($fields as $item) {
            $fieldData = $item['field'];

            $field = FormField::updateOrCreate(
                [
                    'field_key' => $fieldData['field_key'],
                    'form_section_id' => $sectionId,
                    'parent_field_id' => $parentId,
                ],
                [
                    'form_section_id' => $sectionId,
                    'parent_field_id' => $parentId,
                    'input_name' => $fieldData['input_name'],
                    'rules' => $fieldData['rules'] ?? null,
                    'input_type' => $fieldData['input_type'],
                    'field_type' => $fieldData['field_type'] ?? 'string',
                    'input_desc' => $fieldData['input_desc'] ?? null,
                    'is_repeatable' => $fieldData['is_repeatable'] ?? false,
                    'min_rows' => $fieldData['min_rows'] ?? null,
                    'max_rows' => $fieldData['max_rows'] ?? null,
                    'is_searchable' => $fieldData['is_searchable'] ?? false,
                    'options' => $fieldData['options'] ?? null,
                    'layout_config' => $fieldData['layout_config'] ?? ['width_percentage' => 50, 'margin_bottom' => 3],
                    'custom_conditions' => $this->parseRulesToCustomConditions($fieldData['rules'] ?? null, $fieldData['custom_conditions'] ?? null, $sectionSlug),
                    'action_buttons' => $this->parseActionButtons($fieldData['action_buttons'] ?? null, $sectionSlug),
                    'depends_on' => $fieldData['depends_on'] ?? null,
                    'ordering' => $order++,
                ]
            );

            // 🔁 RECURSIVE CHILDREN
            if (! empty($item['children']) && is_array($item['children'])) {
                $this->seedFields(
                    $item['children'],
                    null,  // child tidak punya section
                    $field->id,  // parent_field_id
                    1,
                    $sectionSlug
                );
            }
        }
    }
}
