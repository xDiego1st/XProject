# 03 — Arsitektur Sistem (*System Architecture*)

> **Dokumen:** 03-system-architecture.md  
> **Pola Inti:** `Core Import Engine + Import Adapter + Field Schema Registry + Transformation & Validation Pipeline + Staging Store + Scheduler Task V.1.0`

---

## 1. Gambaran Umum Arsitektur (*High-Level Architecture*)

**SIDAK Generic Import Engine** dibangun sebagai subsistem terpusat di dalam arsitektur Laravel 13 + Livewire 4. Komponen Livewire (`UniversalImportWizard`) bertindak sebagai **lapisan presentasi dan koordinasi state ringan** yang hanya menyimpan `importJobId`, langkah aktif, dan filter pratinjau; seluruh pembacaan berkas, deteksi header, pemetaan kolom, normalisasi, resolusi relasi wilayah, validasi, dan eksekusi transaksi didelegasikan ke *Service Layer* dan *Adapter* yang terpisah.

```mermaid
flowchart TB
    subgraph UI["Lapisan Presentasi (Livewire 4 + DashLite UI)"]
        HostUser["TableUserList (/admin/data/user/user/list)"]
        HostWilayah["MasterWilayahIndex (/data/master/wilayah)"]
        Wizard["UniversalImportWizard (app/Livewire/Import)"]
        Shell["Reusable Blades (wizard-shell / stepper / dropzone / pagination)"]
        Dock["Scheduler Task V.1.0 Overlay (job-progress-overlay)"]
    end

    subgraph Engine["Core Import Engine (app/Services/Import)"]
        FileSvc["ImportFileService & StreamingSpreadsheetReader"]
        HeaderDet["HeaderDetectionEngine & DataProfilingService"]
        MapEngine["IntelligentMappingEngine (8-Layer + Profiles)"]
        Pipeline["NormalizationAndTransformPipeline"]
        RegionRes["IntelligentRegionResolver (Pekanbaru 480)"]
        ValDedup["ValidationAndDeduplicationEngine"]
        ExecSvc["ImportExecutionService"]
        RepSvc["ImportReportExportService"]
    end

    subgraph Adapters["Lapisan Adapter & Skema (Server-Side Whitelist)"]
        Registry["ImportAdapterRegistry (Server Whitelist)"]
        Contract["ImportAdapterInterface & FieldSchemaRegistry"]
        UserAdp["UserImportAdapter (Petugas)"]
        RegionAdp["RegionImportAdapter (Master Wilayah)"]
        FutureAdp["Future Adapters (LegacyCustomer / OPD / Lainnya)"]
    end

    subgraph Infra["Infrastruktur Data, Storage & Antrean"]
        PrivDisk["Private Storage (storage/app/private/imports)"]
        StagingDB["PostgreSQL Staging (import_jobs / files / mappings / staging_rows)"]
        ProdDB["PostgreSQL Target (users / kecamatan / kelurahan / regional_rws)"]
        Queue["Queue bulk (ExecuteGenericImportJob extends TrackedJob)"]
        SchedLog["scheduled_task_logs & user_activity_logs"]
    end

    HostUser --> Wizard
    HostWilayah --> Wizard
    Wizard --> Shell
    Wizard --> Dock
    Wizard --> FileSvc
    Wizard --> HeaderDet
    Wizard --> MapEngine
    Wizard --> Pipeline
    Wizard --> ValDedup
    Wizard --> ExecSvc
    Wizard --> RepSvc

    Engine --> Registry
    Registry --> Contract
    Contract --> UserAdp
    Contract --> RegionAdp
    Contract --> FutureAdp

    Pipeline --> RegionRes
    FileSvc --> PrivDisk
    Engine --> StagingDB
    ExecSvc --> Queue
    Queue --> ExecSvc
    ExecSvc --> ProdDB
    Queue --> SchedLog
```

---

## 2. Alur Data End-to-End (*Import Data Flow*)

Diagram urutan di bawah menunjukkan pemisahan tegas antara **Staging Database** dan **Production Database** sehingga tidak ada satu pun baris produksi yang berubah sebelum pengguna mengonfirmasi Step 6.

