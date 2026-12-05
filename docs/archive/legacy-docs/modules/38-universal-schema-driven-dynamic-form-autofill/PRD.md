# 📑 PRD Modul 38 — Universal Schema-Driven Dynamic Form Auto-Fill Architecture (Starter Kit Ready)

> **Versi**: 1.0.0  
> **Status**: Proposed / Ready for Review  
> **Tanggal**: 19 Oktober 2026  
> **Target Environment**: Local Only (`app()->environment('local')`)  
> **Tipe Sistem**: Starter Kit Boilerplate / Universal Dynamic Form Engine  
> **Aplikasi Referensi**: SELARAS Pekanbaru & Proyek Turunan Masa Depan  

---

## 1. Executive Summary & Latar Belakang

### 1.1 Visi Menjadi "Starter Kit Boilerplate"
Sistem ini dirancang tidak hanya untuk melayani satu aplikasi tunggal (seperti SELARAS Pekanbaru), melainkan ditargetkan bertransformasi menjadi **Website Starter / Application Boilerplate** kelas enterprise berbasis **Laravel + Livewire + Dinamis Form Engine**.

Sebagai sebuah *starter kit*, kode inti (*core engine*) wajib memenuhi prinsip-prinsip arsitektur:
1. **Zero Hardcoded Domain Logic**: Tidak boleh ada string, field name, kategori layanan, nilai enum bisnis, atau nama wilayah spesifik yang tertulis paten (*hardcoded*) di dalam Trait atau Service universal.
2. **100% Schema-Driven**: Seluruh perilaku form, aturan validasi, pengisian otomatis (*auto-fill*), hingga hubungan ketergantungan antar-field (*cross-field conditions*) harus sepenuhnya bersumber dari **Skema Database / Seeder** (`Form`, `FormSection`, `FormField`, `options`, `rules`, dan `layout_config`).
3. **Pluggable & Extensible**: Developer baru yang memanfaatkan starter kit ini untuk membuat modul perizinan, reservasi klinik, pendaftaran event, atau perpajakan harus dapat membuat formulir baru hanya lewat **Seeder / Admin Form Builder** tanpa perlu memodifikasi kode PHP di Trait inti.

### 1.2 Evaluasi Kritis Kondisi Saat Ini (Problem Statement)
Pada implementasi sebelumnya (misalnya di [WithFormDinamisAutoFill.php](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Traits/DinamisForm/WithFormDinamisAutoFill.php) dan [DynamicFormAutoFillService.php](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Services/DinamisForm/DynamicFormAutoFillService.php)), terdapat beberapa *anti-pattern* yang menghambat tujuan starter kit:

```php
// CONTOH ANTI-PATTERN YANG HARUS DIELIMINASI:
if (($this->kategori_layanan ?? null) === 'Perpipaan') { ... } // ❌ Terikat domain perpipaan
if (! empty($this->isR2Selected)) { ... }                       // ❌ Terikat kode tarif R2
if (isset($this->formdata['persetujuan_pemilik_rumah'])) { ... } // ❌ Terikat field key spesifik
if (! empty($this->isL2t2) || isset($this->formdata['persetujuan_pengingat_lltt'])) { ... } // ❌
$kec = ['Sukajadi', 'Senapelan', ...];                         // ❌ Hardcoded nama kecamatan
const PEKANBARU_LAT = 0.5071;                                  // ❌ Hardcoded koordinat kota
```

**Dampak Negatif**:
1. **Kerapuhan Portabilitas (Brittle Portability)**: Jika starter kit digunakan oleh instansi di luar Pekanbaru atau untuk jenis layanan non-sanitasi, auto-fill akan mengisi data palsu yang tidak relevan atau bahkan menyebabkan *error validation*.
2. **Pelanggaran Open/Closed Principle**: Setiap ada field baru yang memiliki aturan bisnis kondisional, developer terpaksa menambah blok `if (...)` baru di dalam Trait universal.
3. **Desinkronisasi Hierarki Layanan**: Pemilihan sub-layanan sebelumnya mencari kata `"R2"` atau `"Dalam Kota"` secara eksplisit, bukan membaca relasi model pohon (*tree hierarchy*) secara generik.

---

## 2. Tujuan & Sasaran Arsitektur (Goals & Objectives)

