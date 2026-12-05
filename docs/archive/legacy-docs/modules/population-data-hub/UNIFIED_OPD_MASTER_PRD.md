# PRD Redesign — Unified Master OPD & Multi-Dataset Integration (Penggabungan Master Sumber OPD + Dataset Hub & Safe Cascade Delete)

> **Status Dokumen:** Draft Final untuk Review & Persetujuan Implementasi  
> **Tanggal:** 21 November 2026  
> **Ruang Lingkup:** Penggabungan total halaman **Master Sumber Data OPD** (`/opd/sources`) dan **Multi-OPD Dataset Hub** (`/opd/datasets`) menjadi satu konsep arsitektur & UI terpadu berbasis **12 Sektor OPD → Multi-Dataset (Hybrid API/Excel)**, dilengkapi protokol **Safe Cascading Delete dengan Wajib Konfirmasi Password** serta proteksi data **Sangat Rahasia (DP3A)**.

---

## 1. Latar Belakang & Evaluasi Masalah Saat Ini

Berdasarkan hasil pengujian langsung pada antarmuka Integrasi Data OPD dan roadmap **12 Sektor OPD Pemerintah Kota Pekanbaru**, ditemukan **4 masalah fundamental** pada struktur halaman saat ini:

1. **Redundansi Halaman (`Master Sumber Data OPD` vs `Multi-OPD Dataset Hub`):**
   - Saat ini terdapat 2 halaman yang tumpang tindih: `/opd/sources` (`OpdList` → mengelola tabel lama `opd_data_sources`) dan `/opd/datasets` (`OpdDatasetHub` → mengelola tabel baru `opds`, `opd_datasets`, `opd_dataset_schemas`).
   - Administrator bingung harus mendaftarkan OPD di mana, dan data antar kedua halaman tidak sinkron satu pintu.
2. **Model 1 OPD = 1 Sumber Data Tidak Sesuai Realitas Lapangan:**
   - Pada kenyataannya, **1 OPD menyediakan banyak jenis data (dataset)** dengan metode integrasi berbeda-beda:
     - Contoh **Dinas Sosial:** (1) *Data Terpadu Kesejahteraan Sosial (DTSEN)* via **API**, (2) *Penerima Bansos (PKH, BPNT, dll)* via **Excel**, (3) *PMKS Binaan* via **Excel**.
     - Contoh **Dinas Kesehatan:** *Balita Stunting & Orang Tua*, *Ibu Hamil KEK*, *Penerima Bantuan Iuran JKN-KIS (PBI Daerah)*.
     - Contoh **DPMPTSP:** *Pemohon IMB/PBG*, *Pelaku Usaha NIB*.
3. **Penghapusan OPD Belum Melakukan Cascade Cleanup & Tanpa Proteksi Password:**
   - Pada `OpdList::delete()`, tombol hapus hanya menjalankan `$opd->delete()` secara langsung tanpa verifikasi password admin dan tanpa membersihkan seluruh data turunan (`opd_datasets`, `opd_dataset_records`, `opd_dataset_record_histories`, `opd_person_matches`, `integrasi_opd_search_index`, `person_data_conflicts`, `opd_ingestion_batches`, `opd_sync_runs`, `opd_callback_events`).
   - Penghapusan sumber data OPD merupakan operasi **berisiko tinggi (critical destructive action)** sehingga **WAJIB** menggunakan **Konfirmasi Password + Preview Dampak Data + Audit Trail**.
4. **Belum Ada Pembedaan Proteksi untuk Sektor Data "SANGAT RAHASIA" (DP3A):**
   - Pada roadmap 12 Sektor OPD, **DP3A** memiliki dataset *Korban/Pelaku Kasus Kekerasan Perempuan & Anak (NIK)* yang berstatus **SANGAT RAHASIA**, sehingga wajib memiliki tingkat klasifikasi `top_secret` dengan larangan indexing ke peta GIS dan kontrol akses ekstra ketat.

---

