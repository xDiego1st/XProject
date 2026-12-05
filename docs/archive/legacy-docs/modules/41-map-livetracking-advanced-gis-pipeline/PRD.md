# PRD — Modul 41: Advanced Multi-Layer GIS Live Tracking (Armada, Titik Pelanggan & Jaringan Pipa JDL Zona 2)

## Modul 41: Peta Telemetri Geospasial Multi-Layer — Pelacakan Armada Realtime, Titik Lokasi Pelanggan, Jaringan Pipa JDL Zona 2 & Sistem Import GeoJSON

> **Document ID:** `PRD-41-MAP-LIVETRACKING-ADVANCED-GIS-PIPELINE-01`  
> **Priority:** P0 (Mission Critical Operational Command Center, Spatial Asset Management & Field Dispatch)  
> **Sprint Target:** Sprint 10.4  
> **Role Access:** SUPER-ADMIN, Kepala UPT PAL, Admin UPT PAL, Operator Armada  
> **Status:** ✅ Approved & Fully Implemented  
> **Tanggal:** 30 Oktober 2026 | **Versi:** 1.1.0  

---

## 1. Executive Summary

Aplikasi **SELARAS Pekanbaru** menghadirkan platform pusat komando geospasial terpadu (*Unified GIS Command Center*) yang menyatukan empat pilar data geospasial Kota Pekanbaru:
1. **Pelacakan Armada Truk Realtime (*Fleet GPS Telemetry*):** Memantau koordinat GPS, arah laju (*heading*), kecepatan, dan status operasional armada penyedotan lumpur tinja (LLTT) secara langsung via WebSockets Laravel Echo dan polling adaptif. Armada yang masih dalam status siaga (*standby*) tidak ditampilkan iconnya pada peta (karena lokasi belum diketahui), icon armada hanya muncul ketika koordinat GPS armada ditemukan atau saat operator armada aktif meluncur menuju lokasi pemohon (*tracking live*).
2. **Sebaran Titik Pemohon/Pelanggan & High-Performance Clustering (*Customer Distribution & Clustering*):** Memetakan seluruh lokasi pelanggan dari 31 jenis layanan terdaftar di 15 kecamatan se-Kota Pekanbaru (termasuk 1.000 data pengajuan IPAL) dengan arsitektur hybrid vector clustering MapLibre GL. Titik pelanggan dikelompokkan secara dinamis ke dalam gelembung kluster (*cluster bubbles*) berwarna cyan-biru dengan label jumlah data saat zoom rendah/menengah, dan mengekspansi halus saat diklik, sementara armada truk aktif tetap tampil sebagai penanda DOM independen dengan heading rotasi GPS tanpa ikut terhisap ke dalam kluster pelanggan.
3. **Infrastruktur Jaringan Distribusi Layanan (JDL) Pipa Zona 2:** Merender 2.057 segmen pipa bawah tanah (249,01 km) dari dataset `JDL_Zona2.json` dengan visualisasi ketebalan dan warna (*color-coded*) berbasis diameter pipa, hover popup instan, serta laci spesifikasi teknis pipa komprehensif.
4. **Sistem Import & Pembaruan GeoJSON Dinamis:** Menyediakan fitur unggah/import berkas `.geojson` / `.json` secara aman bagi administrator dengan sistem validasi geometri otomatis, pencadangan (*versioned backup*), pembersihan cache kilat, dan pembaruan layer peta secara realtime tanpa me-refresh halaman.
5. **Harmonisasi Antarmuka (*Zero-Overlap Floating UI*):** Mereposisi seluruh kontrol layer dan legenda GIS ke pojok kanan atas (*top-right floating suite*) sehingga panel **Inspektor Spasial** (koordinat, zoom, elevasi, kelurahan/kecamatan) dan **Legenda Peta Standar** di pojok kiri bawah (*bottom-left stack*) tetap 100% terlihat jelas tanpa saling menimpa.

---

## 2. Problem Statement & Solusi

