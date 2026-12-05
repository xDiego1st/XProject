# STRATEGIC FEATURE ROADMAP & OPERATIONAL ENHANCEMENTS
## Project: SELARAS (Sistem Elektronik Layanan Air Limbah Dan Sanitasi Kota Pekanbaru)

> **Penyusun:** Senior Product Manager & Enterprise Solutions Architect  
> **Tanggal:** 01 November 2026  
> **Fokus:** Analisis Kesenjangan Fitur (Feature Gap), Kebutuhan Operasional Lapangan UPT PAL, dan Peta Jalan Inovasi Jangka Panjang  

---

## 1. ANALISIS KESENJANGAN FITUR (FEATURE GAP ANALYSIS)

Berdasarkan penelusuran alur bisnis aktual pada kode sumber UPT PAL Kota Pekanbaru, ditemukan beberapa titik proses yang masih mengandalkan penanganan manual atau belum terintegrasi secara penuh:

1. **Konfirmasi Pembayaran Retribusi Masih 100% Manual:**
   Meskipun invoice telah diterbitkan secara sistematis (`LlttInvoice`), konfirmasi pembayaran lunas masih mengandalkan staf kasir atau admin yang menekan tombol `markInvoiceAsPaid()` secara manual setelah memverifikasi mutasi rekening bank atau bukti transfer manual warga. Belum ada rekonsiliasi otomatis berbasis webhook payment gateway atau QRIS dinamis Bank Riau Kepri.
2. **Ketergantungan Koneksi Online bagi Petugas Lapangan (Truk Operator):**
   Aplikasi operator (`OperatorMobile.php`) berjalan pada web browser seluler biasa. Wilayah pelayanan UPT PAL di pelosok perbatasan Pekanbaru dan lokasi kolam IPLT Bambu Kuning sering mengalami *dead zone* sinyal telekomunikasi. Jika operator menyelesaikan sedot tinja saat sinyal putus, foto dokumentasi dan input volume tidak dapat dikirim dan berpotensi hilang.
3. **Penetapan Armada Masih Mengandalkan Intuisi Petugas:**
   Admin UPT menentukan truk dan petugas secara manual satu per satu tanpa adanya rekomendasi otomatis berdasarkan jarak terdekat (*proximity dispatch*) atau beban kerja harian (*workload balance*).
4. **Reschedule Mandiri oleh Warga Belum Tersedia:**
   Jika warga yang mengajukan layanan mendadak berhalangan pada tanggal yang disepakati, warga harus menghubungi admin UPT via WhatsApp secara manual untuk mengubah jadwal.
5. **Kanal Notifikasi Tunggal (Single Point of Failure):**
   Notifikasi sistem saat ini hanya mengandalkan integrasi WhatsApp (`WaIntegration`). Jika sesi WhatsApp gateway terputus (*session disconnected*), sistem tidak memiliki mekanisme *fallback* ke SMS resmi Kominfo atau Email.
6. **Pemantauan Kapasitas Harian Kolam IPLT Belum Otomatis:**
   Operator IPAL mencatat pembuangan truk swasta dan truk dinas di fasilitas Bambu Kuning, namun belum ada kalkulasi peringatan dini (*early warning threshold*) saat debit harian mendekati batas kapasitas pengolahan kolam IPLT.

---

## 2. KATALOG USULAN FITUR STRATEGIS

Usulan fitur dikelompokkan ke dalam 6 kategori fungsional:

### A. Essential Features (Fitur Esensial & Kepatuhan Operasional)
Fitur dasar yang mutlak diperlukan untuk menjamin integritas alur kas daerah (PAD) dan kepatuhan hukum:

| Aspek | Detail Spesifikasi |
|---|---|
| **Nama Fitur** | **Otomasi Rekonsiliasi Pembayaran QRIS & Bank Webhook** |
| **Kategori** | A. Essential Features |
| **Masalah Existing** | Admin kasir harus memverifikasi bukti bayar transfer secara manual satu per satu; rentan salah input, bukti transfer palsu, dan keterlambatan penerbitan manifest. |
| **Solusi** | Integrasi webhook callback resmi (Payment Gateway / QRIS Dinamis Bank Daerah). Saat warga membayar, webhook memverifikasi saldo, mengubah invoice menjadi `paid`, dan memicu status pengajuan ke `PEMBAYARAN_LUNAS` secara instan (*real-time*). |
| **Target Pengguna** | Warga / Pelanggan, Kasir UPT PAL, Admin UPT PAL |
| **Business Value** | Mengeliminasi kebocoran retribusi daerah (PAD), mempercepat alur penerbitan manifest pengolahan limbah secara instan tanpa verifikasi manual. |
| **Dependencies** | Modul `LlttInvoice`, endpoint webhook aman dengan signature validation |
| **Complexity / Priority** | Medium / **P0 - Critical** |
| **Rekomendasi** | **Implement Now (Milestone Utama)** |

---

### B. Productivity Features (Fitur Produktivitas Lapangan & Kantor)

| Aspek | Detail Spesifikasi |
|---|---|
| **Nama Fitur** | **Operator Mobile PWA & Offline-First Data Sync** |
| **Kategori** | B. Productivity Features |
| **Masalah Existing** | Truk penyedot sering berada di lokasi tanpa sinyal internet; formulir web gagal submit dan foto dokumentasi hilang. |
| **Solusi** | Transformasi antarmuka operator menjadi Progressive Web App (PWA) dengan Service Worker dan penyimpanan lokal IndexedDB. Data input volume faktual dan foto lapangan tersimpan di memori perangkat, lalu otomatis disinkronisasi ke server saat koneksi internet pulih. |
| **Target Pengguna** | Operator Armada, Petugas Kru Lapangan |
| **Business Value** | Menjamin 100% data pengerjaan lapangan terekam tanpa hambatan sinyal, meningkatkan akurasi volume riil lumpur yang disedot. |
| **Dependencies** | Komponen `OperatorMobile`, modul Service Worker JS, IndexedDB adapter |
| **Complexity / Priority** | High / **P1 - High** |
| **Rekomendasi** | **Implement Now** |

| Aspek | Detail Spesifikasi |
|---|---|
| **Nama Fitur** | **Smart Dispatching & Proximity Truck Recommendation** |
| **Kategori** | B. Productivity Features |
| **Masalah Existing** | Admin UPT PAL bingung memilih armada yang paling efisien saat puluhan tiket masuk di hari yang sama. |
| **Solusi** | Sistem memberikan rekomendasi 3 armada truk terbaik berdasarkan jarak GPS real-time terdekat dari lokasi pemohon dan kapasitas tangki yang masih tersedia (*remaining capacity*). |
| **Target Pengguna** | Admin UPT PAL |
| **Business Value** | Menghemat biaya bahan bakar armada dinas, mempercepat waktu tempuh petugas (*response time* UPT PAL). |
| **Dependencies** | `LlttArmadaLocation`, Haversine Geospatial Algorithm |
| **Complexity / Priority** | Medium / **P1 - High** |
| **Rekomendasi** | **Implement Later (Fase 2)** |

---

### C. Automation Features (Fitur Otomasi Proses Bisnis)

| Aspek | Detail Spesifikasi |
|---|---|
| **Nama Fitur** | **Multi-Channel Notification Failover (WA → Email / SMS)** |
| **Kategori** | C. Automation Features |
| **Masalah Existing** | Jika server WhatsApp pihak ketiga terputus, warga tidak menerima pemberitahuan jadwal kedatangan truk atau tagihan invoice. |
| **Solusi** | Implementasi arsitektur failover antrean notifikasi. Jika delivery notifikasi WhatsApp gagal dalam 3 kali percobaan (retry), sistem otomatis mengalihkan pengiriman ke Email warga dan SMS gateway. |
| **Target Pengguna** | Seluruh Pengguna & Stakeholder |
| **Business Value** | Tingkat keterikatan (*deliverability rate*) notifikasi meningkat menjadi 99.8%. |
| **Dependencies** | `NotificationCenter`, Laravel Queue & Notification Channels |
| **Complexity / Priority** | Medium / **P1 - High** |
| **Rekomendasi** | **Implement Later** |

