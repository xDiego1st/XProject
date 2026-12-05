# Dynamic Form Engine & Service Catalog — Module PRD

## Module 19: Dynamic Form Engine & Service Catalog Hierarchy

> **Priority**: P0 (Core Architecture) | **Sprint**: 6.1  
> **Role Access**: SUPER-ADMIN, ADMIN untuk pengaturan schema & hierarki layanan; PUBLIC / USER untuk pengisian form.  
> **Dokumentasi Terkait**:
> - [01. Dynamic Form Engine (Field & Layout Schema)](./PRD.md)
> - [02. Hierarki Katalog Layanan & Pemetaan Form Dinamis](./02-PRD-HIERARKI-LAYANAN-DAN-MAPPING-FORM-DINAMIS.md)

---

## 1. Overview

**Dynamic Form Engine** adalah modul inti dan arsitektur *form builder* dinamis berbasis _database driven_ yang memungkinkan sistem untuk men-generate formulir kompleks secara otomatis tanpa perlu melakukan _hardcode_ Blade view setiap saat ada perubahan kolom isian (kolom pendataan).

Mengingat aplikasi ini digunakan untuk survei yang dinamis (seperti Pendataan Warga), form dapat disesuaikan strukturnya kapan saja melalui _database/seeder_.

### 1.1 Problem Statement
- Format pengisian form pendataan seringkali berubah tergantung kebutuhan lapangan (tambah/hapus field).
- Penggunaan *hardcode HTML/Blade* untuk form berskala besar (ratusan field) sangat tidak _maintainable_ dan memperlambat _development_.
- Terdapat banyak kondisi kondisional antar input (misal: "Jika jenis bangunan = Hunian, maka tampilkan opsi-opsi rumah; Jika Usaha, tampilkan ruko").
- Layout form (lebar kolom, margin) sulit dikustomisasi secara spesifik dari backend.
- Visibilitas (_show/hide_) section atau field tertentu yang bergantung pada _input_ lain membutuhkan banyak kode Javascript jika tidak dikendalikan oleh engine utama.

### 1.2 Solution
Membangun **Dinamis Form Engine** menggunakan arsitektur Livewire (Trait `WithFormDinamis` dan `WithDynamicConfiguration`) beserta struktur Database berbasis JSON Configuration. Solusi ini menyediakan:
- **Schema Driven**: Semua field, tipe, opsi, relasi form berada di database (melalui `FormSeeder`).
- **Dynamic Layout Config**: Pengaturan UI (seperti lebar persentase dan margin bawah) dikendalikan penuh oleh JSON Schema.
- **Display Conditions Engine**: Kondisi logika (_show/hide_) antar field, hingga antar kategori/section, dievaluasi otomatis tanpa me-reload halaman utuh.
- **Cascading & Dependent Select**: *Selectbox* bersarang (bertingkat) yang opsinya otomatis berubah _real-time_ bergantung dari input sebelahnya.

---

## 2. Fitur Utama

### 2.1 Database & Schema Form Builder (`dinamis_forms`, `dinamis_form_sections`, `dinamis_form_fields`)
Engine form ini bergantung pada relasi 3 level:
1. **Forms**: Menyimpan form utama (contoh: Form Data Warga).
2. **Sections**: Menyimpan kategori pengelompokan (contoh: "Informasi Bangunan", "Pendataan Kartu Keluarga").
3. **Fields**: Menyimpan setiap _input/field_ spesifik. Field menampung kolom-kolom JSON tambahan yang fleksibel, antara lain:
   - `data_select` (untuk opsi `enum/select`)
   - `layout_config` (untuk mengatur `width_percentage` (kolom bootstrap grid) dan `margin_bottom`).
   - `display_conditions` (untuk mengatur logika kondisional tampil/sembunyi field).
   - `attributes` (untuk flag dinamis tambahan).

### 2.2 Layout Configuration (`layout_config`)
Meninggalkan limitasi kelas bawaan, kini _engine_ mendukung penyesuaian tata letak (layout) secara *pixel/percent-perfect* via JSON:
```json
"layout_config": {
    "width_percentage": 50,
    "margin_bottom": 3
}
```
Ini dieksekusi oleh metode internal untuk mengubah form menjadi `col-6`, `col-12`, dsb. secara otomatis.

### 2.3 Kondisional Visibilitas Field & Section (`display_conditions`)
Mendukung _logic rules_ untuk menampilkan suatu Field atau Section berdasarkan *state* form saat ini.
Contoh implementasi dalam JSON:
```json
"display_conditions": {
    "operator": "and",
    "conditions": [
        {
            "field": "informasi_bangunan.status_hunian",
            "operator": "==",
            "value": "Dihuni"
        }
    ]
}
```
- Dieksekusi melalui metode sentral `evaluateDisplayConditions` dan `Arr::get($this->formdata, ...)` untuk pencarian *nested array*.
- Hal ini mengatasi kasus di mana **Section Pendataan Kartu Keluarga** hanya tampil ketika **Status Hunian** dipilih "Dihuni".

### 2.4 Auto-Refresh Dependent Selectbox
Engine otomatis dapat mendeteksi `data_select` dalam bentuk _nested associative array_. 
Jika input sebelahnya (misalnya `jenis_bangunan`) mengalami perubahan nilai:
1. Sistem Livewire akan menangkap *hook* `updated()`.
2. Melakukan scanning dengan metode `autoRefreshDependentSelects()`.
3. Mengganti opsi milik input sasaran (`sub_jenis_bangunan`) di belakang layar.
4. Menembakkan *event Javascript* (`refreshDynamicSelectbox2`) secara presisi ke *frontend* Select2 tanpa merusak *state* DOM menggunakan direktif `wire:ignore`.

### 2.5 Hierarki Katalog Layanan & Pemetaan Formulir Dinamis (Service Catalog Hierarchy)
Sistem layanan tidak bersifat tunggal (*flat*), melainkan tersusun dalam pohon hierarki 3 level (*Tree Hierarchy*):
- **Kategori Induk (*Parent Category*)**: Rumpun besar layanan (`parent_id = null`).
- **Sub-Layanan / Anak (*Child Service*)**: Layanan konkret yang diajukan pemohon.
- **Golongan Tarif / Rincian (*Grandchildren*)**: Klasifikasi tarif (umum vs badan usaha).

> [!IMPORTANT]
> **Prinsip Arsitektur: Masing-Masing Child Service Memiliki Form Tersendiri**  
> Sistem dirancang agar setiap *Child Service* dapat memiliki skema formulir dinamis (`form_id`), alur SOP status permohonan, dan validasi dokumennya masing-masing. Tidak ada pemaksaan satu formulir monolitik untuk semua layanan.

### 2.6 Posisi Formulir "Pendataan Terpadu" pada Project Starter
Sebagai paket pondasi (*Starter Kit*), aplikasi menyertakan satu contoh formulir dinamis lengkap:
- **Nama Form**: *"Pendataan Terpadu & Formulir Dinamis"* (`slug: data-warga-pku`, `form_id: 31`).
- **Pemetaan Layanan**: Form ini secara konkret di-mapping ke Sub-Layanan:
  `Layanan Survei & Pendataan Lapangan` ➔ **`Survei & Validasi Lapangan Faktual`** (`form_id: 31`).