### 2.1 Masalah yang Dihadapi Pengguna
2. **Jalur Pipa Tidak Muncul di Map:** 
   - *Penyebab Teknis*: MapLibre GL JS v4 pada muatan awal hanya memicu event `load` dan `styledata`, tidak memicu `style.load` (yang hanya aktif saat `setStyle()` eksplisit dipanggil). Akibatnya kode lama yang menunggu `mapRef.once('style.load')` mengalami *deadlock/hanging*. Selain itu, properti `line-width` sebelumnya menggunakan ekspresi bersarang `['case', ...]` di dalam stop `['interpolate', ...]` yang tidak diizinkan oleh MapLibre GL validator, serta konversi `['to-number', ['get', 'Diameter']]` tanpa nilai fallback default `0`.
   - *Solusi*: Mengganti listener menjadi `mapRef.once('load')` dan `mapRef.once('styledata')` disertai safety timeout fallback. Menormalkan ekspresi `line-width` murni zoom-interpolated `[10, 2, 14, 4, 18, 8]`, menambahkan fallback `0` pada `Diameter`, serta memanggil `fitBoundsToPipelines(allFeatures)` otomatis agar kamera langsung memusat ke batas rentang pipa.
3. **Peta Ganda Tertimpa (*Duplicate Map Canvas Overlay*):**
   - *Penyebab Teknis*: Fungsi `initAllMaps()` pada engine `laravel-mapping.js` terpicu pada kedua event browser (`DOMContentLoaded` dan `livewire:load`/`livewire:navigated`). Karena registrasi map instance (`window.LaravelMapping.register`) sebelumnya diletakkan di dalam callback asinkron `this.map.on('load')` (yang membutuhkan waktu menunggu unduh tile peta), saat event kedua tiba `LaravelMapping.get(id)` masih bernilai `undefined`. Hal ini menyebabkan `new MappingEngine()` diinstansiasi dua kali pada elemen `#mapping-canvas-armada-tracking-map`, menghasilkan dua lapis `.maplibregl-canvas-container` yang saling menumpuk.
   - *Solusi*:
     1. Menambahkan atribut penjaga `data-mapping-initialized="true"` dan pengecekan `.querySelector('.maplibregl-canvas-container')` pada konstruktor `MappingEngine`.
     2. Melakukan registrasi sinkron instan `window.LaravelMapping.instances.set(this.id, this)` langsung di konstruktor sehingga panggilan paralel berikutnya langsung dibatalkan (*aborted*).
     3. Pada `initAllMaps()`, menambahkan pengecekan `el.getAttribute('data-mapping-initialized') === 'true'` dan `window.LaravelMapping.get(id)` sebelum membuat instansiasi baru.
4. **Tumpang Tindih Antarmuka (*UI Collision*):** Sebelumnya, panel *Layer Geospasial* dan *Legenda Peta GIS* ditempatkan di posisi `bottom-24 left-4`, yang langsung menimpa kontainer bawaan `mapping-bottom-left-stack` (Inspektor Spasial dan Legenda Status Armada) dari package `laravel-mapku`.
5. **Ketiadaan Data Sebaran Titik Pelanggan di Basis Data:** Basis data pengajuan sebelumnya tidak memiliki koordinat lat/lng pelanggan yang aktif, sehingga marker pelanggan tidak muncul pada live tracking.
6. **Keterbatasan Pembaruan Data Pipa:** Belum ada mekanisme mandiri bagi administrator untuk memperbarui atau mengunggah data pemetaan jalur pipa baru saat ada pekerjaan perluasan jaringan pipa PDAM/IPAL.
7. **Peta Penuh dengan Icon Armada Siaga:** Sebelumnya seluruh armada berstatus siaga di pool ditampilkan sebagai marker di sekitar pool dengan koordinat simulasi (offset), mengotori peta dan menimbulkan kebingungan karena armada tersebut sebenarnya belum bertugas dan posisi koordinat riilnya belum terlacak.

