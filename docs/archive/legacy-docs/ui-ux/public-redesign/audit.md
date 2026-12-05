# AUDIT MENYELURUH HALAMAN PUBLIK & ARSITEKTUR FRONTEND
## Proyek: PATEN (Pelayanan Administrasi Terpadu Kecamatan & Kelurahan Kota Pekanbaru)
**Tanggal Audit:** 11 November 2026  
**Peran:** Senior UI/UX Designer, Principal Frontend Engineer, Design System Architect, Senior Laravel & Livewire Engineer  
**Status Audit:** ✅ COMPLETED — BASELINE VERIFIED (76 Passed Tests / 1051 Assertions)

---

## 1. PEMETAAN SELURUH RUTE PUBLIK & GUEST

Berdasarkan audit rute aktual pada `routes/paten_public.php`, `routes/web.php`, dan `routes/jetstream.php`, berikut adalah pemetaan lengkap seluruh rute yang beroperasi di area publik dan layanan mandiri masyarakat:

| No | URL Path | Nama Rute | Controller / Livewire Component | Hak Akses | Status Fungsional & Catatan |
|---|---|---|---|---|---|
| 1 | `/` | `public.home` | `App\Livewire\Paten\PublicPortal\HomePage` | Publik (Guest/User) | Landing page utama e-Surat, search cepat, banner darurat, 4 pilar, 6 bidang, berita |
| 2 | `/beranda` | `paten.public.home` | Redirect ke `/` | Publik | Redirect alias resmi |
| 3 | `/layanan` | `paten.public.catalog` | `App\Livewire\Paten\PublicPortal\ServiceCatalogPage` | Publik | Katalog 40 jenis layanan dalam 6 bidang, modal syarat, filter kewenangan |
| 4 | `/layanan/{slug}` | `paten.public.services.show` | `App\Livewire\Paten\PublicPortal\ServiceCatalogPage` | Publik | Detail layanan spesifik dalam katalog |
| 5 | `/berita` | `paten.public.news.index` | `App\Livewire\Paten\PublicPortal\NewsIndexPage` | Publik | Kanal berita, literasi digital (Ps. 77), laporan audit (Ps. 58), FKP (Ps. 76) |
| 6 | `/berita/{slug}` | `paten.public.news.show` | `App\Livewire\Paten\PublicPortal\NewsDetailPage` | Publik | Detail artikel berita & pengumuman resmi |
| 7 | `/faq` | `paten.public.faq` | `App\Livewire\Paten\PublicPortal\FaqPage` | Publik | FAQ interaktif 6 kategori dengan akordion instan Alpine.js |
| 8 | `/lacak` | `paten.public.track` | `App\Livewire\Paten\PublicPortal\QuickTrackerPage` | Publik | Lacak cepat status surat via Nomor Registrasi tanpa wajib login |
| 9 | `/verify/{qr_token}` | `paten.public.qr.verify` | `App\Http\Controllers\Paten\QrVerificationController@show` | Publik | Verifikasi keabsahan dokumen ber-TTE & status pencabutan (Ps. 39) |
| 10 | `/pengaduan` | `paten.public.complaints` | `App\Livewire\Paten\PublicPortal\PublicComplaintPage` | Publik | Formulir pengaduan, lacak tiket, dan Survei Kepuasan Masyarakat (SKM) |
| 11 | `/pengajuan` | `paten.citizen.submit` | `App\Livewire\Paten\Citizen\SubmissionWizardPage` | Auth (Warga / User) | Wizard 4 langkah pengajuan surat mandiri, upload berkas, prioritas Ps. 35 |
| 12 | `/pengajuan/{slug}` | `paten.citizen.submit.slug` | `App\Livewire\Paten\Citizen\SubmissionWizardPage` | Auth (Warga / User) | Pengajuan langsung dengan pra-pilihan surat berdasarkan slug |
| 13 | `/riwayat-pengajuan` | `paten.citizen.history` | `App\Livewire\Paten\Citizen\RequestHistoryPage` | Auth (Warga / User) | Riwayat permohonan, badge revisi, unduh PDF naskah dinas ber-TTE |
| 14 | `/riwayat-pengajuan/{reg_no}` | `paten.citizen.history.show`| `App\Livewire\Paten\Citizen\RequestHistoryPage` | Auth (Warga / User) | Timeline progres & workspace perbaikan berkas revisi |
| 15 | `/riwayat-pengajuan/{reg_no}/unduh` | `paten.citizen.document.download` | `App\Http\Controllers\Paten\CitizenDocumentDownloadController@download` | Auth (Warga / User) | Download PDF resmi dokumen yang sudah ber-TTE |
| 16 | `/privasi-data` | `paten.citizen.privacy` | `App\Livewire\Paten\Applicant\PdpPrivacyCenter` | Auth (Warga / User) | Pusat pemenuhan 5 hak subjek data pribadi UU PDP & Ps. 49 |
| 17 | `/profile` | `public.profile.show` | `App\Livewire\Public\Profile` | Auth (Warga / User) | Pengaturan profil warga publik, foto profil, dan sinkronisasi biodata |
| 18 | `/login` | `login` | `Fortify / resources/views/auth/login.blade.php` | Guest (Publik) | Autentikasi NIK / Email / Username, SSO Pekanbaru, Scene Petugas |
| 19 | `/forgot-password` | `password.request` | `Fortify / resources/views/auth/forgot-password.blade.php` | Guest (Publik) | Permintaan tautan pemulihan kata sandi via email |
| 20 | `/reset-password/{token}` | `password.reset` | `Fortify / resources/views/auth/reset-password.blade.php` | Guest (Publik) | Formulir reset kata sandi baru |
| 21 | `/two-factor-challenge` | `two-factor.login` | `Fortify / resources/views/auth/two-factor-challenge.blade.php`| Guest (Publik) | Verifikasi 2FA TOTP & kode pemulihan darurat |
| 22 | `/register` | `register` | Redirect ke `/login` (SSO Pekanbaru terpusat) | Guest (Publik) | Kebijakan registrasi terpusat via SSO Pemko Pekanbaru |

