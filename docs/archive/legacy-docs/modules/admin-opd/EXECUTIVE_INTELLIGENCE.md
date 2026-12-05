# Executive Intelligence Berbasis Scope Role (`/executive-intelligence`)

> **Dokumen:** `docs/modules/admin-opd/EXECUTIVE_INTELLIGENCE.md`  
> **Lingkup:** Perilaku dual-role pada `/executive-intelligence` (`WALIKOTA` / `SUPER-ADMIN` vs `ADMIN-OPD`), transformasi Card **Konsolidasi Kependudukan & Integrasi Lintas OPD**, tab sektor strategis dinamis, penggantian tombol **Pangkalan Data Warga → Rekapan Data**, penghapusan tombol **Summary Data Warga MV** & Card **AI Assistant Wali Kota** untuk `ADMIN-OPD`, serta komposisi widget terpublikasi lintas OPD.

---

## 1. Perbandingan Perilaku Role pada `/executive-intelligence`

| Komponen / Elemen Halaman | `WALIKOTA` & `SUPER-ADMIN` (Mode Global) | `ADMIN-OPD` (Mode Instansi Terisolasi) |
|---|---|---|
| **Judul Header Halaman** | `Executive Intelligence Wali Kota Pekanbaru` | `Executive Intelligence — {Nama Instansi OPD}` |
| **Badge Ringkasan Header** | `{N} Sektor OPD • {M} Dataset Aktif` | `{Nama Instansi} ({pd_asal}) • {M} Dataset Aktif Milik Instansi` |
| **Data Freshness Strip & Modal** | Seluruh dataset aktif lintas OPD (non-`top_secret`) | **Hanya** dataset aktif milik `ctx.opdId` (0 nama/jumlah record OPD lain!) |
| **Tombol Header Kanan** | Filter Wilayah, `Segarkan`, `Peta Kependudukan` *(+ `Peta & Cross-Filter`, `Analytics Studio` khusus `SUPER-ADMIN`)* | Filter Wilayah (kecamatan/kelurahan yang diizinkan), `Segarkan`, `Peta Kependudukan` *(scoped)*, **`Analytics Studio`** *(scoped)* |
| **Section 1B: Cari & Inspeksi NIK Warga** | Pencarian lintas OPD (ter-audit, masking sesuai kebijakan) | Pencarian **hanya** terhadap dataset milik `ctx.opdId` (lihat [NIK_INSPECTION.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/NIK_INSPECTION.md)) |
| **Section 2: Hero Card Konsolidasi** | **"Konsolidasi Kependudukan & Integrasi Lintas OPD"** (4 pilar lintas OPD: Survei Warga, PBB Bapenda, UMKM Dinkop, Pencaker & PBG) | **"Konsolidasi & Integrasi Data — {Nama Instansi OPD}"** (Pilar dinamis dataset milik OPD sendiri **+ Ringkasan Angka Agregat Penduduk/KK Kota secara read-only sebagai benchmark tanpa drilldown individu warga** sesuai D6; **nol statistik OPD lain**) |
| **Tombol Footer Hero Card — Kiri** | `Pangkalan Data Warga` → `/data/warga/all/list` | Diubah menjadi **`Rekapan Data`** → **`/opd/recap`** (`route('opd.data-recap')`) |
| **Tombol Footer Hero Card — Kanan** | `Summary Data Warga MV` → `/data/survey/data-warga-pku/summary/mv` | **TIDAK DITAMPILKAN** (dan rute `/data/survey/*/summary/mv` diblokir `403` di backend!) |
| **Section 3: Card AI Assistant Wali Kota** | Tampil penuh: **"Asisten Analis Kebijakan & Data Wali Kota Pekanbaru"** (`<livewire:analytics.executive-ai-assistant />`) | **TIDAK DITAMPILKAN & TIDAK DI-MOUNT** (dan endpoint `/internal/ai/conversations/*` diblokir `403` di backend!) |
| **Section 4: Tab Sektor Strategis** | `Semua Sektor Strategis` + sektor lintas OPD yang punya widget terpublikasi | `Semua Kategori {OPD}` + **tab kategori dinamis** dari metadata `opd_datasets.category` / kategori indikator milik OPD sendiri |
| **Section 5: KPI Cards Deck** | Seluruh KPI widget berstatus `publish_status = 'published'` & `published_to_executive = true` dari seluruh OPD + widget global | **Hanya** KPI widget milik `ctx.opdId` (menampilkan indikator milik sendiri beserta badge status `Published` / `Draft Internal`) |
| **Section 6: Visualisasi Grafik** | Seluruh grafik terpublikasi lintas OPD | **Hanya** grafik dari indikator milik `ctx.opdId` |
| **Section 7: Matriks Perbandingan Wilayah** | Perbandingan lintas OPD per Kecamatan (Warga Tersurvei + kolom OPD aktif) | **Hanya** sebaran wilayah per Kecamatan dari dataset milik `ctx.opdId` yang cocok dengan data warga SIDAK (tanpa kolom OPD lain & tanpa kolom total warga global) |
| **Section 8: Executive Insights** | Insight lintas OPD berstatus `approved` | **Hanya** insight yang `dataset_id ∈ ctx.allowedDatasetIds` (atau `assigned_opd_id = ctx.opdId` dan tidak merujuk dataset OPD lain) |
| **Modal Drilldown ("Lihat Data")** | *Universal Dynamic Data Table* lintas OPD | *Universal Dynamic Data Table* **tervalidasi ketat hanya `dataset_id ∈ ctx.allowedDatasetIds`** |