| Sasaran Arsitektur | Kriteria Keberhasilan |
|---|---|
| **Zero Static Logic in Core** | 0% referensi string domain-spesifik (`Perpipaan`, `R2`, `L2T2`, `Sukajadi`, field key tertentu) di dalam `WithFormDinamisAutoFill` dan `DynamicFormAutoFillService`. |
| **Declarative Seeder/Schema Configuration** | Pengembang dapat menentukan preferensi auto-fill langsung di seeder atau database via `layout_config['autofill']` atau `FormField::$rules`. |
| **Rule-Inferred Fallback (Zero Config)** | Jika seeder tidak memiliki konfigurasi autofill khusus, engine mampu menganalisis Laravel Validation Rules (`min`, `max`, `digits`, `in`, `accepted`, `date`, `numeric`) dan struktur `options` untuk menghasilkan data valid 100%. |
| **Affirmative Consent Resolver** | Kolom persetujuan/izin/kebijakan secara otomatis memilih opsi afirmasi (*Yes/Agree/Aktif*) berbasis kamus kata kunci di konfigurasi aplikasi (`config/dinamis-form.php`), bukan hardcoded key. |
| **Generic Hierarchical Traversal** | Pemilihan Parent Service -> Child Sub-Services berjalan secara generik berdasarkan metadata hierarki (`is_default`, `ordering`, atau first active child) tanpa memandang nama layanan. |
| **Component Lifecycle Hooks** | Logika bisnis yang memang spesifik milik komponen tertentu (misal: validasi khusus `Booking/Index.php`) dipindahkan ke *Component Hook* (`hookAfterAutoFill()`), menjaga Trait tetap steril. |
| **App-Level Config File** | Disediakan file konfigurasi resmi `config/dinamis-form.php` untuk mengatur default locale, pusat koordinat peta default, batas rekursi, dan kamus afirmasi. |

---

## 3. Desain Konseptual & Pola Arsitektur

### 3.1 Alur Pemrosesan Auto-Fill Universal

```mermaid
graph TD
    A[Trigger: autoFillBooking / autoFillAll] --> B{Validasi Env: app()->environment('local')}
    B -- No --> C[Aborted: Keamanan Production]
    B -- Yes --> D[Eksekusi Hook Komponen: hookBeforeAutoFill]
    
    D --> E[Generic Hierarchy Resolver]
    E -->|Traverse Tree| F[Select Default / Preferred Category & Service via Schema Ordering]
    F -->|Detect Children| G[Select Default Sub-Service via is_default or ordering]
    
    G --> H[Load Form Schema from Form/FormSection/FormField]
    H --> I[Schema-Driven Field Generator Loop]
    
    I --> J{Ada layout_config.autofill?}
    J -- Yes --> K[Gunakan Custom Generator / Preset / Range dari Seeder]
    J -- No --> L[Inferensi dari Validation Rules & Input Type]
    
    L --> M[Rule Parser: min, max, digits, in, accepted, regex]
    M --> N[Intelligent Enum/Select Affirmative Picker]
    
    K --> O[Merge into Formdata]
    N --> O
    
    O --> P[Cross-Field Condition Satisfier: custom_conditions]
    P --> Q[Eksekusi Hook Komponen: hookAfterAutoFill]
    Q --> R[Auto-Save Draft & Livewire / Alpine Reactive Dispatch]
```

---

## 4. Spesifikasi Teknis Detil

### 4.1 File Konfigurasi Baru: `config/dinamis-form.php`
Untuk memisahkan konfigurasi aplikasi dari logika service:

```php
<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Universal Dynamic Form Engine Configuration
    |--------------------------------------------------------------------------
    */
    'autofill' => [
        // Hanya diizinkan di lingkungan lokal
        'enabled' => env('APP_ENV') === 'local',

        // Faker Locale standar
        'faker_locale' => env('STARTER_FAKER_LOCALE', 'id_ID'),

        // Koordinat default peta jika field bertipe map/koordinat
        'default_coordinates' => [
            'latitude' => (float) env('STARTER_DEFAULT_LAT', 0.5071),
            'longitude' => (float) env('STARTER_DEFAULT_LNG', 101.4478),
            'radius_offset' => 0.03, // Sebaran titik acak (+/- ~3km)
        ],

        // Kata kunci opsi yang dianggap persetujuan / afirmasi positif
        // Digunakan agar auto-fill otomatis meloloskan syarat persetujuan form
        'affirmative_keywords' => [
            'ya', 'yes', 'setuju', 'agree', 'bersedia', 'ada', 'aktif', 
            'active', 'izinkan', 'allow', 'true', '1', 'sendiri', 'milik sendiri'
        ],

        // Batas maksimal rekursi struktur bersarang (nested JSON repeater)
        'max_recursion_depth' => 8,
    ],

    // Provider wilayah / geocoding generik (opsional jika modul wilayah terpasang)
    'wilayah_provider' => \App\Services\Wilayah\PekanbaruWilayahService::class,
];
```

