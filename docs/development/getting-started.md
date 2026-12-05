# Getting Started — Onboarding Cepat Developer Baru xProject

Selamat datang di **xProject (`ProjectStarter v2.1`)**. Dokumen ini dirancang agar developer baru dapat memahami struktur, konvensi, dan alur kerja repositori ini dalam waktu singkat tanpa tersesat di lapisan kompatibilitas legacy.

---

## 1. Peta Mental 5 Menit

1. **Di mana logika inti platform berada?**
   Di **`app/Platform/`** (11 subsistem: `Auth`, `Iam`, `Audit`, `Security`, `System`, `TaskQueue`, `Storage`, `Notification`, `Settings`, `Support`, `UI/Traits`). Jangan membangun ulang auth, RBAC, audit, backup, queue tracking, atau enkripsi — konsumsi layanan dari `app/Platform/`.
2. **Di mana fitur opsional bawaan berada?**
   Di **`app/Extensions/`** (**16 ekstensi** terdaftar di `config/platform.php:65-131`: `14` default-aktif termasuk `workflow`, `webhooks`, `document_generation`, `reporting` + `2` opt-in ketat `sso_oidc`, `ai_assistant`). Seluruhnya dikendalikan 2-lapis oleh `EXT_<KEY>_ENABLED` dan `iam_feature_flags`.
3. **Di mana saya menulis modul bisnis baru?**
   Di **`app/Modules/`** (saat ini kosong bersih). Lihat [Module Development Guide](module-development.md) untuk pola integrasi via `app/Platform/Contracts/`.
4. **Mengapa ada folder `app/Services/` dan `app/Models/`?**
   Sebagian adalah *compatibility shims* / proxy morph dari migrasi versi lama ke `app/Platform/`. Selalu impor kelas kanonis dari `App\Platform\*` untuk kode baru.
5. **Bagaimana UI Admin dibangun?**
   Livewire 4 (`csp_safe=true`) + Alpine.js + Bootstrap 5 (DashLite) + Tailwind utilities + pustaka komponen reusable `<x-custom.*>` di `resources/views/components/custom/` (termasuk `FormBuilderEditor` & SOP `ServiceStatusManager`).

---

## 2. Alur Baca yang Direkomendasikan (Hari Pertama)

| Urutan | Dokumen | Tujuan |
| :---: | :--- | :--- |
| 1 | [Local Setup & Provisioning](local-setup.md) | Menyiapkan PHP 8.5, Node 22, `.env`, DB, Vite, Queue worker, dan `platform:init` |
| 2 | [System Architecture](../architecture/system-architecture.md) | Memahami 4 lapisan platform dan posisi lapisan legacy |
| 3 | [Coding Conventions & UI Standards](coding-conventions.md) | Mematuhi standar PHP 8.5, Livewire 4, Dual-Theme, Pagination, Shimmer, dan CSP |
| 4 | [Master Feature Registry](../features/feature-inventory.md) | Mengecek fitur apa yang sudah ada (Implemented vs Partially Implemented vs Broken) |
| 5 | [Security Audit Findings](../security/audit-findings.md) | Mengetahui celah aktif (`P0`) agar tidak memperparah atau mengandalkan fitur yang sedang rusak |
| 6 | [Module Development Guide](module-development.md) | Membangun ekstensi/modul baru sesuai `PlatformExtensionContract` |

---

## 3. Aturan Keselamatan Wajib Saat Bekerja di Repositori Ini
- **Jangan pernah** mengubah atau mereset password akun pengguna/admin eksisting di database staging/produksi; gunakan `RefreshDatabase` / `DatabaseTransactions` dengan `User::factory()->create()` di test.
- **Jangan pernah** menjalankan `migrate:fresh`, `migrate:reset`, atau `db:wipe` terhadap database `.env` staging yang berisi data riil.
- **Perhatikan Seeder (`SystemBootstrapSeeder` vs `DemoSeeder`):** `DatabaseSeeder` telah membersihkan `queue:clear`/`storage:clear` dan memisahkan `SystemBootstrapSeeder` (data referensi aman untuk semua lingkungan, non-overwriting) dari `DemoSeeder` (otomatis dilewati pada `production` dan tidak pernah menimpa password eksisting). Jalankan seeder demo hanya di lingkungan lokal/testing.
- **Frontend bundling:** setelah mengubah `resources/css/` atau `resources/js/`, jalankan `npm run build` (atau `npm run dev`).
