# Arsitektur Pelindungan Data & Enkripsi — SIDAK / Surveyor Pekanbaru

> [!IMPORTANT]
> **Status Dokumen:** AUDIT MODE & DESIGN SPECIFICATION (Phase 1 — Read-Only Audit & Blueprint).  
> **Lingkup:** Perlindungan menyeluruh NIK, Nomor KK, dan *Sensitive Personal Identifiers* pada proyek **SIDAK / Surveyor Pekanbaru** (Laravel 13 + PHP 8.5 + PostgreSQL/PostGIS).  
> **Peringatan Eksekusi:** Belum ada perubahan schema database, migration, backfill, maupun modifikasi kode produksi yang dijalankan pada fase audit ini.

---

## 1. Ringkasan Eksekutif

Audit menyeluruh terhadap codebase (`app/`, `database/`, `routes/`, `config/`) dan database PostgreSQL aktual (`db_sidak`) menunjukkan bahwa **data identitas pribadi penduduk dalam jumlah masif masih tersimpan sebagai plaintext** di beberapa lapisan penyimpanan inti, meskipun infrastruktur awal *Population Data Hub* (`PiiCryptoService`, `persons`, `person_identifiers`, `building_ownerships`) sudah mulai dibangun.

### Temuan Kritis Audit (Live Database `db_sidak`)

| Lokasi Penyimpanan | Total Baris | Paparan Plaintext Saat Ini | Tingkat Risiko |
|---|---:|---|---|
| `kk_anggotas.nik` | 173.188 | **173.188 (100% Plaintext)** | **KRITIS** |
| `kks.no_kk` | 52.805 | **52.805 (100% Dual-Stored Plaintext)** di kolom `no_kk` meskipun `no_kk_encrypted` & `no_kk_hash` sudah terisi | **KRITIS** |
| `form_answers.answers` (`jsonb`) | 72.331 | **72.331 survei (~173.188 NIK + ~52.805 No. KK + ~30.473 NIK Pemilik Bangunan plaintext di JSONB)** | **KRITIS** |
| `mv_dashboard_data_warga_pku_facts_warga` (MV) | 173.188 | **173.187 (100% Plaintext NIK)** diekstrak langsung dari `form_answers.answers` | **KRITIS** |
| `opd_dataset_records` (`source_record_key`, `raw_payload`, `mapped_payload`) | 41.815 | **39.373 `source_record_key = 'nik:<plaintext>'` & 41.815 JSONB berisi plaintext NIK** | **KRITIS** |
| `opd_dataset_record_histories` (`raw_payload`, `mapped_payload`) | 32.636 | **32.636 baris JSONB berisi plaintext NIK historis** | **KRITIS** |
| `integrasi_data_opd` (VIEW) | 41.815 | **100% ekspos plaintext NIK** karena proyeksi view memprioritaskan `r.mapped_payload->>'nik'` | **KRITIS** |
| `form_answer_workflow_histories` & `form_answers.logs` | 2.511 / 2.134 | **2.511 baris workflow history & 2.134 baris JSON log survei berisi NIK 16-digit plaintext** | **TINGGI** |
| `users.nik` | 98 | **98 pengguna/surveyor/warga SSO memiliki NIK plaintext** | **TINGGI** |
| `backup_db_surveyor.dump` & `BackupService` | 1 file dump di root | **Dump PostgreSQL unencrypted berisi seluruh PII plaintext di root proyek** | **KRITIS** |
| `persons`, `person_identifiers`, `building_ownerships` | 173.188 / 173.188 / 30.473 | **0 plaintext** (sudah terenkripsi via `PiiCryptoService`, namun masih memakai fallback `APP_KEY` & tanpa *key versioning*) | **SEDANG** |

Selain paparan penyimpanan, audit juga menemukan **6 bug dan celah kebocoran arsitektural kritikal**:
1. **Mismatch Hash pada `MapOpdCatalogService::collectCitizensForAnswers()`** (`hash('sha256', ...)` vs `hash_hmac('sha256', ..., $key)`).
2. **Bug Nama Kolom pada `PopulationSyncService::dispatchRealtimeOpdEnrichment()`** (mengakses `primary_nik_encrypted` yang tidak ada di tabel `persons`; kolom aktual adalah `primary_nik`).
3. **Kebocoran Plaintext NIK di Payload Queue & Log** (`HighSpeedChunkSyncJob`, `ChunkSyncOpdJob`, `SyncNikToOpdJob`, `RefreshOpdNikJob` menyimpan NIK plaintext di payload job dan mencetaknya ke log saat error).
4. **Query Substring (`ILIKE '%...%'`) di 10+ Controller/Livewire** yang tidak akan kompatibel setelah kolom `nik` dan `no_kk` dienkripsi secara non-deterministik.
5. **Eksposur `nik_list` Plaintext Masif pada Map View API** (`/internal/map-data/coordinates` mengirim array NIK plaintext hingga 5.000 rumah per panggilan).
6. **Sinkronisasi Kredensial & Backup Tanpa Pemisahan Kunci** (`APP_KEY` digunakan sebagai kunci enkripsi PII dan fallback blind index).