---

### 4.2 Spesifikasi Seeder: Deklarasi `autofill` pada `FormField`
Developer yang membangun formulir baru dapat mendeklarasikan opsi auto-fill langsung di array seeder field:

```php
// CONTOH DEKLARASI GENERIK DI SEEDER:
[
    'field_key' => 'jumlah_anggota_keluarga',
    'input_name' => 'Jumlah Anggota Keluarga',
    'input_type' => 'number',
    'rules' => 'required|numeric|min:1|max:5',
    'layout_config' => [
        'class' => 'col-12 col-md-6 mb-2',
        // Konfigurasi autofill deklaratif (opsional, jika ingin override):
        'autofill' => [
            'range' => [2, 4], // Override batasan nilai dummy
        ],
    ],
],
[
    'field_key' => 'status_kepemilikan',
    'input_name' => 'Status Kepemilikan Bangunan',
    'input_type' => 'select',
    'rules' => 'required',
    'options' => [
        ['label' => 'Milik Sendiri', 'value' => 'Milik Sendiri'],
        ['label' => 'Kontrak/Sewa', 'value' => 'Kontrak/Sewa'],
    ],
    'layout_config' => [
        'autofill' => [
            'preferred_value' => 'Milik Sendiri', // Memilih opsi paling aman
        ],
    ],
],
```

---

### 4.3 Spesifikasi Rule Parser Engine (`DynamicFormAutoFillService`)
Service tidak boleh menebak-nebak tipe data dari nama field bahasa Indonesia/Inggris secara kaku, melainkan membedah aturan validasi Laravel (`$field->rules`):

| Aturan Laravel (`rules`) | Penanganan oleh Auto-Fill Engine |
|---|---|
| `digits:N` atau `digits_between:A,B` | Menghasilkan string angka acak tepat $N$ digit (misal NIK 16 digit, RT 3 digit). |
| `numeric|min:A|max:B` | Menghasilkan bilangan acak antara $A$ dan $B$. Jika tidak ada batas, default $1$ s/d $5$. |
| `in:foo,bar,baz` | Mengambil salah satu nilai secara acak dari kumpulan whitelist `in`. |
| `accepted` atau `boolean` | Menghasilkan nilai `true` / `1`. |
| `date|before_or_equal:today` | Menghasilkan tanggal masa lalu yang valid (misal: kurun waktu 1–5 tahun terakhir). |
| `date|after_or_equal:today` | Menghasilkan tanggal masa depan (misal: H+1 s/d H+7). |
| `email` | Menghasilkan format email valid unik via Faker. |
| `regex:...` | Menghasilkan nilai string yang lolos pola regex sederhana atau fallback string aman. |

---

### 4.4 Resolusi Cerdas untuk Field Bertipe `select`, `radio`, & `checkbox`

Ketika sebuah field memiliki opsi (`options` / `data_select`), pemilihan nilai dummy dilakukan dengan urutan prioritas:
1. **Prioritas 1: Deklarasi Eksplisit Seeder**: Cek `layout_config['autofill']['preferred_value']`. Jika ada, gunakan nilai tersebut.
2. **Prioritas 2: Analisis Afirmasi (Smart Consent Resolution)**:  
   Jika opsi mengandung kata kunci di `config('dinamis-form.autofill.affirmative_keywords')` (seperti *Ya, Setuju, Bersedia, Milik Sendiri*), otomatis pilih opsi tersebut. Hal ini menjamin:
   - Form yang menuntut persetujuan syarat & ketentuan tidak akan gagal validasi.
   - Pilihan kepemilikan memilih opsi primer yang tidak memicu syarat dokumen rumit.
3. **Prioritas 3: Filter Ketergantungan (`custom_conditions`)**:  
   Jika field menjadi target kondisi field lain, pilih opsi yang membuat field anak tidak menjadi konflik.
4. **Prioritas 4: Acak Aman (Random Whitelist)**:  
   Jika tidak ada aturan khusus, ambil satu opsi valid dari daftar pilihan.

---

### 4.5 Hierarki Layanan & Sub-Layanan Generik (*Generic Tree Traversal*)