### 2.2 Solusi yang Diterapkan
1. **Penyesuaian Visibilitas Icon Armada (Tracking Dinamis):** Armada yang berstatus siaga (*standby di pool*) tidak lagi di-render iconnya di peta. Icon armada **hanya tampil ketika koordinat GPS armada ditemukan** secara riil melalui proses tracking (yaitu ketika operator memulai perjalanan menuju lokasi pengajuan / `DALAM_PERJALANAN`, tiba di lokasi, atau sedang proses pengerjaan). Hal ini memastikan peta tetap bersih, akurat, dan berfokus pada armada yang benar-benar aktif bertugas di lapangan.
2. **Reposisi Terpadu GIS Suite di Top-Right:** Menggabungkan kontrol layer, filter diameter pipa, legenda entitas, tombol pencarian, dan tombol import ke dalam satu widget melayang elegan di `fixed top-20 right-4 z-30` yang dapat diminimalkan (*collapsible*) menjadi tombol pil ringkas. Pojok kiri bawah kembali 100% bersih untuk Inspektor Spasial.
2. **Koneksi Endpoint Relatif & Auto-Recovery Layer:** Mengubah endpoint fetch ke path relatif `/api/pdam/jdl-zona2` serta memasang event listener `mapping:ready` dan `style.load` agar layer pipa otomatis dimuat ulang jika pengguna mengganti basemap (Satelit, Carto Dark, OSM, dsb).
3. **Seeder Komprehensif Seluruh Layanan & Pelanggan Pekanbaru:** Membuat `LlttCustomerAndServiceSeeder` yang membuat 31 user pelanggan unik untuk 31 leaf services yang tersebar di 15 kecamatan Kota Pekanbaru dengan koordinat realistis dan alur status yang bervariasi (aktif live tracking, menunggu verifikasi, hingga lunas/selesai).
4. **Sistem Import GeoJSON Mandiri:** Membangun modal unggah file terpadu menggunakan Livewire `WithFileUploads` dengan validasi struktur GeoJSON, backup berkas otomatis di `database/data/backups/`, pembersihan cache instan, dan event dispatching `pdam-geojson-imported`.

---

## 3. Arsitektur Multi-Layer & Alur Sistem

```mermaid
flowchart TD
    subgraph Data Sources & Seeder
        Seeder["LlttCustomerAndServiceSeeder\n(31 Layanan, 31 Pelanggan di 15 Kecamatan)"]
        DBSubmissions[("Database:\nlltt_submissions (Lat/Lng)")]
        DBArmada[("Database:\nlltt_armadas & assignments")]
        GeoJsonFile[("database/data/JDL_Zona2.json\n(2.057 Segmen Pipa)")]
        UploadModal["Livewire Upload:\nImport GeoJSON Pipa (Max 50MB)"]
    end

    subgraph Backend Processing
        AdminTrackingLivewire["Livewire Component:\nAdminTracking.php"]
        GeoController["API Controller:\nPdamGeojsonController.php"]
        CoordConverter["CoordinateConverter:\nUTM 47N -> WGS84"]
        CacheManager["Cache & Backup Engine\n(Auto-Versioned Backup)"]
    end

    subgraph Frontend Layout & UI Layers
        TopRightGIS["Top-Right Floating GIS Suite (z-30)\n- Tab Layer Geospasial\n- Tab Legenda Pipa & Filter\n- Tombol Import GeoJSON & Cari"]
        LeftSidebar["Left Drawer: Omni-Search Pipa (z-40)"]
        RightDrawer["Right Drawer: Detail Spesifikasi Pipa (z-40)"]
        BottomLeftStack["Bottom-Left Stack (z-20)\n- Inspektor Spasial (Lat, Lng, Zoom, Wilayah)\n- Legenda Status Armada"]
        BottomCenterTelemetry["Bottom-Center: Telemetry Metrics Bar"]
        MapCanvas["MapLibre GL WebGL Canvas"]
    end

    Seeder --> DBSubmissions
    UploadModal -->|Simpan & Validasi| CacheManager
    CacheManager --> GeoJsonFile
    GeoJsonFile --> GeoController
    GeoController --> CoordConverter
    CoordConverter -->|WGS84 JSON| MapCanvas

    DBSubmissions --> AdminTrackingLivewire
    DBArmada --> AdminTrackingLivewire
    AdminTrackingLivewire -->|DTO Markers (Armada & Pelanggan)| MapCanvas

    TopRightGIS <--> MapCanvas
    LeftSidebar <--> MapCanvas
    MapCanvas -->|Klik Pipa| RightDrawer
```

---

## 4. Spesifikasi Tata Letak Layar (*Zero-Overlap Layout Architecture*)

Untuk memastikan tidak ada elemen yang saling menumpuk, ruang layar dibagi ke dalam kuadran geospasial khusus:

| Posisi Layar | Komponen UI | Tingkat Z-Index | Deskripsi Fungsional |
| :--- | :--- | :--- | :--- |
| **Pojok Kiri Atas** | Tombol Pemicu Cari Pipa | `z-30` | Membuka sidebar drawer pencarian segmen pipa instan (*omni-search*). |
| **Pojok Kanan Atas** | **GIS Suite (Layer & Legenda)** | `z-30` | **Reposisi Baru:** Berada di `fixed top-20 right-4`. Menyajikan tab Layer Geospasial, tab Legenda Pipa berfilter, tombol Import GeoJSON, dan tombol Refresh. Dapat di-minimize jadi pil ringkas. |
| **Pojok Kiri Bawah** | **Inspektor Spasial & Legenda** | `z-20` | **Bebas Hambatan:** Menampilkan koordinat kursor, tingkat zoom, pitch kamera, kelurahan/kecamatan kursor, dan legenda armada tanpa tertutup layer lain. |
| **Tengah Bawah** | Telemetry Status Bar | `z-20` | Menampilkan ringkasan metrik entitas armada aktif, siaga di pool, dan titik pelanggan. |
| **Pojok Kanan Bawah**| Kontrol Navigasi GIS | `z-20` | Kompas dinamis (reset utara), zoom-in, zoom-out, pusatkan kamera, dan pelacak GPS perangkat. |
| **Sisi Kanan (Offcanvas)**| Pipe Details Drawer | `z-40` | Laci spesifikasi teknis pipa yang meluncur saat segmen pipa diklik. |
| **Sisi Kiri (Offcanvas)** | Search & Filter Sidebar | `z-40` | Laci pencarian omni-search 2.057 segmen pipa dengan slider pengatur lebar sidebar. |

---

## 5. Fitur Sistem Import GeoJSON Jalur Pipa

Modul ini dilengkapi dengan subsistem import GeoJSON mandiri yang aman dan mudah dioperasikan:

1. **Aksesibilitas:**
   - Tombol *"Import GeoJSON Pipa"* tersedia di dalam panel GIS Suite sisi kanan atas.
   - Mengklik tombol membuka modal interaktif `import-geojson-modal.blade.php`.
2. **Spesifikasi & Validasi Berkas:**
   - Ekstensi yang didukung: `.geojson` dan `.json`.
   - Ukuran maksimum: Hingga 50 MB (didukung Livewire `WithFileUploads`).
   - Validasi struktur: Memastikan dokumen berformat JSON yang valid, memiliki atribut `"type": "FeatureCollection"`, dan array `"features"` memiliki minimal 1 segmen pipa geometri.
3. **Pencadangan Otomatis (*Auto-Versioned Backup*):**
   - Sebelum berkas `database/data/JDL_Zona2.json` ditimpa, sistem secara otomatis menyalin berkas lama ke direktori `database/data/backups/JDL_Zona2_backup_YYYYmmdd_HHmmss.json`.
4. **Deteksi Proyeksi Otomatis:**
   - Sistem secara cerdas mendeteksi apakah berkas yang diunggah menggunakan koordinat WGS84 desimal (Lng ~101, Lat ~0.5) atau UTM Zone 47N (Easting > 180). Konversi otomatis diterapkan secara on-the-fly jika berkas masih dalam UTM.
5. **Pembaruan Tanpa Refresh (*Live Reload*):**
   - Setelah berkas tersimpan, cache aplikasi langsung dibersihkan dan Livewire mendispatch event `pdam-geojson-imported`.
   - Frontend `pdam-map-scripts.blade.php` menangkap event tersebut dan langsung memanggil `loadPipelineData(true)` untuk menggambar ulang layer pipa secara instan di peta.

---

## 6. Spesifikasi Seeder Sebaran Pelanggan (`LlttCustomerAndServiceSeeder`)

Seeder ini dibangun untuk mempopulasikan sebaran titik pelanggan secara komprehensif di seluruh penjuru Kota Pekanbaru:

1. **Cakupan Layanan:**
   - Mencakup seluruh 31 *leaf services* yang aktif di sistem SELARAS, baik layanan **Perpipaan** (Sambungan Rumah R1-R4, Sosial S1-S4, Komersial K1-K4, Hotel, Penginapan) maupun **Non Perpipaan** (Sedot Tinja Rumah Tangga, Sedot Kakus Luar Kota, IPAL, L2T2 Sekolah Negeri/Swasta, Kantor, Rumah Sakit, Mall, dsb).