| Aspek | Detail Spesifikasi |
|---|---|
| **Nama Fitur** | **Siklus Langganan Otomatis (L2T2 Auto-Scheduler & Reminder)** |
| **Kategori** | C. Automation Features |
| **Masalah Existing** | Pelanggan rutin (L2T2) sering lupa jadwal sedot berkala 6 bulan atau 1 tahun. |
| **Solusi** | Bot otomatis mengecek tanggal `next_service_date` H-14 dan H-3, mengirim pesan konfirmasi WhatsApp interaktif kepada warga untuk mengonfirmasi kesiapan jadwal penyedotan berkala secara otomatis tanpa intervensi admin. |
| **Target Pengguna** | Pelanggan Langganan L2T2, Admin UPT PAL |
| **Business Value** | Meningkatkan retensi pelanggan rutin dan pendapatan retribusi berkelanjutan UPT PAL. |
| **Dependencies** | `LlttSubscription`, `Schedule::command` |
| **Complexity / Priority** | Low / **P1 - High** |
| **Rekomendasi** | **Implement Now** |

---

### D. Analytics & Reporting (Analitik & Monitoring Lingkungan)

| Aspek | Detail Spesifikasi |
|---|---|
| **Nama Fitur** | **IPLT Bambu Kuning Capacity & Saturation Monitor** |
| **Kategori** | D. Analytics & Reporting |
| **Masalah Existing** | Pengawasan kapasitas kolam IPLT Bambu Kuning belum memiliki visualisasi pemakaian harian terhadap ambang batas daya tampung instalasi (*plant carrying capacity*). |
| **Solusi** | Widget dasbor analitik real-time yang menghitung akumulasi volume dumping (m³) per hari dari seluruh armada dinas dan truk swasta, menampilkan status saturasi instalasi (Normal, Waspada, Penuh). |
| **Target Pengguna** | Pemeriksa IPAL, Kepala UPT PAL, Dinas PUPR Kota Pekanbaru |
| **Business Value** | Mencegah kerusakan ekologis kolam stabilisasi limbah akibat kelebihan beban limbah tinja harian. |
| **Dependencies** | `LlttIpalDumping`, `RetribusiIpltReport` |
| **Complexity / Priority** | Medium / **P2 - Medium** |
| **Rekomendasi** | **Implement Later** |

| Aspek | Detail Spesifikasi |
|---|---|
| **Nama Fitur** | **Spatial Heatmap Sanitasi & Area Blankspot Kota Pekanbaru** |
| **Kategori** | D. Analytics & Reporting |
| **Masalah Existing** | Peta saat ini hanya menampilkan titik penanda individu tanpa analitik spasial kepadatan sanitasi per kelurahan. |
| **Solusi** | Layer Heatmap interaktif pada MapLibre/Leaflet yang memvisualisasikan densitas layanan sedot tinja vs area kota yang belum pernah tersentuh sanitasi aman (*sanitation blackspots*). |
| **Target Pengguna** | Kepala UPT PAL, Bappeda Kota Pekanbaru |
| **Business Value** | Alat bantu perencanaan strategis alokasi subsidi tangki septik aman bagi Pemerintah Kota Pekanbaru. |
| **Dependencies** | `AdminTracking`, MapLibre GL JS / Leaflet Heat Plugin |
| **Complexity / Priority** | Medium / **P2 - Medium** |
| **Rekomendasi** | **Optional / Future Enhancement** |