Pada modul yang memiliki konsep Layanan Induk -> Layanan Anak -> Sub-Layanan (seperti `LlttService` atau model kategori lain di starter kit), penentuan layanan default dilakukan secara generik:

```php
// Generic Traversal Pattern (Tanpa string 'Perpipaan' / 'R2'):
if (! empty($this->hasSubServices) && empty($this->sub_jenis_layanan) && ! empty($this->subServices)) {
    // 1. Cari sub-layanan yang ditandai sebagai default (is_default = true)
    $selectedSub = collect($this->subServices)->firstWhere('is_default', true)
        // 2. Atau sub-layanan pertama yang aktif dan tidak membutuhkan dokumen persyaratan khusus
        ?? collect($this->subServices)->first(function ($s) {
            $hasSpecialDocRequirement = (bool) ($s->requires_special_doc ?? false);
            return ! $hasSpecialDocRequirement;
        })
        // 3. Fallback: Sub-layanan pertama
        ?? collect($this->subServices)->first();

    if ($selectedSub) {
        $this->selectSubService($selectedSub->id ?? $selectedSub['id']);
    }
}
```

---

### 4.6 Pola Lifecycle Hook pada Komponen Livewire

Trait `WithFormDinamisAutoFill` dibersihkan total dari seluruh kode yang berbau bisnis spesifik. Sebagai gantinya, Trait menyediakan titik ekstensi (*hooks*):

```php
// Di dalam WithFormDinamisAutoFill.php:
public function autoFillBooking(bool $submitImmediately = false): void
{
    if (! DynamicFormAutoFillService::isAllowed()) {
        return;
    }

    // 1. Hook pra-pengisian
    if (method_exists($this, 'hookBeforeAutoFill')) {
        $this->hookBeforeAutoFill();
    }

    // 2. Navigasi generik kategori & layanan (Hierarki berbasis ordering / default)
    $this->resolveGenericServiceSelection();

    // 3. Navigasi generik sub-layanan
    $this->resolveGenericSubServiceSelection();

    // 4. Pengisian skema dinamis murni berbasis rules & seeder metadata
    $schema = $this->selectedServiceSchema ?? [];
    if (! empty($schema)) {
        $faker = DynamicFormAutoFillService::getFaker();
        $this->formdata = DynamicFormAutoFillService::fillPublicBooking($schema, $this->formdata ?? [], $faker);
    }

    // 5. Hook pasca-pengisian (Untuk penyesuaian khusus milik komponen bersangkutan)
    if (method_exists($this, 'hookAfterAutoFill')) {
        $this->hookAfterAutoFill();
    }

    // 6. Sinkronisasi Livewire & Event UI
    $this->afterAutoFillDispatches('Formulir berhasil diisi data dummy.');

    if ($submitImmediately) {
        $this->triggerFormSubmit();
    }
}
```

---

### 4.7 Generator Media Dummy Dinamis Berbasis Skema (`database/data/`)

Untuk mendukung pengujian formulir yang memiliki input berkas dokumen (`type: file`) dan foto kamera (`type: camera` / `type: photo`), sistem menerapkan prinsip **100% Schema-Driven** tanpa hardcoding nama berkas domain tertentu (seperti `sample_foto_...`):

1. **Konvensi Penamaan Dinamis Berbasis Field (`dummy_{$field_key}.{$ext}`)**:
   - Berkas dummy diberi nama secara otomatis mengikuti kunci field: `dummy_{$fieldName}.{$ext}` (contoh: `dummy_foto_tangki_septik.jpg`, `dummy_bukti_dukung_r1.pdf`, `dummy_foto_identitas.png`).
   - Ekstensi (`.jpg`, `.png`, `.pdf`) dideteksi secara cerdas dari kombinasi `rules` (misal `mimes:pdf` -> `.pdf`, `image`/`png` -> `.png`) dan tipe input (`camera`/`photo` -> `.jpg`).

2. **Visual Dinamis Unik per Field (PHP GD 800x600 px)**:
   - Warna aksen dan background kartu dipilih secara deterministik melalui fungsi hash `crc32($fieldKey)` sehingga setiap field media memiliki identitas visual dan tema warna yang berbeda.
   - Judul, badge label, dan deskripsi pada gambar dirender langsung dari skema input (`label`, `input_name`, `input_desc`, `placeholder`).
   - Dilengkapi crosshair kamera simulasi, grid teknis, metadata timestamp, dan status verifikasi.