```mermaid
sequenceDiagram
    actor User as Admin / Operator
    participant UI as UniversalImportWizard (Livewire)
    participant Reader as StreamingSpreadsheetReader
    participant Mapper as IntelligentMappingEngine
    participant Pipe as Pipeline & RegionResolver
    participant DBStage as Staging DB (import_staging_rows)
    participant Job as ExecuteGenericImportJob (Queue bulk)
    participant DBProd as Production Tables

    User->>UI: Step 1 Upload File (.xlsx/.xls/.csv)
    UI->>Reader: Simpan ke private disk & ekstrak sheet + 35 baris sampel
    Reader-->>UI: Daftar sheet, preview mentah 15 baris, profil kolom
    User->>UI: Step 2 Konfirmasi Sheet & Baris Header
    UI->>Mapper: Jalankan 8-Layer Mapping vs FieldSchemaRegistry + Profiles
    Mapper-->>User: Step 3 Rekomendasi Mapping + Confidence Score + Konflik
    User->>UI: Konfirmasi / edit mapping (+ opsional simpan Mapping Profile)
    UI->>Pipe: Stream seluruh baris ke import_staging_rows + normalisasi + resolusi wilayah
    Pipe->>DBStage: Batch insert/update raw, normalized, resolved_ids, validation_messages
    Pipe-->>User: Step 4 Daftar pasangan wilayah ambigu/typo (jika ada)
    User->>UI: Terapkan Koreksi Wilayah Massal (Bulk Override)
    UI->>DBStage: Re-validasi kelompok wilayah & hitung ulang diff
    User->>UI: Step 5 Review Pratinjau, Filter Error/Duplikat, Edit Inline / Toggle Skip
    User->>UI: Step 6 Pilih Strategi & Dry Run / Konfirmasi Eksekusi
    UI->>Job: Dispatch TrackedJob (token UUID, schema_fingerprint)
    loop Per Chunk 500 Baris (Savepoint PostgreSQL)
        Job->>DBStage: Ambil staging rows status pending & valid
        Job->>DBProd: Persist melalui Adapter (Whitelist + Policy + FK Check)
        Job->>DBStage: Update execution_status (inserted / updated / skipped / failed)
        Job->>UI: Progress tick via JobProgress
    end
    Job-->>User: Step 8 Laporan Hasil, Download Error Excel & Opsi Reprocess
```

---

## 3. Struktur Direktori & Namespace Usulan

Seluruh kode baru ditempatkan di dalam struktur direktori standar SIDAK yang sudah ada (*tanpa menciptakan folder akar baru*):

```text
app/
├── Contracts/
│   └── Import/
│       ├── ImportAdapterInterface.php
│       └── FieldNormalizerInterface.php
├── DTO/
│   └── Import/
│       ├── FieldSchema.php
│       ├── FieldSchemaRegistry.php
│       ├── ImportContext.php
│       ├── ColumnProfile.php
│       ├── MappingSuggestion.php
│       ├── BatchResolutionResult.php
│       └── BatchPersistResult.php
├── Enums/
│   └── Import/
│       ├── ImportJobStatus.php
│       ├── ImportStrategy.php
│       ├── FieldDataType.php
│       ├── MappingConfidenceTier.php
│       └── StagingRowStatus.php
├── Jobs/
│   └── Tracked/
│       ├── PrepareImportStagingJob.php       # Async staging/validasi untuk file > 2.500 baris
│       └── ExecuteGenericImportJob.php       # Eksekusi chunked + time-sliced continuation
├── Livewire/
│   └── Import/
│       ├── UniversalImportWizard.php         # Komponen wizard utama 8-tahap
│       └── ImportHistoryModal.php            # Modal riwayat, detail job & pemicu reprocess
├── Models/
│   └── Import/
│       ├── ImportJob.php
│       ├── ImportFile.php
│       ├── ImportMapping.php
│       ├── ImportMappingProfile.php
│       ├── ImportMappingProfileVersion.php
│       └── ImportStagingRow.php
├── Policies/
│   └── ImportJobPolicy.php
└── Services/
    └── Import/
        ├── ImportAdapterRegistry.php
        ├── ImportFileService.php
        ├── StreamingSpreadsheetReader.php    # Diekstrak dari OpdDynamicImportService
        ├── HeaderDetectionEngine.php
        ├── DataProfilingService.php
        ├── IntelligentMappingEngine.php
        ├── MappingProfileService.php
        ├── NormalizationAndTransformPipeline.php
        ├── ValidationAndDeduplicationEngine.php
        ├── ImportExecutionService.php
        ├── ImportReportExportService.php
        ├── Region/
        │   └── IntelligentRegionResolver.php # Evolusi terpadu Pekanbaru (480)
        └── Adapters/
            ├── AbstractImportAdapter.php
            ├── UserImportAdapter.php
            └── RegionImportAdapter.php

resources/views/livewire/import/
├── universal-import-wizard.blade.php
├── import-history-modal.blade.php
└── partials/
    ├── step-1-upload.blade.php
    ├── step-2-configure.blade.php
    ├── step-3-mapping.blade.php
    ├── step-4-region-correction.blade.php
    ├── step-5-preview.blade.php
    ├── step-6-strategy.blade.php
    ├── step-7-execution.blade.php
    └── step-8-report.blade.php
```

