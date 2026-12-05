# Rencana Migrasi Data & Desain Penyimpanan Inti (Data Migration Plan)

Dokumen ini merinci rancangan perlindungan pada tiga area penyimpanan inti (**`kk_anggotas`/`kks`**, **`form_answers.answers`**, dan **Integrasi OPD**) beserta strategi migrasi **6 Fase Expand-and-Contract** yang aman, bertahap, dan *resumable*.

---

## 1. Desain Perlindungan pada `kk_anggotas` & `kks`

### 1.1 Tabel `kk_anggotas` (173.188 Baris)
Saat ini 100% baris menyimpan `nik` plaintext tanpa kolom terenkripsi maupun blind index.
- **Fase Expand (Penambahan Kolom & Index)**:
  - `nik_encrypted TEXT NULL` (menyimpan ciphertext `enc:v1:...`)
  - `nik_hash CHAR(64) NULL` (HMAC-SHA-256 blind index, namespace NIK)
  - `nik_masked VARCHAR(16) NULL` (format `1471********0001`)
  - `nik_hash_version VARCHAR(16) NULL DEFAULT 'v1'`
  - Index pencarian: `CREATE INDEX idx_kk_anggotas_nik_hash ON kk_anggotas (nik_hash) WHERE deleted_at IS NULL;`
  - Index pencarian masked prefix: `CREATE INDEX idx_kk_anggotas_nik_masked ON kk_anggotas (nik_masked) WHERE deleted_at IS NULL;`
  - Pengganti keunikan per survei: `CREATE UNIQUE INDEX uq_kk_anggotas_form_answer_nik_hash ON kk_anggotas (form_answer_id, nik_hash) WHERE form_answer_id IS NOT NULL AND nik_hash IS NOT NULL AND deleted_at IS NULL;` *(terlebih dulu audit & bersihkan duplikat aktif jika ada sebelum aktivasi unique index)*.
- **Operasi yang Dijaga Kompatibilitasnya**:
  - `KkAnggota` tidak mengekspos plaintext di `toArray()` (`$hidden = ['nik', 'nik_encrypted', 'nik_hash']`).
  - `HouseholdSyncHandler::syncKkAnggotaRow()` dan `SyncKKFromSurveyAnswer` melakukan pencocokan via `form_answer_id` + `nik_hash` (atau `person_id`), bukan `WHERE nik = plaintext`.
  - `KkAnggota::handleTemporaryNik()` mencocokkan via `TemporaryNik::where('nik_hash', $this->nik_hash)`.

### 1.2 Tabel `kks` (52.805 Baris)
Kolom `no_kk_encrypted`, `no_kk_hash`, `no_kk_masked`, serta index unik `uq_kks_no_kk_hash` sudah tersedia dan terisi 100% (52.805 baris).
- **Perubahan yang Diperlukan**:
  - Tambahkan `no_kk_hash_version VARCHAR(16) NULL DEFAULT 'v1'`.
  - Hentikan penulisan plaintext di `Kk::applyEncryptedNoKk()` (tidak lagi mengisi `$this->no_kk = $clean`).
  - Pada Fase Contract (Phase 6): ubah `kks.no_kk` menjadi nullable (atau isi dengan `no_kk_masked` bila masih ada legacy constraint non-null sementara sebelum drop total), hapus `kks_no_kk_unique` pada `no_kk` setelah 100% lookup pindah ke `uq_kks_no_kk_hash`.

---

## 2. Analisis Alternatif & Keputusan Arsitektur pada `form_answers.answers`

Tabel `form_answers` menyimpan **72.331 dokumen survei JSONB** yang di dalamnya terdapat `no_kk`, `anggota_keluarga[*].nik`, `nik_kepemilikan_bangunan`, `nik_responden`, dan `nik_pemilik_kendaraan`.

### Perbandingan 3 Alternatif Desain

