# Product Requirements Document (PRD)
## Modul Autentikasi Publik Interaktif & Portal e-Surat PATEN Kota Pekanbaru

---

### 1. Metadata Dokumen
- **Nama Produk**: PATEN e-Surat (Pelayanan Administrasi Terpadu Kecamatan dan Kelurahan)
- **Instansi**: Pemerintah Kota Pekanbaru (Dinas Komunikasi, Informatika, Statistik dan Persandian & Bagian Tata Pemerintahan Setda)
- **Modul**: Interactive Civic Login & Authentication Experience
- **Versi Dokumen**: v2.0-SUPERAPP
- **Status**: Disetujui & Terimplementasi
- **Dasar Hukum**:
  1. Peraturan Wali Kota Pekanbaru tentang Penyelenggaraan Pelayanan Administrasi Terpadu Kecamatan dan Kelurahan (PATEN).
  2. Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP).
  3. Undang-Undang Nomor 11 Tahun 2008 jo. UU No. 1 Tahun 2024 tentang Informasi dan Transaksi Elektronik (ITE).
  4. Peraturan BSSN tentang Penyelenggaraan Tanda Tangan Elektronik Tersertifikasi (BSrE).

---

### 2. Latar Belakang & Problem Statement
1. **Kebosanan Visual & Pengalaman Kering**: Halaman login instansi pemerintah umumnya kaku, membosankan, dan tidak ramah pengguna. Warga membutuhkan antarmuka yang ramah (*approachable*), modern, dan interaktif setara dengan platform Super App kelas dunia.
2. **Keterbacaan & Kontras Informasi**: Pada iterasi sebelumnya, teks penjelasan aplikasi sering tertutup atau bertabrakan dengan karakter ilustrasi atau background grafis, mengakibatkan penurunan kualitas aksesibilitas bagi warga.
3. **Kebutuhan Edukasi Civic Berkelanjutan**: Sebelum masuk ke sistem, warga harus mendapatkan kepastian mengenai 3 pilar utama:
   - Pelayanan 100% Bebas Pungli (Biaya Rp0,-).
   - Dokumen ber-TTE BSrE BSSN sah diakui tanpa perlu cap basah.
   - Penegasan bahwa Kecamatan dan Kelurahan tidak melayani penerbitan SKGR/SKT.

---

### 3. Arsitektur Komponen Visual & Interaksi

#### A. Panel Kiri — Formulir Masuk Warga (~48% Desktop)
1. **Navigasi Cepat & Toolbar**:
   - Tombol Beranda (Kembali ke portal utama).
   - Tombol Lacak QR (Akses publik tanpa login untuk memvalidasi dokumen e-Surat via scan QR/Nomor Registrasi).
   - Tombol Pemberitahuan Sistem (Bel interaktif yang memicu modal pengumuman resmi).
   - Tombol Pusat Bantuan & FAQ (Membuka panel drawer samping).
2. **Multi-Identifier Login Field**:
   - Mendukung login menggunakan: **Username**, **Alamat Email**, atau **NIK (16 Digit)**.
3. **Interaksi Reactive Spotlight Password Input**:
   - Field password dilengkapi tombol reveal password (eye toggle icon).
   - Ketika reveal password diaktifkan (`showPassword = true`):
     - Memancarkan gelombang cahaya emas (`.esurat-password-spotlight-ray`).
     - Mengubah styling input field menjadi illuminated gold (`.lamp-illuminated`).
     - Berkomunikasi secara reaktif dengan Lampu Gantung di panel kanan.
4. **Single Sign-On (SSO) Pekanbaru Integration**:
   - Tombol masuk terintegrasi dengan Akun Tunggal Pemerintah Kota Pekanbaru (SSO/IKD).
5. **Callout Prioritas Kelompok Rentan (Pasal 34)**:
   - Informasi hak loket khusus bagi lansia, disabilitas, dan ibu hamil.

