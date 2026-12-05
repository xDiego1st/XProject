# Strategi Pengujian & Matriks Isolasi Antar-OPD (`ADMIN-OPD`)

> **Dokumen:** `docs/modules/admin-opd/TESTING.md`  
> **Lingkup:** Rencana automated testing PHPUnit (Unit, Feature, Livewire, HTTP/API, Export, Cache, Queue, Command) untuk membuktikan isolasi lintas-OPD yang mutlak dan zero regression bagi seluruh role existing.

---

## 1. Aturan Wajib Keamanan Fixture & Password Testing (`AGENTS.md`)

> [!CAUTION]
> **STRICT PASSWORD & ACCOUNT PROTECTION RULE:**
> 1. **DILARANG KERAS** mengubah, menimpa, mereset, atau memodifikasi akun/password `SUPER-ADMIN`, `WALIKOTA`, atau akun existing mana pun yang ada di database `db_sidak`.
> 2. **SEMUA** test class wajib membungkus eksekusi dengan `Illuminate\Foundation\Testing\DatabaseTransactions` (atau database testing terisolasi) agar state database lokal/produksi 100% tidak berubah.
> 3. **SEMUA** aktor uji (`SUPER-ADMIN`, `WALIKOTA`, `ADMIN-OPD A`, `ADMIN-OPD B`, `ADMIN-OPD Unmapped`, `USER` surveyor dengan `pd_asal`) wajib dibuat secara terisolasi melalui **`User::factory()->create()`** dengan kredensial spesifik test!

---

## 2. Topologi Fixture Wajib (Acceptance Test Suite)

Setiap test isolasi membangun topologi deterministik berikut di dalam transaksi rollback:

| Entitas Fixture | Konfigurasi Uji |
|---|---|
| **OPD A (`DISNAKER`)** | `opds` aktif (`code = 'test-disnaker'`, `pd_asal = 'TEST_DISNAKER'`, `is_active = true`)<br>• **Dataset A1:** `disnaker_ak1_test` (Excel, `has_nik_attribute = true`, kategori `Ketenagakerjaan`, berisi record warga W1 & W2)<br>• **Dataset A2:** `disnaker_vokasi_test` (API dengan `auth_credentials` terenkripsi, kategori `Pelatihan`, berisi record warga W2) |
| **OPD B (`BAPENDA`)** | `opds` aktif (`code = 'test-bapenda'`, `pd_asal = 'TEST_BAPENDA'`, `is_active = true`)<br>• **Dataset B1:** `bapenda_pbb_test` (API dengan `auth_credentials` terenkripsi, kategori `PBB`, berisi record warga W2 & W3)<br>• **Dataset B2:** `bapenda_retribusi_test` (Excel, kategori `Objek Pajak`, berisi record warga W3) |
| **OPD C (`UNMAPPED`)** | `opds` aktif (`code = 'test-unmapped'`, **`pd_asal = NULL`**) — menguji AC-05 (hanya `SUPER-ADMIN` yang bisa kelola) |
| **OPD D (`TOP_SECRET`)** | `opds` aktif (`code = 'test-dp3a'`, `pd_asal = 'TEST_DP3A'`, **`is_top_secret = true`**) — menguji larangan GIS indexing & isolasi publikasi |
| **Data Survei SIDAK** | • **Survei S1 (Warga W1):** NIK cocok **hanya** di OPD A (`DISNAKER`), memiliki koordinat GPS valid **tanpa** polygon blok (`map_block_id = NULL`) — menguji BAGIAN 9.3!<br>• **Survei S2 (Warga W2):** NIK cocok di OPD A (2 record: A1 & A2 → menguji **anti-duplikasi `EXISTS`**!) **dan** juga cocok di OPD B (B1) — menguji isolasi Tab Integrasi OPD & NIK Inspection!<br>• **Survei S3 (Warga W3):** NIK cocok **hanya** di OPD B (`BAPENDA`), berada di dalam polygon blok MB1.<br>• **Survei S4 (Warga W4):** NIK **tidak cocok** di OPD mana pun (hanya data survei SIDAK). |
| **Aktor Uji (via Factory)** | • `adminOpdA1` & `adminOpdA2`: Role `ADMIN-OPD`, `pd_asal = 'TEST_DISNAKER'` (multi-user dalam 1 OPD — AC-06)<br>• `adminOpdB`: Role `ADMIN-OPD`, `pd_asal = 'TEST_BAPENDA'`<br>• `adminOpdEmpty`: Role `ADMIN-OPD`, `pd_asal = NULL` (fail-closed)<br>• `adminOpdUnknown`: Role `ADMIN-OPD`, `pd_asal = 'TIDAK_TERDAFTAR'` (fail-closed)<br>• `adminOpdConflict`: Multi-role `['ADMIN-OPD', 'ADMIN']`, `pd_asal = 'TEST_DISNAKER'` (most-restrictive wins)<br>• `surveyorWithPdAsal`: Role `USER`, `pd_asal = 'TEST_DISNAKER'` (tidak mendapat kewenangan `ADMIN-OPD`)<br>• `superAdmin`: Role `SUPER-ADMIN`<br>• `walikota`: Role `WALIKOTA` |