---

## 2. PEMETAAN BLADE VIEW & LIVEWIRE COMPONENT

### A. View Halaman Portal Publik
1. `resources/views/paten/public/home.blade.php` (Livewire: `HomePage`)
2. `resources/views/paten/public/services.blade.php` (Livewire: `ServiceCatalogPage`)
3. `resources/views/paten/public/news.blade.php` (Livewire: `NewsIndexPage`)
4. `resources/views/paten/public/news-detail.blade.php` (Livewire: `NewsDetailPage`)
5. `resources/views/paten/public/faq.blade.php` (Livewire: `FaqPage`)
6. `resources/views/paten/public/track.blade.php` (Livewire: `QuickTrackerPage`)
7. `resources/views/paten/public/complaint.blade.php` (Livewire: `PublicComplaintPage`)
8. `resources/views/paten/public/qr-verification.blade.php` (Controller: `QrVerificationController`)

### B. View Layanan Mandiri Warga (Citizen Portal)
1. `resources/views/paten/citizen/submission-wizard.blade.php` (Livewire: `SubmissionWizardPage`)
2. `resources/views/paten/citizen/request-history.blade.php` (Livewire: `RequestHistoryPage`)
3. `resources/views/livewire/paten/applicant/pdp-privacy-center.blade.php` (Livewire: `PdpPrivacyCenter`)
4. `resources/views/livewire/public/profile.blade.php` (Livewire: `Profile`)

### C. View Autentikasi (Guest Area)
1. `resources/views/auth/login.blade.php`
2. `resources/views/auth/forgot-password.blade.php`
3. `resources/views/auth/reset-password.blade.php`
4. `resources/views/auth/two-factor-challenge.blade.php`
5. `resources/views/auth/verify-email.blade.php`
6. `resources/views/auth/confirm-password.blade.php`
7. `resources/views/auth/register.blade.php`

---

## 3. LAYOUT UTAMA PUBLIK & GUEST

| File Layout | Deskripsi & Stack | Area Penggunaan |
|---|---|---|
| `resources/views/layouts/public.blade.php` | Layout utama portal publik e-Surat PATEN. Memuat Bootstrap 5, Tailwind utilities, FontAwesome, Alpine.js, Lenis, desktop header bar, compact mobile topbar, drawer navigasi, floating theme switcher, mobile bottom nav 5 slot, dan modal detail layanan. | Seluruh rute publik (`/`, `/layanan`, `/berita`, `/faq`, `/lacak`, `/pengaduan`, `/pengajuan`, `/riwayat-pengajuan`, `/privasi-data`). |
| `resources/views/layouts/guest.blade.php` | Wrapper autentikasi Jetstream/Fortify. Mendukung sinkronisasi tema (`data-public-theme`), banner split promo, dan layout kartu auth. | Halaman autentikasi (`/login`, `/forgot-password`, `/reset-password`, dll). |
| `resources/views/layouts/base-user.blade.php` | Layout warisan berbasis Vuexy (hanya diakses via component wrapper lama, bukan rute utama). | Deprecated / fallback. |

