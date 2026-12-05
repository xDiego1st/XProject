# 📑 PRD Modul 31 — Dynamic Form Universal Auto-Fill Dummy (Local Dev Only)

> **Versi**: 1.0.0  
> **Status**: Ready for Implementation  
> **Tanggal**: 20 September 2026  
> **Target Environment**: Local Only (`app()->environment('local')`)  
> **Aplikasi**: SELARAS Pekanbaru (*Sistem Elektronik Layanan Air Limbah dan Sanitasi Berkelanjutan*)  

---

## 1. Executive Summary & Problem Statement

### 1.1 Latar Belakang
Pada sistem **SELARAS Pekanbaru**, seluruh modul layanan publik dan operasional UPT PAL memanfaatkan arsitektur **Form Dinamis** (*DinamisForm*). Formulir ini digunakan di berbagai titik krusial:
1. **Portal Publik Pemohon (`/booking` & `/layanan/*`)**: Pendaftaran sambungan rumah baru, perbaikan pipa tersumbat, penyedotan terjadwal/tidak terjadwal (LT3), dan pembuangan air limbah.
2. **Halaman Form Dinamis Generik (`/form/{slug}`)**: Formulir kustom per jenis layanan (`FormAnswer`).
3. **Admin Form Schema Builder (`/system/dinamis-form/layanan/{id}/form`)**: Pengaturan skema pertanyaan, seksi, repeater, dan *live preview*.
4. **Modal Pratinjau Form Layanan (`ServiceFormPreviewModal`)**: Pratinjau skema form sebelum disimpan atau diaktifkan.
5. **Manajemen Pengguna & Profil Akun (`UserFormModal`, `PageSetProfile`)**: Kelengkapan data identitas dan keamanan.

### 1.2 Masalah Saat Ini (Problem Statement)
1. **Beban Pengujian Manual yang Sangat Melelahkan**:  
   Setiap kali pengembang atau QA ingin menguji alur pengajuan layanan (seperti siklus SPK, penugasan armada, notifikasi, hingga manifest), penguji harus mengetik secara manual puluhan *field* (NIK 16 digit, Nama, No WA, Alamat, Pilihan Selectbox, Koordinat Peta, Repeater Anggota/Detail Limbah, dll). Proses ini memakan waktu 3–5 menit per pengajuan dan sangat menghambat kecepatan pengembangan.
2. **Error `autoFillSection not found on component`**:  
   Pada komponen blade `resources/views/components/custom/forms/dinamis-form.blade.php`, terdapat tombol pemicu:
   ```blade
   <button type="button" class="df-sec-autofill" wire:click="autoFillSection('{{ $sectionSlug }}')">
   ```
   Ketika komponen Livewire induk (misalnya `ServiceSchemaBuilder`, `ServiceFormPreviewModal`, atau form publik) merender komponen blade ini tanpa memiliki method `autoFillSection`, Livewire melempar *fatal exception*:  
   `Unable to call component method. Public method [autoFillSection] not found on component`.
3. **Keterbatasan Dukungan Struktur Bertingkat (*Nested-Nested-Nested*)**:  
   Implementasi `autoFillNested` yang lama pada trait `WithFormDinamis` bersifat *hardcoded* (hanya mengecek `nama` dan `nik` pada row pertama). Trait tidak mampu menangani struktur data hierarkis dinamis seperti:
   - Seksi Berulang (*Repeatable Section*) `formdata[seksi][row][field]`
   - Repeater JSON Tingkat 1 `formdata[seksi][repeater_json][row][subfield]`
   - Nested Repeater Tingkat 2 & 3 `formdata[seksi][row][repeater][row][sub_repeater][row][child_field]`
   - Pemilihan opsi acak valid untuk Radio / Select / Checkbox
   - Pengisian koordinat Latitude & Longitude valid wilayah Kota Pekanbaru untuk Field Peta (*Map Picker*).
4. **Keamanan Lingkungan (*Environment Safety*)**:  
   Fitur auto-fill dummy data wajib **100% terkunci hanya untuk lingkungan `local`** (`app()->environment('local')`). Di lingkungan *staging* dan *production*, seluruh tombol, listener, dan fungsi backend tidak boleh dapat diakses sama sekali.

---

## 2. Tujuan & Sasaran (Goals & Objectives)

| Sasaran | Metrik Keberhasilan |
|---|---|
| **Zero Error Livewire** | Tidak ada lagi error `Method not found: autoFillSection` di komponen mana pun yang merender Form Dinamis. |
| **Dukungan Struktur Bersarang Penuh (*Deep Nested*)** | Mampu mengisi data dummy secara rekursif hingga kedalaman *N-level* (Seksi Berulang -> JSON Repeater -> Nested Repeater -> Field Daun). |
| **Fitur "Isi & Langsung Ajukan"** | Tersedia tombol 1-klik untuk mengisi seluruh formulir sekaligus (*All Sections*) dan langsung mengirimkan permohonan secara otomatis di lingkungan `local`. |
| **Data Realistis Berbasis Standar Indonesia & Pekanbaru** | NIK 16 digit valid, No HP Indonesia (0812...), koordinat GPS di wilayah Pekanbaru (`0.5071, 101.4478`), dan opsi dropdown yang valid sesuai skema. |
| **Environment Guard Ketat** | Hanya aktif jika `app()->environment('local')`. Tidak ada celah di `production` / `staging`. |