## 2. Roadmap Referensi — 12 Sektor OPD & 25+ Jenis Data (Multi-Dataset)

Arsitektur terpadu harus mampu menampung seluruh 12 sektor OPD berikut (serta penambahan OPD/dataset baru di masa depan tanpa perubahan struktur tabel database):

| No | Sektor / Instansi OPD | Status Awal | Jenis Data / Dataset (Multi-Dataset per OPD) | Contoh Channel | Sensitivitas |
|---:|---|---|---|---|---|
| 1 | **Bappeda** *(Badan Perencanaan & Pembangunan Daerah)* | Tahap Integrasi | • P3KE: Data warga miskin ekstrem (NIK) | API / Excel | `confidential` |
| 2 | **Bapenda** *(Badan Pendapatan Daerah)* | **Live BNBA (Aktif)** | • Identitas Wajib Pajak (NIK) disandingkan NOP PBB-P2<br>• *(Opsional berkembang: Tunggakan PBB, Pembayaran PBB)* | API (`bapenda-nop`) | `confidential` |
| 3 | **DPMPTSP** *(Penanaman Modal & Pelayanan Terpadu)* | Tahap Integrasi | • Pemohon IMB / PBG (NIK)<br>• Pelaku usaha NIB (NIK perorangan) | API / Excel | `internal` |
| 4 | **Dinas PUPR** *(Pekerjaan Umum & Perumahan Rakyat)* | Tahap Integrasi | • Penerima program Bantuan RTLH (NIK)<br>• Bantuan sambungan air bersih / sanitasi (NIK) | Excel / API | `confidential` |
| 5 | **Dinas Sosial** *(Dinsos Kota Pekanbaru)* | Tahap Integrasi | • Data Terpadu Kesejahteraan Sosial (DTSEN) berbasis NIK<br>• Penerima Bansos (PKH, BPNT, dll) (NIK)<br>• PMKS binaan (NIK) | Hybrid (DTSEN: API; Bansos & PMKS: Excel) | `restricted_pii` |
| 6 | **Dinas Kesehatan** *(Dinkes Kota Pekanbaru)* | Tahap Integrasi | • Balita Stunting & Orang Tua (NIK)<br>• Ibu Hamil KEK (NIK)<br>• Penerima bantuan iuran JKN-KIS (PBI Daerah) (NIK) | Excel / API | `restricted_pii` |
| 7 | **DP3A** *(Pemberdayaan Perempuan & Perlindungan Anak)* | **Sangat Rahasia** | • PEKKA rentan (NIK)<br>• **Korban/Pelaku Kasus Kekerasan Perempuan & Anak (NIK)** | Excel / API Terbatas | **`top_secret` (Sangat Rahasia)** |
| 8 | **Disdalduk KB** *(Pengendalian Penduduk & KB)* | Tahap Integrasi | • Keluarga Berisiko Stunting (KRS) (NIK)<br>• Pasangan Usia Subur (PUS) & akseptor KB (NIK) | Excel / API | `restricted_pii` |
| 9 | **Disnaker** *(Dinas Tenaga Kerja)* | Tahap Integrasi | • Pencari Kerja Terdaftar (Kartu Kuning/AK-1) (NIK)<br>• Korban PHK melapor (NIK)<br>• Lulusan pelatihan kerja / vokasi daerah (NIK) | API / Excel | `confidential` |
| 10 | **Dinas Koperasi & UMKM** *(Koperasi & Usaha Mikro Kecil)* | Tahap Integrasi | • Pelaku UMKM binaan aktif (NIK)<br>• Penerima bantuan modal / peralatan (NIK) | Excel / API | `internal` |
| 11 | **Disperindag** *(Perdagangan & Perindustrian)* | Tahap Integrasi | • Pedagang pasar tradisional / PKL binaan (NIK)<br>• Pelaku Industri Kecil Menengah (IKM) (NIK) | Excel / API | `internal` |
| 12 | **Disdik** *(Dinas Pendidikan Kota Pekanbaru)* | Tahap Integrasi | • Anak Tidak Sekolah (ATS) atau putus sekolah (NIK)<br>• Siswa (dan Orang Tua Wali) penerima beasiswa / seragam APBD (NIK) | Excel / API | `confidential` |

