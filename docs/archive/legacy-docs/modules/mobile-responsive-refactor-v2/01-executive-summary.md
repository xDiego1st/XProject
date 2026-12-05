# Modul 01 — Ringkasan Eksekutif & Latar Belakang Strategis
## SELARAS Pekanbaru — Mobile Responsive Refactor v2

---

## 1. Latar Belakang & Konteks Layanan Publik

**SELARAS Pekanbaru (Sistem Elektronik Layanan Air Limbah Dan Sanitasi Berkelanjutan)** adalah platform digital terintegrasi milik Pemerintah Kota Pekanbaru yang dikelola oleh **UPT Pengelolaan Air Limbah (PAL) Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)**.

Platform ini memproses seluruh siklus hidup layanan sanitasi perkotaan:
1. Pendaftaran dan permohonan penyedotan lumpur tinja terjadwal (LLTT) maupun tidak terjadwal (LLTTT).
2. Verifikasi teknis berkas pelanggan dan kelayakan lokasi septic tank.
3. Penetapan armada truk tangki, jadwal operasional, dan surat perintah kerja (SPK).
4. Penandatanganan digital SPK oleh Kepala UPT PAL.
5. Pemantauan posisi armada di lapangan (*real-time GPS tracking*).
6. Pelaksanaan penyedotan tinja oleh kru operator dengan dokumentasi foto sebelum dan sesudah (*before/after photo verification*).
7. Pembayaran retribusi jasa penyedotan dan penerbitan manifest pembuangan resmi ke Instalasi Pengolahan Lumpur Tinja (IPLT).

---

## 2. Urgensi & Masalah Krusial Antarmuka Mobile

Berdasarkan analisis log akses dan observasi operasional di lingkungan UPT PAL Kota Pekanbaru:
* **Lebih dari 68% akses sistem harian** dilakukan melalui perangkat telepon genggam (smartphone Android milik supir armada, iPhone/Android milik Kepala UPT saat dinas luar, serta tablet verifikator lapangan).
* Antarmuka saat ini berbasis template DashLite / Vuexy desktop yang belum dioptimasi untuk sentuhan tangan (*touch-friendly*), sehingga memicu berbagai friksi fatal:
  - **Tabel Rusak & Terhimpit**: Kolom data pada layar kecil menjadi sangat padat (*squished*) atau terpotong teksnya jika pengguna tidak menyadari adanya scroll horizontal.
  - **Tombol Header Meluap**: Tombol *"Buat Pengajuan"* berdimensi lebar di header membuat tombol filter dan pencarian terdorong keluar batas layar pandang.
  - **Modal Hilang Footer**: Modal formulir dengan navigasi multi-tab (seperti Tambah/Edit Armada & Operator) menutupi layar tanpa batas tinggi dinamis, menyebabkan tombol *"Simpan"* tertelan di bawah lipatan layar (*below-the-fold*) atau tertutup virtual keyboard.
  - **Scroll Terjebak pada Peta (*Map Gesture Hijacking*)**: Ketika petugas men-scroll ke bawah pada halaman detail, sentuhan jari pada area peta Leaflet/MapLibre langsung merebut kontrol geser, menyebabkan halaman macet dan pengguna tidak dapat melihat rincian di bawah peta.
  - **Penyusutan Viewport yang Merusak Tampilan**: Adanya skrip JavaScript yang memaksa `initial-scale=0.9` atau `initial-scale=0.7` membuat antarmuka tampak buram pada layar Retina, menghasilkan font terlalu kecil, dan merusak perhitungan koordinat sentuh peta.

---

## 3. Visi Produk & Sasaran Strategis

> **Visi Refaktor v2**:
> Menjadikan sistem admin SELARAS Pekanbaru sebagai aplikasi web progresif yang responsif, ergonomis, berkecepatan tinggi, dan dapat dioperasikan secara presisi menggunakan satu tangan (*one-handed mobile operation*), tanpa sedikit pun mendegradasi kemewahan dan fungsi pada layar monitor desktop.

### Metrik Keberhasilan (Key Performance Indicators):
1. **Kecepatan Penyelesaian Tugas (*Task Completion Time*)**:
   - Waktu rata-rata Kepala UPT menyetujui SPK di HP berkurang dari 110 detik menjadi **< 30 detik**.
   - Waktu penugasan armada oleh admin mobile berkurang dari 140 detik menjadi **< 45 detik**.
2. **Ergonomi & Kesalahan Sentuh (*Touch Error Rate*)**:
   - Memastikan 100% tombol interaktif memiliki target sentuh minimal **44x44px** (iOS) / **48x48px** (Android).
   - Penurunan kesalahan klik (*accidental taps*) sebesar **95%**.
3. **Kinerja Web Mobile (Core Web Vitals)**:
   - **Largest Contentful Paint (LCP)**: ≤ 2.5 detik pada jaringan seluler 4G.
   - **Cumulative Layout Shift (CLS)**: ≤ 0.05 (menghilangkan lonjakan layout saat peta atau font dimuat).
   - **First Input Delay / INP**: ≤ 150 ms.
4. **Desktop Preservation (Zero Regression)**:
   - 0% kerusakan layout pada resolusi 1024px, 1280px, 1440px, dan 1920px.

---

## 4. Matriks Persona Pengguna Sistem

| Persona | Perangkat Dominan | Konteks Penggunaan | Kebutuhan Antarmuka Kritis |
| :--- | :--- | :--- | :--- |
| **Kepala UPT PAL** | iPhone / Android Flagship (390px - 430px) | Di lapangan, saat rapat dinas, di luar kantor | Penandatanganan SPK 1-klik, ringkasan metrik dashboard cepat, navigasi tanpa zoom |
| **Admin Pengelola UPT** | Laptop (1366px) & Smartphone (380px) | Kantor UPT & koordinasi lapangan darurat | Dual-view switch, pencarian expandable cepat, filter bottom-sheet, verifikasi berkas |
| **Supir & Kru Operator**| Android Entry/Mid (360px - 412px) | Di kabin truk tangki, di lokasi sedot tinja | Tombol besar, upload foto langsung dari kamera, peta petunjuk rute terisolasi, offline-ready |
| **Verifikator Retribusi**| Tablet iPad / Android Tab (768px) | Pemeriksaan lapangan dan loket IPLT | Tabel scrollable dengan kolom identitas sticky, invoice cetak cepat |
| **Warga Pemohon** | Smartphone Android / iOS (360px - 412px) | Di rumah pemohon saat memesan sedot tinja | Geotagging peta pin melayang (MapPickerV2), form ringkas, status tracking live |

---

## 5. Batasan & Tata Kelola Refaktor

1. **Aturan "Dokumentasi Dahulu"**: Tidak ada implementasi kode fisik sebelum seluruh PRD, rancangan design system, komponen inventaris, dan 8 rules disahkan.
2. **Zero Breaking Changes pada Logika Bisnis**: Seluruh relasi database, Spatie permission, status workflow enum, perhitungan retribusi, dan generator PDF DomPDF tetap utuh 100%.
3. **Penyelarasan Framework Ganda**: Menjaga kompatibilitas antara utilitas **Tailwind CSS** dan tema **DashLite / Bootstrap 5**, dengan disiplin ketat **Zero Decimal Classes** (`px-3`, bukan `px-2.5`).
