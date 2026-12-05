# Product Requirement Document (PRD)

# Modul 01: Executive Analytics Dashboard (Super-Admin Command Center)
### (Peremajaan Dashboard Eksekutif Berbasis Grafik Interaktif, Trafik Visitor, Aktivitas Sistem & Kinerja Layanan Publik)

> **Document ID**: `PRD-MOD-01-EXECUTIVE-DASHBOARD-01`  
> **Module Number**: 01 (Executive Analytics Dashboard)  
> **Priority**: P1 (High Impact & Visibility) | **Target Sprint**: Sprint 5.1 / 10.1  
> **Role Access Backoffice**: `SUPER-ADMIN`, `ADMIN` *(Scoped redirection untuk Kepala UPT, Admin UPT, dan Operator)*  
> **Target Compliance**: Kaiser Edition / DashLite Admin Design System, ApexCharts Engine, Livewire v3 Reactive Architecture, Alpine.js, Responsive Mobile & Desktop Layout  
> **Status**: Ready for Implementation (Draft Menunggu Review)  

---

## 1. Executive Summary & Problem Statement

### 1.1 Latar Belakang & Masalah (Current State / As-Is)
Pada sistem informasi **SELARAS (Sistem Pengelolaan Air Limbah Domestik Terjadwal dan Aman)** UPT PAL Dinas PUPR Kota Pekanbaru:
1. **Dashboard Utama Masih Sangat Sederhana (Minimalis & Kaku):**
   - Saat ini halaman utama backoffice (`/dashboard`, [`App\Livewire\Page\Login\Dashboard`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Page/Login/Dashboard.php)) yang diakses oleh `SUPER-ADMIN` dan `ADMIN` hanya menampilkan kartu banner selamat datang statis, dua kotak navigasi cepat (Executive Dashboard Kepala UPT dan Dashboard Operator), serta 4 kartu metrik angka biasa tanpa visualisasi tren.
   - **Tidak ada satupun grafik visual interaktif** (zero charts) pada halaman utama tersebut.