---

## 2. Arsitektur Target (Defense-in-Depth)

```mermaid
flowchart TD
    subgraph Ingestion["Boundary Input (API, Livewire, Excel Import, OPD Sync, Restore)"]
        A1[Mobile Survey API & Livewire Forms]
        A2[OPD API Fetcher & Webhook Callback]
        A3[OPD Dynamic Excel Importer]
        A4[Restore & Legacy Sync Commands]
    end

    subgraph CoreCrypto["Centralized Security Boundary (app/Services/Security)"]
        S1[SensitiveDataService<br/>Normalize + AES-256-GCM + AAD]
        S2[Blind Index Engine<br/>HMAC-SHA-256 Domain-Separated]
        S3[SensitiveFieldResolver<br/>JSONB & OPD Semantic Detector]
        S4[SensitiveDataAccessPolicy<br/>RBAC + Purpose + Masking]
        S5[SensitiveDataAuditLogger<br/>No-PII Access Trail]
    end

    subgraph KeyStore["Isolated Key Management (Outside DB & Git)"]
        K1[KEK / Master Secret<br/>KMS / Secrets File 0400]
        K2[Versioned DEK NIK & KK<br/>v1, v2...]
        K3[Versioned Blind Index Keys<br/>K_bi_nik, K_bi_kk]
    end

    subgraph Database["PostgreSQL (Zero Plaintext Core Storage)"]
        D1[(persons & person_identifiers<br/>Ciphertext + HMAC Hash + Masked)]
        D2[(kks & kk_anggotas<br/>Ciphertext + HMAC Hash + Masked)]
        D3[(form_answers.answers<br/>Hybrid JSONB: Encrypted + Hash + Masked)]
        D4[(opd_dataset_records & histories<br/>key=nik_hash + Protected JSONB)]
        D5[(Materialized Views & Search Index<br/>Masked + Hash Only)]
    end

    subgraph Consumption["Boundary Output (Zero-Decryption Default)"]
        C1[GIS Map View & Tables<br/>person_id + Masked NIK Only]
        C2[Analytics & AI Guard<br/>Aggregates & Redacted Samples]
        C3[Authorized Unmasked View/Export<br/>Explicit Decrypt + Audit Log]
    end

    A1 & A2 & A3 & A4 --> S3 --> S1 & S2
    K1 --> K2 & K3
    K2 --> S1
    K3 --> S2
    S1 & S2 --> D1 & D2 & D3 & D4 & D5
    D1 & D2 & D3 & D4 & D5 --> S4
    S4 -->|Default Role / Map / List| C1 & C2
    S4 -->|Authorized + Audited| S5 --> C3
```

### Prinsip Arsitektur Utama
1. **Authenticated Encryption (AES-256-GCM + AAD)** dengan *nonce* acak 96-bit per enkripsi (non-deterministik), format terversi `enc:v1:<key_id>:<payload>`, dan *Additional Authenticated Data* untuk mencegah substitusi domain (`nik` vs `no_kk`).
2. **Domain-Separated Blind Index (`HMAC-SHA-256`)** dengan kunci terpisah dari kunci enkripsi, konsisten lintas seluruh tabel warga (`persons`, `kk_anggotas`, `building_ownerships`) dan lintas dataset OPD (`opd_dataset_records`, `opd_person_matches`, `integrasi_opd_search_index`) agar pencarian eksak dan `JOIN` tetap berjalan dalam kompleksitas **O(1) B-Tree index**.
3. **Hybrid JSON Protection pada `form_answers.answers` & `opd_dataset_records`**: Melindungi nilai sensitif secara selektif dengan mempertahankan struktur JSONB agar fungsi *dynamic form*, *Materialized Views*, dan *reporting* tetap kompatibel tanpa menyimpan plaintext.
4. **Zero-Decryption Read Path untuk UI List, Peta GIS & Analytics**: 99% query tampilan daftar, popup peta, dan agregasi analitik cukup membaca kolom `*_masked` dan `*_hash` / `person_id` tanpa beban dekripsi CPU.
5. **Explicit Decryption & Role-Based Masking**: Model Eloquent tidak pernah membocorkan plaintext via `toArray()` atau serialisasi JSON; dekripsi hanya terjadi pada *boundary* terotorisasi dengan pencatatan audit tanpa PII plaintext.
6. **Migrasi Bertahap *Expand-and-Contract* (6 Fase)**: Zero downtime, *resumable chunked backfill*, dan gerbang verifikasi otomatis sebelum penghapusan kolom plaintext.

