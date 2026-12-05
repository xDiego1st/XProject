# Restricted Population GIS untuk `ADMIN-OPD` (`/kependudukan`)

> **Dokumen:** `docs/modules/admin-opd/POPULATION_GIS.md`  
> **Lingkup:** Pembatasan peta MapLibre GL JS (`/kependudukan`), `SpatialAuthorizationService`, `KependudukanMapQueryService`, `InternalMapDataProviderController`, `MapOpdCatalogService`, `MapOpdDatasetViewerService`, Detail Modal Block Data Rumah, Tab Integrasi OPD, dan masking data keluarga untuk `ADMIN-OPD`.

---

## 1. Tujuan & Prinsip Arsitektur Peta `ADMIN-OPD`

Peta Kependudukan (`/kependudukan`) **tetap menggunakan 100% infrastruktur MapLibre GL JS existing** (`SpatialMapPage`, `DynamicSpatialMap`, `KependudukanFilterSidebar`, `spatial-mvt-blocks.js`, `spatial-viewport-points.js`, `map-opd-integration-hub.js`, dan `InternalMapDataProviderController`) tanpa membuat halaman peta baru.

Yang diubah adalah lapisan **otorisasi & query backend** agar `ADMIN-OPD`:
1. **Hanya melihat sebaran titik survei SIDAK yang memiliki kecocokan NIK valid dengan minimal satu dataset aktif milik instansinya sendiri** (`ctx.allowedDatasetIds`).
2. **Tidak melihat** titik survei yang belum cocok dengan dataset miliknya atau yang hanya cocok dengan OPD lain.
3. **Tetap dapat melihat survei yang cocok meskipun belum berada di dalam polygon blok** (`form_answer_blocks` tidak ada), selama `form_answer_locations` memiliki `latitude`/`longitude` valid — karena polygon blok adalah konteks spasial, bukan syarat matching NIK!
4. **Tidak mengalami duplikasi titik survei** pada peta maupun angka statistik apabila satu rumah memiliki > 1 warga cocok atau 1 warga memiliki > 1 record OPD (misal 3 NOP PBB).
5. **Tunduk pada masking ketat** pada Detail Modal Block Data Rumah (NIK, Nomor KK, nama, nomor HP, NOP/PDAM) serta hanya melihat dataset miliknya sendiri pada **Tab Integrasi OPD**.

---

## 2. Diagram Alur Pencocokan Spasial Peta `ADMIN-OPD` (Mermaid #6)

```mermaid
flowchart TD
    REQ["Request Peta /kependudukan\n(viewportClusters / viewportPoints / summary /\ntableData / searchWarga / detailKoordinat)"] --> AUTH["SpatialAuthorizationService::resolveScopeProfile(user)"]

    AUTH --> ROLE{"Role Efektif?"}
    ROLE -->|"SUPER-ADMIN / WALIKOTA / ADMIN"| CITY["Scope: city\n(Seluruh Survei Kota — Existing Behavior)"]
    ROLE -->|"ADMIN-KECAMATAN..RT / USER"| REG["Scope: regional / own\n(Existing Behavior)"]
    ROLE -->|"ADMIN-OPD"| OPD_RES["OpdScopeResolverService::resolve(user)"]

    OPD_RES --> VALID{"pd_asal Valid &\nOPD Aktif &\nPunya Dataset GIS-Allowed?"}
    VALID -->|"Tidak"| EMPTY["Scope: none (WHERE 1 = 0)\n0 Titik & Banner Panduan Netral"]
    VALID -->|"Ya"| ALLOWED["allowedDatasetIds =\nopd_datasets aktif milik ctx.opdId\n(allow_gis_indexing = true,\nis_top_secret = false kecuali izin khusus)"]

    ALLOWED --> SQL["KependudukanMapQueryService::buildBaseSurveyQuery()\n1. Base: form_answers JOIN form_answer_locations\n   (Tanpa INNER JOIN form_answer_blocks agar survei non-blok tampil)\n2. Anti-Duplikasi: WHERE EXISTS kk_anggotas yang cocok\n   via opd_person_matches ATAU opd_dataset_records.extracted_nik_hash\n   HANYA pada allowedDatasetIds milik ctx.opdId"]

    SQL --> BBOX["Filter Wilayah + Filter Dataset/Indikator OPD Sendiri\n+ PostGIS GiST BBox (point_koordinat::geometry && ST_MakeEnvelope)"]
    BBOX --> OUT["GeoJSON Viewport Points / Clusters / Summary\n(0 NIK Plaintext di Payload List!\nCache Key: *_scope_opd_{opdId}_*)"]
```

---

## 3. Arsitektur Query Spasial Anti-Duplikasi & Berkinerja Tinggi