---

## 4. Arsitektur Adapter & Field Schema (`Class Diagram`)

```mermaid
classDiagram
    class ImportAdapterInterface {
        <<interface>>
        +entityType() string
        +label() string
        +authorizeAccess(User actor, array context) void
        +schema(ImportContext context) FieldSchemaRegistry
        +allowedStrategies(ImportContext context) array
        +defaultStrategy() ImportStrategy
        +preNormalizeRow(array row, ImportContext context) array
        +resolveRelationsBatch(array rows, ImportContext context) BatchResolutionResult
        +validateRowsBatch(array rows, ImportContext context) array
        +findExistingBatch(array rows, ImportContext context) array
        +computeDiff(array incoming, mixed existing, array mappedKeys, ImportContext context) array
        +persistBatch(array stagedRows, ImportStrategy strategy, ImportContext context) BatchPersistResult
        +afterBatchPersisted(array persistedIds, ImportContext context) void
    }

    class AbstractImportAdapter {
        <<abstract>>
        #applyWhitelist(array row, FieldSchemaRegistry schema, array mappedKeys) array
        #supportsRegionCorrection() bool
        #templateSampleRow() array
    }

    class ImportAdapterRegistry {
        -array adapters
        +resolve(string entityType) ImportAdapterInterface
        +availableFor(User actor) array
    }

    class FieldSchemaRegistry {
        -array fields
        +register(FieldSchema field) self
        +all() array
        +requiredKeys() array
        +editableKeys() array
        +fingerprint() string
    }

    class FieldSchema {
        +string key
        +string label
        +string description
        +FieldDataType dataType
        +bool required
        +bool isIdentifier
        +bool editable
        +bool editableInPreview
        +string sensitivity
        +array aliases
        +array validationRules
        +array normalizationRules
        +array transformationRules
        +string resolverKey
    }

    class UserImportAdapter
    class RegionImportAdapter

    ImportAdapterInterface <|.. AbstractImportAdapter
    AbstractImportAdapter <|-- UserImportAdapter
    AbstractImportAdapter <|-- RegionImportAdapter
    ImportAdapterRegistry --> ImportAdapterInterface
    ImportAdapterInterface --> FieldSchemaRegistry
    FieldSchemaRegistry o-- FieldSchema
```

---

## 5. Kontrak PHP 8.5: `ImportAdapterInterface` & `FieldSchema`

### 5.1. `App\DTO\Import\FieldSchema` & `FieldSchemaRegistry`

Setiap field target wajib didaftarkan secara eksplisit sebagai objek bertipe ketat (*immutable readonly DTO*) — **bukan** dari nama kolom database mentah atau input pengguna:

```php
<?php

declare(strict_types=1);

namespace App\DTO\Import;

use App\Enums\Import\FieldDataType;

final readonly class FieldSchema
{
    /**
     * @param  array<int, string>  $aliases
     * @param  array<int, string>  $validationRules
     * @param  array<int, string>  $normalizationRules
     * @param  array<int, string>  $transformationRules
     * @param  array<string, mixed>  $relationConfig
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $description,
        public FieldDataType $dataType,
        public bool $required = false,
        public bool $isIdentifier = false,
        public bool $editable = true,
        public bool $editableInPreview = true,
        public string $sensitivity = 'internal', // 'public' | 'internal' | 'pii' | 'secret'
        public array $aliases = [],
        public array $validationRules = [],
        public array $normalizationRules = [],
        public array $transformationRules = [],
        public array $relationConfig = [],
        public ?string $resolverKey = null,
        public ?string $group = 'Umum',
        public bool $preserveOnBlankUpdate = true,
    ) {}
}
```

**Properti Keamanan Kritis pada `FieldSchema`:**
1. **`editable`**: Jika `false` (misalnya primary key `id`), engine menolak pemetaan atau penimpaan terhadap field tersebut.
2. **`preserveOnBlankUpdate`**: Jika `true` dan kolom tidak dipetakan di Step 3 (atau nilainya kosong di mode partial update), nilai kolom eksisting di database **tidak akan ditimpa**.
3. **`sensitivity`**:
   - `'secret'` (misal `password`): **write-only pada insert**, disembunyikan/di-mask pada preview kecuali password default yang baru di-generate untuk user baru, dan **dilarang keras menimpa user eksisting**.
   - `'pii'` (misal `nik`): preview di-mask sebagian jika izin PII actor terbatas, di-hash via `PiiCryptoService` / `SensitiveDataService`, dan dilarang ditulis ke log plaintext.
4. **`fingerprint()` pada `FieldSchemaRegistry`**: Menghasilkan hash SHA-256 deterministik dari daftar key, tipe, required flags, dan constraint unik. Disimpan di `import_jobs.schema_fingerprint` saat preview agar jika definisi adapter berubah sebelum eksekusi, eksekusi diblokir dengan pesan terukur.

---

### 5.2. Spesifikasi Adapter 1: `UserImportAdapter` (`entity = 'petugas'`)

Menggantikan jalur posisional kaku `PetugasImport` dengan tetap **menjaga 100% aturan bisnis eksisting**:

#### A. Registrasi `FieldSchemaRegistry` (`UserImportAdapter::schema()`)

| Key | Label | Tipe | Wajib | Identifier | Aliases Utama | Normalisasi & Aturan Khusus |
|---|---|---|---|---|---|---|
| `name` | Nama Lengkap | `String` | Ya | Composite (`name + pd_asal`) | `nama`, `nama lengkap`, `nama petugas`, `full name`, `fullname`, `nama lengkap petugas` | `trim`, `collapse_spaces` |
| `nik` | NIK (16 Digit) | `Identifier` | Opsional | Primer (jika ada) | `nik`, `nik petugas`, `no ktp`, `nomor ktp`, `nomor induk`, `nomor induk kependudukan`, `identity_number` | `clean_nik_digits`, deteksi `E+` CSV loss, simpan terenkripsi + `nik_hash` |
| `no_wa` | No. WhatsApp / HP | `Phone` | Opsional (disarankan) | Tidak | `no wa`, `no. wa`, `whatsapp`, `nomor whatsapp`, `no hp`, `telepon`, `phone`, `telp`, `hp` | `normalize_phone_62` (`08..` → `628..`) |
| `email` | Email | `Email` | Auto-gen jika kosong | Unik sekunder | `email`, `e-mail`, `alamat email`, `surel` | `lowercase`, `trim`; jika kosong → `"{$username}@gmail.com"` |
| `pd_asal` | PD / Instansi Asal | `String` | Opsional | Composite (`name + pd_asal`) | `pd asal`, `pd_asal`, `opd`, `perangkat daerah`, `instansi`, `unit kerja`, `pd` | `trim`; dipakai disambiguasi nama sama |
| `kecamatan_id` | Kecamatan | `Relation` | Ya (atau infer dari kelurahan/scope) | Tidak | `kecamatan`, `nama kecamatan`, `kec`, `district`, `wilayah kecamatan` | `region.kecamatan` (`kabupaten_id = 480`), juga mengisi `users.kecamatan` via `syncWilayahNames()` |
| `kelurahan_id` | Kelurahan | `Relation` | Ya | Tidak | `kelurahan`, `nama kelurahan`, `kel`, `subdistrict`, `desa`, `wilayah kelurahan` | `region.kelurahan` (anak valid dari `kecamatan_id`), juga mengisi `users.kelurahan` |
| `rw` | RW | `Identifier` | Opsional | Tidak | `rw`, `no rw`, `nomor rw`, `rw_code` | `pad_digits_3` (`"2"` → `"002"`) |
| `rt` | RT | `Identifier` | Opsional | Tidak | `rt`, `no rt`, `nomor rt` | `pad_digits_3` (`"1"` → `"001"`) |
| `username` | Username | `String` | Auto-gen jika kosong | Unik sekunder | `username`, `user name`, `id login`, `akun` | `lowercase`, strip spasi/titik; generator `M.Akhyar` + suffix `_pdasal` |
| `password` | Password (User Baru) | `Secret` | Auto-gen untuk user baru | Tidak (`secret`) | `password`, `kata sandi`, `sandi`, `pass` | Auto-gen `"{$username}123"` untuk user baru + `Hash::make()`; **ABAIKAN TOTAL untuk user eksisting** |
| `nip` | NIP | `Identifier` | Opsional | Tidak | `nip`, `nomor induk pegawai` | `digits_only` / preserve leading zero |
| `jk` | Jenis Kelamin | `Enum` | Opsional | Tidak | `jk`, `jenis kelamin`, `gender`, `kelamin` | Map `Laki-laki`/`L`/`Pria` → `L`, `Perempuan`/`P`/`Wanita` → `P` |
| `alamat` | Alamat Domisili | `Text` | Opsional | Tidak | `alamat`, `alamat lengkap`, `address` | `trim`, `collapse_spaces` |

