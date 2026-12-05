# Modul 10 — Pengujian Responsif, Matriks Perangkat & Kriteria Kinerja
## SELARAS Pekanbaru — Mobile Responsive Refactor v2

---

## 1. Matriks Perangkat Pengujian (Hardware & Viewport Test Matrix)

Setiap perubahan antarmuka pada rilis **Mobile Responsive Refactor v2** wajib diverifikasi pada spektrum perangkat berikut:

| Kategori | Model Perangkat Representatif | Resolusi CSS (Viewport) | Karakteristik Kunci yang Diuji |
| :--- | :--- | :--- | :--- |
| **Micro Phone** | iPhone SE (Gen 1 / Gen 2), Galaxy Z Flip Cover | `320px x 568px` / `375px x 667px` | Zero horizontal scroll, tombol tidak tumpang tindih, modal bottom sheet tampil pas. |
| **Standard Mobile**| iPhone 13 / 14 / 15 / 16, Samsung Galaxy S23 | `390px x 844px` / `412px x 915px` | Thumb zone reachability, FAB scrolling animation, input font 16px anti-auto-zoom. |
| **Large Mobile** | iPhone 15 Pro Max, Galaxy S24 Ultra | `430px x 932px` | Dynamic Island / safe area insets, grid cards aspect ratio. |
| **Small Tablet** | iPad Mini (Gen 6), Galaxy Tab A7 Lite | `744px x 1133px` / `600px x 960px` | 2-kolom grid card, transisi drawer sidebar ke compact mode. |
| **Standard Tablet**| iPad 10th Gen, iPad Air | `820px x 1180px` (Portrait & Landscape) | Dual view switch pill, tabel dengan min-width 780px. |
| **Laptop Standar**| MacBook Air 13", ThinkPad 14" | `1280px x 800px` / `1366px x 768px` | Full desktop table mode, persistent sidebar, tidak ada scaling hack. |
| **Workstation** | Desktop Monitor 24" - 27" Full HD / 2K | `1920px x 1080px` / `2560px x 1440px` | 4-kolom stat cards deck, telemetri dashboard ultra-wide. |

---

## 2. Standar Kinerja Web Mobile (Core Web Vitals)

Pengujian performa dilakukan menggunakan Google Lighthouse Mobile dan Chrome DevTools MCP pada profil emulasi jaringan seluler **Slow 4G (1.6 Mbps download, 750 Kbps upload, 150ms RTT)**:

| Metrik Kinerja | Target Ambang Batas | Status Sebelum Refaktor | Status Sasaran Refaktor v2 |
| :--- | :--- | :--- | :--- |
| **Largest Contentful Paint (LCP)** | **≤ 2.5 detik** | 4.8 detik (karena peta termuat langsung) | **≤ 2.2 detik** (status-gated lazy map) |
| **Cumulative Layout Shift (CLS)** | **≤ 0.05** | 0.28 (karena JS scaling & font) | **≤ 0.02** (zero layout shift) |
| **Interaction to Next Paint (INP)** | **≤ 150 ms** | 380 ms (Leaflet touch capture blocking) | **≤ 110 ms** (readonly & passive listeners) |
| **First Contentful Paint (FCP)** | **≤ 1.5 detik** | 2.6 detik | **≤ 1.3 detik** |
| **Mobile Lighthouse Score** | **≥ 88 / 100** | 54 / 100 | **≥ 90 / 100** |

---

## 3. Skenario Pengujian Ergonomi Sentuh & Fungsional

### Skenario 1: Penugasan Armada oleh Admin Mobile
1. Buka detail pengajuan pada iPhone (390px).
2. Tekan tombol *"Tugaskan Armada"* pada sticky bottom action bar.
3. **Kriteria Kelulusan**:
   - Layar melakukan smooth scroll ke bagian pemilihan armada dengan offset -80px.
   - Kartu penugasan armada berkedip dengan animasi pulsa (`action-highlight-pulse`).
   - Field pencarian armada langsung menerima auto-focus.
   - Peta pratinjau di sampingnya tidak menangkap sentuhan saat pengguna men-scroll form.

### Skenario 2: Seleksi Armada "Sedang Bertugas" & Override
1. Pada form penugasan, sentuh kartu armada truk yang sedang bertugas di lapangan.
2. **Kriteria Kelulusan**:
   - Kartu dapat diklik (tidak mati/disabled).
   - Muncul modal Bottom Sheet yang memuat rincian tiket aktif armada tersebut.
   - Tersedia tombol *"Tugaskan Sebagai Antrean Berikutnya"* dan *"Override Penugasan"*.
   - Tombol batal mudah dijangkau satu tangan.

### Skenario 3: Input Form & Virtual Keyboard Avoidance
1. Buka Modal Tambah/Edit Armada & Operator.
2. Sentuh field input "Kata Sandi Operator".
3. **Kriteria Kelulusan**:
   - Keyboard virtual HP muncul tanpa memicu zoom otomatis layar browser (font ukuran 16px).
   - Input aktif otomatis tergeser ke tengah layar pandang (*viewport center*).
   - Tombol *"Simpan Data"* pada footer modal tetap terlihat di atas keyboard virtual tanpa tertutup.

### Skenario 4: Pratinjau Dokumen SPK & 1-Sentuh Salin
1. Buka rincian pengajuan yang telah terbit SPK.
2. Periksa visualisasi nomor SPK panjang.
3. **Kriteria Kelulusan**:
   - Nomor SPK tampil rapi dalam Monospace Chip tanpa keluar dari kartu (*zero horizontal blow-out*).
   - Menekan tombol salin menyalin nomor SPK ke clipboard dan menampilkan ikon centang hijau selama 2 detik.

---

## 4. Prosedur Uji Regresi Desktop

Untuk menjamin refaktor mobile tidak merusak antarmuka desktop:
1. Buka sistem pada browser desktop monitor resolusi 1920x1080.
2. Pastikan tabel data tampil penuh dengan seluruh kolom terdistribusi simetris.
3. Pastikan dual-view mode switch tetap mengingat pilihan sesi pengguna.
4. Pastikan sidebar menu dapat di-collapse dan di-expand secara halus tanpa merusak chart dashboard.