### 3.1 Perubahan pada `SpatialAuthorizationService` (`app/Services/Spatial/SpatialAuthorizationService.php`)
1. Tambahkan level scope baru **`'opd_matched'`** pada `computeScopeProfile(User $actor)`:
   - Cek **sebelum** cabang `WALIKOTA`/`ADMIN` jika user memiliki role `ADMIN-OPD` (kecuali `SUPER-ADMIN`) untuk mematuhi aturan presedensi *Most-Restrictive Wins*.
   - Resolve melalui `OpdScopeResolverService::resolve($actor)`.
   - Jika `DENIED` atau `$allowedGisDatasetIds === []` → kembalikan `level => 'none'`.
   - Jika valid → kembalikan:
     ```php
     [
         'level' => 'opd_matched',
         'user_id' => (int) $actor->id,
         'opd_id' => $ctx->opdId,
         'opd_code' => $ctx->opdCode,
         'opd_name' => $ctx->opdName,
         'allowed_dataset_ids' => $allowedGisDatasetIds, // int[]
         'kecamatan_ids' => $scopeKecIds, // opsional bila diberi IamUserScope wilayah tambahan
         'kelurahan_ids' => $scopeKelIds,
         'rw' => null,
         'rt' => null,
         'has_all_dataset_scope' => false,
         'is_super_admin' => false,
         'is_executive_only' => false,
     ]
     ```
2. Tambahkan cabang `'opd_matched'` pada `applySurveyScope($query, $actor, $falAlias, $faAlias)`:
   - Menerapkan predikat **`WHERE EXISTS (...)`** (bukan `JOIN`!) agar **1 baris `form_answers` selalu muncul tepat 1 kali** tanpa *row fan-out* meskipun satu rumah memiliki 5 anggota keluarga atau 1 warga memiliki 10 record OPD.
   - Menggunakan indeks B-Tree eksisting PostgreSQL:
     - `kk_anggotas(form_answer_id, person_id, nik_hash)` (`idx_kk_anggotas_person_current`)
     - `opd_person_matches(dataset_id, person_id)` (`idx_opm_active_matched_dataset_person` & `idx_opm_person_dataset_active`)
     - `opd_dataset_records(extracted_nik_hash, dataset_id)` (`idx_odr_nik_hash_dataset_active`)
   - Mencakup pula pencocokan pemilik bangunan (`building_ownerships.owner_nik_hash` via `fal.building_id` bila tersedia) menggunakan cabang `OR EXISTS` ketiga pada indeks `building_ownerships(building_id, owner_nik_hash)` tanpa mendekripsi JSON `form_answers.answers`!
   - **Survei Tanpa Polygon Blok Tetap Tampil:** Karena `buildBaseSurveyQuery()` me-join `form_answers` + `form_answer_locations` (tidak melakukan `INNER JOIN form_answer_blocks`), titik survei yang punya koordinat GPS valid tetap tampil di peta meskipun `map_block_id IS NULL`.
3. Perbarui `canAccessSurvey(?User $actor, FormAnswer $answer)` untuk `'opd_matched'`:
   - Mengecek langsung dengan 1 query `EXISTS` apakah `$answer->id` memiliki kecocokan valid pada `$profile['allowed_dataset_ids']`. Jika tidak cocok → `false` (`403 Forbidden`).
4. Perbarui `getFrontendCapabilities(?User $user)` untuk mengirim flag `isOpdScoped: true`, `scopeOpdName`, dan memastikan seluruh capability mutasi (`surveyVerify`, `surveyReject`, `surveyReset`, `markerMoveOwn/Any/Bulk`, `photoEditOwn/Any`, `blocksCreate/Update/Delete/Import/Export`, `logsSurvey`, `logsBlock`, `viewUnmasked`, `exportUnmasked`) bernilai **`false`** untuk `ADMIN-OPD`.

### 3.2 Perubahan pada `MapBlock` / MVT Vector Tiles (`/internal/map-data/tiles/blocks/{z}/{x}/{y}.pbf`)
- Untuk `ADMIN-OPD`:
  - Layer polygon blok tetap dapat ditampilkan sebagai konteks spasial (`map-blocks.view`), **namun** `survey_count` dan `status_overlay` yang dikirim pada tile MVT untuk `ADMIN-OPD` **WAJIB** dihitung hanya dari survei yang cocok dengan `allowed_dataset_ids` miliknya (bukan jumlah survei total seluruh kota, dan **tidak** mengklik/menampilkan `survey_ids` milik rumah yang tidak cocok dengan OPD-nya pada `polygonDetail` / `blocksByID`!).
  - Cache key MVT wajib memakai suffix scope `opd_{$opdId}` (bukan `city`).
  - **Sekaligus tutup temuan audit keamanan:** nonaktifkan atau pasangi middleware `auth` + `SpatialAuthorizationService` pada endpoint legacy publik `GET /api/tiles/blocks/{z}/{x}/{y}.pbf` (`routes/web.php:141`) agar tidak bisa diakses tanpa autentikasi.