---

## 3. Analisis Arsitektur Hirarki Form Dinamis (*Nested Nested Nested*)

Arsitektur Form Dinamis pada sistem SELARAS memiliki 6 tingkatan struktur data:

```mermaid
graph TD
    A[Form Schema] --> B[Section 1: Non-Repeatable]
    A --> C[Section 2: Repeatable is_repeatable=true]
    
    B --> D[Primitive Fields: text, number, email, date, select]
    B --> E[Map Picker Field: lat, lng, address]
    B --> F[JSON Field: Repeater Level 1]
    
    F --> G[Subfield 1: text / select]
    F --> H[Subfield 2: Nested JSON Repeater Level 2]
    
    H --> I[Deep Field: text / number / date Level 3]
    
    C --> J[Row 0: Fields Set]
    C --> K[Row 1: Fields Set]
    J --> L[Nested JSON Repeater in Repeatable Section]
```

### 3.1 Matriks Tipe Field & Strategi Nilai Dummy

| Tipe Field (`input_type`) | Identifikasi Kunci / Tipe | Format Dummy yang Dihasilkan (Faker `id_ID`) |
|---|---|---|
| **NIK / No KTP** | `nik`, `no_ktp`, `identitas` | `1471` (Kode Pekanbaru) + Tanggal Lahir + 4 digit acak (16 digit angka) |
| **No KK** | `kk`, `no_kk`, `kartu_keluarga` | `1471` + 12 digit acak (16 digit angka) |
| **No WhatsApp / Telp** | `no_wa`, `whatsapp`, `telepon`, `phone`, `telp`, `hp` | `0812` / `0821` + 8 digit acak |
| **RT / RW** | `rt`, `rw` | 3 digit angka *zero-padded* (`001`, `002`, `005`) |
| **Nama Lengkap** | `nama`, `name`, `nama_lengkap`, `nama_pemohon` | Nama orang Indonesia (`$faker->name()`) |
| **Alamat Jalan** | `alamat`, `address`, `jalan`, `alamat_lengkap` | Alamat jalan di Pekanbaru (`$faker->streetAddress()`) |
| **Email** | `email`, `surel` | `$faker->unique()->safeEmail()` |
| **Angka / Numerik** | `number`, `integer`, `vol`, `volume`, `kapasitas` | Angka wajar sesuai field (misal volume: 2 - 6; jumlah: 1 - 4) |
| **Tanggal / Waktu** | `date`, `time`, `datetime-local` | Tanggal hari ini atau H+1, jam operasional (`08:30`, `10:00`) |
| **Dropdown / Select2** | `select`, `select2`, `radio` | Dipilih salah satu nilai acak dari `data_select` / `options` yang tersedia pada skema |
| **Multi-Select / Checkbox** | `checkbox`, `select2_multiple` | Array berisi 1–2 nilai acak dari opsi yang tersedia |
| **Peta / Map Coordinate** | `map`, `koordinat`, `latitude`, `longitude` | Lat: `0.5071 + offset`, Lng: `101.4478 + offset` (Pusat Kota Pekanbaru & Sekitarnya) |
| **JSON Repeater Level 1..N** | `type === 'json'` (memiliki `children`) | Dibuatkan minimal 1 baris objek data berulang yang berisi nilai dummy rekursif untuk seluruh `children` |

---

## 4. Spesifikasi Teknis & Desain Komponen

### 4.1 Service Core: `App\Services\DinamisForm\DynamicFormAutoFillService`
Dibuat sebuah kelas service mandiri khusus yang independen dari Livewire, bertanggung jawab untuk:
1. **Validasi Lingkungan**:
   ```php
   public static function isAllowed(): bool
   {
       return app()->environment('local');
   }
   ```
2. **Pembangkitan Nilai Dummy Cerdas (`generateDummyValue`)**:
   Menerima spesifikasi field (nama, tipe, detail, aturan validasi, daftar opsi).
3. **Rekursi Pengisian Skema (`fillSchemaRecursive`)**:
   Menerima struktur skema bertingkat dan mengembalikan array data yang telah terisi penuh.
4. **Penanganan Struktur Bersarang (`fillRepeaterFieldRecursive`)**:
   Mampu memproses repeater berulang hingga kedalaman tak hingga dengan proteksi *max depth* (maksimal kedalaman 10 tingkat untuk mencegah circular reference).

