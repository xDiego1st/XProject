# 08 — Keamanan, Integritas Data, & Performa (*Security, Data Integrity & Performance*)

> **Dokumen:** 08-security-and-performance.md  
> **Standar Acuan:** Zero-Trust RBAC (`AuthorizationService` + `ScopeUser`), `SensitiveDataService` PII Encryption, *Scheduler Task V.1.0*, dan PostgreSQL Batch Savepoint Atomicity.

---

## 1. Kontrol Keamanan & Otorisasi (*Security & Authorization*)

### 1.1. Zero-Trust Target Entity Resolution
- **Server-Side Whitelist Only (`ImportAdapterRegistry`)**: Klien/browser **dilarang** mengirimkan nama tabel (`users`, `regional_rws`), nama model (`App\Models\User`), atau daftar kolom SQL yang boleh diisi. Komponen hanya menerima string `entity` yang dicocokkan ke enum/peta tertutup di `ImportAdapterRegistry` (`'petugas' => UserImportAdapter::class`, `'master_wilayah' => RegionImportAdapter::class`). Jika key tidak terdaftar → `403` / `404`.
- **Zero Mass-Assignment**: Adapter mengonstruksi payload tulis **hanya** dari daftar key pada `FieldSchemaRegistry` yang berstatus `editable = true` dan termasuk dalam kolom yang dipetakan oleh pengguna.

### 1.2. Matriks Otorisasi RBAC & Scope Data per Entitas

| Aksi / Entitas | `SUPER-ADMIN` | `ADMINISTRATOR` / `ADMIN` | `ADMIN-KECAMATAN` | `ADMIN-KELURAHAN` | `ADMIN-OPD` / `USER` |
|---|---|---|---|---|---|
| **Import Data Petugas (`petugas`)** | Penuh seluruh kota (wajib punya izin atau role admin) | Sesuai `UserPolicy::create` + scope wilayah jika terikat; hanya role di bawah level aktor (`USER`) | Wajib `user.create` + **terkunci `kecamatan_id` sendiri**; baris kecamatan lain = error `SCOPE_VIOLATION` | Wajib `user.create` + **terkunci `kelurahan_id` sendiri**; baris kelurahan lain = error `SCOPE_VIOLATION` | **Ditolak (`403`)** (kecuali diberi permission eksplisit & di bawah `UserPolicy`) |
| **Import Master Wilayah (`master_wilayah`)** | Penuh seluruh Kecamatan, Kelurahan (`pos_code`), & RW Pekanbaru | Penuh sesuai `RegionalRwPolicy::create`/`update` | **Terkunci `kecamatan_id` sendiri** (RW & target RW dalam kecamatannya) | **Terkunci `kelurahan_id` sendiri** (RW & target RW dalam kelurahannya) | **Ditolak (`403`)** (`RegionalRwPolicy` menolak `USER` untuk `create`/`update`/`updateTarget`) |
| **Akses Riwayat & Download Error Report** | Dapat melihat seluruh job | Melihat job dalam ruang lingkupnya | **Hanya** job milik sendiri atau dalam `kecamatan_id` miliknya | **Hanya** job milik sendiri atau dalam `kelurahan_id` miliknya | **Ditolak** (`ImportJobPolicy::view` mewajibkan `actor_id === $user->id` jika diizinkan) |
| **Kelola Mapping Profile Global** | Ya (`visibility_scope = 'global'`) | Hanya profil `'private'` / `'scope'` sendiri | Hanya profil `'private'` / `'scope'` kecamatannya | Hanya profil `'private'` / `'scope'` kelurahannya | Tidak |

**Worker-Time Re-Authorization:** Mengikuti pola pengamanan pada `ImportOpdDynamicExcelJob:76-107`, sebelum mengeksekusi batch pertama pada queue worker `ExecuteGenericImportJob`, job **WAJIB** memuat ulang model `User::find($job->actor_id)` terkini dari database dan memanggil kembali `$adapter->authorizeAccess($actor, ...)` untuk mencegah kasus di mana hak akses atau scope wilayah user sudah dicabut di antara waktu konfirmasi (Step 6) dan waktu worker berjalan.

