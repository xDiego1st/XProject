# Getting Started — Onboarding Cepat Developer Baru xProject

Selamat datang di **xProject (`ProjectStarter v2.0`)**. Dokumen ini dirancang agar developer baru dapat memahami struktur, konvensi, dan alur kerja repositori ini dalam waktu singkat tanpa tersesat di lapisan kompatibilitas legacy.

---

## 1. Peta Mental 5 Menit

1. **Di mana logika inti platform berada?**
   Di **`app/Platform/`** (~125 file, 11 subsistem: `Auth`, `Iam`, `Audit`, `Security`, `System`, `TaskQueue`, `Storage`, `Notification`, `Settings`, `Support`, `UI/Traits`). Jangan membangun ulang auth, RBAC, audit, backup, queue tracking, atau enkripsi — konsumsi layanan dari `app/Platform/`.
2. **Di mana fitur opsional bawaan berada?**
   Di **`app/Extensions/`** (10 ekstensi aktif terdaftar di `config/platform.php:59-100`). Seluruhnya dikendalikan 2-lapis oleh `EXT_<KEY>_ENABLED` dan `iam_feature_flags`. *(Catatan penting: `workflow` belum dibangun meski masih disebut di `README.md` dan `scripts/`.)*
3. **Di mana saya menulis modul bisnis baru?**
   Di **`app/Modules/`** (saat ini kosong bersih). Lihat [Module Development Guide](module-development.md) untuk pola integrasi via `app/Platform/Contracts/`.
4. **Mengapa ada folder `app/Services/` dan `app/Models/Iam/`?**
   Sebagian besar adalah *compatibility shims* (50 file) dari migrasi versi lama ke `app/Platform/`. Selalu impor kelas kanonis dari `App\Platform\*` untuk kode baru.
5. **Bagaimana UI Admin dibangun?**
   Livewire 4 + Alpine.js + Bootstrap 5 (DashLite) + Tailwind utilities + pustaka komponen reusable `<x-custom.*>` di `resources/views/components/custom/`.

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
- **Perhatikan `DatabaseSeeder` & `UsersSeeder`:** keduanya belum memiliki guard `isProduction()` (`DatabaseSeeder` menjalankan `queue:clear` & `storage:clear`, `UsersSeeder` menanamkan password `'password'`). Jalankan hanya pada database lokal bersih!
- **Frontend bundling:** setelah mengubah `resources/css/` atau `resources/js/`, jalankan `npm run build` (atau `npm run dev`).