### 4.2 Trait Universal: `App\Traits\DinamisForm\WithFormDinamisAutoFill`
Trait yang dapat disematkan pada seluruh komponen Livewire yang berinteraksi dengan Form Dinamis:
- `autoFillSection(string $sectionSlug)`: Mengisi dummy data pada satu seksi tertentu.
- `autoFillAll(bool $andSubmit = false)`: Mengisi dummy data untuk seluruh seksi di formulir.
- `autoFillAndSubmit()`: Mengisi seluruh seksi lalu langsung mengeksekusi method `submit()` / `save()` / `simpan()`.

### 4.3 Integrasi ke Komponen-Komponen Livewire Terkait
Trait disematkan atau disesuaikan pada:
1. [`app/Livewire/System/DinamisForm/Service/ServiceSchemaBuilder.php`](file:///Users/rasyidabdulhalim/Herd/StarterProjectLaravelLivewire/app/Livewire/System/DinamisForm/Service/ServiceSchemaBuilder.php)  
   -> Menyediakan method `autoFillSection($sectionSlug)` untuk Live Preview schema builder.
2. [`app/Livewire/Modals/ServiceFormPreviewModal.php`](file:///Users/rasyidabdulhalim/Herd/StarterProjectLaravelLivewire/app/Livewire/Modals/ServiceFormPreviewModal.php)  
   -> Menyediakan `autoFillSection` saat admin menguji pratinjau form.
3. [`app/Livewire/Public/Booking/Index.php`](file:///Users/rasyidabdulhalim/Herd/StarterProjectLaravelLivewire/app/Livewire/Public/Booking/Index.php)  
   -> Menyediakan fitur Auto-Fill Dummy langsung di halaman pendaftaran publik lokal.
4. [`app/Livewire/Form/PageDinamisForm.php`](file:///Users/rasyidabdulhalim/Herd/StarterProjectLaravelLivewire/app/Livewire/Form/PageDinamisForm.php)  
   -> Memperbarui implementasi rekursif untuk form dinamis umum.
5. [`app/Traits/DinamisForm/WithFormDinamis.php`](file:///Users/rasyidabdulhalim/Herd/StarterProjectLaravelLivewire/app/Traits/DinamisForm/WithFormDinamis.php)  
   -> Menyempurnakan method `autoFillSection` dan `autoFillNested` agar memanfaatkan service rekursif.

### 4.4 Komponen Antarmuka (UI/UX)
1. **Safety Guard Blade Component (`dinamis-form.blade.php`)**:
   ```blade
   @if (app()->environment('local') && method_exists($this, 'autoFillSection'))
       <button type="button" class="df-sec-autofill"
           wire:click="autoFillSection('{{ $sectionSlug }}')"
           wire:loading.attr="disabled"
           title="Auto-Fill Data Dummy Seksi (Local Dev Only)"
           @click.stop>
           <em class="icon ni ni-airbnb"></em>
       </button>
   @endif
   ```
2. **Banner Global Auto-Fill (Dev Toolbar pada Form)**:
   Di atas formulir (hanya muncul jika `app()->environment('local')`):
   - Tombol `[⚡ Auto-Fill Semua Form]`
   - Tombol `[🚀 Isi Dummy & Langsung Ajukan]` (khusus form pendaftaran publik & submission)
   - Indikator visual jelas bahwa fitur ini adalah *Developer Testing Utility (Local Env)*.

---

## 5. Rencana Pengujian & Verifikasi (Test Scenarios)

| ID | Skenario Pengujian | Hasil yang Diharapkan |
|---|---|---|
| **TC-01** | Buka `/system/dinamis-form/layanan/{id}/form` di env local, klik icon autofill seksi | Data seksi terisi dummy tanpa exception `autoFillSection not found`. |
| **TC-02** | Form dengan JSON Repeater (1 level) | Terbentuk baris repeater dengan data anak terisi lengkap. |
| **TC-03** | Form dengan Nested Repeater (2-3 level) | Data sub-repeater di dalam repeater terisi otomatis tanpa error. |
| **TC-04** | Form Publik `/booking` di env local | Muncul banner dev auto-fill, form terisi lengkap termasuk koordinat peta Pekanbaru, dan bisa langsung disubmit (*Langsung Ajukan*). |
| **TC-05** | Uji Keamanan Environment di luar local (`production` / `staging`) | Tombol tidak muncul sama sekali di UI dan backend memblokir pemanggilan eksekusi. |
| **TC-06** | Sinkronisasi Select2 / Checkbox | Event `select2:sync-values` dan input model Livewire tersinkronisasi tanpa desinkronisasi Alpine.js. |

---

## 6. Persetujuan & Langkah Selanjutnya
Setelah PRD ini ditinjau dan disetujui oleh pengguna, implementasi teknis akan segera dijalankan sesuai *Implementation Plan*.
