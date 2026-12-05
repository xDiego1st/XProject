# Technology Stack Audit Inventory (Phase 1.2)

Dokumen ini merangkum hasil audit pemakaian dan kerentanan seluruh paket pada `composer.json` (**39 paket**: `27 require` + `12 require-dev`) dan `package.json` (**10 paket**: `2 dependencies` + `8 devDependencies`). Untuk tabel per-paket yang terperinci beserta lokasi file pemakaiannya, lihat [Technology Stack Reference](../overview/technology-stack.md).

---

## 1. Distribusi Penilaian Pemakaian Dependensi

| Kategori Assessment | Composer `require` (27) | Composer `require-dev` (12) | NPM (10) | Total (49) |
| :--- | :---: | :---: | :---: | :---: |
| **Active** | 16 | 7 | 7 | **30** |
| **Partially Used** | 3 (`spatie/image`, `image-optimizer`, `shetabit/visitor`) | 1 (`laravel-ide-helper` stale) | 1 (`@tailwindcss/typography`) | **5** |
| **Legacy** | 3 (`laravel-mapku`, `laravel-fpdf`, `milon/barcode`) | 1 (`laravel-ignition` unclear/legacy) | 0 | **4** |
| **Unclear** | 0 | 1 (`laravel/pint` CLI-only tanpa `pint.json`) | 0 | **1** |
| **Unused Candidate** | 5 (`no-captcha`, `laravel-dompdf`, `laravolt/avatar`, `phpword`, `terbilang`) | 2 (`deployer`, `sail`) | 2 (`axios`, `@tailwindcss/forms`) | **9** |

---

## 2. Ringkasan Kerentanan Dependensi Terverifikasi

### A. PHP (`composer audit --locked`)
- **Total:** **10 paket rentan**, **43 advisories**, **0 abandoned packages**.
- **Paket Terdampak Utama:**
  - `laravel/framework` (`v13.39.0`): **17 advisories** (`1 High` `CVE-2026-142610`, `14 Medium`, `2 Low`) -> upgrade ke `>= 13.44.1`.
  - `symfony/serializer`: **5 advisories** (termasuk `1 High` `CVE-2026-118515`).
  - `symfony/http-foundation` (5), `symfony/routing` (3), `symfony/http-kernel` (2), `symfony/mailer` (2), `symfony/mime` (1), `symfony/yaml` (1).
  - `web-auth/webauthn-lib` (6 advisories, transitif) & `phpunit/phpunit` `13.4.3` (`1 Medium` `CVE-2026-119193`).

### B. JavaScript (`npm audit --json`)
- **Total:** **19 paket rentan** (`1 Critical`, `11 High`, `7 Moderate`).
- **Critical (1):** `form-data` (transitif).
- **Direct Dependencies Rentan:** `vite` (`4.4.11` EOL — **High**), `axios` (`1.5.1` unused — **High**), `postcss` (`8.4.31` — **High**), `@tailwindcss/typography` (**Moderate**).

---

## 3. Temuan Kebersihan Manifest
- `composer.json:106` mem-pin `"platform": {"php": "8.4.999"}` sementara runtime aktual adalah PHP `8.5.13`.
- `fakerphp/faker` berada di `require` produksi (dipakai oleh `DynamicFormAutoFillService` yang hanya berjalan di `local`).
- `config/laravel-toaster-magic.php:15` menyetel `'livewire_version' => 'v3'` padahal Livewire terpasang `v4.4.8`.
- `vendor/xdiego1st/laravel-mapku` & `vendor/xdiego1st/wa-integration` secara otomatis mendaftarkan **41 route aktif** tanpa perlindungan IAM.

---

## 4. Dokumen Terkait
- [Technology Stack Detailed Tables](../overview/technology-stack.md)
- [Security Audit Findings](../security/audit-findings.md)
- [Technical Debt Register](../quality/technical-debt.md)