---

## 4. HEADER, NAVBAR, FOOTER & NAVIGASI MOBILE

### A. Desktop Header (`resources/views/layouts/public.blade.php` baris 463–860)
- **Komponen:** Brand logo e-Surat PATEN Kota Pekanbaru, navigasi menu 6 item (Beranda, Layanan, Pengajuan, Riwayat Pengajuan, Berita, FAQ).
- **Aksi Cepat:** Theme Switcher Dropdown (Biru SuperApp vs Hijau Emerald dengan swatch warna & check icon) dan tombol Masuk/Profil Akun Warga.
- **Masalah Visual Eksisting:** Menu bar masih menggunakan kelas `.header-layout3` warisan template lama dengan styling inline `!important`, height yang agak tebal (72px+), dan hover state yang belum sepenuhnya terintegrasi dengan CSS Variables dinamis pada kedua tema.

### B. Mobile Topbar & Offcanvas Drawer (`public.blade.php` baris 442–458 & 960–1046)
- **Topbar Ringkas:** Logo e-Surat, tombol pintas Lacak Surat, dan pemicu drawer hamburger.
- **Bottom Sheet Drawer (Alpine.js):** Menu navigasi berbasis client-side tanpa reload server (`mobileNavigationDrawer()`), memuat pintasan Berita, FAQ, Lacak, Pengaduan, pemilih tema, serta status akun warga / tombol login.

### C. Mobile Bottom Navigation (`public.blade.php` baris 923–958)
- Memiliki 5 slot tetap sesuai standar Super App:
  1. Slot 1 (Kiri): `Beranda` (`fal fa-home`)
  2. Slot 2: `Layanan` (`fal fa-file-alt`)
  3. Slot 3 (Tengah - Floating CTA): `+ Pengajuan` (`fas fa-plus` di dalam `.floating-cta-circle`)
  4. Slot 4: `Riwayat` (`fal fa-clock` + notifikasi titik oranye jika ada permohonan `NEEDS_REVISION`)
  5. Slot 5 (Kanan): `Menu & FAQ` (`fal fa-bars` memicu `$dispatch('open-mobile-drawer')`)
- Memiliki padding aman `pb-24` pada `<main class="public-main-content">` agar konten tidak tertutup bar bawah.

### D. Footer Publik (`resources/views/partials/public/footer.blade.php`)
- **Struktur 4 Kolom:**
  1. Identitas Brand Pemko Pekanbaru, deskripsi PATEN Rp0, WhatsApp & Email resmi.
  2. OPD Pembina (Bagian Tata Pemerintahan Setda) & Pengembang (Diskominfotiksan Kota Pekanbaru).
  3. Tautan Layanan & Akses Warga.
  4. Statistik Akses Portal Real-Time & Jam Layanan Loket Tatap Muka Kelurahan/Kecamatan.
- **Modal Terkait:** `partials/public/developer-modal.blade.php` untuk menampilkan profil resmi Diskominfotiksan.

---

## 5. SEKSI & KOMPONEN REUSABLE

Komponen reusable utama yang digunakan di berbagai halaman:

1. `<x-paten.public.service-card :service="$service" />`
   - Kartu standar layanan 40 surat. Memuat nomor surat `#01–#40`, badge kewenangan (Kelurahan, Kecamatan, Berjenjang), badge Rp0 Gratis, estimasi SLA, dan tombol pemicu modal syarat Alpine.js.
2. `<x-paten.public.service-detail-modal />`
   - Modal detail standar pelayanan tanpa server round-trip. Memuat 4 tab (Persyaratan Dokumen, Alur Online 10 Langkah, Alur Offline 4 Loket, Kebijakan Hukum & SE Walikota).
3. `<x-paten.public.request-status-card :request="$requestData" />`
   - Kartu status hasil pelacakan nomor registrasi surat dengan timeline verifikasi.
