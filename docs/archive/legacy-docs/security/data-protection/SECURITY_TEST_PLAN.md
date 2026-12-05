# Rencana Pengujian Keamanan & Evaluasi Kepatuhan UU PDP (Security Test Plan)

Dokumen ini menjabarkan rancangan suite pengujian otomatis (Unit, Feature/Database, Command/Queue, API/Map, Performance) serta kajian teknis kepatuhan terhadap **UU Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP)**.

---

## 1. Standar Keamanan Pengujian (Wajib Dipatuhi)

> [!CAUTION]
> Sesuai aturan mutlak repositori (`AGENTS.md` & `.agents/rules/40-laravel/testing-password-safety.md`):
> - **DILARANG KERAS** mengubah, menimpa, mereset, atau memodifikasi password akun pengguna/admin eksisting di database selama testing.
> - Seluruh pengujian fitur dan database **WAJIB** menggunakan transaksi terisolasi (`Illuminate\Foundation\Testing\DatabaseTransactions`) atau membuat akun dummy baru via `User::factory()->create()` dengan role yang diuji.

---

## 2. Suite Pengujian Otomatis Wajib (PHPUnit)

### 2.1 Crypto Unit Tests (`tests/Unit/Security/SensitiveDataServiceTest.php`)
| Test Case | Verifikasi yang Ditegaskan |
|---|---|
| `test_encrypt_decrypt_round_trip_for_nik_and_kk` | Plaintext 16 digit NIK & No. KK kembali persis setelah enkripsi-dekripsi AES-256-GCM. |
| `test_encryption_is_non_deterministic` | Enkripsi dua kali untuk NIK identik menghasilkan dua ciphertext berbeda (nonce 12-byte unik). |
| `test_tampered_ciphertext_or_tag_throws_or_fails_safely` | Modifikasi 1 byte pada ciphertext atau auth tag ditolak dan tidak mengembalikan data korup. |
| `test_domain_swap_aad_rejection` | Ciphertext dari `IdentifierDomain::NoKk` gagal didekripsi bila dipaksa didekripsi sebagai `IdentifierDomain::Nik`. |
| `test_invalid_or_missing_key_fails_explicitly` | Kunci hilang atau bukan 32-byte melempar exception eksplisit saat startup/enkripsi. |
| `test_leading_zero_preservation` | NIK/Temp NIK berawalan `002611...` tetap bernilai string dengan leading zero utuh pasca normalisasi & round-trip. |
| `test_invalid_nik_and_kk_validation` | Format non-16 digit atau karakter invalid ditolak oleh validator domain (kecuali token temp resmi bila diizinkan). |
| `test_key_version_resolution_and_rotation` | Dekripsi sukses untuk `v0` (legacy `Crypt`), `v1`, dan `v2`; `needsReEncryption()` mendeteksi versi lama secara akurat. |
| `test_blind_index_consistency_and_domain_separation` | `blindIndex('1471...', Nik)` konsisten dengan spasi berbeda (`normalization`), namun **berbeda** dengan `blindIndex('1471...', NoKk)`. |
| `test_blind_index_rotation_dual_hash_lookup` | `allBlindIndexes()` mengembalikan hash untuk versi aktif (`v2`) dan versi transisi (`v1`). |

### 2.2 Database & Model Integrity Tests (`tests/Feature/Security/DatabaseEncryptionIntegrityTest.php`)
- **Zero Plaintext in Database**: Setelah menyimpan `FormAnswer`, `Kk`, `KkAnggota`, `Person`, `BuildingOwnership`, `OpdDatasetRecord`, dan `User`, query mentah `DB::table(...)->first()` memverifikasi **tidak ada substring 16-digit NIK/No. KK plaintext** di kolom DB maupun di JSONB `answers`, `logs`, `raw_payload`, dan `mapped_payload`.
- **Model Serialization Safety**: Memanggil `$model->toArray()` dan `json_encode($model)` pada `Kk`, `KkAnggota`, `Person`, `User`, dan `OpdDatasetRecord` memastikan field terenkripsi & hash tidak bocor, dan tidak ada NIK plaintext otomatis keluar tanpa explicit decrypt.
- **Unique & Cross-Table Lookup Integrity**: Memverifikasi `uq_kks_no_kk_hash`, `uq_persons_primary_nik_hash_active`, `uq_kk_anggotas_form_answer_nik_hash`, serta matching lintas tabel (`kk_anggotas` ↔ `persons` ↔ `opd_dataset_records` ↔ `opd_person_matches`) bekerja akurat menggunakan blind index.
- **JSON Compatibility & Materialized View**: Verifikasi `mv_dashboard_data_warga_pku_facts_warga` hanya memproyeksikan `nik_masked` dan `nik_hash` serta tetap dapat di-refresh tanpa error.

### 2.3 Command & Queue Tests (`tests/Feature/Security/EncryptedCommandsAndJobsTest.php`)
- **`SyncKKFromSurveyAnswerTest`**:
  - Membaca `form_answers.answers` terenkripsi -> membuat/memperbarui `kks` dan `kk_anggotas` tanpa menulis plaintext -> menjalankan ulang (`survey:sync-kk`) menghasilkan **0 duplikasi** (*idempotent*) dan status `reconcileWithKkAnggotas()` tetap sinkron.
- **`RestoreSurveyorDataCommandTest`**:
  - Mensimulasikan tabel sumber staging berisi plaintext legacy maupun ciphertext versi lama -> menjalankan pipeline transformasi restore -> memverifikasi **0 NIK/No. KK plaintext** tersimpan di target `form_answers`, `users`, `kk_anggotas`, `kks`, `opd_dataset_records`, dan `form_answer_workflow_histories`, serta Post-Restore Validation Gate berjalan.