---

## 3. Arsitektur Konsolidasi — Penggabungan Konsep & Eliminasi Redundansi

### 3.1 Struktur Hierarki Tunggal (Single Source of Truth)

```mermaid
flowchart TB
    OPD["1. OPD / Instansi Sektor (`opds`)\nContoh: Dinas Sosial\n(Kode, Nama, Ikon, Tema, Stage, Is Top Secret)"]
    OPD --> DS1["Dataset A (`opd_datasets`)\nDTSEN Berbasis NIK\nChannel: API | Sensitivitas: restricted_pii"]
    OPD --> DS2["Dataset B (`opd_datasets`)\nPenerima Bansos (PKH/BPNT)\nChannel: EXCEL | Sensitivitas: restricted_pii"]
    OPD --> DS3["Dataset C (`opd_datasets`)\nPMKS Binaan\nChannel: EXCEL | Sensitivitas: restricted_pii"]

    DS1 --> C1["Connection (`opd_dataset_connections`)\nREST API + Bearer Token Terenkripsi + Cron"]
    DS2 --> C2["Connection (`opd_dataset_connections`)\nExcel Config: Sheet, Header, Duplicate Policy"]
    DS3 --> C3["Connection (`opd_dataset_connections`)\nExcel Config: Sheet, Header, Duplicate Policy"]

    DS1 --> S1["Schema v1..vN (`opd_dataset_schemas` + `opd_dataset_fields`)"]
    DS2 --> S2["Schema v1..vN (`opd_dataset_schemas` + `opd_dataset_fields`)"]
    DS3 --> S3["Schema v1..vN (`opd_dataset_schemas` + `opd_dataset_fields`)"]

    DS1 & DS2 & DS3 --> REC["Unified Records (`opd_dataset_records` + `opd_dataset_record_histories`)"]
    REC --> MATCH["NIK Matching Engine (`opd_person_matches`) -> `persons`"]
```

### 3.2 Perubahan Struktur Menu Sidebar & Routing (Dari 10 Menu → 7 Menu Bersih)

| Menu Lama | Rute Lama | Status Perubahan | Menu Baru & Tanggung Jawab |
|---|---|---|---|
| Dashboard Integrasi | `opd.dashboard` (`/opd/dashboard`) | **Diperbarui** | **Dashboard Integrasi** — ringkasan 12 Sektor OPD, status Live vs Tahap Integrasi, metrik dataset & matching |
| Master Sumber OPD | `opd.sources.index` (`/opd/sources`) | **Digabung & Dibuat Ulang** | **Master OPD & Dataset** (`/opd/sources`) — satu halaman terpadu untuk OPD + Multi-Dataset + Koneksi API/Excel + Skema Field + Safe Delete |
| ~~Multi-OPD Dataset Hub~~ | ~~`opd.datasets` (`/opd/datasets`)~~ | **DIHAPUS (Redirect 302 → `/opd/sources`)** | Ditiadakan dari sidebar & komponen `OpdDatasetHub` dilebur ke `OpdList` (Unified Master) |
| Import Data NIK | `opd.import` (`/opd/import`) | **Diperbarui** | **Import Data Excel OPD** — memilih hierarki **OPD → Dataset** (bukan hanya OPD), mendukung multi-sheet & dataset non-NIK |
| Rekapan Data Integrasi + Dynamic Dataset Explorer | `opd.data-recap` & `opd.explorer` | **Dikonsolidasikan** | **Dataset Explorer & Rekap** (`/opd/explorer`) — eksplorasi dinamis per OPD → per Dataset (`opd.data-recap` tetap kompatibel atau diarahkan ke Explorer) |
| Inspeksi NIK Tunggal + Data Matching Center | `opd.nik-inspector` & `opd.matching-center` | **Terintegrasi** | **Data Matching Center** (`/opd/matching-center`) + tab **Inspeksi NIK Tunggal** (melihat seluruh dataset lintas OPD milik 1 NIK) |
| Riwayat Sinkronisasi | `opd.sync-runs` (`/opd/sync-runs`) | **Diperbarui** | **Riwayat Sinkronisasi & Import** — menampilkan `opd_ingestion_batches` (API & Excel) + riwayat legacy |
| Log Event Callback | `opd.callback-logs` (`/opd/callback-logs`) | **Dipertahankan** | **Log Event Callback** — log webhook terenkripsi |