### 1.3. Keamanan File Upload & Spreadsheet Parser
1. **Validasi Ganda File**: Periksa ekstensi (`xlsx`, `xlsm`, `xls`, `csv`) **dan** MIME type asli file menggunakan `finfo_file()` (`application/vnd.openxmlformats-officedocument.spreadsheetml.sheet`, `application/vnd.ms-excel`, `text/csv`, `text/plain`, `application/zip`). Tolak mismatch atau file executable yang disamarkan.
2. **Batas Ukuran & Dimensi**: Batas ukuran per file `200 MB` (konfigurasi per adapter di `config/import.php`, mis. `50 MB` untuk Petugas/Wilayah), jumlah maksimal kolom per sheet `200` kolom.
3. **Proteksi XXE (*XML External Entity*) & Zip-Bomb**:
   - Pada `XMLReader`, pastikan entitas eksternal tidak pernah diproses (`libxml_set_external_entity_loader` null / default PHP 8.5 aman tanpa `LIBXML_NOENT`).
   - Pada `extractFastWorksheetInfo` / pembukaan `ZipArchive`, inspeksi total ukuran *uncompressed entries* (khususnya `xl/worksheets/*.xml` dan `xl/sharedStrings.xml`); **tolak file apabila rasio kompresi $> 100:1$ dan ukuran terekstrak melebihi $512\text{ MB}$** serta verifikasi tidak ada path traversal (`../`) pada nama entry zip (*Zip-Slip protection*).
4. **Private Storage & Akses File Terkontrol**:
   - File disimpan eksklusif di disk lokal non-publik (`storage/app/private/imports/{entity}/{job_uuid}/`), **tidak pernah** di `storage/app/public/` agar tidak dapat diakses melalui URL statis.
   - Unduhan file hasil ekspor error hanya dilayani melalui controller/endpoint terautentikasi yang lolos `Gate::authorize('downloadReport', $importJob)`.
5. **Proteksi Formula Injection (CSV/Excel Output)**:
   - Setiap sel string yang diekspor ke Laporan Error `.xlsx` atau Export Preview wajib melewati sanitizer: jika diawali `=`, `+`, `-`, `@`, `\t`, atau `\r`, awali dengan apostrof tunggal `'` agar Excel tidak mengeksekusi payload berbahaya (*DDE / Command Injection*).
6. **Proteksi Data Sensitif (PII & Password)**:
   - `nik` pada preview di UI atau log audit tidak pernah dicetak utuh di `user_activity_logs` / `scheduled_task_logs`. Di DB `users`, `nik` diproses lewat model hook `SensitiveDataService` (`nik_encrypted` + `nik_hash` + masking `nik`).
   - Kolom `password` tidak pernah dicatat dalam `scheduled_task_logs`, `import_mappings`, atau `error_report`, dan payload password staging di-scrub (`[REDACTED]`) segera setelah job selesai.
   - **Larangan Mutlak Password Eksisting**: `UserImportAdapter` memblokir perubahan kolom `password` pada semua baris dengan `existing_record_id !== null`.

---

## 2. Integritas Data, Kebijakan Atomisitas, & Penanganan Kasus Ekstrem

### 2.1. Kebijakan Atomisitas Eksplisit (Tanpa Klaim Rollback Palsu)
Mesin **tidak menjanjikan** fitur *"Global Undo/Rollback pasca commit selesai"* apabila mekanisme snapshot penuh tidak dibangun. Sebaliknya, mesin menyediakan **dua mode atomisitas yang jujur, terukur, dan terverifikasi**:

1. **Mode Default — Chunked Batch Transaction + Per-Row PostgreSQL `SAVEPOINT` (Untuk Semua Ukuran & Skala Besar):**
   - Data dieksekusi dalam batch berukuran **500 baris** per transaksi `DB::transaction(...)`.
   - Di dalam satu batch, setiap operasi tulis baris dibungkus `SAVEPOINT sp_import_row_{id}` (atau `DB::transaction` nested savepoint di PostgreSQL).
   - Jika **1 baris** di antara ribuan baris gagal akibat constraint database tak terduga (misal `UniqueViolation` yang muncul bersamaan dari transaksi lain), **hanya baris tersebut yang di-`ROLLBACK TO SAVEPOINT`**, ditandai `execution_status = 'failed'` dengan pesan error asli pada `import_staging_rows`, dan 499 baris lain dalam batch tetap berhasil disimpan tanpa menggagalkan keseluruhan import ribuan baris lainnya.
2. **Mode Opsional — Strict All-or-Nothing (`strict_atomic = true`):**
   - Hanya diaktifkan jika pengguna memilihnya di Step 6 **dan** jumlah baris eksekusi $\le 1.000$ baris.
   - Seluruh baris dieksekusi di dalam **satu transaksi tunggal**. Jika 1 baris gagal, seluruh transaksi di-rollback penuh (`0` record masuk ke produksi) dan seluruh baris tetap berstatus `pending`/`failed`.

### 2.2. Matriks Penanganan 7 Skenario Kegagalan & Konkurensi (Bagian 13 PRD)

| Skenario Kritis | Mekanisme Teknis Penanganan |
|---|---|
| **1. Satu baris gagal di antara ribuan baris valid** | Pada Mode Default, PostgreSQL `SAVEPOINT` mengisolasi baris tersebut, mencatat error di `import_staging_rows.execution_error`, menginkremen `failed_count`, dan melanjutkan sisa baris valid; laporan error `.xlsx` langsung tersedia di Step 8 untuk diunduh dan di-*reprocess*. |
| **2. Database mengalami error di tengah proses** | Transaksi batch yang sedang aktif otomatis rollback penuh untuk 500 baris pada batch tersebut (tidak ada half-written row). Baris-baris dari batch sebelumnya sudah tersimpan dengan `execution_status IN ('inserted','updated')`, sedangkan batch yang gagal dan sisanya tetap berstatus `execution_status = 'pending'`. |
| **3. Queue worker berhenti / timeout / SIGTERM** | `ExecuteGenericImportJob` mewarisi `TrackedJob` (*Scheduler Task V.1.0*) dengan `softTimeBudgetSeconds = 420` (selaras `ImportOpdDynamicExcelJob`) dan cursor idempoten `WHERE execution_status = 'pending'`. Saat dilanjutkan oleh *continuation slice* atau di-retry oleh `SchedulerTaskRecoveryService`, worker **hanya** memproses baris `pending` sehingga **0 data terduplikasi**. |
| **4. Pengguna mengirimkan file yang sama dua kali (Double Submit)** | 1) **Active Lock Guard:** `import_jobs.idempotency_key` (`sha256(actor + entity + scope + files_sha256 + mapping_hash)`) dicek sebelum job masuk queue; jika sudah ada job identik berstatus `queued`/`executing`, request kedua ditolak dan diarahkan memantau job aktif. 2) **Data-Level Idempotency:** Jika dijalankan ulang setelah selesai, seluruh baris yang sama terdeteksi sebagai `identical` dan di-auto-skip. |
| **5. Dua pengguna mengimpor ke entitas & scope sama secara bersamaan** | Saat eksekusi batch pada `ExecuteGenericImportJob`, worker mengakuisisi distributed lock `Cache::lock("import:exec:{$entityType}:{$scopeKey}", 120)` per batch (atau menunggu hingga 30 detik), dipadukan dengan indeks unik PostgreSQL (`users_username_unique`, `users_email_unique`, `unique_rw_per_kelurahan`) dan re-lookup `findExistingBatch` tepat sebelum menulis batch. |
| **6. Relasi wilayah berubah setelah Preview (Step 5 → Step 7)** | Sebelum menulis setiap batch di worker, `ExecuteGenericImportJob` memverifikasi keberadaan dan kesesuaian `kelurahan.kecamatan_id` langsung di PostgreSQL; jika wilayah target dihapus atau tidak cocok lagi, baris tersebut ditandai `failed` dengan alasan *"Master wilayah berubah setelah pratinjau"*. |
| **7. Schema entitas (`FieldSchemaRegistry`) berubah setelah Preview** | `import_jobs.schema_fingerprint` dibandingkan dengan `adapter->schema($context)->fingerprint()` tepat saat Step 6 konfirmasi dan di awal `ExecuteGenericImportJob::handle()`. Jika tidak sama → **eksekusi diblokir** dengan status `failed` dan pesan *"Skema entitas telah diperbarui; silakan lakukan pratinjau ulang."* |