3. **Dokumen Dinamis PDF 1.4 Murni**:
   - Dihasilkan secara langsung (stream binary PDF 1.4 murni) dengan mencantumkan nama field skema, nomor dokumen dummy, tanggal terbit, dan status validasi.

4. **Pemindaian Otomatis Database Schema & On-The-Fly**:
   - **On-the-fly generation**: Jika formulir baru dibuat atau field baru ditemukan saat auto-fill dipanggil, sistem langsung men-generate berkas dummy untuk field tersebut seketika.
   - **Bulk generation**: Memindai seluruh `FormField` dan `form_schema` pada tabel layanan melalui `DynamicFormDummyMediaService::generateForAllDatabaseSchemas()`.

5. **Symlink Otomatis Web Asset**:
   - Direktori `database/data/` disymlink secara otomatis ke `public/database/data/` sehingga browser dapat merender preview berkas dan thumbnail gambar tanpa hambatan permission.

6. **Dukungan Base64 Data URI untuk Kamera Alpine.js**:
   - Untuk input bertipe `camera` / `photo`, auto-fill menyediakan Base64 Data URI sehingga frame kamera pada komponen dinamis langsung menampilkan foto tanpa perlu menunggu request jaringan.

7. **Integrasi Spatie MediaLibrary**:
   - Saat formulir dikonfirmasi (`confirmAndSubmit`), service unggahan membaca berkas dari `database/data/` dan mendaftarkannya ke koleksi MediaLibrary menggunakan `->preservingOriginal()`. Berkas sumber template tetap utuh dan aman untuk pengujian berikutnya.

8. **Artisan Command & Seeder Terintegrasi**:
   - `php artisan dinamis-form:generate-dummy-media`: Memvalidasi atau meregenerasi seluruh berkas dummy skema kapan saja (`--force` untuk recreate).
   - Terpanggil otomatis pada master seeder `LlttFormSeeder`.


**Di mana logika khusus SELARAS diletakkan?**  
Bukan di Trait universal, melainkan di [Index.php](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Public/Booking/Index.php):
```php
// Di app/Livewire/Public/Booking/Index.php:
public function hookAfterAutoFill(): void
{
    // Penyesuaian wilayah spesifik SELARAS (sinkronisasi kecamatan & kelurahan)
    if ($this->kategori_layanan === 'Perpipaan') {
        $this->formdata['alamat_kelurahan'] = 'Kampung Tengah';
        $this->formdata['alamat_kecamatan'] = 'Sukajadi';
        $this->syncKecamatanFromKelurahan('Kampung Tengah');
    }
    
    // Penyesuaian batas R2 spesifik SELARAS
    if ($this->isR2Selected) {
        $this->formdata['jumlah_anggota_keluarga'] = (string) mt_rand(2, 4);
        $this->checkR2Mismatch();
    }
}
```
Dengan arsitektur ini:
- Jika seseorang menyalin Trait `WithFormDinamisAutoFill` dan `DynamicFormAutoFillService` ke proyek lain (misal: sistem pendaftaran universitas atau perizinan gedung), kodenya **langsung jalan tanpa modifikasi**!

---

## 5. Matriks Perbandingan: Desain Lama vs Desain Baru

| Aspek | Desain Lama (Sebelum PRD 38) | Desain Baru (PRD 38 — Starter Kit Ready) |
|---|---|---|
| **Lokasi Konfigurasi Auto-Fill** | Di-hardcode di dalam blok `if` pada Trait universal. | Dideklarasikan di Seeder (`layout_config['autofill']`), `FormField::$rules`, atau `config/dinamis-form.php`. |
| **Ketergantungan Domain** | Bergantung pada kata `Perpipaan`, `R2`, `Penyedotan Kakus`, `L2T2`. | 100% Agnostik Domain. Trait tidak mengenal nama layanan apa pun. |
| **Pilihan Opsi Persetujuan** | Hardcoded cek pada field `persetujuan_pemilik_rumah` dan `persetujuan_pengingat_lltt`. | Menggunakan *Affirmative Keywords Dictionary* yang menganalisis opsi kata 'Ya/Setuju' secara dinamis. |
| **Penentuan Nilai Angka** | `mt_rand(1, 5)` acak buta tanpa membaca batasan validasi. | Rule Parser membaca `min:A|max:B` atau `range` dari seeder. |
| **Koordinat Peta** | Hardcoded Lat/Lng Pekanbaru di dalam service. | Diambil dari `config('dinamis-form.autofill.default_coordinates')` yang dapat di-override per `.env`. |
| **Ekstensi Bisnis Lokal** | Memodifikasi file Trait universal (pelanggaran OCP). | Menggunakan lifecycle hooks (`hookBeforeAutoFill`, `hookAfterAutoFill`) pada komponen Livewire terkait. |