---

## 4. Penyesuaian Skema Database (Aditif & Backward-Compatible)

Struktur 9 tabel Dynamic Multi-OPD yang sudah dibangun di Phase 1–5 (`opds`, `opd_datasets`, `opd_dataset_connections`, `opd_dataset_schemas`, `opd_dataset_fields`, `opd_ingestion_batches`, `opd_dataset_records`, `opd_dataset_record_histories`, `opd_person_matches`) **sudah sangat tepat**!

Hanya diperlukan **1 migrasi aditif ringan** pada `opds` dan `opd_datasets` untuk mendukung tampilan Kartu Sektor Roadmap & proteksi `top_secret`:

### 4.1 Tambahan Kolom pada `opds`
| Kolom | Tipe | Default | Fungsi |
|---|---|---|---|
| `icon` | `VARCHAR(60)` | `'ni-building'` | Ikon DashLite/Nioicon per sektor OPD |
| `color_theme` | `VARCHAR(30)` | `'primary'` | Warna tema kartu (`primary`, `success`, `warning`, `danger`, `info`, `purple`, `indigo`) |
| `integration_stage` | `VARCHAR(20)` | `'planned'` | `'planned'` (Tahap Integrasi), `'integrating'` (Uji Coba), `'live'` (Live BNBA) |
| `is_top_secret` | `BOOLEAN` | `false` | Menandai OPD berklasifikasi **Sangat Rahasia** (contoh: DP3A) |
| `sort_order` | `INTEGER` | `0` | Urutan tampilan sektor pada roadmap grid |

### 4.2 Tambahan Kolom pada `opd_datasets`
| Kolom | Tipe | Default | Fungsi |
|---|---|---|---|
| `integration_stage` | `VARCHAR(20)` | `'planned'` | Status kesiapan per dataset (`planned`, `integrating`, `live`) |
| `allow_gis_indexing` | `BOOLEAN` | `true` | Wajib otomatis `false` bila `sensitivity_level = 'top_secret'` |

> **Catatan Legacy `opd_data_sources`:** Setiap dataset berchannel `API` atau `EXCEL` yang masih perlu berinteraksi dengan job sinkronisasi lama (`DailyOpdSyncCommand`, `OpdSyncRun`, `OpdCallbackEvent`) tetap dapat menautkan `opd_datasets.legacy_opd_data_source_id`, dan seluruh operasi CRUD dari UI baru akan menyinkronkannya secara transparan.

---

## 5. Spesifikasi Desain UI/UX — Unified Master OPD & Dataset (`/opd/sources`)

Seluruh antarmuka WAJIB mematuhi standar UI SIDAK (`layouts.base`, `nk-content-inner`/`nk-content-body`, Dual-Theme Light & Dark Mode dengan 5 Quad-Ancestor Selectors, reusable components, `<x-custom.tabs.scrollable-nav>`, `<x-custom.table.pagination>`, client-side modals, specific `wire:target` loading states, dan `<x-custom.job-progress-overlay />`).

### 5.1 Anatomi Halaman `/opd/sources`

1. **Executive Header (`<x-custom.table.executive-header>`):**
   - Judul: **Master OPD & Dataset Integrasi** | Badge: **12 Sektor OPD**
   - Tombol Aksi Kanan (Client-Side Modal Triggers):
     - `+ Tambah OPD` (membuka `#modalOpdForm`)
     - `+ Tambah Jenis Data / Dataset` (membuka `#modalDatasetForm`)
     - Toggle View: **Grid Sektor (Roadmap)** vs **Tabel Ringkas**