2. **Ketiadaan Visualisasi Trafik Pengunjung (Visitor Analytics Gap):**
   - Meskipun sistem telah mencatat lebih dari 5.100 log kunjungan publik di database (`visits` table) dan memiliki engine [`VisitorService.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Services/System/VisitorService.php), data statistik pengunjung tersebut belum dimanfaatkan atau ditampilkan pada dashboard utama Super-Admin. Pimpinan tidak dapat melihat lonjakan akses warga, tren hari-hari tersibuk, maupun perangkat yang digunakan masyarakat.
3. **Ketiadaan Pemantauan Aktivitas Sistem & Kecepatan Layanan (Activity Velocity):**
   - Super-Admin tidak memiliki instrumen visual untuk memantau ritme aktivitas pengguna harian (kapan warga banyak mengajukan permohonan, seberapa cepat admin memverifikasi, status pergerakan armada, dan audit log).
4. **Karakteristik Website Jasa Pelayanan Publik Belum Tergambar:**
   - Sebagai sistem layanan publik utilitas perkotaan (penyedotan tinja terjadwal, sedot on-demand, sambungan perpipaan SPALD-T, perbaikan pipa tersumbat, pembuangan limbah IPAL, dan retribusi PAD berdasarkan Perda No. 1 Tahun 2024), dashboard belum mencerminkan metrik krusial seperti:
     * Rasio permintaan per jenis layanan sanitasi.
     * Pemetaan sebaran permintaan layanan berdasarkan kecamatan di Kota Pekanbaru.
     * Estimasi perolehan retribusi dan status pembayaran tagihan layanan.
     * Kesiapan dan kapasitas operasional armada truk tinja di lapangan.

### 1.2 Target Solusi (Target State / To-Be)
Membangun ulang halaman dashboard Super-Admin menjadi **Executive Command Center & Analytics Dashboard** yang mewah, sarat grafik (*charts-packed*), interaktif, dan informatif:
1. **Full-Featured Chart Engine (ApexCharts & Canvas):**
   - Menyediakan 8 visualisasi grafik utama dan 4 mini sparkline chart yang dinamis dan berkelas.
2. **Visitor & Traffic Analytics:**
   - Grafik tren kunjungan publik (Total Visits vs Unique Visitors), breakdown perangkat (Mobile vs Desktop), dan platform browser.
3. **Service & Operational Velocity:**
   - Grafik tren pengajuan layanan vs penyelesaian harian/mingguan.
   - Donut chart komposisi kategori layanan (L2T2, On-Demand, Sambungan Baru, Pipa Tersumbat, Pembuangan IPAL).
   - Pemetaan ranking kepadatan permintaan layanan per kecamatan se-Kota Pekanbaru.
4. **Financial & Retribution Analytics:**
   - Grafik arus retribusi pendapatan daerah (PAD) per kelompok pelanggan sesuai Perda 1/2024.
5. **Real-time System Activity Stream:**
   - Visualisasi aktivitas pengguna/audit trail dan live stream 6-8 event terkini.
6. **Filter Periode Reaktif:**
   - Pilihan rentang waktu instan: *Hari Ini (Today)*, *7 Hari Terakhir*, *30 Hari Terakhir*, *Bulan Ini*, dan *Tahun Ini* yang langsung memperbarui seluruh grafik tanpa reload halaman.

---

## 2. Hak Akses & Matriks Otorisasi (RBAC)

Dashboard ini dirancang khusus untuk level eksekutif dan administrator sistem tingkat tinggi:

| Role Pengguna | Halaman Dashboard yang Ditampilkan | Hak Akses Fitur Grafik | Filter Periode & Analitik |
|---|---|:---:|:---:|
| **SUPER-ADMIN** | ✅ Executive Analytics Dashboard (`/dashboard`) | ✅ Penuh (Seluruh 8 Grafik & Metrik) | ✅ Bebas Pilih Periode |
| **ADMIN** | ✅ Executive Analytics Dashboard (`/dashboard`) | ✅ Penuh (Seluruh 8 Grafik & Metrik) | ✅ Bebas Pilih Periode |
| **Kepala UPT PAL** | 🔄 Dialihkan ke Dashboard Kepala UPT (`/system/lltt/dashboard/kepala`) | Spesifik Persetujuan SPK & Retribusi | Disesuaikan |
| **Admin UPT PAL** | 🔄 Dialihkan ke Dashboard Operasional UPT (`/system/lltt/dashboard/admin-upt`) | Spesifik Dispatching & Verifikasi | Disesuaikan |
| **Operator Lapangan**| 🔄 Dialihkan ke Dashboard Lembar Kerja (`/system/lltt/dashboard/operator`) | Spesifik Tugas Armada & Navigasi | Disesuaikan |
| **Masyarakat (User)** | ❌ Dibatasi dari panel admin (Akses Portal Publik `/`) | ❌ Tidak Ada | ❌ Tidak Ada |

---

## 3. Arsitektur Visual & Tata Letak Dashboard (Layout Structure)

Dashboard ditata secara ergonomis menggunakan grid modern DashLite Kaiser Edition:

```
====================================================================================================
 [TOP HEADER BAR]
  • Title: Command Center Eksekutif SELARAS
  • Filter Periode: [ Hari Ini | 7 Hari | 30 Hari | Bulan Ini | Tahun Ini ]  [🔄 Refresh] [📥 Export]
====================================================================================================

 ┌── BARIS 1: 4 KARTU METRIK UTAMA DENGAN MINI SPARKLINE CHARTS ───────────────────────────────────┐
 │ ┌─────────────────────┐ ┌─────────────────────┐ ┌─────────────────────┐ ┌─────────────────────┐ │
 │ │ TOTAL PENGAJUAN     │ │ TRAFIK PENGUNJUNG   │ │ RETRIBUSI PELAYANAN │ │ KESIAPAN ARMADA     │ │
 │ │ 1.428 Pengajuan     │ │ 5.172 Kunjungan     │ │ Rp 87.450.000       │ │ 92% Siap Operasi    │ │
 │ │ ▲ +12.5% vs lalu    │ │ ▲ +18.2% vs lalu    │ │ Target: 85% tercapai│ │ 10 Armada Standby   │ │
 │ │ [~~~~ Sparkline ~~~]│ │ [~~~~ Sparkline ~~~]│ │ [~~~~ Sparkline ~~~]│ │ [~~~~ Sparkline ~~~]│ │
 │ └─────────────────────┘ └─────────────────────┘ └─────────────────────┘ └─────────────────────┘ │
 └─────────────────────────────────────────────────────────────────────────────────────────────────┘

 ┌── BARIS 2: TREN UTAMA SISTEM (VISITOR ANALYTICS & TREN PENGAJUAN) ──────────────────────────────┐
 │ ┌───────────────────────────────────────────────┐ ┌───────────────────────────────────────────┐ │
 │ │ 📊 GRAFIK 1: Tren Trafik Pengunjung Publik    │ │ 📈 GRAFIK 2: Tren Pengajuan vs Selesai    │ │
 │ │   (Total Hits vs Unique Visitors Harian)      │ │   (Beban Kerja Operasional Pelayanan)     │ │
 │ │   [Area Chart Gradien Halus - ApexCharts]     │ │   [Combo Bar & Line Chart]                │ │
 │ └───────────────────────────────────────────────┘ └───────────────────────────────────────────┘ │
 └─────────────────────────────────────────────────────────────────────────────────────────────────┘

 ┌── BARIS 3: DISTRIBUSI LAYANAN, AKTIVITAS SISTEM & PERANGKAT PENGUNJUNG ─────────────────────────┐
 │ ┌──────────────────────┐ ┌───────────────────────────────┐ ┌─────────────────────────────────┐ │
 │ │ 🍩 GRAFIK 3:         │ │ 📶 GRAFIK 4:                  │ │ 📱 GRAFIK 5:                    │ │
 │ │ Komposisi Layanan    │ │ Aktivitas Log Sistem          │ │ Perangkat & Platform Pengunjung │ │
 │ │ (L2T2, On-Demand,    │ │ (Kecepatan Transaksi Harian)  │ │ (Mobile vs Desktop & Browser)   │ │
 │ │  Perpipaan, IPAL)    │ │ [Stacked Bar Chart]           │ │ [Semi-Donut Chart]              │ │
 │ │ [Donut Chart Modern] │ │                               │ │                                 │ │
 │ └──────────────────────┘ └───────────────────────────────┘ └─────────────────────────────────┘ │
 └─────────────────────────────────────────────────────────────────────────────────────────────────┘

 ┌── BARIS 4: KINERJA KEUANGAN (RETRIBUSI) & PEMETAAN WILAYAH ─────────────────────────────────────┐
 │ ┌───────────────────────────────────────────────┐ ┌───────────────────────────────────────────┐ │
 │ │ 💰 GRAFIK 6: Arus Retribusi Jasa Pelayanan    │ │ 🗺️ GRAFIK 7: Sebaran Permintaan Wilayah │ │
 │ │   (Berdasarkan Klasifikasi Perda No. 1/2024)  │ │   (Ranking Pengajuan per Kecamatan)       │ │
 │ │   [Stacked Column Chart]                      │ │   [Horizontal Bar Chart Bergradien]       │ │
 │ └───────────────────────────────────────────────┘ └───────────────────────────────────────────┘ │
 └─────────────────────────────────────────────────────────────────────────────────────────────────┘

 ┌── BARIS 5: RADAR KINERJA SLA & LIVE STREAM AKTIVITAS TERKINI ───────────────────────────────────┐
 │ ┌───────────────────────────────────────────────┐ ┌───────────────────────────────────────────┐ │
 │ │ 🎯 GRAFIK 8: Indeks Kepatuhan SLA Pelayanan   │ │ ⚡ LIVE OPERATIONAL STREAM & QUICK ACTION │ │
 │ │   (Verifikasi, Penugasan, Respon, Selesai)    │ │   • Pengajuan baru #TK-862US (10 m lalu)  │ │
 │ │   [Radar / Polar Area Chart]                  │ │   • SPK disetujui Kepala UPT (25 m lalu)  │ │
 │ │                                               │ │   • Armada BM-8821-PKU bongkar di IPAL    │ │
 │ └───────────────────────────────────────────────┘ └───────────────────────────────────────────┘ │
 └─────────────────────────────────────────────────────────────────────────────────────────────────┘
```

---

## 4. Rincian Fitur & Spesifikasi Fungsional Grafik

### 4.1 Filter Periode Reaktif (Interactive Time Range Control)
* Tombol switch periode di header:
  - `today`: Data hari ini (00:00 s.d. saat ini).
  - `7_days`: 7 hari terakhir (default).
  - `30_days`: 30 hari terakhir.
  - `this_month`: Bulan berjalan (1 s.d. akhir bulan).
  - `this_year`: Tahun berjalan (Januari s.d. Desember).
* Saat filter diubah, komponen Livewire secara reaktif mengirimkan event `updateDashboardCharts(chartData)` ke frontend dan ApexCharts me-render ulang animasinya dengan transisi halus tanpa reload halaman (*zero page refresh*).

---

### 4.2 Baris 1: Empat Kartu Metrik Utama dengan Mini Sparkline

| No | Kartu Metrik | Nilai Data & Formula | Sumber Data | Mini Sparkline |
|:--:|---|---|---|---|
| 1 | **Total Pengajuan Layanan** | Total record `lltt_submissions` pada periode terpilih + status breakdown (Menunggu, Diproses, Selesai) | `LlttSubmission` | Bar Sparkline 7 hari terakhir |
| 2 | **Trafik Pengunjung Web** | Total kunjungan (`total_visits`) & Pengunjung unik (`unique_visitors`) + persentase pertumbuhan vs periode lalu | `Visit` via `VisitorService` | Area Sparkline tren harian |
| 3 | **Estimasi Retribusi Terkumpul** | Akumulasi nominal retribusi tertagih/terbayar (Rp) sesuai tarif Perda No. 1/2024 | `LlttSubmission` / `LlttInvoice` | Area Sparkline penerimaan kas |
| 4 | **Kesiapan Armada Operasional** | Persentase armada berstatus Siap/Tersedia (Ready) + Jumlah armada standby dan kru aktif | `LlttArmada` & `LlttAssignment` | Bar Sparkline utilitas armada |

---

### 4.3 Baris 2: Dua Grafik Analisis Tren Utama

#### Grafik 1: Tren Trafik Pengunjung Publik & Akses Warga
* **Tujuan**: Memantau volume dan lonjakan antusiasme masyarakat Kota Pekanbaru dalam mengakses portal SELARAS.
* **Tipe Visualisasi**: Dual-Area Smooth Spline Gradient (ApexCharts).
* **Data Series**:
  1. `Total Kunjungan (Hits)`: Warna Biru Langit (`#0284c7`).
  2. `Pengunjung Unik (Unique IP)`: Warna Hijau Emerald (`#10b981`).
* **Fitur Interaktif**:
  - Hover tooltip menampilkan tanggal, jumlah kunjungan total, dan pengunjung unik.
  - Sumbu X: Format tanggal cerdas (`dd MMM`).
  - Sumbu Y: Jumlah kunjungan dengan angka bulat format ribuan.
  - Highlight badge nilai puncak (*Peak Traffic Day*).

#### Grafik 2: Tren Pengajuan Masuk vs Penyelesaian Layanan (Service Velocity)
* **Tujuan**: Memantau kecepatan dan ketahanan operasional UPT PAL dalam menyelesaikan permohonan masyarakat.
* **Tipe Visualisasi**: Combo Grouped Column & Line Chart.
* **Data Series**:
  1. `Pengajuan Baru (Inflow)`: Column Bar warna Amber/Oranye (`#f59e0b`).
  2. `Layanan Selesai (Outflow)`: Column Bar warna Hijau Teal (`#0d9488`).
  3. `Rasio Penyelesaian (%)`: Line spline warna Ungu Indigo (`#6366f1`).
* **Wawasan Eksekutif**: Jika batang oranye jauh melampaui batang hijau, sistem memberi indikator *Workload Backlog Warning*.

---

### 4.4 Baris 3: Komposisi Layanan, Log Aktivitas & Perangkat Akses

#### Grafik 3: Komposisi Permintaan per Kategori Layanan Sanitasi
* **Tujuan**: Mengetahui proporsi pangsa layanan yang paling banyak diminati masyarakat Kota Pekanbaru.
* **Tipe Visualisasi**: Donut Chart Modern dengan Center Total Metric Badge.
* **Kategori Segmentasi**:
  1. `Layanan Tinja Terjadwal (L2T2)` (Pelanggan Rutin).
  2. `Layanan Tinja Tidak Terjadwal` (Panggilan On-Demand Warga).
  3. `Sambungan Rumah Baru (SPALD-T)` (Jaringan Perpipaan).
  4. `Perbaikan Pipa Rusak / Tersumbat` (Tanggap Darurat Jaringan).
  5. `Pembuangan Lumpur IPAL (Truk Swasta)` (Limbah Mitra Berizin).
* **Fitur**: Klik pada salah satu segmen akan memfilter rincian tabel cepat di bawahnya.

#### Grafik 4: Aktivitas Log Sistem & Transaksi Operasional
* **Tujuan**: Memantau volume transaksi dan aktivitas pengguna sistem dalam rentang 24 jam atau per hari.
* **Tipe Visualisasi**: Stacked Column Chart.
* **Metrik Aktivitas**:
  - `Aktivitas Publik` (Pengajuan baru, cek status tiket, pengaduan).
  - `Aktivitas Admin UPT` (Verifikasi berkas, persetujuan biaya, generate SPK).
  - `Aktivitas Operator` (Update status perjalanan, unggah foto bukti pengerjaan).
  - `Aktivitas Keamanan & Login` (Autentikasi akun, pembaruan data).

#### Grafik 5: Karakteristik Perangkat & Platform Pengunjung Publik
* **Tujuan**: Memastikan tim teknologi dan pimpinan mengetahui dari mana masyarakat mengakses sistem.
* **Tipe Visualisasi**: Semi-Donut / Radial Bar Chart.
* **Segmentasi Data**:
  - `Smartphone Android` (Dominasi warga).
  - `iPhone / iOS`.
  - `Laptop / Desktop Windows`.
  - `Macintosh / macOS`.
  - `Lainnya / Tablet`.
* **Sumber Data**: Otomatis diekstrak dari parser user-agent tabel `visits`.

---

### 4.5 Baris 4: Kinerja Keuangan Retribusi & Pemetaan Geografis Wilayah

#### Grafik 6: Arus Retribusi Jasa Pelayanan Daerah (Pendapatan PAD)
* **Tujuan**: Memantau perolehan Pendapatan Asli Daerah (PAD) UPT PAL Dinas PUPR Kota Pekanbaru dari jasa penyedotan dan pengolahan lumpur tinja sesuai Perda No. 1 Tahun 2024.
* **Tipe Visualisasi**: Stacked Bar Chart bertingkat bulanan.
* **Kelompok Tarif Retribusi**:
  1. `Rumah Tangga & Sosial` (Tarif dasar bersubsidi).
  2. `Komersial / Industri / Usaha` (Tarif niaga).
  3. `Instansi Pemerintah & BUMN` (Tarif fasilitas umum).
  4. `Retribusi Truk Swasta Pembuangan IPAL` (Tarif per ritase volume $m^3$).
* **Statistik Tambahan**: Total Retribusi Tertagih vs Tagihan Pending (Piutang Layanan).

#### Grafik 7: Sebaran Permintaan Layanan per Kecamatan Kota Pekanbaru
* **Tujuan**: Mengetahui konsentrasi beban sanitasi perkotaan dan membantu alokasi zonasi armada truk UPT PAL.
* **Tipe Visualisasi**: Horizontal Ranking Bar Chart dengan gradien warna biru-ke-teal.
* **Daftar Kecamatan Terpetakan**:
  - Marpoyan Damai, Tampan (Binawidya & Tuah Madani), Bukit Raya, Payung Sekaki, Tenayan Raya, Sukajadi, Pekanbaru Kota, Senapelan, Lima Puluh, Sail, Rumbai, Rumbai Barat, Rumbai Timur, Kulim.
* **Fitur Interaktif**: Menampilkan jumlah pengajuan aktif dan armada yang sedang bertugas di wilayah tersebut.

---

### 4.6 Baris 5: Radar Kepatuhan SLA & Live Operational Stream

#### Grafik 8: Indeks Kepatuhan SLA Pelayanan Sanitasi
* **Tujuan**: Mengukur kepatuhan terhadap Standar Operasional Prosedur (SOP) pelayanan dinas.
* **Tipe Visualisasi**: Radar Chart / Polar Area.
* **Dimensi Penilaian (Skor 0 - 100)**:
  1. `Kecepatan Verifikasi Berkas` (< 2 jam).
  2. `Penerbitan SPK Digital` (< 4 jam).
  3. `Ketepatan Jadwal Penugasan Armada` (> 95%).
  4. `Durasi Respon Penanganan Aduan` (< 24 jam).
  5. `Ketepatan Penerbitan Berita Acara / Manifest` (100%).

#### Live Operational Stream (Pusat Aktivitas Terkini)
* Kartu interaktif berpenampilan minimalis elegan dengan pembaruan otomatis:
  - 6 item event terkini dengan ikon tematik dan warna status.
  - Contoh:
    * 🟢 *10 menit lalu:* **Pengajuan Baru #TK-862US** diajukan oleh warga Kec. Marpoyan Damai.
    * 🔵 *25 menit lalu:* **SPK #SPK-2026-041** ditugaskan ke Armada BM-8821-PKU (Kru B).
    * 🟣 *1 jam lalu:* **Armada BM-8104-PKU** telah menyelesaikan pembuangan 4.0 $m^3$ di IPAL Sei Selingsing.
    * 🟠 *2 jam lalu:* **Pengaduan Warga #AD-019** direspon oleh Admin UPT PAL.
* Tombol aksi pintas (*quick shortcuts*) menuju manajemen modul terkait.

---

## 5. Spesifikasi Teknis & Arsitektur Data

### 5.1 Service Layer: `App\Services\DashboardService.php`
Pengayaan method pada `DashboardService` untuk menghitung seluruh data grafik dengan mekanisme caching:
```php
public function getSuperAdminDashboardData(string $period = '7_days'): array
{
    $cacheKey = "superadmin_dashboard_metrics_{$period}";
    
    return Cache::remember($cacheKey, 180, function() use ($period) {
        return [
            'kpis' => $this->getKpiSummary($period),
            'visitorTrend' => $this->getVisitorAnalytics($period),
            'serviceVelocity' => $this->getServiceVelocity($period),
            'serviceCategories' => $this->getServiceCategoryShare($period),
            'systemActivity' => $this->getSystemActivityStats($period),
            'devicePlatforms' => $this->getDeviceStats($period),
            'revenueStream' => $this->getRetributionStream($period),
            'districtRankings' => $this->getDistrictRankings($period),
            'slaMetrics' => $this->getSlaPerformance($period),
            'recentEvents' => $this->getRecentOperationalEvents(6),
        ];
    });
}
```

### 5.2 Komponen Livewire: `App\Livewire\Page\Login\Dashboard.php`
* Properti:
  - `public string $period = '7_days';`
  - `public bool $autoRefresh = false;`
* Event Listener:
  - `setPeriod(string $period)`: Mengubah rentang waktu dan memicu dispatch event `chartsUpdated`.
  - `refreshDashboard()`: Membersihkan cache dan memuat ulang data terbaru.

### 5.3 Library Grafik & Skrip Frontend
* Menggunakan **ApexCharts** (`public/assets/js/apexcharts.min.js`) yang telah terintegrasi di tema DashLite.
* Script inisialisasi diletakkan pada partial khusus atau Alpine.js component untuk menghindari memory leak dan rendering ulang yang halus saat event Livewire di-dispatch.

---

## 6. Rencana Implementasi Bertahap (Execution Phases)

- [ ] **Tahap 1: Pengayaan `DashboardService.php`**
  - Implementasi metode analitik komprehensif (KPIs, Visitor Trend via `VisitorService`, Service Distribution, District Rankings, Retribusi, dan SLA).
- [ ] **Tahap 2: Pembaruan Livewire `Dashboard.php`**
  - Menambahkan manajemen state periode reaktif, method `setPeriod()`, dan penyiapan payload chart data.
- [ ] **Tahap 3: Perombakan Tampilan Blade (`dashboard.blade.php`)**
  - Membangun layout grid 5 baris yang mencakup seluruh 8 grafik dan kartu KPI sparkline.
  - Integrasi komponen interaktif DashLite (cards, badges, tooltips, responsive classes).
- [ ] **Tahap 4: Script Visual ApexCharts**
  - Menyusun konfigurasi ApexCharts modern (palet warna SELARAS: Biru UPT `#0284c7`, Hijau Emerald `#10b981`, Amber `#f59e0b`, Indigo `#6366f1`).
  - Menangani listener perubahan periode tanpa reload halaman.
- [ ] **Tahap 5: Testing, Optimasi Performa & Verifikasi RBAC**
  - Memastikan waktu muat dashboard di bawah 500ms melalui caching cerdas.
  - Memastikan tampilan responsif di layar ponsel (single column) hingga layar monitor 4K (multi column).

---

## 7. Kriteria Penerimaan (Acceptance Criteria / Definition of Done)

| No | Kriteria Penerimaan | Verifikasi |
|:--:|---|:---:|
| 1 | Dashboard untuk role `SUPER-ADMIN` dan `ADMIN` menampilkan antarmuka analitik lengkap dengan 8 grafik interaktif dan 4 sparkline cards | Visual / Manual Test |
| 2 | Grafik Tren Pengunjung Publik menampilkan data riil dari tabel `visits` dengan visual ganda Total Visits vs Unique Visitors | Query & Chart Test |
| 3 | Grafik Komposisi Layanan menampilkan pembagian porsi layanan L2T2, On-Demand, Sambungan Baru, Pipa Tersumbat, dan Pembuangan IPAL | Data & Donut Test |
| 4 | Grafik Pemetaan Wilayah menampilkan peringkat pengajuan per kecamatan di Kota Pekanbaru | Horizontal Bar Test |
| 5 | Filter Periode (Hari Ini, 7 Hari, 30 Hari, Bulan Ini, Tahun Ini) berfungsi secara reaktif memperbarui grafik tanpa reload halaman penuh | Reactive Test |
| 6 | Pengalihan role untuk Kepala UPT, Admin UPT, dan Operator ke dashboard operasional spesifik masing-masing tetap berjalan aman | RBAC Security Test |
| 7 | Tampilan dashboard responsif dan rapi pada resolusi mobile 375px - 414px (grafik otomatis menyesuaikan lebar layar) | Responsive Test |
| 8 | Feed Live Activity menampilkan peristiwa operasional terbaru secara real-time dengan status yang jelas | Live Feed Test |