---

## 6. Rencana Implementasi Bertahap (Roadmap)

### Fase 1: Fondasi Konfigurasi & Rule Parser Service
- [ ] Buat file konfigurasi [config/dinamis-form.php](file:///Users/rasyidabdulhalim/Herd/SELARAS/config/dinamis-form.php).
- [ ] Buat kelas parser aturan validasi [DynamicFormRuleParser.php](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Services/DinamisForm/DynamicFormRuleParser.php).
- [ ] Refactor [DynamicFormAutoFillService.php](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Services/DinamisForm/DynamicFormAutoFillService.php) agar menggunakan Rule Parser dan konfigurasi dinamis.

### Fase 2: Pembersihan Trait Universal
- [ ] Refactor [WithFormDinamisAutoFill.php](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Traits/DinamisForm/WithFormDinamisAutoFill.php):
  - Hapus seluruh pengecekan hardcoded `Perpipaan`, `isR2Selected`, `persetujuan_pemilik_rumah`, dan `isL2t2`.
  - Implementasikan generic hierarchy navigation (`is_default`, ordering, child count).
  - Tambahkan lifecycle hooks: `hookBeforeAutoFill()` dan `hookAfterAutoFill()`.

### Fase 3: Integrasi Hook pada Komponen Aplikasi
- [ ] Terapkan `hookAfterAutoFill()` pada [Booking/Index.php](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Public/Booking/Index.php) untuk menjaga aturan khusus SELARAS (sinkronisasi wilayah Sukajadi & batas hunian R2) tetap terisolasi di komponen terkait.
- [ ] Tambahkan metadata `autofill` pada Seeder [SambunganBaruSeeder.php](file:///Users/rasyidabdulhalim/Herd/SELARAS/database/seeders/Selaras/Perpipaan/SambunganBaruSeeder.php) sebagai contoh implementasi deklaratif.

### Fase 4: Pengujian & Verifikasi Kompatibilitas
- [ ] Uji pengisian form publik SELARAS (*Perpipaan & Non-Perpipaan*).
- [ ] Uji submission instan (`autoFillBooking(true)`).
- [ ] Uji skema form kustom baru tanpa hook khusus untuk memverifikasi kemampuan starter kit mandiri.

---

## 7. Skenario Pengujian (Test Scenarios & Acceptance Criteria)

| ID | Skenario Pengujian | Hasil yang Diharapkan |
|---|---|---|
| **ST-01** | Buka form pendaftaran publik tanpa memilih apa pun, klik **"Isi Form Saja"** | Kategori default, layanan default, dan sub-layanan default terpilih secara hierarkis tanpa error; semua field terisi data dummy valid. |
| **ST-02** | Pengujian pada form dinamis umum (`/form/{slug}`) dengan field select izin/persetujuan | Opsi persetujuan otomatis memilih nilai positif ("Ya / Setuju") dan lolos validasi `required`. |
| **ST-03** | Pengujian field number dengan rule `min:10|max:50` | Nilai dummy yang dihasilkan selalu berada dalam rentang integer 10 s/d 50. |
| **ST-04** | Pengujian field digits dengan rule `digits:16` | Nilai dummy yang dihasilkan selalu berupa string angka 16 digit. |
| **ST-05** | Pengujian isolasi starter kit: Hapus semua referensi domain di trait | Trait dapat diimpor ke form apa pun dan tetap berfungsi secara independen. |
| **ST-06** | Eksekusi tombol **"Isi & Langsung Ajukan"** pada pendaftaran Sambungan Baru | Form lolos seluruh validasi dinamis dan modal pratinjau konfirmasi berhasil muncul. |

---

## 8. Kesimpulan & Rekomendasi
Transformasi ini menyelesaikan masalah jangka panjang pada arsitektur form SELARAS:
1. Menghilangkan ketergantungan statis yang kaku.
2. Membuka jalan agar codebase SELARAS dapat dijadikan **Starter Template** resmi untuk proyek-proyek aplikasi dinamis berikutnya.
3. Memberikan developer kendali penuh melalui deklarasi seeder atau hook komponen tanpa merusak engine inti.