2. **Metric Cards Deck (4 Kartu):**
   - **Total Sektor OPD** (jumlah instansi terdaftar & aktif)
   - **Total Jenis Data / Dataset** (breakdown: `X API` • `Y Excel` • `Z Hybrid`)
   - **Dataset Live / Aktif** (siap sinkronisasi)
   - **Total Record Terintegrasi** (total baris pada `opd_dataset_records` & persentase Matched NIK)
3. **Scrollable Filter Tabs (`<x-custom.tabs.scrollable-nav>`):**
   - `Semua Sektor` | `Live BNBA` | `Tahap Integrasi` | `Sangat Rahasia` | `Channel API` | `Channel Excel`
   - Dilengkapi kotak pencarian cepat (mencari nama OPD, kode OPD, maupun nama dataset di dalamnya!).
4. **Tampilan Utama — Grid Kartu Sektor OPD (Default, Responsif 1/2/3 Kolom):**
   - Setiap kartu merepresentasikan **1 OPD** (mirip desain referensi gambar):
     - **Header Kartu:** Nomor & Ikon Sektor + Nama OPD + Nama Lengkap/Subjudul + Badge Status (`Live BNBA` hijau / `Tahap Integrasi` abu-abu / `Sangat Rahasia` merah untuk DP3A).
     - **Body Kartu (Daftar Dataset di Bawah OPD):**
       - Menampilkan setiap dataset sebagai baris interaktif:
         - Nama Dataset (misal: `Data Terpadu Kesejahteraan Sosial (DTSEN)`)
         - Mini-Badge Channel (`API` biru / `EXCEL` hijau / `HYBRID` ungu) + Badge `NIK` / `Non-NIK` + Badge `Sangat Rahasia` (merah jika `top_secret`)
         - Jumlah record & status skema (`v1`, `1.240 rec`)
         - Aksi cepat per dataset:
           - **Konfigurasi Koneksi** (API Endpoint/Token/Test Koneksi atau Pengaturan Excel)
           - **Skema Kolom** (Editor field dinamis & versi skema `v1 → v2`)
           - **Import Excel** (jika channel `excel`/`hybrid` → langsung menuju `/opd/import?dataset={id}`)
           - **Lihat Data** (menuju `/opd/explorer?dataset={id}`)
           - **Hapus Dataset** (membuka Modal Konfirmasi Password khusus dataset)
     - **Footer Kartu OPD:**
       - Tombol `+ Tambah Dataset` (langsung pre-select OPD ini!)
       - Tombol `Edit OPD`
       - Tombol `Hapus OPD` (merah — membuka **Modal Konfirmasi Password Cascade Delete**)

---

## 6. Spesifikasi Keamanan — Safe Cascading Delete Wajib Konfirmasi Password

### 6.1 Alur Interaksi Modal Konfirmasi Password (`#modalConfirmPasswordDelete`)

Ketika admin mengklik **Hapus OPD** atau **Hapus Dataset**:

1. **Modal Menampilkan Banner Peringatan Kritis (`alert-danger`):**
   - Target yang akan dihapus: Nama & Kode OPD (atau Dataset).
   - **Tabel Impact Preview (Dihitung Real-Time dari DB):**
     | Entitas Terkait yang Ikut Terhapus | Jumlah |
     |---|---:|
     | Jenis Data / Dataset (`opd_datasets`) | `X` |
     | Konfigurasi Koneksi & Skema Field (`opd_dataset_connections`, `schemas`, `fields`) | `X` |
     | Record Data OPD (`opd_dataset_records`) | `X` |
     | Riwayat Perubahan Versi (`opd_dataset_record_histories`) | `X` |
     | Relasi Pencocokan NIK (`opd_person_matches`) & Konflik (`person_data_conflicts`) | `X` |
     | Indeks Pencarian Peta GIS (`integrasi_opd_search_index`) | `X` |
     | Riwayat Batch & Log Webhook (`opd_ingestion_batches`, `opd_sync_runs`, `opd_callback_events`) | `X` |
   - **Jaminan Integritas (Box Info):** *"Penghapusan ini TIDAK akan menghapus data Master Penduduk (`persons`), Kartu Keluarga (`kks`), Bangunan (`buildings`), maupun Hasil Survei Lapangan (`form_answers`)."*