---

## 4. Pembatasan Filter Peta & Dynamic Layers (`KependudukanFilterSidebar`)

Untuk `ADMIN-OPD`, sidebar filter dan seluruh endpoint `/internal/map-data/*` memberlakukan pembatasan berikut:

| Elemen Filter Peta | Perilaku untuk `ADMIN-OPD` | Guard Backend (`KependudukanMapQueryService` & `DynamicMapAnalyticsService`) |
|---|---|---|
| **Filter Dataset OPD Sendiri** | Menampilkan dropdown/chip dataset aktif milik `ctx.opdId` saja (mendukung filter 1 dataset tertentu atau semua dataset milik instansi). | Parameter `opd_dataset_id` divalidasi `in_array($id, $allowedDatasetIds)`; ID OPD lain ditolak `403`. |
| **Filter Indikator OPD Sendiri** | Hanya memuat `AnalyticsIndicator` milik `owner_opd_id = ctx.opdId` (`?indicator_id={id}` deep-link dari Executive Intelligence / Studio). | `DynamicMapAnalyticsService::applyIndicatorToCoordinateQuery()` memverifikasi `$indicator->owner_opd_id === $ctx->opdId`; jika bukan milik sendiri → `abort(403)`. |
| **Filter Status Matching & Filter Cepat (`AnalyticsMapFilter`)** | Hanya menampilkan `AnalyticsMapFilter` dengan `dataset_id ∈ ctx.allowedDatasetIds`. **Kombinasi cross-OPD dilarang.** | `applyDynamicFiltersToCoordinateQuery()` menyaring ulang `$filterCodes` ke dataset milik `ctx.opdId`; jika ada kode filter OPD lain → `abort(403)`. |
| **Filter Khusus `bapenda_pbb_status` / `ada_pbb` (Status Lunas/Belum Lunas)** | **Hanya** tampil & aktif jika instansi `ADMIN-OPD` adalah pemilik dataset PBB (`BAPENDA`). Disembunyikan & diabaikan/ditolak untuk OPD lain (misal `DISNAKER`). | Cek apakah `resolveBapendaPbbDatasetIds()` beririsan dengan `$allowedDatasetIds`. |
| **Dynamic Map Layers (`/internal/map-data/dynamic-layers` & `/dynamic-layer/{layerCode}`)** | Hanya mengembalikan `AnalyticsMapLayer` milik `dataset_id ∈ ctx.allowedDatasetIds` (dan `allow_gis_indexing = true`, non-`top_secret`). | `dynamicLayerData()` menolak `403` jika `{layerCode}` milik OPD lain. |
| **Filter Wilayah** | Kecamatan, Kelurahan, RW, RT yang diizinkan (dibatasi `IamUserScope` bila ditetapkan). | Query selalu ter-AND dengan `EXISTS` matching OPD. |
| **Filter Surveyor / Status Verifikasi / Petugas (`/petugas/list`)** | Sembunyikan filter daftar petugas lapangan kota (`listPetugas` mengembalikan kosong/terbatas) serta tombol verifikasi/tolak/reset/edit marker/edit foto/gambar blok. | Endpoint mutasi & `listPetugas` memblokir `ADMIN-OPD`. |

---

## 5. Detail Modal Block Data Rumah & Tab Integrasi OPD (BAGIAN 9.5 & 9.6)

### 5.1 Otorisasi Akses Rumah & Block (`detailKoordinat` & `polygonDetail`)
- Pada `InternalMapDataProviderController::polygonDetail($dataMapId)`: saat mengambil daftar `survey_ids` di dalam blok, filter hanya `form_answer_id` yang lolos `SpatialAuthorizationService::canAccessSurvey($actor, ...)` (khusus `ADMIN-OPD`: hanya rumah di dalam blok tersebut yang cocok dengan dataset OPD miliknya). Jika 0 rumah cocok di blok itu → kembalikan 0 survei dengan pesan netral.
- Pada `InternalMapDataProviderController::detailKoordinat()` dan `MapOpdCatalogService::authorizeHouseAccess()`:
  - **Tutup bug fail-open (`MapOpdCatalogService.php:100`):** ubah default return menjadi `['allowed' => false, 'reason' => 'Akses ditolak.']`.
  - Untuk `ADMIN-OPD`, validasi `canAccessSurvey()` (`EXISTS` match pada `ctx.allowedDatasetIds`); jika tidak cocok → `403 Forbidden`.

