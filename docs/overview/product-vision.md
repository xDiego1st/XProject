# Product Vision — Enterprise Application Platform Foundation

## 1. Tujuan & Ruang Lingkup
Dokumen ini merumuskan visi produk **xProject** sebagai *Reusable Enterprise Application Platform / Modular Application Foundation* dan membandingkan secara objektif 11 karakteristik ideal platform dengan kondisi implementasi aktual.

---

## 2. Visi Produk

**xProject** diarahkan untuk menjadi fondasi aplikasi enterprise berbasis Laravel yang dapat langsung di-klon/di-provision (`scripts/create-project.sh` + `php artisan platform:init`) guna membangun beragam produk bisnis (portal layanan, ERP internal, manajemen operasional, sistem pelaporan, atau back-office instansi) tanpa menulis ulang kapabilitas infrastruktur lintas-domain.

### Prinsip Desain Target
1. **Core Stable, Business Pluggable:** Fondasi inti (`app/Platform/`) bersifat netral domain dan bebas ketergantungan ke atas (*Zero Upward Dependency*), sementara fitur opsional berada di `app/Extensions/` dan fitur bisnis aplikasi turunan dibangun terisolasi di `app/Modules/`.
2. **Secure by Default (Fail-Closed):** Setiap endpoint, berkas privat, aksi bulk, dan query diagnostik harus gagal secara tertutup (*fail-closed*), berorientasi prinsip *least privilege*, dan diaudit pada ledger tak dapat diubah (*append-only*).
3. **Production-Ready Operations Out of the Box:** Observabilitas kesehatan, database monitor lintas-RDBMS, backup terenkripsi + restore CLI aman, manajemen antrean asinkron (`Scheduler Task V.1.0`), serta kontrol mode pemeliharaan tersedia sejak hari pertama.
4. **Consistent Dual-Theme UI/UX:** Satu sistem komponen UI yang konsisten di Light Mode & Dark Mode (5 *Quad-Ancestor Selectors*), responsif mobile, dan memenuhi standar *App-Shell First* (`WithProgressiveDeferredLoad` + shimmer).

---

## 3. Evaluasi 11 Karakteristik Enterprise vs. Kondisi Aktual

| # | Karakteristik Target | Kondisi Aktual (Berbasis Bukti Kode) | Penilaian Singkat |
| :---: | :--- | :--- | :--- |
| 1 | **Modular Monolith Architecture** | Struktur 4 lapis (`Platform`, `Contracts`, `Extensions`, `Modules`) dan 16 kontrak IoC telah dibangun; `app/Platform/*` memiliki **0** import ke `app/Extensions/*`, namun masih ada 50+ *compatibility shims* dan beberapa import balik ke `App\Services\*`, `App\Models\DinamisForm\FormAnswer`, dan `App\Jobs\*`. | **Tercapai Sebagian** |
| 2 | **Reusable Application Foundation** | Provisioning CLI (`create-project.sh`, `platform:init`), 2-tier extension toggle, dan migrasi baseline bersih sudah tersedia. Terhambat oleh residu legacy (AMANBG/SIDAK/Mapku, `data-warga-pku` di `FormSeeder`, `*.pekanbaru.go.id` di `fix-perms-laravel.sh`). | **Tercapai Sebagian** |
| 3 | **Centralized Administration** | System Management Center, IAM Center (14 halaman), Security Center, Storage Center, Cloud Storage, Database Monitor, Queue/Scheduler Monitor, Backup Center, dan Unified Audit Explorer tersedia terpusat. | **Kuat (Perlu Stabilisasi)** |
| 4 | **Modular Feature Organization** | 10 ekstensi terdaftar mengikuti `PlatformExtensionContract`; namun `workflow` masih phantom, `service_catalog` terikat erat ke `dynamic_forms`, dan `short_urls` belum punya UI admin. | **Tercapai Sebagian** |
| 5 | **Consistent UI/UX System** | Komponen `<x-custom.*>` (table, tabs, badges, shimmers, pagination, modals) sudah sangat diadopsi, tetapi terbebani bundling ganda **DashLite + Trezo** (1,7 MB `vendor.css`), 29 skrip JS unbundled (5,3 MB), dan 11.710 baris inline `<style>`/`<script>` di Blade. | **Perlu Rasionalisasi** |
| 6 | **Scalable Application Architecture** | Sudah mengadopsi queue multi-prioritas, streaming import/export (`O(1)` RAM), Redis `SCAN`, dan partisi audit PG; namun terganjal OOM di `StorageFilesystemBridge`/`AuditArchiveService`/`StorageService`, `WithBulkAction::pluck()`, `wire:poll.15s` global, dan ketiadaan auto-partisi bulanan PG. | **Perlu Perbaikan Terarah** |
| 7 | **Secure Authentication & Authorization** | Arsitektur desain sangat kuat (AES-256-GCM, HMAC audit chain, Sudo Mode, `UrlSafetyValidator`, `MediaPolicy`, `SchedulerAllowlistService`), namun implementasi aktual mengandung **12 celah Critical** (eskalasi privilege IAM/API, `WithSweetAlert::verifyPasswordAndCall`, SSRF `PageDinamisForm`, disk "private" di `storage/app/public`, CSP produksi patah). | **Kritis — Wajib Remediasi P0** |
| 8 | **Extensible Business Functionality** | `DynamicForms` (21 tipe field, versi skema, hybrid storage), `ImportExport` (adapter contract), `OrganizationScope` (`HasDataScope`), `DocumentNumbering`, `Campaigns`, dan `DigitalSignature` tersedia; `Workflow` belum terbangun. | **Tercapai Sebagian** |
| 9 | **Maintainable Codebase** | Adopsi `strict_types` 73,6% dan return types 90,1% cukup baik, tetapi terdapat 7 *God classes* >1.000 baris, 53 tabrakan nama class (50 shim + 4 duplikat asli), 14 model *orphan*, dan 247 blok `catch` sunyi. | **Sedang** |
| 10 | **Developer-Friendly Architecture** | Menyediakan `platform:init`, `create-project.sh`, `boost.json`, `.agents/skills`, 101 file test (~507 test); namun hanya 3 model punya Factory (~5%), `.env.example` kehilangan 187 variabel, tidak ada `.git`/CI/Docker/`pint.json`. | **Perlu Peningkatan** |
| 11 | **Production-Ready Operational Foundation** | Health probes `/up` & `/up/ready`, DB Monitor lintas-RDBMS, Backup AES-256 + restore CLI aman, dan Log Tail Viewer sangat solid; terhambat oleh bug CSP produksi, `trustProxies('*')`, `BackupDatabaseJob` salah nama queue, dan `DatabaseSeeder`/`UsersSeeder` tanpa guard produksi. | **Belum Siap Produksi Sebelum P0 Selesai** |

---

## 4. Dokumen Terkait
- [Project Overview](project-overview.md)
- [Architecture Maturity Assessment](../roadmap/current-state.md)
- [Feature Gap Analysis](../roadmap/feature-gap-analysis.md)
- [Product Evolution Roadmap](../roadmap/product-roadmap.md)