| Kriteria Evaluasi | Alternatif A: Enkripsi Selektif In-Place di JSONB (Hanya Ciphertext) | Alternatif B: Externalize Total (Hapus NIK/KK dari JSONB, ganti Ref UUID) | **Alternatif C (PILIHAN): Hybrid — Authoritative Population Hub + Selective Encrypted Envelope + Hash/Masked Metadata di JSONB** |
|---|---|---|---|
| **Kompatibilitas Fitur Existing** | Tinggi, tetapi query JSONB `answers->>'nik'` untuk statistik/MV gagal atau butuh dekripsi masif | Rendah — merusak form builder dinamis, `DaftarSurveyExport`, dan restore mandiri per tabel | **Sangat Tinggi** — struktur JSONB tetap utuh, form builder & MV tetap berjalan normal |
| **Performa Read / Analytics / MV** | Buruk jika MV/Export harus mendekripsi 173rb JSONB tiap render | Baik untuk Population Hub, tapi form edit harus *re-hydrate* dari 3+ tabel relasional | **Optimal (Zero-Decryption Read Path)** — MV & tabel list membaca `nik_masked`/`nik_hash` langsung dari JSONB atau tabel `kk_anggotas` tanpa dekripsi |
| **Kompleksitas Implementasi** | Sedang | Tinggi (butuh refactor seluruh `WithFormDinamis`, API payload, & export) | **Sedang** — terisolasi di `SensitiveFieldResolver` & mutator/service boundary |
| **Kemudahan Migrasi & Backfill** | Mudah per `form_answers.id` | Tinggi risiko inkonsistensi jika relasi `persons`/`kks` belum sinkron | **Sangat Baik** — dapat dibackfill per batch `form_answers.id` dan diverifikasi terhadap `persons`/`kk_anggotas` |
| **Kemudahan Pencarian Exact** | Sulit jika tidak ada `nik_hash` di JSONB | Menggunakan tabel relasional | **Cepat** — mendukung pencarian via `kk_anggotas.nik_hash` (B-Tree) sekaligus JSONB `nik_hash` |
| **Kemudahan Restore Mandiri** | Mudah | Sulit jika backup JSON tanpa tabel `persons` | **Mandiri** — satu row `form_answers` tetap membawa ciphertext `enc:v1:...` sehingga `sync-kk` / `population:backfill` tetap bisa merekonstruksi `persons` & `kks` |
| **Dampak ke Dynamic Form** | Minimal | Besar | **Minimal** — `SensitiveFieldResolver` mengenali field dari `form_fields` + semantic rule |

### Bentuk JSONB Target (Alternatif C — Hybrid)

**Sebelum (Plaintext):**
```json
{
  "pendataan_kartu_keluarga": [
    {
      "no_kk": "1471010101900002",
      "anggota_keluarga": [
        {
          "nik": "1471080408730001",
          "nama": "BUDI SANTOSO",
          "tgl_lahir": "1973-08-04"
        }
      ]
    }
  ],
  "informasi_bangunan": {
    "nik_kepemilikan_bangunan": "1471080408730001",
    "nama_kepemilikan_bangunan": "BUDI SANTOSO"
  }
}
```

**Sesudah (Protected Hybrid Envelope):**
```json
{
  "pendataan_kartu_keluarga": [
    {
      "no_kk": "enc:v1:kk_v1:rT8x9...",
      "no_kk_hash": "a94f3c...64hex",
      "no_kk_masked": "1471********0002",
      "anggota_keluarga": [
        {
          "nik": "enc:v1:nik_v1:k7G9m2...",
          "nik_hash": "7b2e19...64hex",
          "nik_masked": "1471********0001",
          "nama": "BUDI SANTOSO",
          "tgl_lahir": "1973-08-04"
        }
      ]
    }
  ],
  "informasi_bangunan": {
    "nik_kepemilikan_bangunan": "enc:v1:nik_v1:m9P2q1...",
    "nik_kepemilikan_bangunan_hash": "7b2e19...64hex",
    "nik_kepemilikan_bangunan_masked": "1471********0001",
    "nama_kepemilikan_bangunan": "BUDI SANTOSO"
  }
}
```