### 5.2 Pembatasan & Masking Data Keluarga (Data SIDAK) untuk `ADMIN-OPD` (Keputusan D7 & D8)
Sesuai Keputusan **D7 & D8**, apabila sebuah titik rumah/survei telah terverifikasi **memiliki kecocokan** dengan minimal satu dataset aktif milik OPD pengguna (`canAccessSurvey()` = `true`; tetap fail-closed `403` jika rumah tidak memiliki kecocokan sama sekali!), `InternalMapDataProviderController::detailKoordinat()` menampilkan seluruh penghuni di rumah/blok tersebut dengan **PII ter-masking default di backend** sebelum JSON dikirim:

| Field / Tab Modal | Nilai yang Dikembalikan untuk `ADMIN-OPD` (Server-Side Enforced) |
|---|---|
| **Tab `keluarga` (`pendataan_kartu_keluarga`)** | Seluruh penghuni di rumah/blok yang cocok tampil untuk konteks rumah tangga, namun **seluruh PII wajib dimasking default di server**: <br>• **`no_kk`**: **WAJIB MASKED** (`147101******0002`)<br>• **`anggota_keluarga[*].nik`**: **WAJIB MASKED** (`147101******0041`)<br>• **`anggota_keluarga[*].no_hp`**: **WAJIB MASKED** (`0812****7890`)<br>• **`anggota_keluarga[*].is_matched_in_own_opd`**: boolean penanda warga yang cocok dengan dataset OPD sendiri.<br>• **Tombol "Tampilkan Penuh (Reveal)" (D7):** **HANYA** tersedia dan diizinkan oleh backend (`POST /internal/map-data/reveal-pii`) untuk warga yang memiliki `is_matched_in_own_opd = true` — setiap klik Reveal wajib mencatat entri audit ke `pii_access_audit_logs` (penghuni lain yang tidak cocok dengan dataset OPD tetap masked permanen tanpa tombol Reveal!). |
| **Tab `bangunan` (`informasi_bangunan`)** | Ringkasan spasial & bangunan non-PII (alamat ringkas/wilayah, jenis bangunan, kelayakan); **`nik_kepemilikan_bangunan` WAJIB MASKED**. |
| **Tab `pbb` & `pdam`** | **Disembunyikan / tidak dikirim** untuk `ADMIN-OPD` (kecuali OPD pemilik data terkait; nomor utilitas tetap masked). |
| **Tab `verifikasi` & `logs`** | **Disembunyikan / tidak dikirim** untuk `ADMIN-OPD` (nama responden, keluhan warga, foto responden, dan log surveyor internal adalah data operasional SIDAK, bukan wewenang OPD). |

### 5.3 Tab Integrasi OPD (`#modal-panel-integrasi_opd` + `MapOpdCatalogService` + `MapOpdDatasetViewerService`)
1. **`MapOpdCatalogService::buildCatalogForHouse($formAnswerId, $mapBlockId, $actor)`:**
   - Jika `$actor` adalah `ADMIN-OPD`:
     - Filter query `Opd` menjadi `->where('id', $ctx->opdId)` (HANYA 1 OPD miliknya sendiri!).
     - **`planned_opds` dikosongkan (`[]`)** — dilarang menampilkan daftar 11 OPD lain pada akordeon *"OPD Tahap Perencanaan"*.
     - **`summary`** hanya menghitung dataset milik `$ctx->opdId`.
     - Sertakan flag `is_opd_restricted: true` dan `restriction_notice: 'Akses integrasi dibatasi pada data instansi Anda.'` di payload JSON.
2. **Tampilan UI Tab Integrasi OPD (`map-opd-integration-hub.js`):**
   - Tampilkan banner info netral di bagian atas tab untuk `ADMIN-OPD`:
     > *"Akses integrasi dibatasi pada data instansi Anda."*
   - **DILARANG** menampilkan kartu terkunci (*locked placeholder card*) bertuliskan nama OPD lain (mis. `"Bapenda — Terkunci"` atau `"DP3A — Sangat Rahasia"`) karena itu membocorkan identitas dan keberadaan data OPD lain!
   - Sembunyikan toggle scope `all_dataset` bila tidak diizinkan; gunakan scope `house` (default) dan `block` (hanya rumah-rumah di blok yang cocok dengan dataset OPD sendiri).
3. **`MapOpdDatasetViewerService::fetchRecords()`:**
   - Wajib memanggil `$resolver->assertOwnsDataset($actor, $datasetId)` — manipulasi URL `/internal/map-data/opd-datasets/{otherDatasetId}/records` langsung mengembalikan **`403 Forbidden`**.
   - **Perbaiki bug masking (`MapOpdDatasetViewerService.php:43`):** ganti hardcode `$actor->hasAnyRole(['SUPER-ADMIN', 'ADMIN'])` menjadi evaluasi terpadu via `SpatialAuthorizationService::canViewUnmasked($actor)` sehingga `ADMIN-OPD` **selalu** menerima NIK & nomor HP ter-masking (`1471********0041` / `0812****8901`).