---

## 3. Matriks Skenario Acceptance Test Utama (BAGIAN 17)

| # | Skenario Uji | `ADMIN-OPD A` (DISNAKER) | `ADMIN-OPD B` (BAPENDA) | `SUPER-ADMIN` | `WALIKOTA` |
|---:|---|---|---|---|---|
| 1 | Melihat & mengelola dataset A1, A2 (`/opd/sources`, `/opd/recap`) | ✅ Ya (A1 & A2) | ❌ Tidak (403/404) | ✅ Ya | ❌ 403 |
| 2 | Melihat & mengelola dataset B1, B2 (`/opd/sources`, `/opd/recap`) | ❌ Tidak (403/404) | ✅ Ya (B1 & B2) | ✅ Ya | ❌ 403 |
| 3 | Mengakses dataset OPD C (`pd_asal = NULL`) | ❌ Tidak (403) | ❌ Tidak (403) | ✅ Ya | ❌ 403 |
| 4 | Multi-user dalam 1 OPD (`adminOpdA1` & `adminOpdA2` kolaborasi di A1/A2) | ✅ Ya (Keduanya) | ❌ Tidak | ✅ Ya | ❌ 403 |
| 5 | Import Excel ke dataset sendiri vs manipulasi `datasetId` OPD lain | ✅ Own / ❌ Other (403) | ✅ Own / ❌ Other (403) | ✅ Semua | ❌ 403 |
| 6 | Mengatur koneksi API sendiri & membaca credential OPD lain | ✅ Own / ❌ Other (403) | ✅ Own / ❌ Other (403) | ✅ Semua | ❌ 403 |
| 7 | Mengelola indikator, grafik, layout dashboard di `/analytics/studio` milik sendiri | ✅ Ya | ✅ Ya | ✅ Ya | ❌ 403 |
| 8 | Mengedit/menghapus indikator, grafik, atau widget milik OPD lain / `SUPER-ADMIN` | ❌ 403 | ❌ 403 | ✅ Ya | ❌ 403 |
| 9 | Memilih `source_type = population_master` atau `cross_dataset` ke OPD lain | ❌ 403 | ❌ 403 | ✅ Ya | ❌ 403 |
| 10 | Widget Draft tidak muncul di Executive Intelligence Wali Kota; Widget Published langsung tampil (auto-publish D5); Unpublish/Archive langsung hilang | ✅ Draft & Published milik OPD A tampil | ❌ Tidak lihat A | ✅ Lihat semua (audit read-only widget OPD) | ✅ Hanya `published` |
| 11 | Melihat Executive Intelligence Global (Hero 4 sektor + AI Wali Kota + Summary MV) | ❌ Scoped OPD A + benchmark agregat kota read-only (D6), tanpa AI & tanpa MV | ❌ Scoped OPD B + benchmark agregat kota read-only (D6), tanpa AI & tanpa MV | ✅ Ya | ✅ Ya |
| 12 | Mengakses `/data/survey/data-warga-pku/summary/mv` & `/internal/ai/conversations/*/stream` | ❌ 403 | ❌ 403 | ✅ Ya | ✅ Ya |
| 13 | Cari & Inspeksi NIK Warga W2 (ada di A & B) dan W3 (hanya di B) + Reveal ter-audit (D7) | W2: hanya data A (masked + tombol Reveal tercatat `pii_access_audit_logs`); W3: **netral tidak ditemukan** | W2: hanya data B (masked + Reveal); W3: data B (masked + Reveal) | Semua OPD | Lintas OPD (sesuai kebijakan) |
| 14 | Peta `/kependudukan`: titik survei yang tampil | **Hanya S1 & S2** (S1 non-blok tampil; S2 muncul **1x** tanpa duplikat; S3 & S4 tidak tampil!) | **Hanya S2 & S3** (S1 & S4 tidak tampil!) | S1, S2, S3, S4 | S1, S2, S3, S4 |
| 15 | Detail Modal Block Rumah S2 & Tab Integrasi OPD (D8) | Seluruh penghuni rumah S2 tampil dengan NIK/KK/no_hp masked + badge cocok & Reveal hanya warga cocok; Tab Integrasi **hanya OPD A** + pesan netral | Seluruh penghuni rumah S2 tampil masked; Tab Integrasi **hanya OPD B** + pesan netral | Semua OPD | Lintas OPD |
| 16 | Direct URL `/internal/map-data/koordinat/detail?id={S3}` atau `opd-datasets/{B1}/records` | ❌ 403 | ✅ Ya | ✅ Ya | ✅ Ya |
| 17 | Mengakses `/system/iam/*` & membuat/edit/hapus Master Instansi OPD (`opds`) | ❌ 403 | ❌ 403 | ✅ Ya | ❌ 403 |
| 18 | Mengubah `users.pd_asal` sendiri via `/admin/profile` atau `/api/profile/updateProfile` | ❌ Ditolak / Diabaikan | ❌ Ditolak / Diabaikan | ✅ Via User Mgmt | ❌ Ditolak |