2. **3 Input Validasi Wajib Sebelum Tombol Hapus Aktif:**
   - **Konfirmasi Kode:** Admin harus mengetik ulang persis kode target (misal `dinsos` atau `dinsos_bansos`).
   - **Alasan Penghapusan:** Teks minimal 10 karakter (disimpan permanen ke audit trail).
   - **Password Akun Admin Saat Ini:** Input `type="password"` (`current_password`).
3. **Verifikasi Server-Side Ketat (`OpdCascadeDeletionService`):**
   - Otorisasi wajib: `$this->authorize('delete', OpdDataSource::class)` + wajib role `SUPER-ADMIN`.
   - Rate limiter: `RateLimiter::tooManyAttempts('opd-delete-pw:'.auth()->id(), 5)` (maksimal 5 percobaan salah per 15 menit → lockout sementara + catat `security_events`!).
   - Verifikasi password: `Hash::check($password, auth()->user()->password)` — **TIDAK PERNAH** menyimpan atau melog password ke log file maupun database!
   - Jika salah: kembalikan validation error pada field password tanpa menutup modal.

### 6.2 Mekanisme Eksekusi Cascade Delete (Synchronous vs TrackedJob Scheduler Task V.1.0)

```mermaid
flowchart TD
    REQ["Admin Submit Password + Kode + Alasan"] --> AUTH{"Auth SUPER-ADMIN +\nRate Limit OK +\nHash::check(password)?"}
    AUTH -- "Gagal" --> ERR["Error Validasi + Catat Percobaan Gagal"]
    AUTH -- "Lolos" --> SIZE{"Total record terkait\n> 5.000 baris?"}
    SIZE -- "Tidak (<= 5.000)" --> SYNC["DB::transaction() Atomik\nUrutan hapus 11 langkah"]
    SIZE -- "Ya (> 5.000)" --> JOB["Dispatch DeleteOpdCascadeJob (TrackedJob)\nChunked 1.000 baris + Progress Overlay"]
    SYNC & JOB --> AUDIT["Catat ke advanced_audit_logs,\nuser_activity_logs (risk=critical),\ndan scheduled_task_logs"]
    AUDIT --> DONE["Selesai — Refresh UI & Tutup Modal"]
```

### 6.3 Urutan Penghapusan Cascade yang Aman (Anti Foreign-Key Violation & Anti Memory Exhaustion)

Untuk **Hapus Dataset (`deleteDataset`)** maupun **Hapus OPD (`deleteOpd`)** (mengumpulkan seluruh `$datasetIds` & `$legacySourceIds` milik OPD tersebut):
1. Hapus `integrasi_opd_search_index` secara chunked (`WHERE dataset_id IN (...) OR opd_id IN (...)`).
2. Hapus `person_data_conflicts` (`WHERE dataset_id IN (...)`).
3. Hapus `opd_person_matches` secara chunked (`WHERE dataset_id IN (...)`).
4. Hapus `opd_dataset_record_histories` secara chunked (`WHERE dataset_id IN (...)`).
5. Hapus `opd_dataset_records` (termasuk soft-deleted) secara chunked (`WHERE dataset_id IN (...)`).
6. Hapus `opd_ingestion_batches` (`WHERE dataset_id IN (...)`).
7. Reset `opd_datasets.active_schema_version_id = NULL`, lalu hapus `opd_dataset_fields` & `opd_dataset_schemas`.
8. Hapus `opd_dataset_connections`.
9. Hapus `opd_datasets` (forceDelete).
10. Jika terhubung `legacy_opd_data_source_id`: hapus `opd_callback_events`, `opd_sync_runs`, dan baris terkait pada `opd_data_sources` (catatan: karena `integrasi_data_opd` kini adalah Compatibility VIEW dari `opd_dataset_records`, datanya otomatis ikut bersih!).
11. Jika aksi adalah **Hapus OPD Induk**: hapus `opds` (forceDelete) dan pastikan tidak ada sisa file Excel mentah orphaned di storage (opsional catat path file untuk pembersihan).