4. `<x-paten.public.news-card :article="$article" />`
   - Kartu berita/artikel dengan tag kategori, tanggal rilis, cuplikan isi, dan gambar cover.
5. `<x-paten.public.faq-accordion :faq="$faq" />`
   - Akordion tanya jawab instan berbasis Alpine.js (`x-data="{ open: false }"`).
6. `<x-paten.public.emergency-banner :declaration="$emergency" />`
   - Banner kondisional saat ada penetapan Tanggap Darurat Bencana (Pasal 36) yang memperpanjang SLA.

---

## 6. FITUR INTERAKTIF & REACTIVITY BOUNDARY

Aplikasi menerapkan pemisahan ketat antara interaksi client-side dan server-side:

- **Client-Side (Alpine.js & Vanilla JS):**
  - Theme switching instan tanpa reload browser (`setPublicTheme('blue'|'green')`).
  - Modal detail standar pelayanan (`serviceDetailModal()` via CustomEvent `open-service-modal`).
  - Bottom sheet navigation drawer mobile (`mobileNavigationDrawer()`).
  - Akordion FAQ expand/collapse (`faqAccordion()`).
  - Copy to clipboard (`copyClipboardHelper()`).
  - Tabs lokal pada modal dan formulir pencarian hero.
- **Server-Side (Livewire 4):**
  - Pencarian katalog dengan debounce: `wire:model.live.debounce.300ms="search"`.
  - Filter kategori bidang A–F: `wire:click="setCategory('A')"`.
  - Form Wizard pengajuan mandiri: multi-step state, validasi NIK/KK, kalkulasi batas penghasilan, dan submit berkas.
  - Form pengaduan masyarakat: pendaftaran tiket pengaduan unik dan submit rating SKM.
  - Lacak progres surat: query nomor registrasi `REG-YYYYMM-XXXX`.

---

## 7. SISTEM DUA TEMA EKSISTING

### Mekanisme Saat Ini:
1. **Penyimpanan:** `localStorage.getItem('public_theme') || 'blue'`.
2. **Inisialisasi Head:** Skrip `@nonce` di awal `<head>` layout langsung menyuntikkan `data-public-theme="blue"` atau `data-public-theme="green"` pada `document.documentElement` untuk mencegah flash/FOUC.
3. **Mekanisme Switcher:**
   ```javascript
   function setPublicTheme(theme) {
       localStorage.setItem('public_theme', theme);
       applyPublicTheme(theme);
   }
   ```
4. **CSS Tokens:** Didefinisikan di `resources/css/custom-style-public.css` baris 166–207:
   - `[data-public-theme="green"]`: `--theme-color: #0c4a34`, `--theme-gradient: linear-gradient(135deg, #0c4a34, #15803d)`.
   - `[data-public-theme="blue"]`: `--theme-color: #0284c7`, `--theme-gradient: linear-gradient(135deg, #1d4ed8, #0284c7, #38bdf8)`.

### Evaluasi & Ruang Peningkatan UI/UX:
- Saat ini beberapa komponen hero, badge, dan kartu masih menggunakan kelas warna Tailwind statis (seperti `bg-emerald-700`, `text-emerald-300`, `from-sky-950`) yang membuat tema Biru SuperApp dan Hijau Emerald belum sepenuhnya simetris dan dinamis di seluruh section.
- Desain sistem token perlu diperluas dengan CSS Variables semantik (`--theme-primary`, `--theme-primary-hover`, `--theme-primary-soft`, `--theme-surface`, `--theme-accent`, dll.) sehingga setiap elemen berubah secara harmonis dan elegan saat tema ditukar.

---

## 8. RESPONSIVE BREAKPOINT & PERILAKU MOBILE

- **Breakpoints Target:**
  - Mobile Small: 360px – 390px (iPhone SE, Galaxy S, iPhone 14/15)
  - Mobile Medium/Large: 414px – 480px
  - Tablet: 768px (iPad Mini/Air)
  - Laptop / Small Desktop: 1024px – 1366px
  - Desktop: 1440px
  - Large Screen: 1920px
- **Perilaku Khusus Mobile:**
  - Zero Horizontal Scroll: Diatur via strict containment pada `html` & `body`.
  - Double Bottom Bar Elimination: `mobile-bottom-nav` menempel ke dasar fisik dengan safe-area inset `env(safe-area-inset-bottom, 0)`.
  - Floating Action Button (+ Pengajuan) terpusat di Slot 3 dengan elevasi -18px.
  - Kompensasi padding konten: `main.public-main-content` memiliki `pb-24` di layar `< 992px`.

