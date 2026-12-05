# Product Requirements Document (PRD)

# Modul 19.2: Hierarki Katalog Layanan & Pemetaan Formulir Dinamis (Service Catalog Hierarchy & Dynamic Form Mapping)

> **Document ID**: `PRD-MOD-19-SERVICE-HIERARCHY-AND-DYNAMIC-FORM-MAPPING-01`  
> **Modul Utama**: Modul 19 — Dynamic Form Engine & Service Catalog  
> **Status**: 🟢 **Approved & Implemented** (Baseline Architecture)  
> **Prioritas**: 🔴 **P0 (Core Application Foundation)**  
> **Target Release**: Project Starter v1.0.0  
> **Role Access**: `SUPER-ADMIN`, `ADMIN` (Backoffice Management), `PUBLIC / GUEST` (Frontend Form Submission)  
> **Stack Teknis**: Laravel 11/12 (PHP 8.5), Livewire v3/v4, DashLite 3.x Admin Theme, Tailwind CSS & Bootstrap Hybrid, PostgreSQL, Alpine.js (Strict CSP Compliant)

---

## 1. Executive Summary & Problem Statement

### 1.1 Latar Belakang & Transformasi Arsitektur
Sebelumnya pada aplikasi legacy (SELARAS), layanan dan formulir pengajuan dikembangkan secara monolitik dan terikat kaku (*hardcoded*) pada layanan sanitasi dan air limbah tertentu. 

Ketika proyek ditransformasikan menjadi **Project Starter** (fondasi *reusable starter kit* untuk berbagai aplikasi publik dan enterprise), arsitektur layanan ditata ulang menjadi sistem modular berbasis **Pohon Hierarki (*Tree Hierarchy*)** yang terintegrasi secara dinamis dengan **Dynamic Form Engine**.

Dalam implementasi nyata, suatu instansi, dinas, atau perusahaan penyedia layanan memiliki puluhan hingga ratusan jenis layanan yang terorganisasi dalam struktur berjenjang:
1. **Kategori Induk (*Parent Service Category*)**: Mengelompokkan rumpun layanan besar (contoh: *Layanan Administrasi & Rekomendasi*, *Layanan Survei & Pendataan Lapangan*).
2. **Sub-Layanan / Anak (*Child Service*)**: Layanan konkret yang dapat dipilih dan diajukan oleh pemohon/masyarakat (contoh: *Penerbitan Surat Rekomendasi Teknis*, *Survei & Validasi Lapangan Faktual*, *Pusat Pengaduan & Aspirasi*).
3. **Golongan Tarif / Rincian (*Grandchildren / Tariff Categories*)**: Opsi sub-sub-layanan spesifik yang menentukan tarif retribusi atau klasifikasi pemohon (contoh: *Kategori Perseorangan*, *Kategori Badan Usaha*).

---

### 1.2 Prinsip Fundamental: "Masing-Masing Child Service Memiliki Form Tersendiri"

> [!IMPORTANT]
> **Aturan Arsitektur Inti**:  
> Di dalam sistem ini, **setiap Sub-Layanan (*Child Service*) dirancang memiliki formulir dinamis (*dynamic form schema*) tersendiri**. 
> Sistem **TIDAK** memaksakan satu formulir global untuk semua layanan (*no one-size-fits-all*).

**Mengapa setiap Child Service membutuhkan formulir terpisah?**
- **Kebutuhan Data Berbeda**: Layanan perizinan/rekomendasi membutuhkan upload berkas legal (KTP, NPWP, NIB, Proposal), sedangkan layanan survei lapangan membutuhkan koordinat GPS, foto kondisi fisik bangunan, dan kependudukan warga.
- **Validasi Spesifik**: Setiap layanan memiliki aturan validasi bisnis tersendiri (panjang karakter, format regex nomor dokumen, batasan ukuran file, wajib/tidaknya suatu field).
- **Alur SOP & Verifikasi Berbeda**: Setiap formulir mengendalikan alur status tindak lanjut (*multi-step SOP*) yang dapat disesuaikan per layanan.

---

### 1.3 Posisi Formulir "Pendataan Terpadu" dalam Project Starter

> [!NOTE]
> Pada baseline **Project Starter**, sistem menyertakan 1 (satu) formulir dinamis bawaan yang sangat komprehensif sebagai referensi implementasi awal (*flagship starter form*), yaitu:  
> **"Pendataan Terpadu & Formulir Dinamis"** (`form_id: 31`, `slug: data-warga-pku`).

