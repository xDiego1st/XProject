# Cari & Inspeksi NIK Warga Berbasis Scope OPD

> **Dokumen:** `docs/modules/admin-opd/NIK_INSPECTION.md`  
> **Lingkup:** Pengamanan dan scoping fitur *Cari & Inspeksi NIK Warga* pada `ExecutiveNikInspector` (di dalam `/executive-intelligence`) serta `OpdNikInspector` (`/opd/nik-inspector`), integrasi blind index `HMAC-SHA-256`, kebijakan masking, anti-kebocoran eksistensi lintas OPD, dan audit akses PII (`pii_access_audit_logs`).

---

## 1. Temuan Audit Kritis pada Implementasi Existing

Audit terhadap `app/Livewire/Analytics/ExecutiveNikInspector.php` (690 baris) dan `app/Livewire/Opd/OpdNikInspector.php` menemukan **6 kelemahan keamanan kritis** bila dibuka untuk `ADMIN-OPD` (dan beberapa kelemahan yang juga perlu ditambal untuk semua role):

1. **Lookup `KkAnggota` Global Tanpa Prasyarat Match OPD (`ExecutiveNikInspector.php:110-132`):** Saat NIK dicari, backend langsung mengambil data warga lengkap (`kk`, `kelurahanRef`, `kecamatanRef`, `building`, `answer`, koordinat GPS) meskipun warga tersebut **tidak terdaftar** pada dataset OPD pengguna. Jika dibiarkan, `ADMIN-OPD` dapat menjadikan kotak pencarian NIK sebagai alat *mass-enumeration* data kependudukan 173.188 warga Pekanbaru!
2. **Query Seluruh OPD Aktif (`loadMasterOpdsWithDatasets()`, baris 325–351):** Mengambil semua `Opd` aktif dan menampilkan daftar seluruh dataset lintas OPD beserta status `EXIST` / `NOT_FOUND`.
3. **Hardcoded Plaintext Sample NIK (`baris 44–48`):** `$sampleNiks` mencantumkan 3 NIK 16-digit langsung di kode & UI (`1471111501750041`, `1471082610920001`, `1471010101900002`).
4. **Paparan Plaintext NIK, No. KK & Raw JSON Payload:** Menampilkan NIK 16 digit utuh, No. KK hasil dekripsi utuh, serta `<pre>` berisi raw JSON `mapped_payload` tanpa memverifikasi `SensitiveDataAccessPolicy`.
5. **Zero PII Audit Logging:** `App\Services\Security\SensitiveDataAuditLogger` (`pii_access_audit_logs`) **tidak pernah dipanggil** saat inspeksi NIK maupun live refresh API dijalankan.
6. **Unscoped Live API Refresh (`refreshDataset(int $datasetId)`, baris 234–274):** Tidak memeriksa kepemilikan `$datasetId` terhadap `ctx.opdId`; dan `refreshAllApiDatasets()` men-dispatch `RefreshOpdNikJob` ke seluruh API lintas OPD.

---

## 2. Alur Eksekusi Aman 6 Langkah untuk `ADMIN-OPD`

```mermaid
sequenceDiagram
    autonumber
    actor User as ADMIN-OPD
    participant UI as ExecutiveNikInspector / OpdNikInspector
    participant Scope as OpdScopeResolverService
    participant Crypto as SensitiveDataService
    participant DB as PostgreSQL
    participant Audit as SensitiveDataAuditLogger

    User->>UI: Submit 16-digit NIK
    UI->>Scope: resolve(auth user) dan cek perm opd.nik_inspection.view_own
    alt Scope DENIED atau Tidak Punya Permission
        Scope-->>UI: 403 Forbidden
    else Scope OPD_SCOPED (opd_id = X)
        UI->>UI: Validasi 16 digit numerik + Rate Limit 30/menit
        UI->>Crypto: allBlindIndexes(cleanNik, IdentifierDomain::Nik)
        Crypto-->>UI: [hmac_v1, ..., hmac_legacy_v0]
        UI->>DB: SELECT opd_dataset_records WHERE dataset_id IN ownedDatasetIds AND extracted_nik_hash IN nikHashes
        DB-->>UI: Matched records HANYA dari dataset milik OPD X
        UI->>Audit: Log pii_access_audit_logs (action=nik_inspection, hash, masked, opd_id, hit_count)
        alt Ada minimal 1 record cocok di dataset OPD X
            UI->>DB: Fetch ringkasan minimum KkAnggota via whereNik (tanpa data OPD lain)
            UI-->>User: Tampilkan hasil dataset OPD X + ringkasan SIDAK (NIK dan KK MASKED)
        else 0 record cocok di dataset OPD X
            UI-->>User: Pesan netral: NIK tidak ditemukan pada dataset integrasi instansi Anda (0 info SIDAK dan 0 info OPD lain)
        end
    end
```