---

## 3. Indeks Dokumentasi Lengkap (`docs/security/data-protection/`)

| No | Dokumen | Fokus Bahasan |
|---:|---|---|
| 1 | [README.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/README.md) | Ringkasan eksekutif, arsitektur high-level, indeks dokumen, dan matriks acceptance criteria |
| 2 | [SENSITIVE_DATA_INVENTORY.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/SENSITIVE_DATA_INVENTORY.md) | Inventaris seluruh tabel, kolom, JSONB, view, file, log, queue, dan backup berisi PII |
| 3 | [CONSUMER_DEPENDENCY_MAP.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/CONSUMER_DEPENDENCY_MAP.md) | Matriks 60+ consumer NIK & No. KK (Command, Job, API, Livewire, Export, Service) |
| 4 | [THREAT_MODEL.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/THREAT_MODEL.md) | Pemodelan ancaman STRIDE, *trust boundaries*, risk register, dan batasan keamanan |
| 5 | [ENCRYPTION_ARCHITECTURE.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/ENCRYPTION_ARCHITECTURE.md) | Spesifikasi kriptografi AES-256-GCM, format ciphertext, dan arsitektur `SensitiveDataService` |
| 6 | [KEY_MANAGEMENT.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/KEY_MANAGEMENT.md) | Pemisahan 4 kelas kunci, *envelope encryption*, rotasi *zero-downtime*, dan recovery |
| 7 | [BLIND_INDEX_DESIGN.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/BLIND_INDEX_DESIGN.md) | Desain `HMAC-SHA-256`, normalisasi string, domain separation, dan strategi pencarian |
| 8 | [DATA_MIGRATION_PLAN.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/DATA_MIGRATION_PLAN.md) | Desain skema `kk_anggotas`, JSONB `form_answers`, dataset OPD, dan 6 fase migrasi |
| 9 | [API_AND_MAP_COMPATIBILITY.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/API_AND_MAP_COMPATIBILITY.md) | Kompatibilitas endpoint API mobile, internal map provider, search, dan RBAC masking |
| 10 | [COMMANDS_AND_JOBS.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/COMMANDS_AND_JOBS.md) | Blueprint refaktor `SyncKKFromSurveyAnswer`, `RestoreSurveyorDataCommand`, & Queue Jobs |
| 11 | [BACKUP_AND_RESTORE.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/BACKUP_AND_RESTORE.md) | Pengamanan import Excel, export Excel bertingkat, backup terenkripsi, WAL & replica |
| 12 | [PERFORMANCE_TEST_PLAN.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/PERFORMANCE_TEST_PLAN.md) | Metodologi benchmark baseline vs target, `EXPLAIN ANALYZE`, dan optimasi latensi |
| 13 | [SECURITY_TEST_PLAN.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/SECURITY_TEST_PLAN.md) | Rencana automated test (Unit, DB, Command, API/Map) & evaluasi kepatuhan UU PDP 27/2022 |
| 14 | [IMPLEMENTATION_ROADMAP.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/IMPLEMENTATION_ROADMAP.md) | Work Packages (WP-1 s/d WP-8), jadwal bertahap, rollback plan, & 24 acceptance criteria |

---

## 4. Ringkasan Kepatuhan UU No. 27 Tahun 2022 (UU PDP)

Sistem SIDAK Pekanbaru memproses **>173.000 data kependudukan individu** dan melakukan **pencocokan lintas-instansi OPD (Bapenda, Dinsos, Dinkes, Disnaker, DP3A, Disdik, PUPR, Diskop-UMKM, Disperindag)**. Berdasarkan **Pasal 34 UU No. 27 Tahun 2022**, pemrosesan skala besar serta pencocokan/penggabungan himpunan data yang berbeda termasuk **pemrosesan berisiko tinggi** yang mewajibkan **Penilaian Dampak Pelindungan Data Pribadi (DPIA)** dan langkah teknis keamanan sesuai **Pasal 35–39** (enkripsi, pseudonimisasi/masking, pembatasan akses, pencatatan aktivitas pemrosesan, dan ketahanan sistem pemulihan).

> [!NOTE]
> Analisis regulasi dalam dokumentasi ini bersifat **rekomendasi arsitektural teknis**. Penetapan kesimpulan hukum resmi tetap wajib melibatkan Pejabat Pelindungan Data Pribadi (DPO) dan Bagian Hukum Pemerintah Kota Pekanbaru.

---

## 5. Matriks 24 Acceptance Criteria