---

### E. Administration & Governance (Tata Kelola & Kepatuhan Audit)

| Aspek | Detail Spesifikasi |
|---|---|
| **Nama Fitur** | **Ekspor Audit Keuangan & Kepatuhan BPK / Inspektorat** |
| **Kategori** | E. Administration & Governance |
| **Masalah Existing** | Laporan saat ini hanya menghasilkan PDF sederhana tanpa rincian nomor SPK, manifest, bukti setoran bank, dan rincian tarif dasar vs jarak faktual. |
| **Solusi** | Modul ekspor laporan kepatuhan terpadu (format XLSX & PDF Berstandar Akuntansi Pemerintahan) lengkap dengan nomor seri rekening kas daerah, rekapitulasi per jenis pelanggan (niaga, sosial, rumah tangga), dan audit trail pengesahan. |
| **Target Pengguna** | Bendahara Penerimaan BLUD, Inspektorat Kota, BPK Perwakilan Riau |
| **Business Value** | Memenuhi standar audit kepatuhan BPK dan memperlancar pelaporan pertanggungjawaban keuangan UPT PAL. |
| **Dependencies** | `Maatwebsite/Excel`, `LlttInvoice`, `LlttManifest` |
| **Complexity / Priority** | Low / **P1 - High** |
| **Rekomendasi** | **Implement Now** |

| Aspek | Detail Spesifikasi |
|---|---|
| **Nama Fitur** | **Visual Role-Permission Matrix Editor (IAM Enhancement)** |
| **Kategori** | E. Administration & Governance |
| **Masalah Existing** | Pengaturan hak akses granular di IAM Center membutuhkan konfigurasi berulang antar-menu. |
| **Solusi** | Matriks tabel interaktif yang memungkinkan Super Admin mencentang izin (create, read, update, delete, approve) per role dalam satu layar terpadu dengan auto-save. |
| **Target Pengguna** | Super Admin IT Dinas PUPR |
| **Business Value** | Mempermudah tata kelola hak akses saat ada rotasi staf di lingkungan dinas. |
| **Dependencies** | Modul `IamAccessManager`, Spatie Permission |
| **Complexity / Priority** | Low / **P2 - Medium** |
| **Rekomendasi** | **Implement Later** |

---

## 3. PRIORITIZATION MATRIX & IMPLEMENTATION TIMELINE

```
Matriks Prioritas Berdasarkan Nilai Bisnis vs Kompleksitas:

Tinggi │ [P0] Webhook Payment QRIS        [P1] Operator Mobile PWA
       │ [P1] Auto-Scheduler L2T2         [P1] Smart Dispatching Truk
NILAI  │ [P1] Laporan Kepatuhan BPK        [P2] IPLT Saturation Monitor
BISNIS │
Rendah │ [P2] Visual IAM Matrix           [P3] Spatial Heatmap Sanitasi
       └─────────────────────────────────────────────────────────────
         Rendah                                            Tinggi
                           KOMPLEKSITAS TEKNIS
```

### Urutan Implementasi Bertahap (Sequencing Plan):

1. **Sprint A (Fokus Esensial & Pendapatan Daerah):**
   - Integrasi Webhook Pembayaran QRIS / Bank Daerah untuk pelunasan instan.
   - Ekspor Laporan Retribusi Berstandar Audit BPK / Inspektorat.
2. **Sprint B (Fokus Kehandalan Lapangan):**
   - PWA Offline-First untuk Operator Truk Lapangan.
   - Siklus Pengingat Otomatis Langganan L2T2 via WhatsApp.
3. **Sprint C (Fokus Efisiensi & Monitoring Pimpinan):**
   - Rekomendasi Jarak Terdekat Armada Truk (*Proximity Dispatching*).
   - Dasbor Pemantauan Kapasitas Harian Kolam IPLT Bambu Kuning.