---

## 3. Arsitektur Performa & Skalabilitas (*Performance & Scalability*)

1. **O(1) Memory Streaming Reader (`StreamingSpreadsheetReader`)**:
   - File `.xlsx`/`.xlsm` dibaca menggunakan `ZipArchive` + `XMLReader` (`next('row')`) sehingga objek DOM `PhpSpreadsheet\Spreadsheet` tidak pernah dialokasikan untuk file besar.
   - File `.csv` dibaca baris demi baris dengan `fgetcsv()` dan auto-deteksi delimiter `, ; \t |`.
   - File `.xls` biner lawas dibaca dalam chunk `2.000` baris via `RowRangeReadFilter` + pemanggilan wajib `$spreadsheet->disconnectWorksheets(); unset($spreadsheet);` di setiap akhir chunk.
2. **Staging Threshold & Fast Preview**:
   - File $\le 2.500$ baris (selaras `OpdDynamicImportService::FAST_PREVIEW_THRESHOLD`): validasi staging diselesaikan secara sinkron dalam 1–3 detik.
   - File $> 2.500$ baris: Step 3 → Step 4/5 men-dispatch `PrepareImportStagingJob` di queue `bulk` (`Scheduler Task V.1.0`) agar parsing & validasi puluhan ribu baris ke `import_staging_rows` berjalan asinkron tanpa HTTP timeout, sementara UI mem-paginate `import_staging_rows` 25 baris per halaman (nol bloat memori DOM & payload Livewire).
3. **Zero N+1 Query Policy**:
   - **Resolusi Wilayah Batch**: Seluruh 15 Kecamatan & 83 Kelurahan Kota Pekanbaru dimuat dalam **2 query** di constructor `IntelligentRegionResolver` dan dicocokkan dalam memori ($O(1)$ hash lookup).
   - **Lookup Eksisting Batch**: `findExistingBatch()` memecah `500` baris per chunk dan mengeksekusi **1–3 query `whereIn`** per chunk (e.g. `whereIn('nik_hash', ...)`, `whereIn('username', ...)`, `whereIn('email', ...)`), **bukan** 1 query per baris!
   - **Staging Batch Insert**: Penulisan ke `import_staging_rows` memakai `DB::table('import_staging_rows')->insert($chunk)` per `500` baris.
4. **Progressive App-Shell Compliance (Halaman Host)**:
   - Pada halaman `/admin/data/user/user/list` dan `/data/master/wilayah`, komponen `<livewire:import.universal-import-wizard>` di-render dalam kondisi `lazy`/dormant saat wizard belum dibuka (`$isOpen = false`), sehingga beban query awal halaman host bertambah **0 query** dan **< 5 ms** waktu render.
5. **Kebijakan Benchmark Kapasitas (Tanpa Angka Asumsi)**:
   - PRD ini menetapkan target desain arsitektural (chunk size `500`, preview threshold `2.500`, time-slice `420s`), sementara angka SLA throughput absolut (detik per 10.000 / 50.000 baris untuk `UserImportAdapter` dengan `Hash::make` bcrypt vs `RegionImportAdapter`) **wajib diukur dan ditetapkan melalui benchmark aktual pada Fase 6** di lingkungan server SIDAK (mengingat `Hash::make()` pada user baru secara alami memakan waktu CPU bcrypt per user baru dibanding operasi database murni pada Master Wilayah).