**Dampak terhadap Materialized Views (`2026_04_27_000001_create_optimized_mv_dashboard_data_warga_pku.php`):**
- `mv_dashboard_data_warga_pku_wilayah`: Hanya menghitung `jsonb_array_length` -> **0 dampak, 100% kompatibel**.
- `mv_dashboard_data_warga_pku_facts_answer`: Hanya menghitung `jsonb_array_length` & atribut non-PII -> **0 dampak, 100% kompatibel**.
- `mv_dashboard_data_warga_pku_facts_warga`: Diperbarui pada Phase 3/6 agar kolom proyeksi mengganti `(member.val ->> 'nik'::text) AS nik` menjadi:
  - `(member.val ->> 'nik_masked'::text) AS nik_masked`
  - `(member.val ->> 'nik_hash'::text) AS nik_hash`
  Menghilangkan paparan **173.187 NIK plaintext** di Materialized View!

---

## 3. Desain Perlindungan pada Integrasi OPD

1. **Deteksi Otomatis Berbasis Metadata Skema + Aturan Semantik (`SensitiveFieldResolver`)**:
   - Setiap field di `opd_dataset_fields` yang memiliki `is_nik_field = true`, `data_type = 'nik'`, `canonical_attribute = 'canonical.nik'`, atau flag baru `is_sensitive_identifier = true` (yang dapat diatur oleh SUPER-ADMIN untuk field seperti `no_kk`, `nik_pemohon`, `no_ktp`, `wp_nik`, `identity_number`) otomatis diproteksi saat ingestion (`DatasetIngestionService`, `OpdIntegrationService`, `OpdDynamicImportService`, `ExcelDatasetImporter`).
   - Selain metadata skema, *fallback semantic detector* memeriksa nested payload (seperti array `response_payload.data[*].wp_nik` pada Bapenda).
2. **Eliminasi Plaintext pada `opd_dataset_records` & `opd_dataset_record_histories`**:
   - `source_record_key` untuk strategi `nik` diubah dari `'nik:' . $extractedNik` menjadi `'nik_hash:' . $nikHash`.
   - Di dalam `raw_payload` dan `mapped_payload` JSONB, nilai field bertipe NIK/No. KK disimpan sebagai ciphertext `enc:v1:...` (atau disubstitusi masked + hash pada `mapped_payload` untuk tampilan cepat tanpa dekripsi), sementara `extracted_nik` menyimpan ciphertext kanonis, `extracted_nik_hash` menyimpan blind index HMAC-SHA-256, dan `extracted_nik_masked` menyimpan versi tersamarkan.
3. **Pembaruan Compatibility View `integrasi_data_opd`**:
   - Ubah definisi view dari `COALESCE(r.mapped_payload->>'nik', r.extracted_nik_masked, '') AS nik` menjadi `COALESCE(r.extracted_nik_masked, '') AS nik, r.extracted_nik_hash AS nik_hash` agar consumer compatibility view tidak pernah menerima plaintext NIK.
4. **Pembaruan `integrasi_opd_search_index`**:
   - Ubah `nik` menjadi nullable / simpan `extracted_nik_masked`, dan ganti unique index `uq_opd_search_entry` menjadi `(form_answer_id, nik_hash, opd_id, filter_key, filter_value)`.

---

## 4. Strategi Migrasi Data 6 Fase (Expand-and-Contract)

```mermaid
flowchart LR
    P1[Fase 1<br/>Audit & Baseline<br/>READ-ONLY] --> P2[Fase 2<br/>Crypto Foundation<br/>Service & Unit Tests]
    P2 --> P3[Fase 3<br/>Compatibility Layer<br/>Expand Schema & Dual-Read]
    P3 --> P4[Fase 4<br/>Resumable Backfill<br/>Batch by PK + Checkpoint]
    P4 --> P5[Fase 5<br/>Verification Gates<br/>0 Plaintext & Parity Check]
    P5 --> P6[Fase 6<br/>Plaintext Removal<br/>Contract & Drop Legacy]
```

### Detail Tiap Fase