---

## 7. Kebijakan Khusus Data "SANGAT RAHASIA" (`top_secret`, Contoh: DP3A)

Sesuai kartu **7. DP3A** pada gambar roadmap (*Korban/Pelaku Kasus Kekerasan Perempuan & Anak — Data SANGAT RAHASIA*):

1. **Auto-Block GIS & Public Exposure:** Jika `opd_datasets.sensitivity_level === 'top_secret'` atau `opds.is_top_secret === true`:
   - `allow_gis_indexing` dipaksa `false` (tidak pernah masuk ke `integrasi_opd_search_index` atau API peta!).
   - Dilarang diekspos pada API eksternal maupun dashboard publik/pimpinan umum.
2. **Akses Terbatas & Audit Kritis:**
   - Pada `OpdDatasetExplorer` dan `OpdMatchingCenter`, record dari dataset `top_secret` default **tersembunyi/redacted** (`[DATA SANGAT RAHASIA — PERLU OTORISASI]`).
   - Membuka detail record `top_secret` mewajibkan permission `opd.view.top_secret` + pencatatan otomatis ke `user_activity_logs` (`action = 'view_top_secret_opd_record'`, `risk_level = 'critical'`).

---

## 8. Analisis Dampak Fitur & Rencana Integrasi Lintas Halaman OPD

| Komponen / Halaman | Perubahan yang Diperlukan |
|---|---|
| `OpdList` (`/opd/sources`) | **Redesign total** menjadi **Unified Master OPD & Dataset** (Grid Kartu Sektor + Daftar Multi-Dataset + Modal OPD + Modal Dataset + Modal Koneksi API/Excel + Modal Skema Field + Modal Safe Cascade Delete Wajib Password). |
| `OpdDatasetHub` (`/opd/datasets`) | **Dihapus** (dilebur 100% ke `OpdList`); rute `/opd/datasets` di-redirect ke `route('opd.sources.index')`; menu *Multi-OPD Dataset Hub* dihapus dari `config/sidebar.php`. |
| `TableImportOpdExcel` (`/opd/import`) | Diperbarui agar dropdown memilih **OPD (`opds`)** → **Jenis Data / Dataset (`opd_datasets`)** (terfilter otomatis per OPD, mendukung `?dataset={id}` query param), menggunakan `ExcelDatasetImporter` + `ProcessOpdExcelImportJob` (mendukung multi-sheet & dataset non-NIK). |
| `OpdDatasetExplorer` (`/opd/explorer`) | Mendukung filter 2-tingkat (**OPD → Dataset**), query param `?dataset={id}`, dan proteksi masking/redaksi untuk dataset `top_secret`. |
| `OpdMatchingCenter` (`/opd/matching-center`) | Mendukung filter **OPD → Dataset** dan proteksi akses `top_secret`. |
| `OpdDashboard` (`/opd/dashboard`) | Menampilkan statistik 12 Sektor OPD, progres *Live BNBA* vs *Tahap Integrasi*, serta jumlah dataset & record dari `opds` + `opd_datasets` + `opd_dataset_records`. |

---

## 9. Roadmap Implementasi & Urutan Eksekusi

