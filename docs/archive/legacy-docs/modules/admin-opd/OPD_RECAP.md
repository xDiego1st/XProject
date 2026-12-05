# Halaman Rekapan Data OPD (`/opd/recap`)

> **Dokumen:** `docs/modules/admin-opd/OPD_RECAP.md`  
> **Lingkup:** Scoping ketat halaman `/opd/recap` (`TableOpdDataRecap`), penghapusan celah fallback lintas OPD, penyajian metrik kualitas & matching per dataset, riwayat import batch, integrasi *Universal Dynamic Data Table*, dan ekspor terisolasi per OPD.

---

## 1. Peran Strategis `/opd/recap` bagi `ADMIN-OPD`

Halaman `/opd/recap` (`route('opd.data-recap')`) merupakan pusat verifikasi dan penelusuran data yang telah diimpor atau disinkronkan oleh instansi OPD, sekaligus **tujuan langsung tombol `Rekapan Data`** yang menggantikan tombol `Pangkalan Data Warga` pada *Executive Intelligence* untuk `ADMIN-OPD` (BAGIAN 8.3 & BAGIAN 11).

### Temuan Audit Kritis pada `TableOpdDataRecap.php` Existing
Audit langsung pada `app/Livewire/Opd/TableOpdDataRecap.php` (1.193 baris) menemukan **5 bug/celah keamanan** yang wajib diperbaiki:
1. **Guard Hardcoded Admin (`baris 103`):** `if (!$user || !$user->hasRole(['SUPER-ADMIN', 'ADMIN'])) abort(403)` — belum mengizinkan `ADMIN-OPD` dengan permission `opd.recap.view_own`.
2. **Pencocokan Substring `LIKE` (`baris 150–158`):** Memakai `LOWER(name) LIKE '%pd_asal%'` alih-alih `OpdScopeResolverService`.
3. **Fallback Lintas OPD Berbahaya (`baris 171–186`):** Jika `$this->selectedDatasetId` kosong (misal OPD baru belum punya dataset), kode fallback memilih `OpdDataset::whereHas('records')->orderBy('id')->first()` — yang langsung membuka dataset milik **OPD lain** (`bappeda_p3ke_miskin_ekstrem`)!
4. **IDOR pada Query Param `?dataset={id}` & Livewire Actions (`baris 111–118, 208–289`):** `mount()`, `updatedSelectedDatasetId()`, `updatedSelectedMasterOpdId()`, `selectOpdFromFilter()`, `viewDetail()`, dan `exportExcel()` menerima ID tanpa memverifikasi kepemilikan terhadap `$ctx->opdId`.
5. **Sinkron Export & Paparan PII:** `exportExcel()` berjalan sinkron di request Livewire untuk tabel besar dan perlu memastikan seluruh export besar memakai *Scheduler Task V.1.0* (`TrackedJob` ke storage privat) dengan NIK ter-masking untuk `ADMIN-OPD`.

---

## 2. Spesifikasi Isolasi & Data Contract `/opd/recap`

### 2.1 Scoping Mutlak di Backend (`TableOpdDataRecap`)
| Aspek | `SUPER-ADMIN` | `ADMIN-OPD` (Scoped `ctx.opdId`) |
|---|---|---|
| **Dropdown Master OPD** | Bebas memilih seluruh OPD aktif | **Dikunci & disembunyikan** (`$isOpdLocked = true`, `$selectedMasterOpdId = $ctx->opdId` selalu dipaksa di server) |
| **Dropdown Dataset** | Seluruh dataset OPD terpilih | **Hanya** `opd_datasets WHERE opd_id = $ctx->opdId` |
| **Parameter `?dataset={id}`** | Diizinkan untuk semua dataset | Verifikasi `$ds->opd_id === $ctx->opdId`; jika bukan milik sendiri → **`abort(403)`** + catat `SecurityEvent` (`cross_opd_recap_attempt`) |
| **Jika OPD Belum Punya Dataset** | Fallback dataset pertama | **NOL FALLBACK ke OPD lain!** Tampilkan *Empty State* edukatif dengan tombol ke `/opd/sources` & `/opd/import` |
| **Statistik & Ringkasan Rekap** | Sesuai OPD/dataset terpilih | Dihitung **100%** dari `opd_dataset_records`, `opd_person_matches`, dan `opd_ingestion_batches` milik `$ctx->allowedDatasetIds` |
| **Search, Filter, Pagination & Sort** | Terbatas pada dataset terpilih | Wajib mengecek `assertOwnsDataset($user, $this->selectedDatasetId)` di `search()` & `render()`; pencarian NIK menggunakan `SensitiveDataService::allBlindIndexes()` |
| **Detail Record & Modal JSON** | Penuh (sesuai izin `top_secret`) | Hanya record dengan `record.dataset_id === $this->selectedDatasetId && dataset.opd_id === $ctx->opdId`; NIK & kolom sensitif **masked** |
| **Download & Export Excel** | Semua dataset | Hanya dataset milik sendiri; untuk `> 500` baris jalankan asinkron via `TrackedJob` (`ExportUniversalAnalyticsTableJob` / `ExportOpdRecapJob`) ke `storage/app/private/exports/opd_{$ctx->opdId}/` + unduh via `SchedulerTaskDownloadController` |