---

## 3. Aturan Keamanan & Privasi Wajib pada Inspeksi NIK

### 3.1 Anti-Existence Leakage (Kebijakan "Zero Hint")
- Ketika `ADMIN-OPD` mencari NIK `X`:
  - Jika `X` **tidak ditemukan** pada dataset milik `ctx.opdId` (meskipun `X` ada di `kk_anggotas` SIDAK **dan** ada di dataset OPD lain seperti Bapenda/Dinsos/DP3A):
    - Backend **TIDAK** mengembalikan profil `citizen` (`$this->citizen = null`, `$this->citizenLocation = null`).
    - Backend **TIDAK** menyebutkan nama OPD lain, jumlah OPD lain, maupun teks seperti *"Warga ini tercatat di instansi lain"*.
    - UI hanya menampilkan pesan netral:
      > *"Tidak ditemukan data untuk NIK ini pada dataset integrasi instansi Anda."*
- Ketika `X` **ditemukan** pada minimal satu dataset milik `ctx.opdId`:
  - Tampilkan **hanya** kartu/tabel dataset milik `ctx.opdId` (dilarang mencantumkan OPD lain pada tab `ALL` maupun `NOT_FOUND`).
  - Jika NIK juga padan dengan data survei SIDAK (`opd_person_matches` / `kk_anggotas`), tampilkan **ringkasan keterkaitan minimum** agar `ADMIN-OPD` memahami hasil matching:
    - Status Padan SIDAK: `Terdata di Survei SIDAK` (badge hijau)
    - NIK Tersamarkan: `1471********0041` (*masked*, tidak pernah plaintext default!)
    - Nomor KK Tersamarkan: `1471********0002` (*masked*, tidak pernah plaintext!)
    - Wilayah Domisili: Kecamatan & Kelurahan (serta tautan *"Lihat di Peta"* ke `/kependudukan?focus_answer={id}` — yang juga kembali memvalidasi kecocokan OPD di backend!).
    - **DILARANG** menampilkan daftar lengkap anggota keluarga lain yang tidak relevan, nomor HP/WA anggota keluarga lain, riwayat survei internal, atau data integrasi OPD lain.

### 3.2 Integrasi Blind Index & Zero Full-Table Decryption
- Pencocokan NIK **WAJIB** menggunakan `SensitiveDataService::allBlindIndexes($cleanNik, IdentifierDomain::Nik)` pada indeks B-Tree `idx_opd_records_nik_hash` (`opd_dataset_records.extracted_nik_hash`) dan `idx_kk_anggotas_nik_hash` (`kk_anggotas.nik_hash`).
- **DILARANG** melakukan dekripsi seluruh tabel `opd_dataset_records` atau `kk_anggotas` di PHP untuk mencari NIK.
- **Hapus fallback plaintext `source_record_key = 'nik:'.$cleanNik`** secara bertahap sejalan dengan fase kontrak *Data Protection* (`docs/security/data-protection/DATA_MIGRATION_PLAN.md`), dan gunakan `extracted_nik_hash` sebagai jalur utama O(1).