---

## 2. Diagram Komposisi Executive Intelligence (Mermaid #5)

```mermaid
flowchart TB
    subgraph OPD_A["OPD A (DISNAKER)"]
        WA1["Widget A1 (Published)"]
        WA2["Widget A2 (Draft)"]
    end

    subgraph OPD_B["OPD B (BAPENDA)"]
        WB1["Widget B1 (Published)"]
        WB2["Widget B2 (Archived)"]
    end

    subgraph GLOBAL_SA["SUPER-ADMIN (Platform)"]
        WG1["Widget Global SIDAK\n(Kependudukan & Survei)"]
        AI_WK["AI Assistant Wali Kota\n(ExecutiveAiAssistant)"]
    end

    subgraph ENGINE["ExecutiveIntelligenceDashboard Composition Engine"]
        FILTER_WK["Filter WALIKOTA / SUPER-ADMIN:\npublish_status = 'published'\nAND published_to_executive = true\nAND is_visible = true\nAND dataset.is_top_secret = false"]
        FILTER_A["Filter ADMIN-OPD DISNAKER:\nowner_opd_id = opd(DISNAKER)\nAND dataset_id IN allowed(DISNAKER)\n+ Benchmark Agregat Kota (Read-Only)\nCache Key: exec:opd_{id}:*"]
        FILTER_B["Filter ADMIN-OPD BAPENDA:\nowner_opd_id = opd(BAPENDA)\nAND dataset_id IN allowed(BAPENDA)\n+ Benchmark Agregat Kota (Read-Only)\nCache Key: exec:opd_{id}:*"]
    end

    WA1 & WB1 & WG1 --> FILTER_WK
    WA2 -.->|"Tidak Tayang (Draft)"| FILTER_WK
    WB2 -.->|"Tidak Tayang (Archived)"| FILTER_WK

    WA1 & WA2 --> FILTER_A
    WB1 & WB2 --> FILTER_B

    FILTER_WK & AI_WK --> VIEW_WK["Tampilan WALIKOTA\n(Konsolidasi Lintas OPD + AI Wali Kota\n+ Pangkalan Data Warga + Summary MV)"]
    FILTER_A --> VIEW_A["Tampilan ADMIN-OPD DISNAKER\n(Data DISNAKER + Benchmark Agregat Kota Read-Only\n+ Tombol Rekapan Data; Tanpa AI, Tanpa MV, Tanpa BAPENDA)"]
    FILTER_B --> VIEW_B["Tampilan ADMIN-OPD BAPENDA\n(Data BAPENDA + Benchmark Agregat Kota Read-Only\n+ Tombol Rekapan Data; Tanpa AI, Tanpa MV, Tanpa DISNAKER)"]
```

