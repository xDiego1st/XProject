# Architecture & Structural Review
## Project: SELARAS — Laravel 13 + Livewire 4

### 1. Deskripsi Ekosistem & Stack Teknologi

| Komponen | Spesifikasi / Paket | Catatan Arsitektur |
| :--- | :--- | :--- |
| **Framework Backend** | Laravel Framework 13.x | Arsitektur idiomatis Laravel dengan Route model binding dan Service Classes |
| **Reaktif Frontend** | Livewire 4.4.8 + Alpine.js | State management berbasis component, real-time validation, dynamic DOM diffing |
| **PHP Runtime** | PHP 8.5.12 (CLI) / 8.3 | Dukungan strict typing, union types, atribut class `#[\Livewire\Attributes\On]` |
| **Database** | PostgreSQL 16 (`db_lltt_pupr`) | Relational database dengan native JSONB payload support untuk form dinamis |
| **Otorisasi & Hak Akses** | Spatie Laravel-Permission | Role-Based Access Control (RBAC) dengan guard `web` & policy mapping |
| **Asset Pipeline** | Vite 4.4.11 + PostCSS + Tailwind | Bundling modern, multi-entrypoint styling, zero-latency HMR |
| **Broadcasting & Realtime** | Laravel Reverb + Event Broadcasting | Telemetri GPS armada dan update status pengajuan |

---

### 2. Evaluasi Arsitektur Per Lapisan (Layer-by-Layer)

#### A. Entry Point & Routing (`routes/web.php` & `routes/api.php`)
- **Struktur Web Route:** Terbagi ke dalam 6 seksi utama:
  1. *Public & Guest Routes:* Landing page, pencarian berita, katalog informasi layanan, verifikasi kode pendek.
  2. *Citizen Portal:* Superapp booking, riwayat pengajuan layanan warga, formulir survei dinamis.
  3. *Telemetry GPS:* Tracking update posisi armada dan polling koordinat real-time.
  4. *Citizen Profile:* Pengaturan akun warga.
  5. *IAM Authentication:* Login internal, Fortify 2FA, SSO Pemerintah Kota Pekanbaru (OAuth).
  6. *System & LLTT Operational:* Dashboard operator lapangan, dashboard pimpinan UPT PAL, manajemen armada, audit logs, queue, storage, dan pusat keamanan.
- **Temuan & Perbaikan Routing:**
  - Sebelumnya terdapat duplikasi endpoint GPS: `/lltt/tracking/update` (baris 171) dan `/tracking/update` (baris 281). Endpoint duplikat telah dibersihkan dan route kanonikal dilindungi middleware `auth`.
  - Route survei dinamis pada menu sidebar sebelumnya mengalami crash fatal saat basis data belum memiliki form aktif. Diperbaiki melalui pemisahan query filter yang aman pada [SidebarService.php](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Services/Sidebar/SidebarService.php).

#### B. Service & Business Logic Layer
- **Pemisahan Tanggung Jawab (Separation of Concerns):**
  - Logika bisnis LLTT (Layanan Lumpur Tinja Terjadwal) didelegasikan secara terstruktur ke service terdedikasi:
    - [LlttSecurityService.php](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Services/LlttSecurityService.php): Validasi kriptografi SHA-256 untuk file master QRIS pembayaran retribusi.
    - [LlttAutoApprovalService.php](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Services/LlttAutoApprovalService.php): Penanganan eskalasi otomatis pengajuan kedaluwarsa.
    - [SidebarService.php](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Services/Sidebar/SidebarService.php): Pengelompokan hierarki menu berdasarkan role dan status modul dinamis.
    - [AuditTrailService.php](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Services/System/AuditTrailService.php): Perekaman audit mutasi data sensitif.
  - Model `App\Models\System\AuditLog` yang sebelumnya hilang telah dibuat kembali secara idiomatis dengan relasi ke `User`.

#### C. Policy & Gate Architecture
- **Problem Teridentifikasi:**
  Policy sistem seperti `QueueMonitorPolicy`, `NotificationCenterPolicy`, `SchedulerMonitorPolicy`, `SecurityCenterPolicy`, dan `StoragePolicy` tidak terdaftar dalam property `$policies` di [AuthServiceProvider.php](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Providers/AuthServiceProvider.php). Hal ini menyebabkan hanya user `SUPER-ADMIN` yang dapat mengakses fitur tersebut (karena bypass `Gate::before`), sedangkan user dengan role resmi `ADMIN` mengalami `403 Forbidden` tak terduga.
- **Solusi Implementasi:**
  Mendaftarkan seluruh class policy internal sistem ke dalam `$policies` di `AuthServiceProvider.php`, mengembalikan kontrak RBAC sesuai desain arsitektur yang direncanakan.