2. **Cakupan Wilayah Geospasial (15 Kecamatan):**
   - Titik koordinat pelanggan didistribusikan secara presisi pada 15 kecamatan di Kota Pekanbaru:
     - Sukajadi (0.5192, 101.4389)
     - Pekanbaru Kota (0.5234, 101.4456)
     - Sail (0.5142, 101.4598)
     - Lima Puluh (0.5312, 101.4567)
     - Senapelan (0.5367, 101.4421)
     - Rumbai (0.5621, 101.4312)
     - Bukit Raya (0.5070, 101.4477)
     - Tampan (0.4723, 101.3912)
     - Marpoyan Damai (0.4981, 101.4328)
     - Payung Sekaki (0.5156, 101.4234)
     - Tenayan Raya (0.5189, 101.4789)
     - Bina Widya (0.4812, 101.4034)
     - Tuah Madani (0.4687, 101.3789)
     - Rumbai Pesisir (0.5512, 101.4561)
     - Rumbai Barat (0.5842, 101.3891)
     - Kulim (0.4612, 101.4923)
3. **Data Profil Realistis:**
   - Setiap pengguna memiliki nama Indonesia yang valid, nomor WhatsApp aktif format `0812XXXXXXXX`, NIK 16 digit, alamat jalan, RT, RW, kelurahan, dan kecamatan.
4. **Variasi Status Operasional:**
   - 4 pengajuan terhubung langsung dengan armada aktif dan pergerakan GPS terkini:
     - `DALAM_PERJALANAN` (Armada 1 menuju lokasi)
     - `SAMPAI_LOKASI` (Armada 2 tiba di lokasi)
     - `PROSES_PENGERJAAN` (Armada 3 sedang menyedot)
     - `DITUGASKAN` (Armada 4 menerima SPK)
   - 8 pengajuan berstatus `DIAJUKAN` dan `DIVERIFIKASI` (antrean verifikasi)
   - 8 pengajuan berstatus `PENGERJAAN_SELESAI`, `MENUNGGU_PEMBAYARAN`, dan `PEMBAYARAN_LUNAS`
   - 11 pengajuan berstatus `SELESAI` (arsip riwayat)

### 6.2 Spesifikasi Seeder Dummy 1.000 Pengajuan IPAL & High-Performance Clustering

Seeder `LlttDummySubmissionSeeder` dan pipeline klustering spasial dirancang untuk menguji skalabilitas dan visualisasi sebaran data pelanggan dalam skala besar (1.000 titik koordinat):
1. **1.000 User Pelanggan Unik:** Menghasilkan 1.000 pengguna berbeda (`pelanggan.ipal.0001@pelanggan.selaras.pku.go.id` hingga `pelanggan.ipal.1000@...`) dengan role `USER`, NIK 16 digit, nomor telepon/WhatsApp, dan nama realistis.
2. **Sebaran Geospasial di 15 Kecamatan:** Koordinat pelanggan tersebar secara merata dengan perhitungan jitter variansi halus di seluruh 15 kecamatan Kota Pekanbaru.
3. **Layanan Terkait IPAL & Air Limbah:** Menghubungkan pengajuan ke berbagai jenis leaf services seperti Pengelolaan Air Limbah Domestik Perpipaan, Pembuangan Lumpur Tinja ke IPAL, L2T2, dan Layanan Kakus.
4. **Hybrid Clustering Architecture (MapLibre GL Vector + DOM Markers):**
   - **Vector Cluster Layers (`markers_source`):** Mengelompokkan titik pelanggan (`PELANGGAN`) menggunakan GPU WebGL engine dengan radius 50px dan max zoom 15. Gelembung kluster dihiasi aura glowing cyan (`cluster_glow`), lingkaran solid bertingkat `<20` cyan, `20-99` sky, `100+` biru (`cluster_circles`), serta teks hitungan putih kontras (`cluster_count`).
   - **Smooth Cluster Expansion:** Klik pada gelembung kluster otomatis menghitung `getClusterExpansionZoom` dan menganimasikan kamera secara mulus ke titik persebaran.
   - **Unclustered Customer Details:** Saat terpisah, titik pelanggan berpenanda cyan dengan white stroke dan glowing halo. Mengklik titik pelanggan membuka popup mini dan slide-over detail drawer lengkap dengan nomor tiket, nama pemohon, layanan, dan tombol tindakan.
   - **Independensi Truk Armada:** Armada aktif tidak dimasukkan ke dalam vector cluster, melainkan dirender sebagai DOM marker presisi dengan rotasi heading arah laju GPS realtime (`renderDomTruckMarkers`).

### 6.3 Spesifikasi Filter Status Pengajuan & Palet Warna Ikonik (*Status-Driven Marker Coloring*)

