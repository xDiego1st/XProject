# Menu & Navigation Consolidation Proposal

> **Modul**: Unified Audit & User Activity Management  
> **Tujuan**: Menata ulang struktur navigasi sidebar, breadcrumb, dan rute aplikasi agar bersih, tidak redundan, dan mudah dipahami oleh administrator.

---

## 1. Analisis Struktur Menu Saat Ini vs Masalah yang Muncul

Pada konfigurasi sidebar existing (`config/sidebar.php`), menu yang berkaitan dengan audit dan keamanan tersebar di 3 lokasi:

```
Aplikasi PATEN Sidebar Existing:
├── 5. AKSES & PENGGUNA
│   ├── Management Pengguna          --> /data/user/{role}/list (Detail User: /system/users/detail/{id})
│   └── IAM CENTER
│       ├── Pengaturan Akses Role
│       ├── Akses Pengguna & Override
│       ├── Katalog Izin (Permissions)
│       ├── Access Simulator
│       ├── Feature Flags
│       ├── Audit Log IAM            --> /system/iam/audit-logs (Fokus hak akses)
│       └── Pengaturan Keamanan IAM
│
└── 6. PUSAT SISTEM & INFRASTRUKTUR
    └── System Center
        ├── System Overview
        ├── Queue Monitor
        ├── Scheduler Monitor
        ├── Notification Center
        ├── Database Monitor
        ├── Backup Center
        ├── Storage Center
        ├── Security Center          --> /system/security-center (Threats, IP, Sessions, Login Logs)
        ├── Pusat Audit Trail        --> /system/advanced-audit-trail (CRUD mutations & IAM tab)
        ├── Visitor & Devices        --> /system/visitor-device-center (Web visits)
        └── Access Key Management
```

### Masalah Navigasi Existing:
1. **Istilah yang Mirip Namun Tersebar**:
   - `Audit Log IAM` berada di bawah menu IAM CENTER.
   - `Pusat Audit Trail` berada di dalam submenu System Center.
   - `Security Center` berada di dalam submenu System Center, memiliki tab login logs yang tumpang tindih.
   - Rute `system/paten/audit-trail` (PATEN Audit Log) sama sekali tidak memiliki tautan di sidebar ("orphan route").
2. **Ketiadaan Rumah untuk Fitur Baru (User Activity Log)**:
   - Jika `User Activity Log` ditambahkan begitu saja sebagai menu baru yang lepas di sidebar, daftar menu akan semakin panjang dan membingungkan pengguna.

---

## 2. Tiga Opsi Konsolidasi Menu

### Opsi A — Unified Audit Center (Satu Menu Induk Mandiri)
- Membuat section atau grup baru di sidebar bernama **"Pusat Audit & Rekam Jejak"** dengan submenu:
  1. Log Aktivitas Pengguna (`/system/audit/user-activity`)
  2. Audit Perubahan Data Sistem (`/system/advanced-audit-trail`)
  3. Audit Keamanan & Akses IAM (`/system/iam/audit-logs`)
  4. Audit Kepatuhan PATEN e-Surat (`/system/paten/audit-trail`)
- **Evaluasi**: Sangat rapi untuk tata kelola enterprise, namun merombak struktur level 1 sidebar yang sudah diatur di `config/sidebar.php`.

### Opsi B — Pemisahan Penuh Berdasarkan Domain Eksklusif
- Membiarkan menu terpecah-pecah tanpa saling terhubung:
  - User Activity ditaruh di bawah "Akses & Pengguna".
  - Audit Trail ditaruh di "System Center".
  - Security tetap di "System Center".
- **Evaluasi**: Tidak ramah pengguna, berisiko mengulangi masalah kebingungan pengguna (cognitive overload) yang dialami sebelumnya.