| Fase | Deliverables |
|---|---|
| **Stage 1 — Schema Enhancement** | Migrasi aditif kolom visual, `integration_stage`, `allow_gis_indexing`, & `is_top_secret` pada `opds` & `opd_datasets` (`2026_11_21_000009_*`). *(Terkonfirmasi: tanpa seeder 12 sektor otomatis — admin menginput sendiri OPD & dataset lewat UI).* |
| **Stage 2 — Safe Cascade Deletion Engine** | `OpdCascadeDeletionService` (impact preview + password verification + rate limiting + permanent hard-delete cascade + critical audit trail) & `DeleteOpdCascadeJob` (`TrackedJob` Scheduler Task V.1.0). |
| **Stage 3 — Unified Master OPD & Dataset UI** | Redesign `OpdList` + `opd-list.blade.php` (Grid Kartu Sektor + Dual View + Modal OPD/Dataset/Koneksi/Skema + Modal Safe Delete Wajib Password), hapus `OpdDatasetHub` & menu duplikat `/opd/datasets` (redirect → `/opd/sources`), pertahankan `Rekapan Data Integrasi` & `Inspeksi NIK Tunggal`. |
| **Stage 4 — Integrasi Wizard Import & Explorer** | Update `TableImportOpdExcel` (`OPD → Dataset`), `OpdDatasetExplorer` & `OpdMatchingCenter` (filter `OPD → Dataset` + redaksi default & re-konfirmasi password per sesi untuk `top_secret`), dan `OpdDashboard`. |
| **Stage 5 — Automated Testing & Verification** | Feature tests (`DatabaseTransactions` + Factory): (1) CRUD OPD + multi-dataset hybrid API/Excel di 1 halaman, (2) Cascade Delete ditolak jika password salah / kode tidak cocok / bukan SUPER-ADMIN, (3) Cascade Delete sukses membersihkan seluruh tabel turunan tanpa menyentuh `persons`/`form_answers` + tercatat di audit log, (4) Proteksi `top_secret` tidak masuk ke `integrasi_opd_search_index`, (5) Redirect `/opd/datasets` → `/opd/sources`. |

---

## 10. Kriteria Penerimaan (Acceptance Criteria)

- [ ] **AC-UNI-01:** Hanya ada **1 halaman manajemen** Master OPD & Dataset (`/opd/sources`); menu redundant *Multi-OPD Dataset Hub* dihapus dari sidebar dan `/opd/datasets` me-redirect ke `/opd/sources`.
- [ ] **AC-UNI-02:** 1 OPD (contoh: **Dinas Sosial**) dapat memiliki ≥ 3 jenis data/dataset berbeda (*DTSEN*, *Penerima Bansos*, *PMKS Binaan*) dengan metode integrasi berbeda (API & Excel) dan skema kolom independen langsung dari halaman `/opd/sources`.
- [ ] **AC-UNI-03:** Tampilan Grid Kartu Sektor OPD mendukung Light Mode dan Dark Mode secara penuh (tanpa kebocoran background putih) dan responsif mobile/desktop.
- [ ] **AC-UNI-04:** Menghapus OPD atau Dataset **WAJIB** menampilkan **Impact Preview**, meminta **konfirmasi kode**, **alasan**, dan **password akun login saat ini** (`Hash::check`); password salah ditolak & terkena rate-limit.
- [ ] **AC-UNI-05:** Saat penghapusan OPD/Dataset dikonfirmasi, seluruh data terkait (`opd_datasets`, `connections`, `schemas`, `fields`, `batches`, `records`, `histories`, `person_matches`, `conflicts`, `search_index`, `sync_runs`, `callback_events`, `legacy opd_data_sources`) terhapus bersih 100%, sementara `persons`, `kks`, `buildings`, dan `form_answers` tetap **100% utuh**, dan aksi tercatat di `advanced_audit_logs` & `user_activity_logs`.
- [ ] **AC-UNI-06:** Dataset berlevel `top_secret` (seperti *DP3A — Korban/Pelaku Kekerasan*) otomatis memblokir `allow_gis_indexing` (0 baris masuk `integrasi_opd_search_index`) dan mewajibkan izin khusus saat inspeksi detail.