#### B. Kontrak Perilaku Bisnis `UserImportAdapter`
1. **Resolusi Eksisting Batch (Zero N+1)**:
   - Sekali query batch per 500 baris berdasarkan: (a) `nik_hash` jika `nik` dipetakan, (b) `username` ter-normalisasi / ter-generate, (c) `email`, dan (d) pasangan `(LOWER(name), LOWER(pd_asal))` untuk paritas 100% dengan `PetugasImport::findExisting()`.
2. **Penanganan Konflik Identitas**:
   - Jika baris cocok ke user eksisting via `name + pd_asal`, tetapi di Excel terdapat `email` atau `nik` yang sudah dimiliki user ID **berbeda** di tabel `users`, tandai baris status `conflict` (tidak boleh silently overwrite akun lain).
3. **Scope Wilayah & Hierarki Role (`UserPolicy` & `ScopeUser`)**:
   - `SUPER-ADMIN` boleh mengimpor ke seluruh kecamatan/kelurahan Kota Pekanbaru.
   - `ADMIN-KECAMATAN` dibatasi hanya pada baris dengan `kecamatan_id === $actor->kecamatan_id`; jika kolom Kecamatan tidak ada di file, sistem otomatis menyuntikkan konteks `$actor->kecamatan_id`.
   - `ADMIN-KELURAHAN` dibatasi pada `kelurahan_id === $actor->kelurahan_id`.
   - Setiap user baru wajib lolos `Gate::inspect('createWithPayload', [User::class, ...])` dengan target role `'USER'` (level 1).
4. **Partial Update & Proteksi Password**:
   - Update pada user eksisting **hanya memperbarui kolom yang dipetakan** pada `import_mappings` dan mengalami perubahan diff.
   - `password` pada user eksisting **TIDAK PERNAH diubah**. `username` dan `email` user eksisting tidak ditimpa secara otomatis kecuali pengguna secara eksplisit memetakan kolom tersebut dan mengaktifkan kebijakan update non-kredensial (default: `username` & `email` user eksisting dipertahankan sebagaimana `PetugasImport.php:273-274`).
5. **Post-Persist Hooks**:
   - Memanggil `$user->syncWilayahNames()` sehingga `users.kecamatan` dan `users.kelurahan` selalu konsisten dengan `kecamatan_id` dan `kelurahan_id`.
   - Memastikan role Spatie `'USER'` terpasang (`if (! $user->hasRole('USER')) { $user->assignRole('USER'); }`).
   - Jika `kelurahan_id` dan `rw` terisi, melakukan *safe upsert* `RegionalRw` (tanpa mengubah target yang sudah ada) dan menautkan `RegionalRwAssignment::firstOrCreate(['regional_rw_id' => $rw->id, 'user_id' => $user->id])`.