- Sub-layanan lainnya (seperti *Penerbitan Surat Rekomendasi Teknis*, *Verifikasi Dokumen Legal*, dan *Pusat Pengaduan*) disiapkan untuk dapat dibuatkan formulir khusus secara visual melalui **Service Schema Builder** (`/system/dinamis-form/layanan/{id}/form`).

*(Untuk dokumentasi arsitektur, diagram alur, dan petunjuk teknis hierarki layanan selengkapnya, lihat [02-PRD-HIERARKI-LAYANAN-DAN-MAPPING-FORM-DINAMIS.md](./02-PRD-HIERARKI-LAYANAN-DAN-MAPPING-FORM-DINAMIS.md))*

---

## 3. Tech Stack & Implementation Details

- **Backend / Livewire Traits**:
  - `WithFormDinamis`: Trait super-induk pengelola Lifecycle form (state `$formdata`, hook `updated`, cascading logic).
  - `WithDynamicConfiguration`: Trait pembantu untuk parsing UI (`parseLayoutConfig`) dan logika kondisional (`evaluateDisplayConditions`).
- **Database / Schema**:
  - Tipe kolom `json` / `jsonb` (`options`, `layout_config`, `display_conditions`).
- **Frontend / Blade Components**:
  - `page-dinamis-form.blade.php`: Merender form utama.
  - `dinamis-field.blade.php`: Component sentral pendistribusi _field type_ (`text`, `select`, `file`, dll).
  - `select2.blade.php`: Integrasi jQuery Select2 + AlpineJS. Mengandung Listener `window.addEventListener('refreshDynamicSelectbox2')` yang menangkap opsi baru secara asinkronus.

---

## 4. Workflow Maintenance & Seeder Baru

Bila ada kebutuhan bisnis untuk mengubah form:
1. **Tidak perlu mengubah file Blade** sama sekali.
2. Cukup buka `FormSeeder.php`.
3. Tambahkan objek JSON konfigurasi baru (field/section).
4. Definisikan `display_conditions` (bila field kondisional).
5. Definisikan `data_select` dalam bentuk _nested_ jika itu *dependent select* (contoh: jika milih A keluar X, milih B keluar Y).
6. Sesuaikan `layout_config` (lebar persentase = 100/50/33).
7. Jalankan ulang seeder: `php artisan db:seed --class=FormSeeder`.

---

## 5. Acceptance Criteria

- [x] **Seeder & Migration**: Kolom khusus JSON (`layout_config`, `display_conditions`) tersedia di database migration table `dinamis_form_fields` dan `dinamis_form_sections`.
- [x] **Layout Parsing**: Semua Form berhasil dirender pada grid Bootstrap yang tepat (misal 50% = col-6, 100% = col-12).
- [x] **Condition Evaluator**: Field dan Section dapat dimunculkan / disembunyikan berdasarkan perubahan data Livewire (Form state) tanpa intervensi manual.
- [x] **Cascading Selects**: Form dengan dropdown bersarang/berantai (seperti Jenis Bangunan -> Sub Jenis Bangunan) memperbarui opsi tanpa me-_reload_ halaman penuh secara asinkron via Select2.
- [x] **Hierarki Layanan & Pemetaan Form**: Model `ServiceCatalog` mendukung pohon hierarki (Kategori Induk -> Sub-Layanan -> Golongan Tarif) dan pemetaan 1-to-1 ke `Form` secara terisolasi per child service.
- [x] **Starter Kit Baseline**: Formulir *"Pendataan Terpadu & Formulir Dinamis"* terpetakan secara presisi ke Sub-Layanan *"Survei & Validasi Lapangan Faktual"*, dengan layanan lainnya siap dikonfigurasi mandiri via Service Schema Builder.