| # | Kriteria Penerimaan | Dokumen Acuan |
|---:|---|---|
| 1 | NIK tidak lagi tersimpan plaintext pada lokasi database cakupan (`kk_anggotas`, `persons`, `users`, dll.) | [SENSITIVE_DATA_INVENTORY.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/SENSITIVE_DATA_INVENTORY.md), [DATA_MIGRATION_PLAN.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/DATA_MIGRATION_PLAN.md) |
| 2 | Nomor KK tidak lagi tersimpan plaintext pada lokasi database cakupan (`kks.no_kk`, `form_answers`) | [DATA_MIGRATION_PLAN.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/DATA_MIGRATION_PLAN.md) |
| 3 | NIK dalam JSON `form_answers.answers` terlindungi | [DATA_MIGRATION_PLAN.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/DATA_MIGRATION_PLAN.md) |
| 4 | NIK dalam dataset OPD (`opd_dataset_records`, `histories`, `integrasi_opd_search_index`) terlindungi | [DATA_MIGRATION_PLAN.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/DATA_MIGRATION_PLAN.md) |
| 5 | Pencarian exact NIK tetap bekerja melalui blind index (`HMAC-SHA-256`) | [BLIND_INDEX_DESIGN.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/BLIND_INDEX_DESIGN.md) |
| 6 | Matching lintas tabel tetap bekerja | [BLIND_INDEX_DESIGN.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/BLIND_INDEX_DESIGN.md) |
| 7 | Matching lintas OPD tetap bekerja | [BLIND_INDEX_DESIGN.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/BLIND_INDEX_DESIGN.md) |
| 8 | `SyncKKFromSurveyAnswer` tetap berfungsi & idempotent | [COMMANDS_AND_JOBS.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/COMMANDS_AND_JOBS.md) |
| 9 | `RestoreSurveyorDataCommand` tetap berfungsi & bebas reinjeksi plaintext | [COMMANDS_AND_JOBS.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/COMMANDS_AND_JOBS.md) |
| 10 | Seluruh command dan jobs existing yang menggunakan NIK diperbarui | [CONSUMER_DEPENDENCY_MAP.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/CONSUMER_DEPENDENCY_MAP.md), [COMMANDS_AND_JOBS.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/COMMANDS_AND_JOBS.md) |
| 11 | API tetap berfungsi | [API_AND_MAP_COMPATIBILITY.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/API_AND_MAP_COMPATIBILITY.md) |
| 12 | Map View tetap berfungsi penuh (filter, layer, popup, search, drilldown) | [API_AND_MAP_COMPATIBILITY.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/API_AND_MAP_COMPATIBILITY.md) |
| 13 | Analytics & Materialized Views tetap berfungsi | [DATA_MIGRATION_PLAN.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/DATA_MIGRATION_PLAN.md), [API_AND_MAP_COMPATIBILITY.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/API_AND_MAP_COMPATIBILITY.md) |
| 14 | Import dan export tetap aman (cleanup temp file & masking default) | [BACKUP_AND_RESTORE.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/BACKUP_AND_RESTORE.md) |
| 15 | Tidak ada NIK plaintext pada log (`laravel.log`, `SurveyLogHelper`, `workflow_histories`) | [SENSITIVE_DATA_INVENTORY.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/SENSITIVE_DATA_INVENTORY.md), [ENCRYPTION_ARCHITECTURE.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/ENCRYPTION_ARCHITECTURE.md) |
| 16 | Tidak ada NIK plaintext pada queue payload (`jobs` & `failed_jobs`) | [COMMANDS_AND_JOBS.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/COMMANDS_AND_JOBS.md) |
| 17 | Tidak ada NIK plaintext pada response API tanpa izin | [API_AND_MAP_COMPATIBILITY.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/API_AND_MAP_COMPATIBILITY.md) |
| 18 | Key tidak berada dalam database atau repository | [KEY_MANAGEMENT.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/KEY_MANAGEMENT.md) |
| 19 | Key rotation dapat dilakukan (enkripsi & blind index) | [KEY_MANAGEMENT.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/KEY_MANAGEMENT.md) |
| 20 | Backup dan recovery dapat diuji | [BACKUP_AND_RESTORE.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/BACKUP_AND_RESTORE.md) |
| 21 | Proses backfill dapat di-resume | [DATA_MIGRATION_PLAN.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/DATA_MIGRATION_PLAN.md) |
| 22 | Tidak ada kehilangan data | [DATA_MIGRATION_PLAN.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/DATA_MIGRATION_PLAN.md) |
| 23 | Performa telah dibandingkan dengan baseline | [PERFORMANCE_TEST_PLAN.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/PERFORMANCE_TEST_PLAN.md) |
| 24 | Seluruh perubahan terdokumentasi dan mempunyai automated test | [SECURITY_TEST_PLAN.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/SECURITY_TEST_PLAN.md), [IMPLEMENTATION_ROADMAP.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/security/data-protection/IMPLEMENTATION_ROADMAP.md) |
