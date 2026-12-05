# Standar Pengodean & Desain UI (Coding Standards)

Dokumen ini memuat pedoman teknis yang wajib diikuti oleh seluruh kontributor dan pengembang pada **ProjectStarter**.

---

## 1. Standar Kode PHP

- Mengikuti standar **PSR-12** (Extended Coding Style).
- Gunakan deklarasi tipe data eksplisit pada parameter fungsi dan return type:
  ```php
  public function verifyAccess(User $user, string $resource): bool
  {
      return true;
  }
  ```
- Selalu gunakan kurung kurawal `{}` pada struktur kendali (if, else, while, for), termasuk untuk blok satu baris.
- Gunakan *PHP 8 constructor property promotion* untuk dependensi kelas:
  ```php
  public function __construct(
      public readonly AuthorizationService $authorization,
      public readonly NotificationService $notifications,
  ) {}
  ```
- Selalu jalankan pemformat kode Laravel Pint sebelum melakukan commit:
  ```bash
  vendor/bin/pint --dirty --format agent
  ```

---

## 2. Protokol Verifikasi Dual-Theme (Dark & Light Mode)

Setiap komponen UI baru atau pembaruan tampilan wajib kompatibel 100% pada mode terang (*Light Mode*) dan mode gelap (*Dark Mode*):
- Dilarang keras menggunakan background warna putih/terang statis (`#ffffff`, `#f8fafc`, `bg-white`) tanpa penanganan tema gelap.
- Gunakan selalu **5 Quad-Ancestor Selectors** saat menambahkan aturan CSS tema gelap kustom:
  ```css
  .dark-mode .custom-card,
  [data-theme="dark"] .custom-card,
  [data-bs-theme="dark"] .custom-card,
  html.dark-mode .custom-card,
  body.dark-mode .custom-card {
      background-color: #1e293b !important;
      color: #f1f5f9 !important;
      border-color: #334155 !important;
  }
  ```

---

## 3. Komponen UI Reusable

- Gunakan komponen `<x-custom.badge.live-status>` untuk menampilkan status dengan indikator dot agar titik (*indicator dot*) selalu presisi di tengah-tengah secara vertikal dan horizontal.
- Gunakan `<x-custom.button>` untuk seluruh aksi utama dan sekunder dengan penanganan status loading (`wire:loading`).
- Gunakan `<x-input-error>` untuk menampilkan pesan kesalahan validasi secara otomatis dari default maupun named error bag.

---

## 4. Pengujian Otomatis (Automated Testing)

- Tulis pengujian fitur (*Feature Tests*) untuk setiap perubahan logika bisnis atau rute endpoint baru.
- Jalankan test suite secara lokal dan pastikan seluruh pengujian lulus:
  ```bash
  php artisan test --compact
  ```

