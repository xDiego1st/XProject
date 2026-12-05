# Arsitektur Keamanan & Pelindungan Data Privasi (`ADMIN-OPD`)

> **Dokumen:** `docs/modules/admin-opd/SECURITY.md`  
> **Lingkup:** Threat model lintas-OPD, unifikasi kebijakan masking PII yang sebelumnya kontradiktif di 5 modul, integrasi enkripsi AES-256-GCM + blind index `HMAC-SHA-256`, proteksi IDOR/SSRF/Export/Log Redaction, batas privasi AI, serta kepatuhan UU No. 27 Tahun 2022 (UU PDP).

---

## 1. Threat Model Multi-OPD (STRIDE)

| Ancaman | Vektor Serangan Spesifik pada SIDAK | Mitigasi Wajib di Backend |
|---|---|---|
| **Spoofing / Privilege Escalation** | User `ADMIN-OPD` mengirim `pd_asal=BAPENDA` di body HTTP, Livewire payload, atau form `/admin/profile`; atau user diberi multi-role `ADMIN-OPD` + `ADMIN`. | `OpdScopeResolverService` **hanya** membaca `Auth::user()->pd_asal` dari DB; form profil memblokir `pd_asal`; `User::updating` menolak perubahan `pd_asal` oleh non-`SUPER-ADMIN`; konflik multi-role memakai *Most-Restrictive Wins* (`OPD_SCOPED`); level `ADMIN-OPD = 3` (di bawah threshold legacy `>= 4`). |
| **IDOR (Cross-OPD Read/Write)** | Manipulasi `?dataset={otherId}`, `prepareEditDataset($otherId)`, `POST /internal/map-data/opd-datasets/{otherId}/records`, `openDrillDown($otherIndicatorId)`, `refreshDataset($otherId)`, atau `studio_preview_override.dataset_id`. | Setiap endpoint & Livewire action memanggil `OpdScopeResolverService::assertOwnsDataset()` / Policy objek sebelum query atau mutasi; mengembalikan `403`/`404` + mencatat `SecurityEvent` (`cross_opd_access_attempt`, `severity = 'high'`). |
| **Existence / Oracle Leakage** | Mencari NIK di `ExecutiveNikInspector`, menginspeksi autocomplete dataset di Studio, membuka *Tab Integrasi OPD* pada blok peta, atau melihat pesan error validasi. | Zero-hint response: NIK yang tidak ada di OPD sendiri selalu dijawab netral tanpa mengembalikan profil SIDAK maupun menyebut OPD lain; Tab Integrasi OPD hanya me-return 1 OPD milik sendiri + pesan netral; autocomplete/dropdown 100% terfilter `opd_id = ctx.opdId`. |
| **PII Exposure & Mass Scraping** | Akses NIK/KK/no_hp plaintext via `detailKoordinat`, `ExecutiveNikInspector`, atau download file export di `storage/app/public/exports`. | Unifikasi masking PII di server (`1471********0001`), hapus `no_hp` & atribut berlebih keluarga pada `detailKoordinat` untuk `ADMIN-OPD`, pindahkan export ke `storage/app/private/exports/opd_{id}/`, dan pasang Rate Limiter `30/menit` pada inspeksi NIK. |
| **Cross-Tenant Cache & Queue Poisoning** | `ADMIN-OPD A` dan `ADMIN-OPD B` membaca cache `exec_consolidated_hero_stats_v4` yang sama; atau `ADMIN-OPD` memicu `cancelRunningSync()` / `refreshMv()` (`Cache::flush()`) sehingga mematikan proses OPD lain. | Prefix tenant `opd_{$opdId}` di seluruh cache key; validasi ulang ownership dari `$actorUserId` di dalam `handle()` setiap Queue Job; hapus `Cache::flush()` di `SummaryDataWargaPkuMvPage`; batasi `cancelRunningSync` khusus `SUPER-ADMIN`. |
| **SSRF & Credential Theft** | `ADMIN-OPD` mendaftarkan `base_url = http://169.254.169.254/...` atau `http://127.0.0.1:...` pada koneksi API dataset, atau membaca `auth_credentials` OPD lain. | Validasi URL anti-SSRF (blokir loopback, link-local, metadata IP, RFC1918 kecuali whitelist); kredensial API write-only (`Crypt::encryptString`, hidden di model, kosong di form edit); log redaction untuk `Authorization`, `X-API-Key`, `token`, `secret`, dan 16-digit NIK. |

---

## 2. Resolusi Kontradiksi 5-Arah Kebijakan Masking PII (Temuan Audit)

Audit menemukan **5 kebijakan masking yang saling bertolak belakang** pada codebase saat ini (`SensitiveDataAccessPolicy`, `UniversalValueFormatterService`, `ExecutiveNikInspector`, `SpatialAuthorizationService`, dan `MapOpdDatasetViewerService`). Untuk implementasi `ADMIN-OPD`, seluruh modul **WAJIB** diseragamkan ke satu sumber kebenaran (**`SensitiveDataAccessPolicy`** + permission `population.view.unmasked` / `population.export.unmasked`):