1. **Warna Penanda Dinamis per Status Pengajuan:**
   Setiap titik koordinat pelanggan dan armada memiliki identitas warna spesifik sesuai tahapan SOP operasionalnya:
   - `DIAJUKAN` / `MENUNGGU_VERIFIKASI`: **Amber** (`#f59e0b`) — Pengajuan baru dalam antrean verifikasi
   - `DIVERIFIKASI` / `DISETUJUI`: **Sky** (`#0284c7`) — Pengajuan disetujui, siap penugasan armada
   - `DITUGASKAN`: **Purple** (`#a855f7`) — SPK telah diterbitkan ke operator armada
   - `DALAM_PERJALANAN`: **Blue** (`#2563eb`) — Armada aktif meluncur ke lokasi pemohon (OTW)
   - `SAMPAI_LOKASI`: **Orange** (`#ea580c`) — Armada telah tiba di lokasi pelanggan
   - `PROSES_PENGERJAAN`: **Emerald** (`#10b981`) — Proses penyedotan tinja / pengolahan aktif
   - `PENGERJAAN_SELESAI`: **Teal** (`#0d9488`) — Pekerjaan teknis telah selesai
   - `MENUNGGU_PEMBAYARAN`: **Rose** (`#f43f5e`) — Tagihan retribusi diterbitkan
   - `PEMBAYARAN_LUNAS`: **Cyan** (`#06b6d4`) — Pembayaran retribusi telah tervalidasi
   - `SELESAI`: **Slate** (`#64748b`) — Pengajuan selesai dan diarsipkan

2. **Pengaturan Default Filter Pengajuan Selesai (Unchecked by Default):**
   - Pada panel *Pencarian & Filter* (Area 4: Status Pengajuan & Operasional), opsi status **`SELESAI` di-uncheck secara default** (`data-default-unchecked="true"`).
   - Pengajuan yang sudah selesai (380 data) disembunyikan saat peta pertama kali dimuat sehingga visualisasi peta dan kluster berfokus 100% pada pengajuan yang sedang berjalan/aktif.
   - Tersedia tombol shortcut praktis:
     - **"Semua"**: Menandai seluruh status (termasuk status selesai).
     - **"Aktif Saja"**: Menandai seluruh pengajuan aktif dan otomatis meng-uncheck pengajuan selesai.
     - **"Bersihkan"**: Menghilangkan seluruh centang status untuk pencarian spesifik.
   - Saat tombol *Reset Filter* ditekan, status `SELESAI` tetap berada dalam posisi *unchecked*.

### 6.3 Penyederhanaan Sidebar Pencarian Jaringan Pipa (Identik dengan Sidebar Filter)
1. **Harmonisasi Desain Antarmuka:**
   - Sidebar pencarian pipa Zona 2 (`#pdam-search-sidebar`) dirombak total dan disederhanakan agar strukturnya **100% konsisten dan identik** dengan panel *Pencarian & Filter* (`filter-sidebar.blade.php`).
   - Menghilangkan dropdown/pill filter yang berlebihan dan menggantinya dengan:
     - **Sticky Header:** Title "Pencarian Jaringan Pipa", subtitle "JDL Zona 2 Kota Pekanbaru • Multi-Kriteria", status badge `LIVE GIS`, tombol "Tutup", serta sub-header bar status engine dan tombol "Reset Filter".
     - **Omni Search Box Sederhana:** Satu kotak pencarian terpadu yang mencari secara instan di seluruh atribut ID pipa (contoh: L3925), diameter, material, dan nama proyek.
     - **Daftar Segmen Pipa Interaktif:** Kartu list yang ringkas dan padat dengan dot diameter warna-warni, ID pipa, badge diameter (mm), panjang (m), dan tombol "Sorot &rarr;".
     - **Grid Kategori Diameter (Ø):** Menggunakan class `.filter-categories-grid` dan `.filter-cat-card` (Semua Ø, 110 mm, 90 mm, 63 mm, 32 mm, Lainnya) dilengkapi badge counter realtime.
     - **List Material Pipa:** Menggunakan class `.filter-status-list` dan `.filter-status-item` (Semua, HDPE, PVC) dengan badge counter realtime.
     - **Sticky Footer:** Menampilkan ringkasan total segmen terpilih dan akumulasi panjang (km & m), serta 2 tombol aksi: "Reset" (secondary) dan "Tutup" (primary).