### Opsi C — Hybrid Harmonized Navigation (REKOMENDASI TERBAIK)
- **Prinsip Utama**:
  1. Menjadikan **Pusat Audit Trail** di `System Center` sebagai **Pusat Rekam Jejak Terpadu (Single Unified Audit Hub)** yang memiliki tab navigasi mulus:
     - **Tab 1: Log Aktivitas Pengguna (User Activity)** — *Fitur Baru*
     - **Tab 2: Log Perubahan Data (Data Mutation Trail)** — *Advanced Audit Log*
     - **Tab 3: Log Keamanan IAM (IAM Security Trail)** — *IAM Audit Log*
     - **Tab 4: Kepatuhan PATEN (Perwako 2026 Trail)** — *Paten Audit Log*
     - **Tab 5: Verifikasi Kriptografis (Tamper-Proof Verification)**
  2. Menyediakan **Direct Submenu** di sidebar `System Center` bernama **"Log Aktivitas Pengguna"** (`/system/audit/user-activity`) agar Super Admin dapat langsung membukanya dalam 1 klik tanpa harus mencari-cari tab.
  3. Mempertahankan menu **"Audit Keamanan IAM"** di IAM CENTER dengan fokus domain hak akses, disertai *Header Callout Alert* yang menautkan langsung ke Pusat Audit Trail Sistem (mengikuti pola sukses Module 37).
  4. Menyediakan **Quick Access Tabs** di bagian atas setiap halaman audit (seperti banner tombol pada IAM Audit Log) agar administrator dapat berpindah antar jenis audit secara instan.
  5. Mengintegrasikan **User Activity Timeline** interaktif pada halaman Detail Pengguna (`/system/users/detail/{id}`) sebagai pengganti tab terpisah `table-user-login-history` dan `table-user-audit-trail`.

---

## 3. Rincian Struktur Menu Rekomendasi Final (Opsi C)

```
STRUKTUR MENU FINAL TERKONSOLIDASI
├── 5. AKSES & PENGGUNA
│   ├── Management Pengguna
│   │   └── Detail User (/system/users/detail/{id})
│   │       └── [TAB BARU] Jejak Aktivitas 360° (User Activity Timeline)
│   └── IAM CENTER
│       ├── Pengaturan Akses Role
│       ├── Akses Pengguna & Override
│       ├── Katalog Izin (Permissions)
│       ├── Access Simulator
│       ├── Feature Flags
│       ├── Audit Keamanan IAM         --> /system/iam/audit-logs (Fokus Tata Kelola Izin)
│       └── Pengaturan Keamanan IAM
│
└── 6. PUSAT SISTEM & INFRASTRUKTUR
    └── System Center
        ├── System Overview
        ├── Queue Monitor
        ├── Scheduler Monitor
        ├── Notification Center
        ├── Database Monitor
        ├── Backup Center
        ├── Storage Center
        ├── Security Center            --> /system/security-center (Threat Defense & Firewall)
        ├── Log Aktivitas Pengguna     --> /system/audit/user-activity [BARU]
        ├── Pusat Audit Trail          --> /system/advanced-audit-trail (Hub Terpadu Mutasi Data & Hash)
        ├── Visitor & Devices          --> /system/visitor-device-center
        └── Access Key Management
```

---

## 4. Matriks Rute & Pemetaan Permission

| Label Menu / Tampilan | Rute Bernama (Named Route) | Path URL | Permission Spatie | Komponen Livewire | Catatan Perubahan |
|---|---|---|---|---|---|
| **Log Aktivitas Pengguna** | `admin.system.user-activity.index` | `/system/audit/user-activity` | `audit.view`, `audit.user_activity` | `App\Livewire\System\Audit\UserActivityLogPage` | **Submenu Baru** di System Center |
| **Pusat Audit Trail** | `admin.system.audit-trail.index` | `/system/advanced-audit-trail` | `audit.view`, `menu.system_center` | `App\Livewire\System\AdvancedAuditTrail` | Tambahkan tab integrasi ke User Activity & Paten Audit |
| **Audit Keamanan IAM** | `admin.iam.audit-logs.index` | `/system/iam/audit-logs` | `iam.view`, `iam.manage` | `App\Livewire\System\Iam\IamAuditLogList` | Tetap dipertahankan (referensi UI utama) |
| **Security Center** | `admin.system.security.index` | `/system/security-center` | `menu.system_center`, Policy Security | `App\Livewire\System\SecurityCenter` | Refactor tab events (ancaman murni) & login logs |
| **Audit Kepatuhan PATEN** | `admin.paten.audit-trail` | `/system/paten/audit-trail` | `paten.archive.manage_jra`, `audit.view` | `App\Livewire\Paten\SecurityAuditTrailViewer` | Ditautkan dari Pusat Audit Trail |
| **Timeline Detail Pengguna** | `admin.users.show` | `/system/users/detail/{id}` | `users.view` | `App\Livewire\Page\System\User\PageUserDetail` | Menggantikan 2 sub-tabel terpisah dengan Timeline 360° |