| Role / Konteks | NIK Warga (SIDAK & OPD) | Nomor KK | Nama Keluarga (Detail Peta) | No. HP / WA (Detail Peta) | Raw JSON Payload |
|---|---|---|---|---|---|
| **`SUPER-ADMIN`** | Unmasked *(ter-audit di `pii_access_audit_logs`)* | Unmasked *(ter-audit)* | Penuh | Penuh | Diizinkan *(secrets redacted)* |
| **`ADMIN`** | Sesuai izin `population.view.unmasked` | Sesuai izin | Penuh | Sesuai izin | Redacted secrets |
| **`WALIKOTA`** | **Masked default** (`1471********0001`) di tabel/peta/inspektor *(kecuali diizinkan eksplisit via IAM `population.view.unmasked` + audit)* | **Masked default** | Penuh (konteks eksekutif) | **Masked** (`0812****8901`) | Redacted PII |
| **`ADMIN-OPD`** | **MASKED DEFAULT** (`147101******0001`) di seluruh list/tabel/export/peta; tombol **"Reveal"** khusus layar detail warga yang cocok dataset sendiri + audit wajib `pii_access_audit_logs` (D7) | **MASKED DEFAULT** (`147101******0002`); Reveal ter-audit hanya warga cocok | Penuh (termasuk penghuni rumah cocok pada Detail Blok Rumah per D8) | **MASKED DEFAULT** (`0812****7890`); Reveal ter-audit hanya warga cocok | **Disembunyikan / PII-Redacted** |
| **Role Wilayah / `USER`** | Masked default (kecuali `population.view.unmasked` dalam wilayahnya) | Masked default | Sesuai scope wilayah | Masked default | Tidak ada akses |

---

## 3. Integrasi Enkripsi AES-256-GCM & Blind Index `HMAC-SHA-256`

Penerapan `ADMIN-OPD` terintegrasi penuh dengan arsitektur *Data Protection* existing (`app/Services/Security/SensitiveDataService.php` dan `docs/security/data-protection/`):
1. **Zero Plaintext Storage untuk Import/Sync Baru:** Seluruh baris yang masuk melalui `TableImportOpdExcel`, `ImportOpdDynamicExcelJob`, `ExcelDatasetImporter`, `ApiDatasetFetcher`, maupun `OpdCallbackController` wajib:
   - Mengenkripsi NIK ke `opd_dataset_records.extracted_nik` menggunakan `SensitiveDataService::encrypt($nik, IdentifierDomain::Nik)`.
   - Menyimpan blind index domain-separated `HMAC-SHA-256` pada `opd_dataset_records.extracted_nik_hash` dan `opd_person_matches.matched_nik_hash`.
   - Menyimpan versi masked pada `extracted_nik_masked`.
   - Menghentikan penulisan `source_record_key = 'nik:<plaintext>'` (gunakan `nik_hash:{hash}`) serta melindungi field bertanda `is_nik_field` / `is_sensitive_identifier` di `mapped_payload` & `raw_payload`.
2. **Matching Tanpa Dekripsi Massal:** Baik `ExecutiveNikInspector`, `OpdNikInspector`, `KependudukanMapQueryService`, `MapOpdCatalogService`, maupun `NikMatchingService` selalu mencocokkan NIK melalui `SensitiveDataService::allBlindIndexes()` dan `opd_person_matches.person_id` pada indeks B-Tree PostgreSQL (`O(1)` lookup).
3. **Aktivasi `SensitiveDataAuditLogger` (`pii_access_audit_logs`):**
   - Menutup temuan audit bahwa `SensitiveDataAuditLogger` saat ini memiliki **0 pemanggilan** di `app/`.
   - Wajib dipanggil pada setiap: (a) pencarian NIK di `ExecutiveNikInspector` & `OpdNikInspector`, (b) pembukaan detail rumah/keluarga di `detailKoordinat` oleh `ADMIN-OPD` atau view unmasked, (c) ekspor data dataset/tabel universal (`ExportUniversalAnalyticsTableJob`, `OpdDataRecapExport`), dan (d) akses dataset `top_secret`.
   - **Larangan Mutlak:** Jangan pernah menyimpan NIK/KK plaintext ke `pii_access_audit_logs`, `user_activity_logs`, `advanced_audit_logs`, `iam_audit_logs`, `scheduled_task_logs`, maupun `storage/logs/laravel.log` — simpan hanya `identifier_hash` + `identifier_masked`.

---

## 4. Batas Keamanan SQL, Request Validation & AI

1. **Query Parameter Binding & Identifier Whitelisting:**
   - Seluruh filter di `AnalyticsRuleCompiler`, `KependudukanMapQueryService`, `TableOpdDataRecap`, dan `UniversalTableQueryService` wajib memakai parameter binding PDO (`?`) untuk nilai, serta regex whitelist ketat (`/^[a-zA-Z0-9_.\[\]]+$/`) untuk JSONB path `mapped_payload->>'...'`.
   - `ADMIN-OPD` **tidak pernah** diberi antarmuka penulisan raw SQL di `/analytics/studio`.
2. **Proteksi AI Boundary:**
   - `ExecutiveAiAssistant` dan `AiExecutiveStreamController` diblokir `403` untuk `ADMIN-OPD`.
   - Rekomendasi otomatis pada `AnalyticsAiIntelligenceService` (yang dipakai di Tahap 2 *Guided Analytics Studio*) dijalankan 100% deterministik secara lokal hanya atas metadata skema & agregasi `dataset_id ∈ ctx.allowedDatasetIds`, melewati `AiPrivacyGuard` (0% raw PII, K-anonymity small-cell suppression `< 5`).
3. **Proteksi File Import & Export:**
   - Validasi MIME nyata file unggahan Excel/CSV (`xlsx`, `xls`, `csv`), batas ukuran aman, isolasi direktori `storage/app/private/opd_imports/opd_{id}/`, pembersihan otomatis file temporer, serta download file ekspor hanya melalui `SchedulerTaskDownloadController` yang memvalidasi `user_id` + `opd_id`.
4. **Kepatuhan UU No. 27 Tahun 2022 (UU PDP):**
   - Menerapkan *Data Minimization* (Pasal 16), pembatasan tujuan pemrosesan lintas OPD (Pasal 20), pengamanan teknis enkripsi & pseudonimisasi/masking (Pasal 35), serta perekaman jejak pemrosesan PII tanpa kebocoran plaintext (Pasal 31 & 39).