---

### 5.3. Spesifikasi Adapter 2: `RegionImportAdapter` (`entity = 'master_wilayah'`)

Dirancang khusus berdasarkan struktur relasional aktual SIDAK (`kecamatan` → `kelurahan` → `regional_rws` + ketiadaan tabel master `rt`):

#### A. Registrasi `FieldSchemaRegistry` (`RegionImportAdapter::schema()`)

| Key | Label | Tipe | Wajib | Identifier | Aliases Utama | Target Tabel & Aturan |
|---|---|---|---|---|---|---|
| `kecamatan_id` / `kecamatan_name` | Nama Kecamatan | `Relation` | Ya | Parent key | `kecamatan`, `nama kecamatan`, `kec`, `nm_kec`, `district`, `kecamatan_name` | Lookup/validasi terhadap `kecamatan` (`kabupaten_id = 480`) |
| `kecamatan_code` | Kode Kecamatan | `Identifier` | Opsional | Alt parent key | `kode kecamatan`, `kode_kec`, `kd_kec`, `full_code_kec` | Preserve leading zero (`"01"`, `"147101"`) |
| `kelurahan_id` / `kelurahan_name` | Nama Kelurahan | `Relation` | Ya | Parent key | `kelurahan`, `nama kelurahan`, `kel`, `nm_kel`, `desa`, `subdistrict` | Lookup terhadap `kelurahan` milik `kecamatan_id` |
| `kelurahan_code` | Kode Kelurahan | `Identifier` | Opsional | Alt key | `kode kelurahan`, `kode_kel`, `kd_kel`, `full_code_kel` | Preserve leading zero (`"1001"`, `"1471071005"`) |
| `pos_code` | Kode Pos Kelurahan | `Identifier` | Opsional | Tidak | `kode pos`, `kode_pos`, `pos_code`, `zip` | Update non-destruktif `kelurahan.pos_code` (5 digit string) |
| `rw` | Nomor RW | `Identifier` | Ya (untuk level RW) | Composite (`kelurahan_id + rw`) | `rw`, `no rw`, `nomor rw`, `kode rw`, `nama rw` | `pad_digits_3` (`"8"` → `"008"`); unique key pada `regional_rws` |
| `rw_name` | Nama / Label RW | `String` | Opsional | Tidak | `nama rw`, `keterangan rw`, `label rw`, `ket` | Default `"RW {$rw}"` bila kosong |
| `rt` | Nomor RT (Konteks/Agregasi) | `Identifier` | Opsional | Agregasi | `rt`, `no rt`, `nomor rt` | `pad_digits_3`. Karena tidak ada tabel `regional_rts`, adapter mengagregasi baris multi-RT per RW secara aman (lihat aturan di bawah) |
| `target_final` | Target Tagging Harian RW | `Integer` | Opsional | Tidak | `target`, `target rw`, `target harian`, `target final`, `target tagging`, `kuota` | Integer `0..100000`; perubahan **WAJIB** lewat `RegionalTargetService::updateTarget()` |
| `is_active` | Status Aktif RW | `Boolean` | Opsional | Tidak | `status`, `aktif`, `is_active`, `status rw` | Map `aktif/ya/1/true` → `true`, `nonaktif/tidak/0/false` → `false` |

#### B. Aturan Integritas & Pengolahan Hierarki pada `RegionImportAdapter`
1. **Validasi Parent-Child Ketat & Anti-Reparenting**:
   - `Kelurahan` yang cocok **WAJIB** memiliki `kelurahan.kecamatan_id === resolved_kecamatan.id`. Jika Excel menempatkan `Simpang Tiga` (Bukit Raya) di bawah `Sukajadi`, baris langsung ditandai **ERROR `HIERARCHY_MISMATCH`** disertai pesan *"Kelurahan Simpang Tiga terdaftar di bawah Kecamatan Bukit Raya, bukan Sukajadi"*.
   - Pemindahan paksa `kelurahan.kecamatan_id` via import **DIBLOKIR** agar tidak merusak relasi pada `buildings`, `form_answer_locations`, `form_answer_anomalies`, `map_blocks`, `users`, dan `kk_anggotas`.