- **`QueuePayloadZeroPiiTest`**:
  - Menggunakan `Queue::fake()` / database queue inspection: memastikan `HighSpeedChunkSyncJob`, `RefreshOpdNikJob`, `DailyOpdSyncCommand`, dan `OpdCallbackController` **tidak pernah menyimpan 16-digit NIK plaintext** di serialized job payload maupun pesan log saat job gagal (`failed()`).

### 2.4 API, Map View & RBAC Masking Tests (`tests/Feature/Security/ApiAndMapMaskingTest.php`)
- **Authorization & Masking Matrix**:
  - User dengan role `SURVEYOR`, `ADMIN-KELURAHAN`, `ADMIN-KECAMATAN` menerima NIK/No. KK dalam bentuk `1471********0001` pada API & UI List/Export default.
  - User dengan permission unmasked (`pii.view.unmasked` / `pii.export.unmasked`) dapat melakukan explicit decrypt dan memverifikasi terciptanya baris audit di `SensitiveDataAuditLogger` tanpa plaintext di log.
- **Map View Regression & Zero Plaintext**:
  - `/internal/map-data/coordinates` tetap mengembalikan marker, status PBB, layer filter, dan blok yang identik dengan baseline, **tanpa** menyertakan array `nik_list` plaintext.
  - Pencarian peta 16-digit (`/api/maps/search?type=nik_warga&q=...`) berhasil menemukan rumah target lewat `nik_hash`.
- **SQL & Application Log Redaction**:
  - Aktifkan `DB::enableQueryLog()` saat pencarian & sync, lalu assert bahwa query string dan `laravel.log` tidak mengandung NIK plaintext pada URL atau exception trace.

---

## 3. Evaluasi Kepatuhan UU Nomor 27 Tahun 2022 (UU PDP)

| Pasal / Ketentuan UU PDP | Relevansi dengan SIDAK Pekanbaru | Implementasi Kontrol Teknis pada Arsitektur |
|---|---|---|
| **Pasal 4 (Klasifikasi Data Pribadi)** | NIK, Nomor KK, data demografi kependudukan, data bantuan sosial (Dinsos), data kesehatan (Dinkes: stunting, ibu hamil KEK), dan data kasus kekerasan (DP3A) mencakup **Data Pribadi Umum & Spesifik**. | Klasifikasi sensitivity level pada `opd_datasets` (`internal`, `confidential`, `restricted`, `top_secret`), pemisahan domain kunci `Nik` vs `NoKk`, serta pemblokiran total dataset `top_secret` dari indeks GIS (`allow_gis_indexing = false`). |
| **Pasal 16 & Pasal 20 (Prinsip & Dasar Pemrosesan)** | Pemrosesan dilakukan oleh Pemerintah Kota Pekanbaru dalam rangka pelaksanaan tugas pelayanan publik & kepentingan umum sesuai kewenangan daerah, dengan prinsip pembatasan tujuan & minimalisasi data. | Akses data di-scope berdasarkan wilayah tugas (`ForActor` Kelurahan/Kecamatan/RW/RT) dan tujuan dekripsi eksplisit (`DecryptionContext`). |
| **Pasal 31 & Pasal 32 (Perekaman Aktivitas Pemrosesan)** | Pengendali Data Pribadi wajib merekam seluruh aktivitas pemrosesan Data Pribadi. | `SensitiveDataAuditLogger` + `UserActivityLogger` mencatat seluruh akses dekripsi penuh, ekspor data, dan sinkronisasi OPD tanpa membocorkan plaintext NIK. |
| **Pasal 34 (Penilaian Dampak Pelindungan Data Pribadi / DPIA)** | Ayat (2) menyatakan pemrosesan berisiko tinggi meliputi **pemrosesan berskala besar** serta **pencocokan atau penggabungan sekelompok data** (*data matching* lintas OPD terhadap >173.188 penduduk). **SIDAK Pekanbaru memenuhi kriteria pemrosesan berisiko tinggi.** | **Rekomendasi Wajib**: Menyusun dokumen formal **Data Protection Impact Assessment (DPIA)** yang ditinjau oleh Tim Keamanan Informasi, Diskominfo, dan Pejabat PDP (DPO) Pemko Pekanbaru sebelum *go-live* fase produksi. |
| **Pasal 35–39 (Keamanan, Kerahasiaan & Pengawasan)** | Kewajiban melindungi Data Pribadi dari pemrosesan tidak sah dan akses tidak sah melalui langkah teknis operasional (enkripsi, pseudonimisasi, ketahanan sistem). | Field-level AEAD AES-256-GCM, HMAC-SHA-256 blind index, masking default, zero-PII queue/logs, key isolation, serta backup terenkripsi terpisah. |
| **Pasal 40 & Pasal 41 (Retensi & Pemusnahan)** | Pembatasan masa simpan & penghapusan data yang tidak diperlukan. | Cleanup otomatis temporary file upload impor (segera/`finally`), TTL hapus file ekspor Excel privat (1–24 jam), retensi audit & backup terenkripsi terjadwal. |
| **Pasal 46 (Pemberitahuan Insiden Kegagalan PDP)** | Kewajiban notifikasi tertulis maksimal 3×24 jam apabila terjadi kebocoran Data Pribadi. | Arsitektur enkripsi menurunkan dampak insiden DB/backup leak; prosedur rotasi & revokasi kunci disiapkan dalam SOP insiden. |

> [!WARNING]
> **Disclaimer Hukum**: Penilaian di atas adalah evaluasi kesesuaian kontrol teknis (*technical alignment*). Penetapan status hukum, dasar pemrosesan resmi, retensi arsip daerah, dan pengesahan DPIA **wajib ditetapkan oleh pihak berwenang (DPO / Bagian Hukum / Diskominfo Pemko Pekanbaru)**.