## 6.Example Output Api
{
    "success": true,
    "message": "Data berhasil diambil",
    "data": {
        "form_name": "Pendataan Terpadu Masyarakat Pekanbaru",
        "form_desc": "Pendataan lapangan mencakup kependudukan, alamat, bangunan, luasan, PBB, PDAM, kendaraan bermotor, dan Kepemilikan Aset Lainnya.",
        "form_input": [
            {
                "category": "Pendataan Kartu Keluarga",
                "desc_category": "Data KK Beserta Anggota Keluarga Yang Terdapat di lokasi",
                "is_repeatable": true,
                "layout_config": null,
                "display_conditions": {
                    "action": "show",
                    "operator": "AND",
                    "rules": [
                        {
                            "target_field": "informasi_bangunan.status_hunian",
                            "operator": "=",
                            "value": "Dihuni"
                        }
                    ]
                },
                "attributes": null,
                "fields": [
                    {
                        "field_key": "no_kk",
                        "field_type": "string",
                        "input_name": "Nomor Kartu Keluarga",
                        "input_desc": "Nomor resmi Kartu Keluarga (KK) sesuai dokumen kependudukan yang berlaku.",
                        "input_type": "text",
                        "rules": "required|digits_between:8,20",
                        "is_required": true,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": {
                            "action_buttons": [
                                {
                                    "label": "Generate Sementara",
                                    "url": "http://starterprojectlaravellivewire.test/api/forms/data-warga-pku/generate-kk",
                                    "method": "GET",
                                    "action_type": "fill_input",
                                    "target_field": "no_kk",
                                    "position": "bottom-right"
                                },
                                {
                                    "label": "Cek KK",
                                    "url": "http://starterprojectlaravellivewire.test/api/forms/data-warga-pku/cek-kk",
                                    "method": "GET",
                                    "action_type": "show_alert",
                                    "target_field": "",
                                    "position": "inline"
                                }
                            ]
                        },
                        "is_repeatable": false
                    },
                    {
                        "field_key": "status_keberadaan_kepala_keluarga",
                        "field_type": "enum",
                        "input_name": "Status Keberadaan Kepala Keluarga",
                        "input_desc": "Apakah kepala keluarga masih menetap sesuai KK?",
                        "input_type": "select",
                        "rules": "required|string|max:255",
                        "is_required": true,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false,
                        "options": [
                            {
                                "label": "Iya",
                                "value": "Iya"
                            },
                            {
                                "label": "Tidak",
                                "value": "Tidak"
                            }
                        ]
                    },
                    {
                        "field_key": "anggota_keluarga",
                        "field_type": "json",
                        "input_name": "Data Anggota Keluarga",
                        "input_desc": "Daftar lengkap seluruh anggota keluarga yang tercantum dalam Kartu Keluarga (KK).",
                        "input_type": "json",
                        "rules": "nullable",
                        "is_required": false,
                        "layout_config": {
                            "width_percentage": 100,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": true,
                        "json_group_input": [
                            {
                                "field_key": "nik",
                                "field_type": "string",
                                "input_name": "Nomor Induk Kependudukan (NIK)",
                                "input_desc": "NIK sesuai KTP/KK",
                                "input_type": "text",
                                "rules": "nullable|digits:16",
                                "is_required": false,
                                "layout_config": {
                                    "width_percentage": 100,
                                    "margin_bottom": 3
                                },
                                "display_conditions": null,
                                "attributes": {
                                    "action_buttons": [
                                        {
                                            "label": "Generate Sementara",
                                            "url": "http://starterprojectlaravellivewire.test/api/forms/data-warga-pku/generate-nik",
                                            "method": "GET",
                                            "action_type": "fill_input",
                                            "target_field": "nik",
                                            "position": "bottom-right"
                                        },
                                        {
                                            "label": "Cek NIK",
                                            "url": "http://starterprojectlaravellivewire.test/api/forms/data-warga-pku/cek-nik",
                                            "method": "GET",
                                            "action_type": "show_alert",
                                            "target_field": "",
                                            "position": "inline"
                                        }
                                    ]
                                },
                                "is_repeatable": false
                            },
                            {
                                "field_key": "status_warga_pku",
                                "field_type": "enum",
                                "input_name": "Status Warga Pekanbaru",
                                "input_desc": "Status Domisili Anggota Keluarga",
                                "input_type": "select",
                                "rules": "required|string|max:255",
                                "is_required": true,
                                "layout_config": {
                                    "width_percentage": 100,
                                    "margin_bottom": 3
                                },
                                "display_conditions": null,
                                "attributes": null,
                                "is_repeatable": false,
                                "options": [
                                    {
                                        "label": "Warga Pekanbaru",
                                        "value": "Warga Pekanbaru"
                                    },
                                    {
                                        "label": "Non Warga Pekanbaru",
                                        "value": "Non Warga Pekanbaru"
                                    }
                                ]
                            },
                            {
                                "field_key": "nama",
                                "field_type": "string",
                                "input_name": "Nama Lengkap",
                                "input_desc": "Nama lengkap anggota keluarga sesuai KTP",
                                "input_type": "text",
                                "rules": "required|string|min:2|max:100",
                                "is_required": true,
                                "layout_config": {
                                    "width_percentage": 100,
                                    "margin_bottom": 3
                                },
                                "display_conditions": null,
                                "attributes": null,
                                "is_repeatable": false
                            },
                            {
                                "field_key": "jk",
                                "field_type": "enum",
                                "input_name": "Jenis Kelamin",
                                "input_desc": "Jenis kelamin sesuai KTP",
                                "input_type": "select",
                                "rules": "required|string|max:1",
                                "is_required": true,
                                "layout_config": {
                                    "width_percentage": 100,
                                    "margin_bottom": 3
                                },
                                "display_conditions": null,
                                "attributes": null,
                                "is_repeatable": false,
                                "options": [
                                    {
                                        "label": "Laki-laki",
                                        "value": "L"
                                    },
                                    {
                                        "label": "Perempuan",
                                        "value": "P"
                                    }
                                ]
                            },
                            {
                                "field_key": "tgl_lahir",
                                "field_type": "date",
                                "input_name": "Tanggal Lahir",
                                "input_desc": "Tanggal lahir sesuai KTP",
                                "input_type": "date",
                                "rules": "required|date|before_or_equal:today",
                                "is_required": true,
                                "layout_config": {
                                    "width_percentage": 100,
                                    "margin_bottom": 3
                                },
                                "display_conditions": null,
                                "attributes": null,
                                "is_repeatable": false
                            },
                            {
                                "field_key": "no_hp",
                                "field_type": "string",
                                "input_name": "Nomor HP",
                                "input_desc": "Nomor HP aktif anggota keluarga (maks. 16 digit)",
                                "input_type": "text",
                                "rules": "nullable|string|max:16",
                                "is_required": false,
                                "layout_config": {
                                    "width_percentage": 100,
                                    "margin_bottom": 3
                                },
                                "display_conditions": null,
                                "attributes": null,
                                "is_repeatable": false
                            },
                            {
                                "field_key": "status_hubungan",
                                "field_type": "enum",
                                "input_name": "Status Hubungan",
                                "input_desc": "Status hubungan dalam Kartu Keluarga",
                                "input_type": "select",
                                "rules": "required|string|max:255",
                                "is_required": true,
                                "layout_config": {
                                    "width_percentage": 100,
                                    "margin_bottom": 3
                                },
                                "display_conditions": null,
                                "attributes": null,
                                "is_repeatable": false,
                                "options": [
                                    {
                                        "label": "Kepala Keluarga",
                                        "value": "Kepala Keluarga"
                                    },
                                    {
                                        "label": "Istri/Suami",
                                        "value": "Istri/Suami"
                                    },
                                    {
                                        "label": "Anak",
                                        "value": "Anak"
                                    },
                                    {
                                        "label": "Cucu",
                                        "value": "Cucu"
                                    },
                                    {
                                        "label": "Menantu",
                                        "value": "Menantu"
                                    },
                                    {
                                        "label": "Orang Tua",
                                        "value": "Orang Tua"
                                    },
                                    {
                                        "label": "Pembantu/Sopir",
                                        "value": "Pembantu/Sopir"
                                    },
                                    {
                                        "label": "Famili Lain",
                                        "value": "Famili Lain"
                                    }
                                ]
                            },
                            {
                                "field_key": "agama",
                                "field_type": "enum",
                                "input_name": "Agama",
                                "input_desc": "Agama sesuai KTP",
                                "input_type": "select",
                                "rules": "required|string|max:255",
                                "is_required": true,
                                "layout_config": {
                                    "width_percentage": 100,
                                    "margin_bottom": 3
                                },
                                "display_conditions": null,
                                "attributes": null,
                                "is_repeatable": false,
                                "options": [
                                    {
                                        "label": "Islam",
                                        "value": "Islam"
                                    },
                                    {
                                        "label": "Kristen",
                                        "value": "Kristen"
                                    },
                                    {
                                        "label": "Katolik",
                                        "value": "Katolik"
                                    },
                                    {
                                        "label": "Hindu",
                                        "value": "Hindu"
                                    },
                                    {
                                        "label": "Buddha",
                                        "value": "Buddha"
                                    },
                                    {
                                        "label": "Khonghucu",
                                        "value": "Khonghucu"
                                    }
                                ]
                            },
                            {
                                "field_key": "pendidikan_terakhir",
                                "field_type": "enum",
                                "input_name": "Pendidikan Terakhir",
                                "input_desc": "Pendidikan terakhir yang diselesaikan",
                                "input_type": "select",
                                "rules": "nullable|string|max:255",
                                "is_required": false,
                                "layout_config": {
                                    "width_percentage": 100,
                                    "margin_bottom": 3
                                },
                                "display_conditions": null,
                                "attributes": null,
                                "is_repeatable": false,
                                "options": [
                                    {
                                        "label": "Tidak Ada",
                                        "value": "Tidak Ada"
                                    },
                                    {
                                        "label": "Paket A",
                                        "value": "Paket A"
                                    },
                                    {
                                        "label": "SDLB",
                                        "value": "SDLB"
                                    },
                                    {
                                        "label": "SD",
                                        "value": "SD"
                                    },
                                    {
                                        "label": "MI",
                                        "value": "MI"
                                    },
                                    {
                                        "label": "SPM/PDF Ula",
                                        "value": "SPM/PDF Ula"
                                    },
                                    {
                                        "label": "Paket B",
                                        "value": "Paket B"
                                    },
                                    {
                                        "label": "SMP",
                                        "value": "SMP"
                                    },
                                    {
                                        "label": "MTs",
                                        "value": "MTs"
                                    },
                                    {
                                        "label": "Paket C",
                                        "value": "Paket C"
                                    },
                                    {
                                        "label": "SM LB",
                                        "value": "SM LB"
                                    },
                                    {
                                        "label": "SMA",
                                        "value": "SMA"
                                    },
                                    {
                                        "label": "MA",
                                        "value": "MA"
                                    },
                                    {
                                        "label": "SMK",
                                        "value": "SMK"
                                    },
                                    {
                                        "label": "MAK",
                                        "value": "MAK"
                                    },
                                    {
                                        "label": "SPM/PDF Ulya",
                                        "value": "SPM/PDF Ulya"
                                    },
                                    {
                                        "label": "D1/D2/D3",
                                        "value": "D1/D2/D3"
                                    },
                                    {
                                        "label": "D4/S1",
                                        "value": "D4/S1"
                                    },
                                    {
                                        "label": "Profesi",
                                        "value": "Profesi"
                                    },
                                    {
                                        "label": "S2",
                                        "value": "S2"
                                    },
                                    {
                                        "label": "S3",
                                        "value": "S3"
                                    }
                                ]
                            },
                            {
                                "field_key": "jurusan_terakhir",
                                "field_type": "string",
                                "input_name": "Jurusan Terakhir",
                                "input_desc": "Jurusan sesuai pendidikan terakhir",
                                "input_type": "text",
                                "rules": "nullable|string|max:255",
                                "is_required": false,
                                "layout_config": {
                                    "width_percentage": 100,
                                    "margin_bottom": 3
                                },
                                "display_conditions": null,
                                "attributes": null,
                                "is_repeatable": false
                            },
                            {
                                "field_key": "status_bekerja",
                                "field_type": "enum",
                                "input_name": "Status Bekerja",
                                "input_desc": "Status bekerja saat ini",
                                "input_type": "select",
                                "rules": "nullable|string|max:255",
                                "is_required": false,
                                "layout_config": {
                                    "width_percentage": 100,
                                    "margin_bottom": 3
                                },
                                "display_conditions": null,
                                "attributes": null,
                                "is_repeatable": false,
                                "options": [
                                    {
                                        "label": "Bekerja",
                                        "value": "Bekerja"
                                    },
                                    {
                                        "label": "Tidak Bekerja",
                                        "value": "Tidak Bekerja"
                                    },
                                    {
                                        "label": "Mahasiswa",
                                        "value": "Mahasiswa"
                                    },
                                    {
                                        "label": "Pensiunan",
                                        "value": "Pensiunan"
                                    },
                                    {
                                        "label": "Ibu Rumah Tangga",
                                        "value": "Ibu Rumah Tangga"
                                    }
                                ]
                            },
                            {
                                "field_key": "jenis_pekerjaan",
                                "field_type": "enum",
                                "input_name": "Jenis Pekerjaan",
                                "input_desc": "Jenis Pekerjaan utama saat ini",
                                "input_type": "select",
                                "rules": "nullable|string|max:255",
                                "is_required": false,
                                "layout_config": {
                                    "width_percentage": 100,
                                    "margin_bottom": 3
                                },
                                "display_conditions": null,
                                "attributes": null,
                                "is_repeatable": false,
                                "options": [
                                    {
                                        "label": "Mengurus Rumah Tangga",
                                        "value": "Mengurus Rumah Tangga"
                                    },
                                    {
                                        "label": "Pelajar/Mahasiswa",
                                        "value": "Pelajar/Mahasiswa"
                                    },
                                    {
                                        "label": "Pensiunan",
                                        "value": "Pensiunan"
                                    },
                                    {
                                        "label": "Pegawai Negeri Sipil",
                                        "value": "Pegawai Negeri Sipil"
                                    },
                                    {
                                        "label": "Tentara Nasional Indonesia",
                                        "value": "Tentara Nasional Indonesia"
                                    },
                                    {
                                        "label": "Kepolisian RI",
                                        "value": "Kepolisian RI"
                                    },
                                    {
                                        "label": "Perdagangan",
                                        "value": "Perdagangan"
                                    },
                                    {
                                        "label": "Petani/Pekebun",
                                        "value": "Petani/Pekebun"
                                    },
                                    {
                                        "label": "Peternak",
                                        "value": "Peternak"
                                    },
                                    {
                                        "label": "Nelayan/Perikanan",
                                        "value": "Nelayan/Perikanan"
                                    },
                                    {
                                        "label": "Industri",
                                        "value": "Industri"
                                    },
                                    {
                                        "label": "Konstruksi",
                                        "value": "Konstruksi"
                                    },
                                    {
                                        "label": "Transportasi",
                                        "value": "Transportasi"
                                    },
                                    {
                                        "label": "Karyawan Swasta",
                                        "value": "Karyawan Swasta"
                                    },
                                    {
                                        "label": "Karyawan BUMN",
                                        "value": "Karyawan BUMN"
                                    },
                                    {
                                        "label": "Karyawan BUMD",
                                        "value": "Karyawan BUMD"
                                    },
                                    {
                                        "label": "Karyawan Honorer",
                                        "value": "Karyawan Honorer"
                                    },
                                    {
                                        "label": "Buruh Harian Lepas",
                                        "value": "Buruh Harian Lepas"
                                    },
                                    {
                                        "label": "Buruh Tani/Perkebunan",
                                        "value": "Buruh Tani/Perkebunan"
                                    },
                                    {
                                        "label": "Buruh Nelayan/Perikanan",
                                        "value": "Buruh Nelayan/Perikanan"
                                    },
                                    {
                                        "label": "Buruh Peternakan",
                                        "value": "Buruh Peternakan"
                                    },
                                    {
                                        "label": "Pembantu Rumah Tangga",
                                        "value": "Pembantu Rumah Tangga"
                                    },
                                    {
                                        "label": "Tukang Cukur",
                                        "value": "Tukang Cukur"
                                    },
                                    {
                                        "label": "Tukang Listrik",
                                        "value": "Tukang Listrik"
                                    },
                                    {
                                        "label": "Tukang Batu",
                                        "value": "Tukang Batu"
                                    },
                                    {
                                        "label": "Tukang Kayu",
                                        "value": "Tukang Kayu"
                                    },
                                    {
                                        "label": "Tukang Sol Sepatu",
                                        "value": "Tukang Sol Sepatu"
                                    },
                                    {
                                        "label": "Tukang Las/Pandai Besi",
                                        "value": "Tukang Las/Pandai Besi"
                                    },
                                    {
                                        "label": "Tukang Jahit",
                                        "value": "Tukang Jahit"
                                    },
                                    {
                                        "label": "Tukang Gigi",
                                        "value": "Tukang Gigi"
                                    },
                                    {
                                        "label": "Penata Rias",
                                        "value": "Penata Rias"
                                    },
                                    {
                                        "label": "Penata Busana",
                                        "value": "Penata Busana"
                                    },
                                    {
                                        "label": "Penata Rambut",
                                        "value": "Penata Rambut"
                                    },
                                    {
                                        "label": "Mekanik",
                                        "value": "Mekanik"
                                    },
                                    {
                                        "label": "Seniman",
                                        "value": "Seniman"
                                    },
                                    {
                                        "label": "Tabib",
                                        "value": "Tabib"
                                    },
                                    {
                                        "label": "Paraji",
                                        "value": "Paraji"
                                    },
                                    {
                                        "label": "Perancang Busana",
                                        "value": "Perancang Busana"
                                    },
                                    {
                                        "label": "Penerjemah",
                                        "value": "Penerjemah"
                                    },
                                    {
                                        "label": "Imam Masjid",
                                        "value": "Imam Masjid"
                                    },
                                    {
                                        "label": "Pendeta",
                                        "value": "Pendeta"
                                    },
                                    {
                                        "label": "Pastor",
                                        "value": "Pastor"
                                    },
                                    {
                                        "label": "Wartawan",
                                        "value": "Wartawan"
                                    },
                                    {
                                        "label": "Ustadz/Mubaligh",
                                        "value": "Ustadz/Mubaligh"
                                    },
                                    {
                                        "label": "Juru Masak",
                                        "value": "Juru Masak"
                                    },
                                    {
                                        "label": "Promotor Acara",
                                        "value": "Promotor Acara"
                                    },
                                    {
                                        "label": "Anggota DPR-RI",
                                        "value": "Anggota DPR-RI"
                                    },
                                    {
                                        "label": "Anggota DPD",
                                        "value": "Anggota DPD"
                                    },
                                    {
                                        "label": "Anggota BPK",
                                        "value": "Anggota BPK"
                                    },
                                    {
                                        "label": "Presiden",
                                        "value": "Presiden"
                                    },
                                    {
                                        "label": "Wakil Presiden",
                                        "value": "Wakil Presiden"
                                    },
                                    {
                                        "label": "Anggota Mahkamah Konstitusi",
                                        "value": "Anggota Mahkamah Konstitusi"
                                    },
                                    {
                                        "label": "Anggota Kabinet/Menteri",
                                        "value": "Anggota Kabinet/Menteri"
                                    },
                                    {
                                        "label": "Duta Besar",
                                        "value": "Duta Besar"
                                    },
                                    {
                                        "label": "Gubernur",
                                        "value": "Gubernur"
                                    },
                                    {
                                        "label": "Wakil Gubernur",
                                        "value": "Wakil Gubernur"
                                    },
                                    {
                                        "label": "Bupati",
                                        "value": "Bupati"
                                    },
                                    {
                                        "label": "Wakil Bupati",
                                        "value": "Wakil Bupati"
                                    },
                                    {
                                        "label": "Walikota",
                                        "value": "Walikota"
                                    },
                                    {
                                        "label": "Wakil Walikota",
                                        "value": "Wakil Walikota"
                                    },
                                    {
                                        "label": "Anggota DPRD Provinsi",
                                        "value": "Anggota DPRD Provinsi"
                                    },
                                    {
                                        "label": "Anggota DPRD Kabupaten/Kota",
                                        "value": "Anggota DPRD Kabupaten/Kota"
                                    },
                                    {
                                        "label": "Dosen",
                                        "value": "Dosen"
                                    },
                                    {
                                        "label": "Guru",
                                        "value": "Guru"
                                    },
                                    {
                                        "label": "Pilot",
                                        "value": "Pilot"
                                    },
                                    {
                                        "label": "Pengacara",
                                        "value": "Pengacara"
                                    },
                                    {
                                        "label": "Notaris",
                                        "value": "Notaris"
                                    },
                                    {
                                        "label": "Arsitek",
                                        "value": "Arsitek"
                                    },
                                    {
                                        "label": "Akuntan",
                                        "value": "Akuntan"
                                    },
                                    {
                                        "label": "Konsultan",
                                        "value": "Konsultan"
                                    },
                                    {
                                        "label": "Dokter",
                                        "value": "Dokter"
                                    },
                                    {
                                        "label": "Bidan",
                                        "value": "Bidan"
                                    },
                                    {
                                        "label": "Perawat",
                                        "value": "Perawat"
                                    },
                                    {
                                        "label": "Apoteker",
                                        "value": "Apoteker"
                                    },
                                    {
                                        "label": "Psikolog/Psikiater",
                                        "value": "Psikolog/Psikiater"
                                    },
                                    {
                                        "label": "Penyiar Televisi",
                                        "value": "Penyiar Televisi"
                                    },
                                    {
                                        "label": "Penyiar Radio",
                                        "value": "Penyiar Radio"
                                    },
                                    {
                                        "label": "Pelaut",
                                        "value": "Pelaut"
                                    },
                                    {
                                        "label": "Peneliti",
                                        "value": "Peneliti"
                                    },
                                    {
                                        "label": "Sopir",
                                        "value": "Sopir"
                                    },
                                    {
                                        "label": "Pialang",
                                        "value": "Pialang"
                                    },
                                    {
                                        "label": "Paranormal",
                                        "value": "Paranormal"
                                    },
                                    {
                                        "label": "Pedagang",
                                        "value": "Pedagang"
                                    },
                                    {
                                        "label": "Perangkat Desa",
                                        "value": "Perangkat Desa"
                                    },
                                    {
                                        "label": "Kepala Desa",
                                        "value": "Kepala Desa"
                                    },
                                    {
                                        "label": "Biarawati",
                                        "value": "Biarawati"
                                    },
                                    {
                                        "label": "Wiraswasta",
                                        "value": "Wiraswasta"
                                    },
                                    {
                                        "label": "Lainnya",
                                        "value": "Lainnya"
                                    }
                                ]
                            },
                            {
                                "field_key": "pengalaman_kerja",
                                "field_type": "json",
                                "input_name": "Riwayat Pengalaman Kerja",
                                "input_desc": "Riwayat pekerjaan anggota keluarga",
                                "input_type": "json",
                                "rules": "nullable",
                                "is_required": false,
                                "layout_config": {
                                    "width_percentage": 100,
                                    "margin_bottom": 3
                                },
                                "display_conditions": null,
                                "attributes": null,
                                "is_repeatable": true,
                                "json_group_input": [
                                    {
                                        "field_key": "nama_perusahaan",
                                        "field_type": "string",
                                        "input_name": "Nama Perusahaan",
                                        "input_desc": "Nama Perusahaan atau instansi tempat bekerja",
                                        "input_type": "text",
                                        "rules": "required|string|max:255",
                                        "is_required": true,
                                        "layout_config": {
                                            "width_percentage": 100,
                                            "margin_bottom": 3
                                        },
                                        "display_conditions": null,
                                        "attributes": null,
                                        "is_repeatable": false
                                    },
                                    {
                                        "field_key": "jabatan",
                                        "field_type": "string",
                                        "input_name": "Jabatan",
                                        "input_desc": "Jabatan atau posisi saat bekerja",
                                        "input_type": "text",
                                        "rules": "required|string|max:150",
                                        "is_required": true,
                                        "layout_config": {
                                            "width_percentage": 100,
                                            "margin_bottom": 3
                                        },
                                        "display_conditions": null,
                                        "attributes": null,
                                        "is_repeatable": false
                                    },
                                    {
                                        "field_key": "tahun_mulai",
                                        "field_type": "integer",
                                        "input_name": "Tahun Mulai",
                                        "input_desc": "Tahun mulai bekerja di perusahaan tersebut",
                                        "input_type": "number",
                                        "rules": "required",
                                        "is_required": true,
                                        "layout_config": {
                                            "width_percentage": 100,
                                            "margin_bottom": 3
                                        },
                                        "display_conditions": null,
                                        "attributes": null,
                                        "is_repeatable": false
                                    },
                                    {
                                        "field_key": "tahun_selesai",
                                        "field_type": "integer",
                                        "input_name": "Tahun Selesai",
                                        "input_desc": "Tahun selesai bekerja di perusahaan tersebut (isi jika sudah tidak bekerja di sana)",
                                        "input_type": "number",
                                        "rules": "nullable",
                                        "is_required": false,
                                        "layout_config": {
                                            "width_percentage": 100,
                                            "margin_bottom": 3
                                        },
                                        "display_conditions": null,
                                        "attributes": null,
                                        "is_repeatable": false
                                    }
                                ]
                            },
                            {
                                "field_key": "riwayat_pelatihan",
                                "field_type": "json",
                                "input_name": "Riwayat Sertifikasi Keahlian atau Profesi",
                                "input_desc": "Daftar pelatihan atau kursus keahlian yang pernah diikuti",
                                "input_type": "json",
                                "rules": "nullable",
                                "is_required": false,
                                "layout_config": {
                                    "width_percentage": 100,
                                    "margin_bottom": 3
                                },
                                "display_conditions": null,
                                "attributes": null,
                                "is_repeatable": true,
                                "json_group_input": [
                                    {
                                        "field_key": "nama_pelatihan",
                                        "field_type": "string",
                                        "input_name": "Nama Pelatihan",
                                        "input_desc": "Nama resmi pelatihan atau kursus",
                                        "input_type": "text",
                                        "rules": "required|string|max:255",
                                        "is_required": true,
                                        "layout_config": {
                                            "width_percentage": 100,
                                            "margin_bottom": 3
                                        },
                                        "display_conditions": null,
                                        "attributes": null,
                                        "is_repeatable": false
                                    },
                                    {
                                        "field_key": "penyelenggara",
                                        "field_type": "string",
                                        "input_name": "Penyelenggara",
                                        "input_desc": "Lembaga atau instansi penyelenggara",
                                        "input_type": "text",
                                        "rules": "nullable|string|max:255",
                                        "is_required": false,
                                        "layout_config": {
                                            "width_percentage": 100,
                                            "margin_bottom": 3
                                        },
                                        "display_conditions": null,
                                        "attributes": null,
                                        "is_repeatable": false
                                    },
                                    {
                                        "field_key": "tahun",
                                        "field_type": "integer",
                                        "input_name": "Tahun Pelaksanaan",
                                        "input_desc": "Tahun pelaksanaan pelatihan",
                                        "input_type": "number",
                                        "rules": "required|integer|min:1970|max:2026",
                                        "is_required": true,
                                        "layout_config": {
                                            "width_percentage": 100,
                                            "margin_bottom": 3
                                        },
                                        "display_conditions": null,
                                        "attributes": null,
                                        "is_repeatable": false
                                    }
                                ]
                            },
                            {
                                "field_key": "riwayat_sertifikasi",
                                "field_type": "json",
                                "input_name": "Riwayat Sertifikasi",
                                "input_desc": "Daftar sertifikasi resmi yang dimiliki",
                                "input_type": "json",
                                "rules": "nullable",
                                "is_required": false,
                                "layout_config": {
                                    "width_percentage": 100,
                                    "margin_bottom": 3
                                },
                                "display_conditions": null,
                                "attributes": null,
                                "is_repeatable": true,
                                "json_group_input": [
                                    {
                                        "field_key": "nama_sertifikasi",
                                        "field_type": "string",
                                        "input_name": "Nama Sertifikasi",
                                        "input_desc": "Nama sertifikasi sesuai dokumen",
                                        "input_type": "text",
                                        "rules": "required|string|max:255",
                                        "is_required": true,
                                        "layout_config": {
                                            "width_percentage": 100,
                                            "margin_bottom": 3
                                        },
                                        "display_conditions": null,
                                        "attributes": null,
                                        "is_repeatable": false
                                    },
                                    {
                                        "field_key": "lembaga_penerbit",
                                        "field_type": "string",
                                        "input_name": "Lembaga Penerbit",
                                        "input_desc": "Institusi penerbit sertifikasi",
                                        "input_type": "text",
                                        "rules": "nullable|string|max:255",
                                        "is_required": false,
                                        "layout_config": {
                                            "width_percentage": 100,
                                            "margin_bottom": 3
                                        },
                                        "display_conditions": null,
                                        "attributes": null,
                                        "is_repeatable": false
                                    },
                                    {
                                        "field_key": "tahun_terbit",
                                        "field_type": "integer",
                                        "input_name": "Tahun Terbit",
                                        "input_desc": "Tahun sertifikasi diterbitkan",
                                        "input_type": "number",
                                        "rules": "required|integer|min:1970|max:2026",
                                        "is_required": true,
                                        "layout_config": {
                                            "width_percentage": 100,
                                            "margin_bottom": 3
                                        },
                                        "display_conditions": null,
                                        "attributes": null,
                                        "is_repeatable": false
                                    }
                                ]
                            }
                        ]
                    }
                ]
            },
            {
                "category": "Informasi Bangunan",
                "desc_category": "Data fisik dan fungsi bangunan",
                "is_repeatable": false,
                "layout_config": null,
                "display_conditions": null,
                "attributes": null,
                "fields": [
                    {
                        "field_key": "jenis_bangunan",
                        "field_type": "enum",
                        "input_name": "Jenis Bangunan",
                        "input_desc": "Pilih Jenis Bangunan",
                        "input_type": "select",
                        "rules": "required|in:Hunian,Usaha,Fasilitas Umum,Lainnya",
                        "is_required": true,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false,
                        "options": [
                            {
                                "label": "Hunian",
                                "value": "Hunian"
                            },
                            {
                                "label": "Usaha",
                                "value": "Usaha"
                            },
                            {
                                "label": "Fasilitas Umum",
                                "value": "Fasilitas Umum"
                            },
                            {
                                "label": "Lainnya",
                                "value": "Lainnya"
                            }
                        ]
                    },
                    {
                        "field_key": "sub_jenis_bangunan",
                        "field_type": "enum",
                        "input_name": "Sub Jenis Bangunan",
                        "input_desc": "Pilih Sub Jenis Bangunan",
                        "input_type": "select",
                        "rules": "required|string|max:255",
                        "is_required": true,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false,
                        "options": {
                            "Hunian": [
                                {
                                    "label": "Rumah Tinggal",
                                    "value": "Rumah Tinggal"
                                },
                                {
                                    "label": "Kos",
                                    "value": "Kos"
                                },
                                {
                                    "label": "Kontrakan",
                                    "value": "Kontrakan"
                                },
                                {
                                    "label": "Asrama",
                                    "value": "Asrama"
                                },
                                {
                                    "label": "Apartemen",
                                    "value": "Apartemen"
                                },
                                {
                                    "label": "Rumah Susun",
                                    "value": "Rumah Susun"
                                },
                                {
                                    "label": "Ruko Hunian",
                                    "value": "Ruko Hunian"
                                },
                                {
                                    "label": "Lainnya",
                                    "value": "Lainnya"
                                }
                            ],
                            "Usaha": [
                                {
                                    "label": "Toko",
                                    "value": "Toko"
                                },
                                {
                                    "label": "Warung",
                                    "value": "Warung"
                                },
                                {
                                    "label": "Ruko",
                                    "value": "Ruko"
                                },
                                {
                                    "label": "Restoran",
                                    "value": "Restoran"
                                },
                                {
                                    "label": "Cafe",
                                    "value": "Cafe"
                                },
                                {
                                    "label": "Hotel",
                                    "value": "Hotel"
                                },
                                {
                                    "label": "Gudang",
                                    "value": "Gudang"
                                },
                                {
                                    "label": "Workshop",
                                    "value": "Workshop"
                                },
                                {
                                    "label": "Lainnya",
                                    "value": "Lainnya"
                                }
                            ],
                            "Fasilitas Umum": [
                                {
                                    "label": "Masjid",
                                    "value": "Masjid"
                                },
                                {
                                    "label": "Musholla",
                                    "value": "Musholla"
                                },
                                {
                                    "label": "Gereja",
                                    "value": "Gereja"
                                },
                                {
                                    "label": "Pura",
                                    "value": "Pura"
                                },
                                {
                                    "label": "Vihara",
                                    "value": "Vihara"
                                },
                                {
                                    "label": "Rumah Sakit",
                                    "value": "Rumah Sakit"
                                },
                                {
                                    "label": "Klinik",
                                    "value": "Klinik"
                                },
                                {
                                    "label": "Puskesmas",
                                    "value": "Puskesmas"
                                },
                                {
                                    "label": "Sekolah",
                                    "value": "Sekolah"
                                },
                                {
                                    "label": "Perguruan Tinggi",
                                    "value": "Perguruan Tinggi"
                                },
                                {
                                    "label": "Kantor Pemerintah",
                                    "value": "Kantor Pemerintah"
                                },
                                {
                                    "label": "Lainnya",
                                    "value": "Lainnya"
                                }
                            ],
                            "Lainnya": [
                                {
                                    "label": "Lahan Kosong",
                                    "value": "Lahan Kosong"
                                },
                                {
                                    "label": "Bangunan Terbengkalai",
                                    "value": "Bangunan Terbengkalai"
                                },
                                {
                                    "label": "Bangunan Sementara",
                                    "value": "Bangunan Sementara"
                                },
                                {
                                    "label": "Infrastruktur",
                                    "value": "Infrastruktur"
                                },
                                {
                                    "label": "Lainnya",
                                    "value": "Lainnya"
                                }
                            ]
                        }
                    },
                    {
                        "field_key": "status_hunian",
                        "field_type": "enum",
                        "input_name": "Status Hunian",
                        "input_desc": "Status Hunian Bangunan yang ditempati",
                        "input_type": "select",
                        "rules": "nullable|required_if:jenis_bangunan,Hunian",
                        "is_required": true,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false,
                        "options": [
                            {
                                "label": "Dihuni",
                                "value": "Dihuni"
                            },
                            {
                                "label": "Tidak Dihuni",
                                "value": "Tidak Dihuni"
                            }
                        ]
                    },
                    {
                        "field_key": "status_kepemilikan_bangunan",
                        "field_type": "enum",
                        "input_name": "Status Kepemilikan Bangunan",
                        "input_desc": "Status Kepemilikan Bangunan",
                        "input_type": "select",
                        "rules": "required|string|max:255",
                        "is_required": true,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false,
                        "options": [
                            {
                                "label": "Milik Sendiri",
                                "value": "Milik Sendiri"
                            },
                            {
                                "label": "Kontrak/Sewa",
                                "value": "Kontrak/Sewa"
                            },
                            {
                                "label": "Lainnya",
                                "value": "Lainnya"
                            }
                        ]
                    },
                    {
                        "field_key": "nik_kepemilikan_bangunan",
                        "field_type": "string",
                        "input_name": "NIK Kepemilikan Bangunan",
                        "input_desc": "NIK kepemilikan bangunan",
                        "input_type": "text",
                        "rules": "nullable|digits:16",
                        "is_required": false,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    },
                    {
                        "field_key": "nama_kepemilikan_bangunan",
                        "field_type": "string",
                        "input_name": "Nama Kepemilikan Bangunan",
                        "input_desc": "Nama kepemilikan bangunan",
                        "input_type": "text",
                        "rules": "nullable|string|max:255",
                        "is_required": false,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    },
                    {
                        "field_key": "status_kepemilikan_tanah",
                        "field_type": "enum",
                        "input_name": "Status Kepemilikan Lahan/Tanah",
                        "input_desc": "Status kepemilikan Lahan/Tanah",
                        "input_type": "select",
                        "rules": "required",
                        "is_required": true,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false,
                        "options": [
                            {
                                "label": "SHM",
                                "value": "SHM"
                            },
                            {
                                "label": "HGB",
                                "value": "HGB"
                            },
                            {
                                "label": "SKGR",
                                "value": "SKGR"
                            },
                            {
                                "label": "SPT",
                                "value": "SPT"
                            },
                            {
                                "label": "Lainnya",
                                "value": "Lainnya"
                            },
                            {
                                "label": "-",
                                "value": "-"
                            }
                        ]
                    },
                    {
                        "field_key": "imb_pbg",
                        "field_type": "enum",
                        "input_name": "Kepemilikan IMB/PBG",
                        "input_desc": "Apakah bangunan memiliki IMB/PBG?",
                        "input_type": "select",
                        "rules": "required",
                        "is_required": true,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false,
                        "options": [
                            {
                                "label": "Ada",
                                "value": "Ada"
                            },
                            {
                                "label": "Tidak Ada",
                                "value": "Tidak Ada"
                            }
                        ]
                    },
                    {
                        "field_key": "luasan_bangunan",
                        "field_type": "integer",
                        "input_name": "Luasan Bangunan (m²)",
                        "input_desc": "Perkiraan luas bangunan dalam meter persegi",
                        "input_type": "number",
                        "rules": "required|numeric|min:0",
                        "is_required": true,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    },
                    {
                        "field_key": "luasan_tanah",
                        "field_type": "integer",
                        "input_name": "Luasan Tanah (m²)",
                        "input_desc": "Perkiraan luas tanah dalam meter persegi",
                        "input_type": "number",
                        "rules": "required|numeric|min:0",
                        "is_required": true,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    },
                    {
                        "field_key": "daya_listrik",
                        "field_type": "integer",
                        "input_name": "Total Daya Listrik Terpasang (VA)",
                        "input_desc": "Total Daya Listrik yang terpasang (sesuai data PLN)",
                        "input_type": "number",
                        "rules": "required",
                        "is_required": true,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    },
                    {
                        "field_key": "kelayakan_bangunan",
                        "field_type": "enum",
                        "input_name": "Kelayakan Bangunan",
                        "input_desc": "Tingkat kelayakan bangunan untuk dihuni",
                        "input_type": "select",
                        "rules": "nullable",
                        "is_required": false,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false,
                        "options": [
                            {
                                "label": "Layak",
                                "value": "Layak"
                            },
                            {
                                "label": "Tidak Layak",
                                "value": "Tidak Layak"
                            }
                        ]
                    }
                ]
            },
            {
                "category": "Informasi Alamat",
                "desc_category": "Data alamat lengkap",
                "is_repeatable": false,
                "layout_config": null,
                "display_conditions": null,
                "attributes": null,
                "fields": [
                    {
                        "field_key": "rt",
                        "field_type": "string",
                        "input_name": "RT",
                        "input_desc": "Masukkan RT dalam 3 digit, contoh: 004",
                        "input_type": "text",
                        "rules": "required|regex:/^[0-9]{3}$/",
                        "is_required": true,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    },
                    {
                        "field_key": "rw",
                        "field_type": "string",
                        "input_name": "RW",
                        "input_desc": "Masukkan RW dalam 3 digit, contoh: 001",
                        "input_type": "text",
                        "rules": "required|regex:/^[0-9]{3}$/",
                        "is_required": true,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    },
                    {
                        "field_key": "kelurahan",
                        "field_type": "string",
                        "input_name": "Kelurahan",
                        "input_desc": "Nama kelurahan tempat objek berada",
                        "input_type": "text",
                        "rules": "nullable|string|max:150",
                        "is_required": false,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    },
                    {
                        "field_key": "kecamatan",
                        "field_type": "string",
                        "input_name": "Kecamatan",
                        "input_desc": "Nama kecamatan tempat objek berada",
                        "input_type": "text",
                        "rules": "nullable|string|max:150",
                        "is_required": false,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    },
                    {
                        "field_key": "koordinat",
                        "field_type": "string",
                        "input_name": "Koordinat",
                        "input_desc": "Contoh: -0.496,101.451",
                        "input_type": "map",
                        "rules": "required",
                        "is_required": true,
                        "layout_config": {
                            "width_percentage": 100,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    },
                    {
                        "field_key": "alamat_lengkap",
                        "field_type": "string",
                        "input_name": "Alamat Lengkap",
                        "input_desc": "Alamat lengkap lokasi bangunan",
                        "input_type": "textarea",
                        "rules": "required|string|max:255",
                        "is_required": true,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    },
                    {
                        "field_key": "keterangan_alamat",
                        "field_type": "string",
                        "input_name": "Keterangan Alamat Lengkap",
                        "input_desc": "Detail tambahan: Gang, Blok, No, Kavling, dll",
                        "input_type": "textarea",
                        "rules": "nullable|string|max:255",
                        "is_required": false,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    }
                ]
            },
            {
                "category": "Verifikasi Data PBB",
                "desc_category": "Data NOP dan kesesuaian wajib pajak ( Berikan Data NOP Jika Ada )",
                "is_repeatable": false,
                "layout_config": null,
                "display_conditions": null,
                "attributes": null,
                "fields": [
                    {
                        "field_key": "nop",
                        "field_type": "string",
                        "input_name": "Nomor Objek Pajak (NOP)",
                        "input_desc": "Masukkan NOP dari SPPT PBB",
                        "input_type": "text",
                        "rules": "nullable|string|max:50",
                        "is_required": false,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    },
                    {
                        "field_key": "nama_wp",
                        "field_type": "string",
                        "input_name": "Nama Wajib Pajak",
                        "input_desc": "Nama wajib pajak sesuai SPPT",
                        "input_type": "text",
                        "rules": "nullable|required_with:nop|string|max:255",
                        "is_required": true,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    },
                    {
                        "field_key": "keterangan_nop",
                        "field_type": "string",
                        "input_name": "Keterangan NOP",
                        "input_desc": "Keterangan NOP Terkait Pengamatan Surveyor",
                        "input_type": "textarea",
                        "rules": "nullable|string|max:255",
                        "is_required": false,
                        "layout_config": {
                            "width_percentage": 100,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    }
                ]
            },
            {
                "category": "Verifikasi Data PDAM",
                "desc_category": "Data pelanggan sambungan air ( Berikan Data Jika menggunakan PDAM, jika tidak automatis non-perpipaan )",
                "is_repeatable": false,
                "layout_config": null,
                "display_conditions": null,
                "attributes": null,
                "fields": [
                    {
                        "field_key": "nomor_pelanggan_pdam",
                        "field_type": "string",
                        "input_name": "Nomor Pelanggan PDAM",
                        "input_desc": "Nomor pelanggan PDAM",
                        "input_type": "text",
                        "rules": "nullable|string|max:50",
                        "is_required": false,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    },
                    {
                        "field_key": "nama_pemilik_sambungan",
                        "field_type": "string",
                        "input_name": "Nama Pemilik Sambungan PDAM",
                        "input_desc": null,
                        "input_type": "text",
                        "rules": "nullable|required_with:nomor_pelanggan_pdam|string|max:255",
                        "is_required": true,
                        "layout_config": {
                            "width_percentage": 50,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    }
                ]
            },
            {
                "category": "Verifikasi Surveyor",
                "desc_category": "Dokumentasi Surveyor",
                "is_repeatable": false,
                "layout_config": null,
                "display_conditions": null,
                "attributes": null,
                "fields": [
                    {
                        "field_key": "nama_responden",
                        "field_type": "string",
                        "input_name": "Nama Lengkap Responden ( Penanggung Jawab Terhadap Data Yang Diberikan ke surveyor ) ",
                        "input_desc": "Nama Responden",
                        "input_type": "text",
                        "rules": "required",
                        "is_required": true,
                        "layout_config": {
                            "width_percentage": 100,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    },
                    {
                        "field_key": "foto_bersama_responden",
                        "field_type": "file",
                        "input_name": "Foto Bersama Responden",
                        "input_desc": "Ambil foto Bersama Responden langsung dari kamera perangkat Anda",
                        "input_type": "photo",
                        "rules": "required|image|max:5120",
                        "is_required": true,
                        "layout_config": {
                            "width_percentage": 100,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    },
                    {
                        "field_key": "foto_bangunan_tampak_depan",
                        "field_type": "file",
                        "input_name": "Foto Bangunan Tampak Depan",
                        "input_desc": "Ambil foto Bangunan Tampak Depan langsung dari kamera perangkat Anda",
                        "input_type": "photo",
                        "rules": "required|image|max:5120",
                        "is_required": true,
                        "layout_config": {
                            "width_percentage": 100,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    },
                    {
                        "field_key": "keluhan_warga",
                        "field_type": "string",
                        "input_name": "Keluhan / Masukan Warga",
                        "input_desc": "Keluhan / Masukan Warga",
                        "input_type": "textarea",
                        "rules": "nullable|string|max:255",
                        "is_required": false,
                        "layout_config": {
                            "width_percentage": 100,
                            "margin_bottom": 3
                        },
                        "display_conditions": null,
                        "attributes": null,
                        "is_repeatable": false
                    }
                ]
            }
        ],
        "form_input_count": 56,
        "logs": []
    },
    "meta": {
        "timestamp": "2026-07-06T13:45:00.846932Z",
        "request_id": "req-993f0c89-985f-418b-8af7-4fe6e6e12eb3"
    }
}