---

## 4. Rencana File Test PHPUnit (`tests/Unit/` & `tests/Feature/`)

Sesuai `testing-best-practices` (Feature test dulu untuk perilaku HTTP/Livewire/Policy, Unit test untuk logika murni tanpa framework):

| File Test Target | Cakupan Pengujian Spesifik |
|---|---|
| `tests/Unit/Opd/PdAsalNormalizerTest.php` | Normalisasi spasi ganda, leading/trailing spaces, huruf besar/kecil, empty/null string, karakter tidak valid. |
| `tests/Feature/Opd/OpdScopeResolverAndPrecedenceTest.php` | Resolusi `GLOBAL` / `OPD_SCOPED` / `DENIED`, multi-user 1 OPD, `pd_asal` NULL/unmapped/inactive OPD, konflik multi-role (`ADMIN-OPD` + `ADMIN` → tetap `OPD_SCOPED`), dan `USER` ber-`pd_asal` tidak dapat akses `ADMIN-OPD`. |
| `tests/Feature/Opd/OpdMasterPdAsalMappingTest.php` | `SUPER-ADMIN` CRUD `opds.pd_asal`, penolakan duplikat case-insensitive (`DISNAKER` vs `disnaker `), sync akun `ADMIN-OPD` saat `pd_asal` diubah (tanpa menyentuh surveyor `USER`), penolakan `ADMIN-OPD` membuat/edit/hapus `opds`, pencatatan `iam_audit_logs` & `advanced_audit_logs`. |
| `tests/Feature/Opd/OpdDataManagementIsolationTest.php` | Cross-OPD IDOR test pada `OpdList`, `TableImportOpdExcel` (`?dataset=`, `executeImport`, `createQuickOpd`), `OpdScanProgressController`, `TableOpdDataRecap` (termasuk zero-fallback saat 0 dataset!), `OpdDashboard`, `OpdSyncRunsList`, `OpdCallbackLogsList`, `OpdMatchingCenter`, dan SSRF URL API validation. |
| `tests/Feature/Analytics/GuidedAnalyticsStudioIsolationTest.php` | Isolasi dataset explorer, indicator wizard (tolak `population_master` & `cross_dataset` ke OPD lain), visualization builder, dashboard layout isolation (tidak menimpa dashboard Wali Kota), `studio_preview_override` ownership check, `UniversalTableQueryService` cross-OPD denial, dan workflow `Draft → Publish → Disabled`. |
| `tests/Feature/Analytics/ExecutiveIntelligenceScopedTest.php` | Dual-role rendering `/executive-intelligence`: Hero Card OPD vs Global, tombol `Rekapan Data` vs `Pangkalan Data Warga`, hilangnya `Summary Data Warga MV` & `ExecutiveAiAssistant` bagi `ADMIN-OPD`, penolakan `403` pada `/data/survey/data-warga-pku/summary/mv` & `/internal/ai/conversations/*/stream`, dan verifikasi `Cache::flush()` tidak lagi dipanggil. |
| `tests/Feature/Analytics/NikInspectionIsolationAndAuditTest.php` | Blind index `HMAC-SHA-256` lookup untuk W1/W2/W3/W4, anti-existence-leak (W3 tidak membocorkan info SIDAK maupun BAPENDA ke DISNAKER), masking NIK/KK, penghapusan `$sampleNiks`, scoped `refreshDataset`, rate limiter, dan verifikasi entri di `pii_access_audit_logs` tanpa NIK plaintext. |
| `tests/Feature/Spatial/PopulationGisOpdIsolationTest.php` | Uji semua endpoint `/internal/map-data/*` (`viewportPoints`, `viewportClusters`, `summary`, `tableData`, `searchWarga`, `detailKoordinat`, `polygonDetail`, `opdCatalog`, `opdDatasetRecords`, `dynamicLayers`, `dynamicLayerData`, `getKependudukanBlockMvtTile`): S1 non-blok muncul, S2 muncul tepat 1x (anti-duplikasi), S3 & S4 tersembunyi dari OPD A, NIK/KK/nama/no_hp masked, pesan netral pada Tab Integrasi OPD. |
| `tests/Feature/Opd/OpdCacheAndQueueIsolationTest.php` | Uji dua `ADMIN-OPD` (A & B) memanggil `/executive-intelligence` dan `/kependudukan` secara berurutan — pastikan cache tidak tertukar; uji `ImportOpdDynamicExcelJob`, `DeleteOpdCascadeJob`, dan `ExportUniversalAnalyticsTableJob` saat `pd_asal` user dicabut sebelum `handle()` (job gagal aman!); uji `SchedulerTaskDownloadController` menolak download milik OPD lain; uji output ekspor berada di `storage/app/private/exports/`. |
| `tests/Feature/Opd/ExistingRolesRegressionTest.php` | Regresi penuh untuk `SUPER-ADMIN`, `WALIKOTA`, `ADMIN`, `ADMIN-KECAMATAN`, `ADMIN-KELURAHAN`, `USER`: memastikan dashboard utama, IAM Center, Executive Intelligence global, dan GIS wilayah tetap berfungsi 100%. |

---

## 5. Perintah Verifikasi Eksekusi Test

Saat fase implementasi dijalankan oleh Agent AI berikutnya:
```bash
# 1. Jalankan seluruh suite isolasi & governance ADMIN-OPD
php artisan test --filter="Opd|GuidedAnalyticsStudio|ExecutiveIntelligenceScoped|NikInspectionIsolation|PopulationGisOpd"

# 2. Jalankan regression suite eksisting (IAM, Spatial, Analytics, Data Protection)
php artisan test tests/Feature/

# 3. Validasi kualitas & format PHP (PSR-12 / Pint)
vendor/bin/pint --dirty --format agent

# 4. Build aset frontend Vite setelah perubahan Blade/CSS/JS
npm run build
```