---

## 3. Spesifikasi Detail Card Konsolidasi (BAGIAN 8)

### 3.1 Transformasi Hero Card untuk `ADMIN-OPD`
Pada `ExecutiveIntelligenceDashboard.php`, fungsi `buildConsolidatedHeroStats()` saat ini meng-hardcode 4 pilar lintas OPD (`total_warga`, `total_bangunan`, `total_kk`, PBB Bapenda, UMKM Dinkop, Pencaker Disnaker, PBG PUPR) dan menyimpannya pada satu cache key global `exec_consolidated_hero_stats_v4:v{ver}`.

**Arsitektur Baru:**
- Pisahkan menjadi dua builder terpisah berdasarkan mode actor:
  1. `buildGlobalConsolidatedHeroStats($cacheVer)` → **hanya** dipanggil untuk `SUPER-ADMIN`, `WALIKOTA`, `ADMIN` (100% mempertahankan tampilan & perilaku existing!).
  2. `buildOpdScopedHeroStats(OpdTenantContext $ctx, $cacheVer)` → dipanggil untuk `ADMIN-OPD`, di-cache pada **`exec:opd_{$ctx->opdId}:hero_stats:v1:v{$cacheVer}`** dengan payload 100% berbasis dataset milik `$ctx->opdId`:
     - **Angka Utama Kanan:** Total Record Terintegrasi milik instansi + Total NIK Terpadankan dengan SIDAK (`matched_persons` & `% match rate`).
     - **Pilar Dinamis (hingga 4 kartu pilar dari dataset aktif milik OPD sendiri):**
       - Setiap pilar merepresentasikan 1 dataset utama (atau 1 grup kategori dataset) milik instansi tersebut, menampilkan:
         - Nama dataset & kanal (`API` / `Excel`)
         - Total Record Valid vs Record Cocok NIK SIDAK (`% Match`)
         - Progress ratio bar
         - Tombol **Lihat Data** (membuka *Universal Dynamic Data Table* ter-scope dataset tersebut) & **Lihat di Peta** (tautan `/kependudukan?dataset_id={id}&kecamatan=...` bila dataset memiliki NIK & `allow_gis_indexing = true`).
       - Jika instansi baru memiliki 1–2 dataset, tampilkan pilar ringkasan kualitas integrasi (Valid vs Invalid, Sinkronisasi Terakhir, dan Status Publikasi Widget) agar layout 4 kolom tetap proporsional dan informatif tanpa angka dummy.
     - **Footer Bar Khusus `ADMIN-OPD`:**
       - Hanya menampilkan **1 tombol utama**:
         ```blade
         <a href="{{ route('opd.data-recap') }}" class="btn btn-xs btn-primary rounded-pill px-3">
             <em class="icon ni ni-table-view me-1"></em>Rekapan Data
         </a>
         ```
       - Tombol `Pangkalan Data Warga` (`route('warga.list')`) dan `Summary Data Warga MV` (`route('summary.data.survey.mv')`) **sama sekali tidak dirender** dalam DOM maupun HTML response!

### 3.2 Tab Sektor Strategis Dinamis untuk `ADMIN-OPD`
Pada `ExecutiveIntelligenceDashboard::resolveEffectiveSector()` dan `buildOrderedCategoryTabs()`:
- **Mode Global (`WALIKOTA`/`SUPER-ADMIN`):** Tetap menggunakan tab sektor lintas OPD existing + sektor dinamis dari seluruh OPD aktif yang memiliki widget `published`.
- **Mode `ADMIN-OPD`:**
  - Tab pertama: `ALL` → **"Semua Kategori ({Nama Singkat OPD})"**.
  - Tab berikutnya dibentuk **100% dinamis** dari:
    1. `opd_datasets.category` (jika sudah diisi, misal pada DISNAKER: `Ketenagakerjaan`, `Pelatihan`, `Penempatan Kerja`; pada BAPENDA: `PBB`, `Objek Pajak`, `Pembayaran Pajak`),
    2. Jika `opd_datasets.category` masih `NULL` (seperti kondisi awal 25 dataset di `db_sidak`), fallback otomatis ke **nama ringkas masing-masing dataset aktif milik instansi tersebut** (atau `analytics_indicators.category` non-generik milik indikator instansi tersebut).
  - **Jaminan Isolasi:** Array `$categoryTabs` dibangun hanya dari query ter-scope `opd_id = $ctx->opdId`; tidak ada nama sektor atau nama dinas lain yang pernah muncul di tab maupun parameter `?kategori=`.