### 6.4 Sistem Eksklusivitas Panel (Zero UI Overlap & Mutual Exclusivity)
Menuntaskan permasalahan tabrakan antarmuka (*buried panel / UI collision*) di mana saat membuka panel baru, panel sebelumnya tetap terbuka dan saling menumpuk:
1. **Koordinasi Sidebar Kiri (*Left Sidebars Mutual Exclusivity*):**
   - Saat tombol *"Pencarian & Filter"* di header command bar diklik, fungsi `openFilterSidebar()` secara otomatis menutup Sidebar Pencarian Jaringan Pipa (`#pdam-search-sidebar`), sehingga Sidebar Filter tampil bersih tanpa tenggelam.
   - Saat tombol *"Cari Jaringan Pipa"* diklik, fungsi `openSidebar()` secara otomatis menutup Sidebar Filter Utama (`#mapping-filter-sidebar-armada-tracking-map`).
2. **Koordinasi Drawer Kanan (*Right Drawers Mutual Exclusivity*):**
   - Saat pengguna mengklik marker armada atau pelanggan pada peta, `openEntityDrawer()` secara otomatis menutup Drawer Detail Pipa (`#pdam-pipe-drawer`).
   - Saat pengguna mengklik segmen pipa pada peta atau tombol "Sorot" pada daftar pipa, fungsi `selectPipe()` secara otomatis menutup Drawer Detail Armada/Pelanggan (`#spatial-entity-drawer-armada-tracking-map`).
3. **Cross-Panel Optimization:**
   - Pada viewport tablet/mobile (< 1024px), membuka sidebar kiri akan otomatis meminimalkan drawer kanan agar layar tetap fokus pada konten yang dibuka.

### 6.5 Popup Marker Koordinat Pelanggan yang Dipercantik (*Rich Glassmorphic Popup*)
1. **Visual Desain Futuristik (*Cyberpunk Glassmorphism*):**
   - Popup marker koordinat pelanggan (`.mapping-customer-popup`) dirombak dengan tampilan kartu melayang berlatar *deep slate* semi-transparan (`rgba(15, 23, 42, 0.95)`), efek *backdrop blur* 20px, radius 18px, border tipis aksen cyan (`rgba(56, 189, 248, 0.3)`), dan bayangan spasial dramatis.
   - Tombol *close* (`×`) didesain dengan aksen slate gelap, efek hover kemerahan, dan animasi transisi halus.
2. **Struktur Data Terpadu dalam Popup:**
   - **Top Bar:** Tag kategori `PELANGGAN` dengan titik menyala (*glowing pulsing dot*), badge status pengajuan berwarna dinamis (Amber, Biru, Emerald, Teal, Rose, dsb.), dan badge nomor tiket berformat mono (`#TKT-...`).
   - **Row Identitas Pelanggan:** Foto/thumbnail rumah atau bukti pengajuan pemohon dalam container rounded 12px (atau avatar placeholder), nama pemohon teks tebal, dan nama jenis layanan dengan icon.
   - **Grid Informasi Spasial:**
     - 📍 **Alamat Pemohon:** Alamat tujuan / lokasi sedot tinja.
     - 🏛️ **Wilayah:** Kecamatan dan Kelurahan pemohon di Kota Pekanbaru.
     - 🚛 **Armada Bertugas:** Kode armada dan nomor plat polisi jika sudah ditugaskan.
     - 📎 **Lampiran:** Jumlah berkas foto dokumen terlampir.
3. **Tombol Interaktif Aksi Langsung:**
   - **Tombol Utama: "Buka Detail Pelanggan"**: Tombol gradien cyan-biru dengan icon dokumen dan panah (`→`) yang saat diklik langsung memanggil `openEntityDrawerById()` untuk meluncurkan *Right Detail Drawer* (`#spatial-entity-drawer-armada-tracking-map`).
   - **Tombol Sekunder:**
     - **"💬 WhatsApp"**: Tautan instan membuka WhatsApp Web / App dengan nomor telepon pemohon dan pesan sapaan otomatis.
     - **"📋 Berkas / Halaman"**: Tautan langsung menuju halaman lengkap pengajuan (`/system/lltt/pengajuan/{id}`).

---

## 7. Rencana Pengujian & Hasil Verifikasi

Seluruh fungsionalitas diuji melalui automated test suite PHPUnit di `tests/Feature/ArmadaLiveTrackingMapTest.php`:

| ID Pengujian | Deskripsi Skenario Uji | Status |
| :--- | :--- | :---: |
| `TC-41-01` | Rute Live Tracking merender peta mapku dan aset CSS/JS dengan status 200 OK | ✅ Pass |
| `TC-41-02` | Komponen Livewire `AdminTracking` membangun marker armada aktif dan mengecualikan armada siaga | ✅ Pass |
| `TC-41-03` | Titik pelanggan dibuat otomatis menjadi DTO marker kategori `PELANGGAN` saat submission memiliki koordinat | ✅ Pass |
| `TC-41-04` | Endpoint `/api/pdam/jdl-zona2` mengonversi UTM 47N menjadi WGS84 yang presisi | ✅ Pass |
| `TC-41-05` | Endpoint `/api/pdam/summary` mengembalikan metrik akurat (2.057 segmen, 249,01 km) | ✅ Pass |
| `TC-41-06` | View tracking memuat partial GIS, drawer pipa, hover popup, kontrol layer, dan tombol import | ✅ Pass |
| `TC-41-07` | Administrator dapat mengimpor file GeoJSON via modal Livewire, memicu dispatch event, dan menampilkan pesan sukses | ✅ Pass |
| `TC-41-08` | Seeder mempopulasikan minimal 30 submission berkoordinat valid di dalam rentang Kota Pekanbaru | ✅ Pass |
| `TC-41-09` | Seeder 1.000 pengajuan dummy IPAL menghasilkan tepat 1.000 submission dan 1.000 user unik yang tampil di Live Tracking | ✅ Pass |
| `TC-41-10` | Peta Live Tracking mengaktifkan konfigurasi klustering MapLibre GL untuk koordinat titik pelanggan | ✅ Pass |
| `TC-41-11` | Panel filter memuat seleksi multi-status, meng-uncheck status SELESAI secara default, dan menerapkan pewarnaan dinamis | ✅ Pass |
| `TC-41-12` | Sidebar pencarian pipa memiliki UI sederhana identik filter-sidebar serta mutual exclusivity terkoordinasi | ✅ Pass |
| `TC-41-13` | Popup marker pelanggan berdesain glassmorphic kaya informasi dan memiliki tombol pembuka detail sidebar | ✅ Pass |

**Hasil Eksekusi:**
- Total Pengujian: **13/13 Tests Passed (100%)**
- Total Asersi: **4.387 Assertions**

---

## 8. Panduan Verifikasi Manual Pengguna

1. **Akses Peta Live Tracking:**
   - Login sebagai **Kepala UPT PAL** atau **Admin UPT PAL**.
   - Buka menu: **Pelacakan Armada Live & GIS** (`/system/lltt/armada-tracking/live`).
2. **Verifikasi Jalur Pipa & Marker:**
   - Perhatikan jalur pipa berwarna cyan, biru, hijau, dan amber membentang di sepanjang Zona 2 Kota Pekanbaru.
   - Arahkan kursor (*hover*) pada garis pipa untuk melihat tooltip spesifikasi diameter dan panjang segmen.
   - Klik segmen pipa untuk membuka *Slide-Out Pipe Drawer* di sisi kanan.
3. **Verifikasi Titik Pelanggan:**
   - Amati puluhan pin berwarna cyan (*Titik Pelanggan*) yang tersebar di Sukajadi, Pekanbaru Kota, Rumbai, Tampan, Marpoyan Damai, Bukit Raya, dsb.
   - Klik salah satu pin pelanggan untuk melihat informasi pemohon, layanan yang diminta, dan tombol chat WhatsApp.
4. **Verifikasi Inspektor Spasial (Bebas Tumpang Tindih):**
   - Perhatikan pojok kiri bawah: Panel Inspektor Spasial menampilkan koordinat, zoom, elevasi, dan nama kelurahan/kecamatan dengan jelas tanpa tertutup panel kontrol layer.
5. **Verifikasi Floating GIS Suite di Kanan Atas:**
   - Buka/tutup tab *Layer Geospasial* dan *Legenda Peta GIS* di pojok kanan atas.
   - Coba nonaktifkan checkbox *Titik Pelanggan* atau *Pipa JDL Zona 2* untuk memverifikasi toggle visibilitas layer.
   - Coba klik tombol *"Import GeoJSON Pipa"* untuk membuka modal unggah berkas GeoJSON baru.