### 3.3 Masking Default, Tombol Reveal Ter-Audit (D7), Penghapusan Sample NIK & Pembatasan Raw JSON
1. **Masking Default + Reveal Ter-Audit (Keputusan D7):**
   - Untuk `ADMIN-OPD`: **seluruh** NIK (`147101******0041`), Nomor KK (`147101******0002`), dan nomor telepon (`0812****7890`) pada hasil inspeksi **selalu di-masking default di backend** sebelum masuk ke Livewire state (`$this->datasetResults`) maupun respons HTML.
   - Pada tampilan detail hasil yang **cocok dengan dataset milik OPD sendiri**, sediakan tombol **"Tampilkan Penuh (Reveal)"** (`revealPii($recordId)`). Backend wajib memverifikasi ulang kepemilikan record (`assertOwnsDataset`) dan mencatat setiap aksi Reveal ke `pii_access_audit_logs` (`action = 'opd_pii_reveal'`, `identifier_hash`, `identifier_masked`, `actor_id`, `opd_id`, `context`) sebelum mengembalikan nilai penuh sekali pakai ke sesi tersebut.
   - Setelah `inspectNik()` selesai, jangan simpan plaintext NIK pada payload respons/log; gunakan `$maskedNik = $crypto->mask($cleanNik, IdentifierDomain::Nik)` pada notifikasi toast (contoh: *"Data NIK `147101******0041` tidak ditemukan..."*, bukan mencetak 16-digit plaintext di pesan alert seperti baris 268 & 311 `ExecutiveNikInspector.php` saat ini!).
2. **Hapus `$sampleNiks` Hardcoded (Keputusan D10):**
   - Hapus chip `$sampleNiks` berisi 3 NIK nyata hardcoded di `ExecutiveNikInspector` untuk seluruh role (ganti dengan placeholder format `Contoh: 1471xxxxxxxxxxxx (16 digit angka)`).
3. **Raw JSON Payload Guard:**
   - Blok `<pre>` *Raw Payload* (`buildInspectableRawPayload()`) **disembunyikan** untuk `ADMIN-OPD` (atau seluruh field sensitif `nik`, `no_kk`, `nik_encrypted`, `no_hp`, `token` di-redact secara rekursif sebelum serialisasi).

### 3.4 Scoping Aksi `refreshDataset()` & `refreshAllApiDatasets()`
- `refreshDataset(int $datasetId)`: wajib panggil `$resolver->assertOwnsDataset($user, $datasetId)` dan verifikasi permission `opd.sync.execute_own`. Jika `$datasetId` milik OPD lain → `abort(403)` + catat `SecurityEvent`.
- `refreshAllApiDatasets()`: hanya men-dispatch `RefreshOpdNikJob` untuk dataset API aktif milik `$ctx->opdId` (serta perbaiki `RefreshOpdNikJob` agar tidak menyimpan NIK plaintext di payload queue maupun log error — kirim `nik_hash` / ciphertext terenkripsi atau referensi `person_id` bila tersedia).

### 3.5 Rate Limiting & Audit Trail Wajib (UU PDP)
- **Rate Limiter:** `RateLimiter::for('opd-nik-inspect')` → maksimal **30 pencarian per menit** dan **300 pencarian per hari** per user `ADMIN-OPD` (mencegah *bulk scraping* NIK satu per satu).
- **Wajib Catat ke `pii_access_audit_logs` (`SensitiveDataAuditLogger::log`)** untuk **setiap** pemanggilan `inspectNik()` dan `refreshDataset()`:
  - `actor_id`: `auth()->id()`
  - `action`: `'opd_nik_inspection'` / `'opd_nik_live_refresh'`
  - `domain`: `IdentifierDomain::Nik`
  - `purpose`: `'opd_integration_verification'`
  - `identifier_hash`: `$crypto->blindIndex($cleanNik, IdentifierDomain::Nik)` (**TIDAK pernah** menyimpan NIK plaintext!)
  - `identifier_masked`: `$crypto->mask($cleanNik, IdentifierDomain::Nik)`
  - `context`: `['actor_role' => ..., 'opd_id' => $ctx->opdId, 'matched_datasets_count' => ..., 'component' => 'ExecutiveNikInspector']`
- **Cache Isolation:** Ubah cache key pada `ExecutiveNikInspector` dari `exec:nik_inspect:v1:v{ver}:{uid}:{nikHash}` menjadi `exec:nik_inspect:v2:scope_{global|opd_X}:v{ver}:u{uid}:{nikHash}` agar tidak pernah terjadi kolisi jika role/OPD seorang user diubah.