---

## 9. ASSET, ICON, FONT & LIBRARY FRONTEND

1. **Font Family:**
   - Primary Sans: `Inter` (Google Fonts, weights 300..900)
   - Display & Heading: `Outfit` (Google Fonts, weights 400..900)
2. **Iconography:**
   - FontAwesome 6 Pro/Free (`fas`, `fal`, `far`, `fab`) via `front-assets/css/fontawesome.min.css`.
3. **Library Utama:**
   - Bootstrap 5 (`front-assets/css/bootstrap.min.css` & `bootstrap.min.js`)
   - Alpine.js (terbundel via Vite)
   - Lenis Smooth Scroll (`front-assets/js/lenis.min.js`)
   - Select2 4.x (`front-assets/js/vendor/select2.min.js`)
   - MapLibre GL (`front-assets/js/vendor/maplibre-gl.js`)
   - SweetAlert2 (`cdn.jsdelivr.net/npm/sweetalert2@11`)

---

## 10. HUBUNGAN HALAMAN PUBLIK DENGAN BACKEND

1. **Katalog & Regulasi (PatenServiceCatalog, PatenServiceCategory):**
   - 40 jenis layanan dalam 6 bidang (A. Sosial, B. Kependudukan, C. Nikah, D. Usaha Mikro, E. Pertanahan, F. Rekomendasi).
   - Larangan mutlak SKGR & SKT baru sesuai SE Walikota Pekanbaru (Lampiran I hlm. 136).
2. **Permohonan Surat Mandiri (PatenLetterRequest & DynamicFormPatenBridge):**
   - Terhubung ke Dynamic Form Engine via JSONB data fields, validasi batas penghasilan SKTM (Ps. 7-8), validasi masa domisili 6 bulan (Ps. 10), dan cooldown 30 hari.
3. **Penerbitan Dokumen Resmi & TTE (PatenGeneratedDocument):**
   - Dokumen PDF ber-TTE BSrE, nomor surat dinas otomatis, dan verifikasi real-time via QR token publik.
4. **Pengaduan & Evaluasi Layanan (PatenPublicComplaint & PatenSatisfactionSurvey):**
   - SLA penanganan 5/10/15 hari kerja, perlindungan kerahasiaan pelapor (Ps. 70), dan pelacakan tiket pengaduan publik.
5. **Kepatuhan Privasi Data Pribadi (PatenPdpRequest):**
   - Pemenuhan 5 hak subjek data sesuai Pasal 49 dan UU No. 27/2022.

---

## 11. DAFTAR MASALAH UI/UX & KESEMPATAN REDESIGN TOTAL

1. **Visual Depth & Whitespace:**
   - Hero section saat ini terasa cukup padat dan menggunakan pola carding yang agak repetitif. Perlu dibuat lebih lapang, editorial, dan berwibawa layaknya portal digital kepresidenan / super app modern.
2. **Dual-Theme Harmonization:**
   - Beberapa komponen masih mengikat warna hijau/emerald secara statis di template Blade, sehingga saat beralih ke *Theme A (Biru SuperApp)*, beberapa aksen masih terlihat hijau. Redesign wajib menggunakan design tokens CSS variables murni yang merespons `[data-public-theme="blue"]` dan `[data-public-theme="green"]` secara menyeluruh.
3. **Navigasi & Topbar:**
   - Header bar desktop perlu dibuat lebih sleek, transparan saat di puncak (glassmorphism), dan memiliki visual anchor yang mewah untuk logo resmi Kota Pekanbaru dan e-Surat PATEN.
4. **Cards & Badges:**
   - Kartu layanan perlu variasi visual hierarchy yang lebih kuat: nomor layanan `#01`–`#40` dengan typography monospaced premium, badge kewenangan yang elegan, dan indikator SLA yang menonjol.
5. **Autentikasi & Halaman Warga:**
   - Halaman login, reset password, dan profile warga perlu disatukan ke dalam design language yang identik dengan portal publik, bersih, modern, dan memberikan rasa aman (trustworthy civic aesthetic).

Audit menyeluruh telah selesai. Seluruh temuan ini menjadi landasan arsitektur untuk Phase 2 (Design Foundation) dan implementasi redesign total.