Formulir ini mencakup:
- 8 Kategori/Section data terstruktur.
- Lebih dari 100 field input dinamis (kependudukan, KK, NIK, alamat, informasi bangunan, kepemilikan aset, daya listrik, dokumen legal, kamera foto, dan tanda tangan).
- Fitur canggih: *Cascading Dependent Select2*, *Condition Rules Show/Hide*, *Infinite Repeatable Row*, dan *Dev Auto-Fill*.

**Pemetaan dalam Project Starter:**
Formulir "Pendataan Terpadu" ini secara semantik dan arsitektural dipetakan ke sub-layanan yang relevan, yaitu:
- **Kategori Induk**: `Layanan Survei & Pendataan Lapangan`
  - **Sub-Layanan (Child)**: `Survei & Validasi Lapangan Faktual` ➔ **Terhubung ke Form Pendataan Terpadu (`form_id = 31`)**.

Sedangkan sub-layanan lainnya (seperti *Penerbitan Surat Rekomendasi Teknis*, *Verifikasi Dokumen Legal*, dan *Pusat Pengaduan*) disiapkan dengan status `form_id = null` (atau siap dikonfigurasi formulirnya sendiri melalui **Service Schema Builder**).

---

## 2. Diagram Arsitektur & Hubungan Entitas

