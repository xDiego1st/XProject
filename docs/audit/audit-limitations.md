# Audit Scope Boundaries & Limitations (Phase 18 & 19)

Demi transparansi penuh dan integritas analisis, dokumen ini mencatat seluruh keterbatasan akses, lingkungan, dan jenis pengujian yang **tidak dapat atau sengaja tidak dijalankan** selama audit *read-only* **xProject**.

---

## 1. Daftar Keterbatasan Audit

| # | Keterbatasan | Penyebab Faktual | Dampak pada Hasil Audit | Mitigasi / Cara Verifikasi Lanjutan |
| :---: | :--- | :--- | :--- | :--- |
| 1 | **Tidak Ada Repositori Git (`.git` Tidak Ditemukan)** | Direktori workspace `/Users/rasyidabdulhalim/Herd/XProject` bukan repositori Git aktif. | Branch aktif, commit hash, *git blame*, sejarah evolusi commit, dan *dirty working tree* tidak dapat ditarik. | Baseline dikunci lewat manifest checksum `SHA-256` seluruh 3.189 file di luar `docs/`; seluruh file lama diarsipkan tanpa dihapus (*Zero-Deletion*). |
| 2 | **Tidak Ada Eksekusi `php artisan test` (PHPUnit)** | Sesuai Phase 0.1 & 7.3 (dilarang menjalankan suite bila berisiko mengubah environment), inspeksi statis menemukan **7 file test yang menulis berkas sementara ke direktori `storage/` riil workspace** (termasuk symlink sementara ke `.env` dalam `try/finally`). | Status *pass/fail* aktual 507 test methods tidak diverifikasi secara dinamis saat ini (`.phpunit.result.cache` & `test-results/.last-run.json` tidak dijadikan sumber kebenaran). | Refactor 7 test agar memakai `Storage::fake()` / `sys_get_temp_dir()`, lalu jalankan `php artisan test --do-not-cache-result` pada CI. |
| 3 | **Tidak Ada Akses ke Database / Server Produksi atau Staging** | Aturan mutlak Phase 0.1 melarang menyentuh DB/server produksi maupun menjalankan migrasi/seeder. | Query execution plan (`EXPLAIN ANALYZE`) pada data riil, ukuran partisi aktual, lock contention `RecordAuditEventJob` pada beban tinggi, dan indeks PostgreSQL produksi tidak dapat diukur secara empiris. | Semua risiko performa yang butuh data riil dipisahkan tegas pada bagian *"Potensi Risiko yang Memerlukan Profiling Runtime"* di [Performance Audit](../quality/performance-audit.md). |
| 4 | **Tidak Ada Eksploitasi Aktif / Browser E2E Live** | Aturan Phase 6 melarang eksploitasi aktif / penetration testing tanpa persetujuan. | Konflik CSP produksi (`SEC-C12`) dan perilaku runtime 55 inline `on*` handlers diverifikasi secara statis penuh dari kode middleware, config, dan Blade — memerlukan verifikasi browser aktual pada build `APP_ENV=production`. | Tambahkan uji Playwright/Dusk E2E dengan `APP_ENV=production` dan `CSP_ENABLED=true`. |
| 5 | **Tidak Ada Modifikasi File di Luar `docs/`** | Aturan mutlak Phase 0.1. | Referensi usang pada `AGENTS.md` (aturan SIDAK `regional-tagging-target`) dan ketidaksinkronan `README.md` (`11` vs `10` ekstensi `workflow`) **tidak diubah**, hanya dicatat sebagai temuan audit. | Perbarui `README.md` & `AGENTS.md` saat sprint remediasi P0/P1. |
| 6 | **11 Screenshot Lama di `docs/assets/screenshots/` Tidak Diregenerasi** | Audit read-only tanpa menjalankan server browser/seed akun demo. | Screenshot v2.0 bersih belum tersedia; 11 screenshot lama SELARAS dipertahankan di `docs/assets/screenshots/` namun **tidak ditautkan** pada dokumentasi baru agar tidak menyesatkan. | Tangkap ulang screenshot dari instalasi bersih xProject v2.0 setelah Stage 1/2 selesai. |

---

## 2. Apa yang 100% Terverifikasi Secara Faktual
- Inspeksi statis **100% tanpa sampling** atas **580 file PHP di `app/`**, **7 file route**, **38 file config**, **16 migrasi**, **12 seeder**, **4 factory**, **270 Blade view**, **77 CSS/JS**, **101 file test**, `scripts/*`, dan **403 file `docs/` lama**.
- Verifikasi read-only live CLI: `php -v` (`8.5.13`), `php artisan --version` (`13.39.0`), `php artisan route:list --json` (`213` route), `php artisan schedule:list` (`10` task), `composer show --direct` (`39` paket), `composer audit --locked` (`43` advisories), dan `npm audit` (`19` advisories).

---

## 3. Dokumen Terkait
- [Final Executive Audit Report](audit-summary.md)
- [Documentation Validation Report](documentation-validation.md)