2. **Perlindungan Identifier & Anti-Destruktif**:
   - Kolom `id` (primary key `kecamatan.id`, `kelurahan.id`, `regional_rws.id`) **tidak tersedia sebagai field `editable`** dan tidak dapat ditimpa.
   - `RegionImportAdapter` **tidak mendukung** penghapusan baris wilayah atau pembuatan `Kecamatan`/`Kelurahan` baru di luar daftar resmi Kemendagri Kota Pekanbaru secara tidak sengaja (pembuatan `Kecamatan`/`Kelurahan` baru hanya diperbolehkan jika memiliki `kode_kemendagri` valid dan aktor adalah `SUPER-ADMIN` dengan toggle eksplisit `"Izinkan Pembuatan Kelurahan/Kecamatan Baru"` yang default-nya `OFF`). Secara default, target write utama `RegionImportAdapter` adalah **entitas `regional_rws` + atribut aman `kelurahan.pos_code`**.
3. **Penanganan Kolom `RT` pada File Master Wilayah**:
   - Apabila pengguna mengunggah file ber-granularity per-RT (misal `Kelurahan Delima`, `RW 001`, `RT 001..005`), engine mendeteksi beberapa baris dengan composite key sama `(kelurahan_id, rw)`:
     - Jika nilai `target_final` kosong atau identik antar baris RT dalam RW yang sama → engine melakukan **kompaksi/agregasi otomatis ke 1 baris `regional_rws`** dan mencatat catatan info (`"5 baris RT digabung ke 1 unit RW 001"`).
     - Jika nilai `target_final` berbeda antar RT pada RW yang sama → engine menampilkan **Warning Konflik Agregasi** dengan opsi resolusi (`Ambil Jumlah/SUM Target RT` vs `Ambil Nilai Pertama` vs `Selesaikan Manual`) sebelum eksekusi.
4. **Snapshot Audit Target RW**:
   - Setiap pembaruan nilai `target_final` pada `regional_rws` wajib memanggil `RegionalTargetService::updateTarget($rw, $newTarget, $actor)` sehingga tabel `regional_rw_target_histories` dan `user_activity_logs` mencatat snapshot `target_sebelumnya` → `target_baru` secara konsisten dengan edit manual UI.
5. **Scope Otorisasi**:
   - Mematuhi `RegionalRwPolicy`: `SUPER-ADMIN`/`ADMINISTRATOR`/`ADMIN` lintas kota, `ADMIN-KECAMATAN` hanya untuk kecamatannya, `ADMIN-KELURAHAN` hanya untuk kelurahannya; `USER` ditolak (`403`).

---

## 6. Siklus Hidup Pipeline 8-Layer Mapping & Eksekusi (`State Diagram`)

```mermaid
stateDiagram-v2
    [*] --> uploaded: File tervalidasi & tersimpan di private disk
    uploaded --> configured: Sheet dipilih & baris header terkonfirmasi
    configured --> mapped: 8-Layer Mapping selesai & konflik kolom nol
    mapped --> reconciling: Pipeline membaca file ke staging & profil wilayah
    reconciling --> validating: Seluruh wilayah valid atau Bulk Override selesai
    validating --> ready: Ringkasan validasi & diff siap di Step 5
    ready --> validating: Inline edit staging / ganti strategi / reload
    ready --> executing: Konfirmasi Step 6 & dispatch ExecuteGenericImportJob
    executing --> paused_slice: Soft time budget (420s) tercapai
    paused_slice --> executing: Worker dispatch slice lanjutan
    executing --> completed: Semua batch sukses tanpa baris gagal
    executing --> completed_with_errors: Sebagian baris sukses & sebagian gagal
    executing --> failed: Fatal exception / schema_fingerprint mismatch
    executing --> cancelled: Dibatalkan pengguna via JobProgress
    completed_with_errors --> ready: Aksi Impor Ulang Baris Gagal (child job)
```