### 2.1 Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    SERVICE_CATALOGS ||--o{ SERVICE_CATALOGS : "parent_id (Tree Hierarchy)"
    SERVICE_CATALOGS }o--|| FORMS : "form_id (1-to-1 Mapping to Child)"
    FORMS ||--o{ FORM_SECTIONS : "has many sections"
    FORM_SECTIONS ||--o{ FORM_FIELDS : "has many fields"
    FORM_FIELDS ||--o{ FORM_FIELDS : "parent_field_id (nested repeater)"
    FORMS ||--o{ FORM_STATUSES : "has many SOP steps"

    SERVICE_CATALOGS {
        bigint id PK
        bigint parent_id FK "Nullable: Self-referencing tree"
        bigint form_id FK "Nullable: Link to dynamic form"
        string name "Nama Kategori / Sub-Layanan"
        string type "kategori | sub_layanan | golongan_tarif"
        decimal price_umum "Tarif pemohon umum / reguler"
        decimal price_komersil "Tarif pemohon badan usaha"
        boolean is_active "Status aktif / arsip"
    }

    FORMS {
        bigint id PK
        string name "Nama Formulir Dinamis"
        string slug "Unique slug untuk URL publik"
        text description "Deskripsi instruksi form"
        boolean is_active "Status publikasi form"
    }

    FORM_SECTIONS {
        bigint id PK
        bigint form_id FK
        string title "Judul Bagian / Kategori Form"
        integer ordering "Urutan tampilan section"
        boolean is_repeatable "Repeater block flag"
        json display_conditions "Logika tampil/sembunyi section"
    }

    FORM_FIELDS {
        bigint id PK
        bigint form_section_id FK
        bigint parent_field_id FK "Nullable: Sub-field repeater"
        string field_key "Identifier unik payload data"
        string input_name "Label input di form UI"
        string input_type "text, select2, file, date, camera, dll"
        string rules "Validation rules Laravel"
        json options "Daftar opsi dropdown"
        json layout_config "Grid bootstrap & style"
        json display_conditions "Kondisi show/hide field"
    }

    FORM_STATUSES {
        bigint id PK
        bigint form_id FK
        string code "Key status UPPERCASE"
        string label "Label status manusiawi"
        string category "diajukan, diproses, selesai, cancel"
        string color "Badge CSS color"
        integer ordering "Urutan langkah SOP"
    }
```

---

### 2.2 Struktur Pohon Layanan Bawaan (Default Starter Catalog Tree)

```
📦 DAFTAR HIERARKI LAYANAN (Project Starter Baseline)
│
├── 📂 [Kategori 1] Layanan Administrasi & Rekomendasi (parent_id: null, form_id: null)
│   │
│   ├── 📄 [Sub-Layanan 1.1] Penerbitan Surat Rekomendasi Teknis (form_id: null / Custom Form)
│   │   ├── 🏷️ [Golongan Tarif 1.1.1] Kategori Perseorangan / Masyarakat (Rp 0 / Rp 0)
│   │   └── 🏷️ [Golongan Tarif 1.1.2] Kategori Badan Usaha / Perusahaan (Rp 50.000 / Rp 100.000)
│   │
│   └── 📄 [Sub-Layanan 1.2] Verifikasi & Pengesahan Dokumen Legal (Rp 0 / Rp 25.000, form_id: null)
│
└── 📂 [Kategori 2] Layanan Survei & Pendataan Lapangan (parent_id: null, form_id: null)
    │
    ├── 📄 [Sub-Layanan 2.1] Survei & Validasi Lapangan Faktual 🎯 [STARTER KIT FLAGSHIP]
    │   │   ├── 🔗 Terhubung ke Form: "Pendataan Terpadu & Formulir Dinamis" (form_id: 31)
    │   │   ├── 🔀 Alur SOP: 6 Step SOP (Diajukan ➔ Verifikasi Berkas ➔ Penugasan Surveyor ➔ Kunjungan Lapangan ➔ Disetujui ➔ Selesai)
    │   │   └── 🌐 URL Publik: /form/s/data-warga-pku
    │   │
    └── 📄 [Sub-Layanan 2.2] Pusat Pengaduan & Layanan Aspirasi (form_id: null / Custom Form)
```

---

## 3. Fitur & Komponen Pengelola di Backoffice

Seluruh manajemen hierarki dan pemetaan formulir berada di menu sidebar:  
**Form Dinamis ➔ Layanan** (`/system/dinamis-form/layanan`).

### 3.1 Daftar Hierarki Layanan (`ServiceIndex`)
- **Tampilan Pohon Dinamis (*Nested Accordion*)**:
  - Baris Kategori Induk menampilkan icon layer, nama kategori, badge jumlah sub-layanan, badge jumlah step SOP, tarif, status aktif, dan tombol toggle expand/collapse.
  - Klik baris kategori membuka daftar Sub-Layanan di bawahnya dengan indentasi visual `└──`.
  - Jika sub-layanan memiliki golongan tarif (anak level 3), terdapat sub-accordion level 2 untuk melihat rincian golongan tarif.
- **Badge Keterhubungan Formulir**:
  - Menampilkan badge dokumen `[📄 Nama Form]` jika layanan memiliki formulir dinamis yang terhubung.
- **Aksi Cepat Menu Dropdown**:
  - `Tambah Sub-Layanan`: Membuka modal form dengan `parent_id` otomatis terisi ke node yang dipilih.
  - `Form Layanan`: Membuka visual schema builder (`ServiceSchemaBuilder`) untuk menyusun field formulir layanan tersebut.
  - `Preview Form`: Menampilkan modal pratinjau form secara interaktif tanpa meninggalkan halaman.
  - `Pengaturan Status & SOP`: Mengelola alur status permohonan (*SOP steps*) khusus untuk layanan tersebut.
  - `Edit / Hapus`: Mengubah identitas layanan atau menghapus secara aman beserta relasi anaknya (*cascade delete* anak yang relevan).

---

### 3.2 Modal Tambah & Ubah Layanan (`ServiceForm`)
Komponen modal Livewire interaktif yang menangani:
- **Parent Category Picker**: Dropdown untuk memilih induk layanan (bila kosong, tersimpan sebagai Kategori Induk level 1).
- **Target Form Selector**: Pilihan formulir dinamis aktif dari tabel `forms`.
  - Jika membuat sub-layanan baru di bawah kategori yang sudah memiliki form, nilai `form_id` default otomatis diwarisi (*inherited*), namun admin bebas memilih form lain atau mengosongkannya untuk dibuatkan form baru via Form Builder.
- **Tipe & Klasifikasi**: Dropdown `type` (`kategori`, `sub_layanan`, `golongan_tarif`) dengan opsi membuat tipe baru (*custom type input*).
- **Penetapan Tarif Retribusi**: Input `price_umum` dan `price_komersil` dengan format mata uang rupiah.
- **Auto Status Seeding**: Jika sebuah formulir baru pertama kali dihubungkan ke layanan, sistem otomatis memanggil `StatusHelper::seedDefaultStatusesForForm()` agar form tersebut langsung memiliki alur SOP standar.

---

### 3.3 Visual Schema Builder Khusus Layanan (`ServiceSchemaBuilder`)
Rute: `/system/dinamis-form/layanan/{id}/form` (`admin.forms.services.schema`)

Komponen canggih untuk merancang form spesifik bagi suatu layanan:
1. **Inheritance Detection**:
   - Jika layanan belum memiliki form sendiri tetapi induknya memiliki form, sistem menampilkan pemberitahuan *"Mewarisi skema dari [Nama Kategori Induk]"*.
   - Admin dapat memilih tombol **"Buat Form Mandiri"** untuk melepaskan pewarisan dan membangun formulir khusus untuk sub-layanan tersebut.
2. **Form Title & Description**: Judul dan instruksi pengisian form yang dapat disesuaikan per layanan.
3. **Sections Manager**: Menambah, mengurutkan (*ordering*), menghapus, atau menandai section sebagai *repeatable block* (misalnya blok data anggota keluarga atau data aset berulang).
4. **Field Builder**:
   - Tipe input beragam: `text`, `number`, `textarea`, `select2`, `date`, `file`, `camera`, `signature`, `radio`, `checkbox`.
   - Grid layout configuration: Mengatur lebar kolom bootstrap (`col-md-12`, `col-md-6`, `col-md-4`, dsb.).
   - Aturan validasi Laravel: `required`, `digits:16`, `max:255`, `mimes:pdf,jpg`, dsb.
   - Manajemen opsi dropdown (berupa string comma-separated atau JSON options).
   - Infinite nested sub-fields untuk komponen repeater.
5. **Real-time Live Preview**: Tab pratinjau interaktif yang langsung merender form menggunakan engine `dinamis-field` sesungguhnya sehingga admin dapat mencoba mengisi sebelum disimpan.

---

### 3.4 Pengaturan Alur Status & SOP Layanan (`ServiceStatusManager`)
Rute: `/system/dinamis-form/layanan/{id}/status-sop` (`admin.forms.services.status.service`)

Mengatur alur proses permohonan (*lifecycle workflow*) yang terikat pada formulir layanan terkait:
- **Kategori Status**:
  - `diajukan`: Permohonan baru masuk dari masyarakat/pemohon.
  - `diproses`: Verifikasi berkas, penerbitan surat tugas, survei lapangan, analisis teknis.
  - `selesai`: Permohonan disetujui, rekomendasi terbit, atau pekerjaan selesai.
  - `cancel`: Permohonan dibatalkan pemohon atau ditolak verifikator.
- **SLA & Notifikasi Otomatis**: Menentukan target durasi penyelesaian (*Service Level Agreement*) dan integrasi pesan notifikasi WhatsApp/Email saat status berubah.

---

## 4. Mekanisme Warisan & Resolusi Eloquent (*Inheritance Model*)

Di model `App\Models\ServiceCatalog`, disediakan tiga *accessor* cerdas untuk menjamin bahwa aplikasi tidak pernah mengalami *null reference exception* ketika mengakses data formulir:

```php
// 1. Resolusi Form Efektif:
public function getEffectiveFormAttribute(): ?Form
{
    // Jika layanan memiliki form tersendiri, utamakan form miliknya
    if ($this->form_id && $this->form) {
        return $this->form;
    }

    // Jika layanan adalah child dan tidak punya form, warisi dari parent (jika ada)
    if ($this->parent_id && $this->parent) {
        return $this->parent->effective_form;
    }

    return null;
}

// 2. Resolusi Status SOP Efektif:
public function getEffectiveStatusesAttribute(): Collection
{
    $form = $this->effective_form;
    if ($form) {
        return $form->statuses ?? collect();
    }

    return collect();
}

// 3. Resolusi Skema Form Efektif:
public function getEffectiveFormSchemaAttribute(): array
{
    $form = $this->effective_form;
    if (! $form) {
        return [];
    }

    // Mengompilasi sections & fields menjadi array terstruktur
    return $form->compileSchema();
}
```

---

## 5. Alur Pengguna (User Journeys)

### 5.1 Alur Admin: Menambah Sub-Layanan Baru dengan Form Tersendiri

```mermaid
sequenceDiagram
    autonumber
    actor Admin as Admin / SuperAdmin
    participant UI as Halaman Hierarki Layanan
    participant Modal as ServiceForm (Modal)
    participant Builder as ServiceSchemaBuilder
    participant DB as Database (service_catalogs & forms)

    Admin->>UI: Buka /system/dinamis-form/layanan
    Admin->>UI: Klik 'Tambah Sub-Layanan' pada Kategori Induk
    UI->>Modal: Buka modal create(parentId)
    Admin->>Modal: Isi Nama Layanan & Tarif (Kosongkan Form ID untuk form baru)
    Modal->>DB: INSERT INTO service_catalogs (parent_id, form_id = null)
    DB-->>UI: Refresh tabel hierarki

    Admin->>UI: Klik dropdown aksi 'Form Layanan' pada sub-layanan baru
    UI->>Builder: Buka /system/dinamis-form/layanan/{id}/form
    Admin->>Builder: Rancang Section & Fields baru khusus layanan tersebut
    Admin->>Builder: Klik 'Simpan Formulir'
    Builder->>DB: INSERT INTO forms & form_sections & form_fields
    Builder->>DB: UPDATE service_catalogs SET form_id = new_form_id
    DB-->>UI: Redirect kembali dengan badge form terpasang
```

---

### 5.2 Alur Pemohon Publik: Mengakses & Mengisi Form Dinamis

```mermaid
sequenceDiagram
    autonumber
    actor User as Pemohon / Masyarakat
    participant PublicUI as Frontend /form/s/{slug}
    participant PageEngine as PageDinamisForm (Livewire)
    participant FieldEngine as dinamis-field.blade
    participant DB as Database

    User->>PublicUI: Mengunjungi tautan form (misal: /form/s/data-warga-pku)
    PublicUI->>PageEngine: Mount(slug = 'data-warga-pku')
    PageEngine->>DB: Query Form beserta Sections & Fields terurut
    PageEngine->>FieldEngine: Render sections & form inputs dinamis
    User->>PublicUI: Mengisi field input (Cascading dropdown, file, repeater)
    User->>PublicUI: Klik 'Kirim Permohonan'
    PageEngine->>PageEngine: Validasi server-side sesuai rules schema
    PageEngine->>DB: Simpan submission data & lampiran file
    PageEngine->>DB: Terbitkan status awal SOP ('DIAJUKAN')
    PageEngine-->>User: Tampilkan layar sukses & nomor registrasi
```

---

## 6. Petunjuk Praktis Pengembangan (*Developer Guide*)

### 6.1 Menjalankan Seeder Katalog & Formulir
Untuk me-reset atau memperbarui data katalog layanan dan formulir starter kit:

```bash
# 1. Jalankan seeder form (membuat form 'Pendataan Terpadu & Formulir Dinamis')
php artisan db:seed --class=FormSeeder

# 2. Jalankan seeder status SOP
php artisan db:seed --class=DinamisFormStatusSeeder

# 3. Jalankan seeder katalog layanan (memetakan form ke Sub-Layanan Survei & Validasi Lapangan Faktual)
php artisan db:seed --class=ServiceCatalogSeeder
```

### 6.2 Konvensi Penulisan Form Seeder Baru
Bila pengembang ingin menambahkan formulir bawaan kedua untuk sub-layanan lain (misal: *Surat Rekomendasi Teknis*):
1. Buat seeder atau tambahkan di seeder:
   ```php
   $formRekomendasi = Form::updateOrCreate(
       ['slug' => 'surat-rekomendasi-teknis'],
       [
           'name' => 'Formulir Permohonan Rekomendasi Teknis',
           'description' => 'Pengajuan permohonan rekomendasi teknis izin usaha dan operasional.',
           'is_active' => true,
       ]
   );
   ```
2. Hubungkan form tersebut ke sub-layanan terkait di `ServiceCatalogSeeder`:
   ```php
   ServiceCatalog::where('name', 'Penerbitan Surat Rekomendasi Teknis')
       ->update(['form_id' => $formRekomendasi->id]);
   ```
3. Tambahkan status alur SOP via `StatusHelper::seedDefaultStatusesForForm($formRekomendasi->id)`.

---

## 7. Acceptance Criteria (QA Checklist)

- [x] **Pohon Hierarki 3 Level**: Tabel hierarki mampu menampilkan Kategori Induk, Sub-Layanan, dan Golongan Tarif dengan penanda visual tingkat (*tree traversal*).
- [x] **Prinsip Form Per Child**: Setiap child service dapat memiliki `form_id` yang berbeda-beda tanpa saling tumpang tindih.
- [x] **Starter Kit Mapping**: Form bawaan *"Pendataan Terpadu & Formulir Dinamis"* (`data-warga-pku`) terhubung secara presisi ke Sub-Layanan *"Survei & Validasi Lapangan Faktual"*, sementara layanan lain tidak dipaksa menggunakan form tersebut.
- [x] **Schema Builder Per Layanan**: Admin dapat membuka Schema Builder untuk layanan mana saja (`/system/dinamis-form/layanan/{id}/form`) dan menyusun sections & fields baru yang otomatis tersimpan ke form layanan tersebut.
- [x] **SOP Multi-Step Per Form**: Status alur SOP tersimpan dan terisolasi per `form_id`, sehingga penyesuaian tahapan pada satu layanan tidak merusak alur layanan lain.
- [x] **Zero Null Error**: Jika layanan belum memiliki form (`form_id = null`), tabel hierarki tetap dapat dibuka dengan elegan tanpa pesan error PHP/Livewire.
- [x] **Strict CSP Compliant**: Tidak ada sintaks JavaScript inline terlarang di dalam Blade template (`resources/views/livewire/system/dinamis-form/service/`), seluruh fungsi interaktif diekstrak ke modul Alpine JS.