#### B. Panel Kanan — Panggung Visual Interaktif & Showcase (~52% Desktop)
1. **Interactive Hanging Civic Lamp (Lampu Gantung Dinas)**:
   - Terpasang di bagian atas kiri panggung.
   - **Physics & Motion**:
     - *Idle Ambient*: Mengayun perlahan mengikuti hembusan udara virtual (`lampAmbientDrift`).
     - *Click Trigger*: Pengguna dapat mengklik kap lampu secara manual untuk memicu ayunan pendulum dinamis (`toggleLamp()`).
     - *Password Reveal Aiming*: Saat user menekan tombol lihat sandi di formulir, lampu gantung secara otomatis **berotasi 32 derajat ke arah kiri**, menembakkan sorotan spotlight beam langsung ke kotak input kata sandi!
2. **Maskot Petugas Pelayanan PATEN 3D**:
   - Karakter petugas pelayanan sipil ramah berseragam dinas yang berdiri di sisi kanan panggung.
   - Memegang lembar naskah dinas resmi e-Surat berstempel BSrE BSSN.
   - *Micro-Interactions*:
     - Bernapas secara dinamis.
     - Saat diklik pengguna, petugas merespons dengan anggukan ramah (`nodCharacter()`).
     - Menampilkan floating badge: "e-Surat PATEN • TTE BSrE Sah".
3. **Glassmorphic Civic Showcase Card (Jaminan Keterbacaan 100%)**:
   - Menggunakan material kartu kaca gelap (`rgba(11, 23, 44, 0.86)`) ber-blur 20px dan border luminous halus.
   - Memisahkan secara tegas antara teks informatif dan karakter maskot sehingga **teks deskripsi tidak akan pernah tertutup lagi**.
   - Berisi:
     - Badge Resmi: `Pemerintah Kota Pekanbaru • e-Surat PATEN`.
     - Carousel 3 Slide Edukasi:
       - **Slide 1**: Layanan Naskah Dinas Terpadu (40 Standar Layanan).
       - **Slide 2**: Tanda Tangan Elektronik Resmi (BSrE BSSN & Validasi QR Anti-Pemalsuan).
       - **Slide 3**: Biaya Rp0,- & Standar Waktu SLA Pasti.
     - 4 Pillar Cards: Biaya Rp0,-, TTE BSrE, Validasi QR Code, Akses SSO Warga.
     - Dynamic navigation dots dengan auto-pause saat mouse hover.

---

### 4. Sistem Modal Pemberitahuan Resmi (Login Notice Modal)
- **Trigger**:
  - Auto-show pada kunjungan pertama sesi baru jika terdapat versi pengumuman baru dari WebSettings.
  - Manual trigger via klik tombol bel di header navigasi login.
- **Isi Ketentuan**:
  1. Penegasan Layanan Bebas Pungutan Liar (Rp0,-).
  2. Keabsahan Hukum TTE BSrE BSSN & Kode QR (Pasal 7 & 43).
  3. Larangan Penerbitan SKGR/SKT di Kecamatan & Kelurahan (Lampiran I).
  4. Layanan Prioritas Kelompok Rentan & Keadaan Mendesak 1 x 24 Jam (Pasal 34–35).
  5. Jaminan Perlindungan Data Pribadi (UU No. 27/2022).
- **Aksi Pengguna**:
  - Tombol "Saya Mengerti & Lanjutkan" (mencatat cookie dan sesi acknowledge ke server via endpoint `POST /notice/ack`).
  - Tombol "Nanti Saja" / Tutup Modal.

---

### 5. Responsive Design & Accessibility (a11y)
1. **Desktop (> 992px)**: Menampilkan tata letak berdampingan penuh (Formulir kiri 48%, Panggung Visual & Lampu Gantung kanan 52%).
2. **Mobile (< 992px)**:
   - Panel panggung visual di-collapse secara otomatis demi efisiensi ruang dan kecepatan loading mobile.
   - Formulir login tampil responsif 100% lebar layar dengan padding ergonomis dan keyboard-friendly layout.
   - Toolbar atas tetap menyediakan akses ke Beranda, Lacak QR, Notifikasi, dan Bantuan.
3. **Prefers-Reduced-Motion**: Seluruh animasi CSS dan ayunan lampu menghormati pengaturan aksesibilitas sistem pengguna.

---

### 6. Verifikasi & Pengujian
- Unit & Feature Test: `php artisan test --filter=Paten`.
- Zero Console Error: Bebas error JS, Alpine.js reaktif penuh tanpa memory leak.
- Pint Code Formatter: Mematuhi standar Laravel Pint.