1. **Fase 1 — Audit & Baseline (Dokumen Ini)**: Pemetaan penuh 20 titik penyimpanan, 60+ consumer, benchmark baseline performa, dan baseline automated test.
2. **Fase 2 — Crypto Foundation**: Implementasi `SensitiveDataService`, `IdentifierDomain`, `SensitiveFieldResolver`, `SensitiveIdentifierRepository`, `SensitiveDataAccessPolicy`, `SensitiveDataAuditLogger`, `config/security.php`, dan key-ring terisolasi. Seluruh unit test kriptografi wajib lulus sebelum menyentuh tabel produksi.
3. **Fase 3 — Compatibility Layer (Expand Schema & Dual-Read)**:
   - Migration aditif (menambah `kk_anggotas.nik_encrypted/hash/masked`, `users.nik_encrypted/hash/masked`, `temporary_niks.nik_hash`, `kependudukan_verification_logs.responden_nik_hash/masked`, kolom `*_hash_version`, tabel `pii_access_audit_logs`). **Tidak ada penghapusan kolom atau pengubahan `NOT NULL` yang mematahkan kode lama.**
   - Aktifkan penulisan terenkripsi untuk semua *new writes* dan *updates* di Model Observer / Service / Controller / Jobs.
   - Aktifkan *dual-read* terkontrol (bisa membaca `enc:v1:...`, `v0` Laravel Crypt, maupun legacy plaintext selama migrasi berlangsung dengan warning telemetry).
   - Perbarui semua consumer pencarian/matching untuk memakai `*_hash` / `person_id`.
4. **Fase 4 — Backfill Encryption Bertahap & Resumable**:
   - Sediakan command khusus `php artisan security:backfill-pii-encryption`:
     - Opsi: `--table=all|kk_anggotas|kks|form_answers|opd_records|opd_histories|persons|users|temporary_niks|workflow_logs`, `--chunk=500`, `--after-id=0`, `--limit=0`, `--dry-run`, `--resume`, `--sleep-ms=50`, `--reencrypt-v0`.
     - Iterasi berbasis `WHERE id > $lastCheckpointId ORDER BY id LIMIT $chunk` (bukan `OFFSET`) sehingga bebas table lock jangka panjang dan memory O(1).
     - Menyimpan checkpoint per tabel ke `scheduled_task_logs` / cache persisten agar mendukung `--resume` / pause dan aman dijalankan berulang kali (*idempotent*).
     - Sanitasi sekaligus `form_answers.logs` & `form_answer_workflow_histories`.
     - Mencatat progress & error tanpa pernah mencatat nilai NIK/No. KK plaintext ke log.
5. **Fase 5 — Verification Gates**:
   - Jalankan `php artisan security:verify-pii-encryption`:
     - Validasi jumlah baris sebelum dan sesudah pada seluruh tabel tetap 100% sama.
     - Validasi 0 baris mengandung plaintext 16-digit di `kk_anggotas.nik_encrypted IS NULL`, `form_answers.answers::text ~ '"(nik|no_kk)":"[0-9]{16}"'`, `opd_dataset_records.source_record_key LIKE 'nik:%'`, `opd_dataset_records.mapped_payload::text ~ '"[0-9]{16}"'`, `opd_dataset_record_histories`, `form_answers.logs`, `form_answer_workflow_histories`.
     - Validasi 100% konsistensi blind index (`kk_anggotas.nik_hash == persons.primary_nik_hash`) dan hasil `population:validate` seluruh 8 gate **PASS**.
     - Validasi seluruh suite automated test (Feature, API, Map, Command, Performance).
6. **Fase 6 — Plaintext Removal (Contract)**:
   - Jalankan setelah seluruh Fase 5 terverifikasi 100%:
     - Kosongkan / hapus kolom legacy `kk_anggotas.nik` (atau jadikan nullable & drop index plaintext), `kks.no_kk` (drop `kks_no_kk_unique`), `users.nik`, `integrasi_opd_search_index.nik`, `kependudukan_verification_logs.responden_nik`.
     - Recreate Materialized View `mv_dashboard_data_warga_pku_facts_warga` (hanya `nik_masked` + `nik_hash`) dan compatibility view `integrasi_data_opd` (hanya `extracted_nik_masked` + `extracted_nik_hash`).
     - Hapus tabel kosong `integrasi_data_opd_legacy_archive`.
     - Hapus fallback pembacaan plaintext di aplikasi.