---

## 3. Fitur & Informasi Rekap yang Wajib Ditampilkan

Halaman `/opd/recap` menggunakan komponen reusable standar SIDAK (`<x-custom.table.executive-header>`, `<x-custom.cards.metric-card>`, `<x-custom.tabs.scrollable-nav>`, `<x-custom.table.card>`, `<x-custom.table.toolbar>`, `<x-custom.table.filter-panel>`, `<x-custom.badge.live-status>`, `<x-custom.table.empty-state>`, `<x-custom.table.pagination>`) dengan **2 Tab Utama**:

### Tab 1 — Ringkasan Rekap per Dataset Instansi (`Ringkasan Dataset`)
Menampilkan tabel ringkasan seluruh dataset milik instansi OPD (memenuhi seluruh kolom wajib BAGIAN 11):
1. **Nama Dataset** (beserta kode, kategori, dan kanal `API`/`Excel`/`Hybrid`)
2. **Jumlah Record** (`total_records` aktif)
3. **Jumlah Data Valid** (`validation_status = 'valid'`)
4. **Jumlah Data Invalid** (`validation_status = 'invalid'`)
5. **Jumlah NIK** (`extracted_nik_hash IS NOT NULL` — record ber-NIK valid)
6. **Jumlah Matching SIDAK** (`match_status = 'matched'`)
7. **Persentase Matching** (`ROUND(matched / NULLIF(nik_count, 0) * 100, 1)%` dengan progress bar dual-theme)
8. **Tanggal Import / Sync Terakhir** (`last_synced_at` WIB)
9. **Status Integrasi** (`<x-custom.badge.live-status>`: `Live BNBA`, `Uji Coba`, `Tahap Integrasi`, `Perlu Perhatian`)
10. **Aksi Cepat:** `Jelajahi Data` (berpindah ke Tab 2 dengan dataset terpilih atau membuka *Universal Dynamic Data Table*), `Import Lagi` (`/opd/import?dataset={id}`), dan `Buat Indikator` (`/analytics/studio?dataset={id}`).

### Tab 2 — Eksplorasi Atribut Dataset & Riwayat Import (`Data & Riwayat Batch`)
- **Pemilih Dataset (Select2 dengan pencarian aktif `data-search="on"`):** hanya memuat dataset milik OPD sendiri.
- **Integrasi Universal Dynamic Data Table:**
  - Memanfaatkan `UniversalColumnResolverService` & `UniversalValueFormatterService` (sama dengan modal *"Lihat Data"* di Analytics) agar format mata uang, tanggal, badge status, nested JSON array (seperti NOP Bapenda), dan **masking NIK/HP** konsisten 100% di seluruh aplikasi tanpa duplikasi kode tabel.
  - Menyediakan tombol **"Buka di Tabel Universal (Full Filter & Export)"** yang men-dispatch `open-universal-data-table` dengan `dataset_id` milik sendiri.
- **Filter Dataset Scoped:**
  - Status validasi (`Semua`, `Valid`, `Invalid`), Status Matching SIDAK (`Semua`, `Cocok SIDAK`, `Belum Cocok`), Filter Batch/File Import (`opd_ingestion_batches` milik dataset ini saja), dan kotak pencarian teks + exact NIK via blind index.
- **Sub-Panel Riwayat Import (`opd_ingestion_batches`):**
  - Menampilkan daftar riwayat batch impor/sync dataset terpilih: `Batch UUID`, `Nama File / Sumber`, `Waktu Mulai & Selesai`, `Durasi`, `Total Baris`, `Baru`, `Diperbarui`, `Tidak Berubah`, `Invalid/Error`, `Status`, `Aktor`, serta tombol lihat **Ringkasan Error** (ter-masking, bebas PII plaintext).

---

## 4. Proteksi Dataset `top_secret` pada `/opd/recap`
- Jika instansi OPD adalah instansi berklasifikasi sangat rahasia (misal `DP3A` dengan `opds.is_top_secret = true`), `ADMIN-OPD` dari instansi **tersebut sendiri** tetap tunduk pada mekanisme **re-verifikasi password sesi** (`isTopSecretUnlocked()`, durasi sesi terbatas 15 menit, rate limit 5 percobaan) untuk membuka detail sensitif + setiap pembukaan tercatat pada `user_activity_logs` (`risk_level = 'critical'`) dan `pii_access_audit_logs`.
- `ADMIN-OPD` dari instansi **lain** tidak akan pernah melihat keberadaan maupun nama dataset `top_secret` milik DP3A.