### 3.3 Proteksi Penuh AI Assistant Wali Kota & Summary Data Warga MV
1. **Card AI Assistant Wali Kota (`Asisten Analis Kebijakan & Data Wali Kota Pekanbaru`):**
   - Di Blade (`executive-intelligence-dashboard.blade.php:678-683`): bungkus `<livewire:analytics.executive-ai-assistant ... />` dengan `@if ($canUseExecutiveAi)` di mana `$canUseExecutiveAi` bernilai `true` **hanya** untuk `SUPER-ADMIN`, `WALIKOTA`, `ADMIN` (tanpa konflik role `ADMIN-OPD`).
   - Di Backend:
     - `ExecutiveAiAssistant` (`lines 53, 76, 97, 131, 216`) tetap menolak `ADMIN-OPD` dengan `abort(403)`.
     - `AiExecutiveStreamController::stream()` & `cancel()` (`lines 23, 72`) tetap menolak `ADMIN-OPD` dengan `abort(403)`.
     - `ExecutiveIntelligenceDashboard::askQuestion()` & `askPresetQuestion()` wajib menambahkan guard `abort_unless($this->canUseExecutiveAi(), 403)`.
   - *Arsitektur Masa Depan (Future-Ready):* Jika kelak dibangun fitur *AI Analytics OPD*, desain terpisah sebagai komponen `OpdScopedAiAssistant` dengan *tool handler* khusus yang hanya membaca `ctx.allowedDatasetIds` dan tetap melewati `AiPrivacyGuard` (0% PII mentah).
2. **Halaman `Summary Data Warga MV` (`/data/survey/data-warga-pku/summary/mv`):**
   - Selain menyembunyikan tombol, perbaiki **3 celah kritis hasil audit** di `SummaryDataWargaPkuMvPage` & `SummaryDataWargaPkuPage`:
     1. Pastikan `menu.access` (`survey_stats`) memblokir `ADMIN-OPD` dengan `403` **dan** tambahkan guard eksplisit di `mount()` yang menolak `ADMIN-OPD`.
     2. Perbaiki bug typo `hasRole('SUPERADMIN')` → `hasRole('SUPER-ADMIN')` di `SummaryDataWargaPkuPage::getRoleScopeFilter()`.
     3. Kunci `SummaryDataWargaPkuMvPage::refreshMv()` khusus `SUPER-ADMIN` / `ADMIN` dan **ganti `Cache::flush()`** menjadi penghapusan key spesifik `dashboard_summary_mv:*` agar tidak menghapus seluruh cache sistem dan cache tenant OPD!

---

## 4. Kontrak Penyegaran Data & Cache Isolation pada `/executive-intelligence`

- Saat `ADMIN-OPD` mengklik tombol **"Segarkan"** (`refreshExecutiveData()`):
  - **HANYA** menaikkan versi cache milik OPD-nya sendiri (`Cache::increment("exec_opd_cache_ver:{$ctx->opdId}")`) dan mem-flush stats dataset miliknya sendiri.
  - **DILARANG** menghapus atau mereset cache global Wali Kota (`exec_dashboard_cache_ver`, `exec_consolidated_hero_stats_v4`) maupun cache OPD lain (mencegah *cross-tenant cache DoS*).
- Saat `SUPER-ADMIN` atau `WALIKOTA` mengklik **"Segarkan"**: menaikkan `exec_dashboard_cache_ver` seperti perilaku existing.
- Setiap key cache di `ExecutiveIntelligenceDashboard` wajib menyertakan prefix tenant (`global` vs `opd_{$ctx->opdId}`). Detail lengkap tercantum pada [CACHE_AND_JOBS.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/CACHE_AND_JOBS.md).
