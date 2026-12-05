# Module 37: Unifikasi & Rekayasa Ulang Audit Log (IAM) dan Audit Trail (System Center)

> **Status**: Approved & Implemented | **Priority**: P0 (Security, Governance & Audit Compliance)  
> **Target Roles**: `SUPER-ADMIN` (Full Unified Audit & Integrity Verification), `ADMIN` (IAM Officer / Scoped Audit)  
> **Author**: Antigravity Enterprise Architecture Team  
> **Tanggal Efektif**: Oktober 2026

---

## 1. Executive Summary & Pertanyaan Pengguna

### 1.1 Latar Belakang & Pertanyaan
Pada sistem SELARAS, administrator menemukan dua menu audit yang tampak serupa di dua lokasi berbeda:
1. **IAM Center** $\rightarrow$ **Audit Logs** (`/system/iam/audit-logs`)
2. **System Center** $\rightarrow$ **Audit Trail** (`/system/advanced-audit-trail`)

Pengguna mengajukan pertanyaan esensial:
> *"Pada IAM CENTER terdapat Audit logs, pada system center terdapat lagi Audit Trail, bukan kah itu hal yang sama? Atur kembali dan buatkan PRD-nya."*

### 1.2 Jawaban Arsitektural: Apakah Keduanya Hal yang Sama?
Secara prinsip tata kelola IT, **keduanya sama-sama mencatat jejak audit (*who did what, when, and from where*)**. Namun secara historis dan teknis di SELARAS, keduanya lahir dari modul terpisah dengan spesialisasi yang berbeda:

| Aspek | IAM Center: Audit Logs (`iam_audit_logs`) | System Center: Audit Trail (`advanced_audit_logs`) |
|---|---|---|
| **Modul Induk** | Modul 17 (Identity & Access Management) | Modul 10 & 16 (Advanced Audit Trail System Logs) |
| **Fokus Utama** | **Keamanan Akses & Tata Kelola Otorisasi** (Siapa membuat/mengubah role, izin akses, batasan data scope, override izin, toggle feature flag, persetujuan permohonan akses). | **Mutasi Data Entitas Sistem (Database CRUD)** (Siapa menambah/mengedit/menghapus record permohonan LLTT, pelanggan, armada, invoice, pengaturan sistem). |
| **Mekanisme Pemicu** | Manual trigger via service: `IamAuditLogger::log()`. | Otomatis via Eloquent Model Trait `Auditable` + Async Job `ProcessAuditLogJob`. |
| **Fitur Unggulan** | Metadata hak akses, target entitas otorisasi, tracking alasan perubahan izin. | **Smart JSON Diff Viewer (Before vs After)** dan **Cryptographic SHA-256 Hash Chaining (Tamper-Proofing)**. |

### 1.3 Masalah Nyata (Pain Points) yang Ditemukan
1. **Kebingungan Pengguna (Cognitive Confusion)**: Administrator yang ingin melacak insiden keamanan atau perubahan data harus menerka-nerka menu mana yang relevan.
2. **Fragmentasi Data Audit**: Tidak ada satu pintu terpadu (*Single Source of Truth*) di mana Super Admin dapat memantau seluruh riwayat perubahan sistem sekaligus.
3. **Inkonsistensi & Bug Teknis**: Komponen `IamAuditLogList.php` sebelumnya mengalami ketidaksinkronan nama kolom database (`user` vs `actor`, `action` vs `event_type`, `details` vs `description`), yang berisiko memunculkan runtime exception.
4. **Peluang Redundansi Menu**: Label menu di sidebar ("Audit Logs" vs "Audit Trail") terdengar sebagai sinonim belaka, tanpa diferensiasi konteks yang jelas bagi pengguna awam.

---

## 2. Visi & Arsitektur Reorganisasi (Unified Architecture)

Untuk menata kembali sistem audit agar bersih, intuitif, dan sesuai standar keamanan korporat/pemerintahan (ISO 27001 & UU PDP), kami menerapkan pola arsitektur **"Single Unified Audit Hub with Scoped Contexts"**:

```
                                  ┌───────────────────────────────────────────────┐
                                  │      SELARAS AUDIT & GOVERNANCE CENTER        │
                                  └──────────────────────┬────────────────────────┘
                                                         │
                         ┌───────────────────────────────┴───────────────────────────────┐
                         ▼                                                               ▼
        ┌───────────────────────────────────┐                         ┌──────────────────────────────────────┐
        │       SYSTEM CENTER (Global)      │                         │          IAM CENTER (Domain)         │
        │   "Pusat Rekam Jejak Sistem"      │                         │       "Audit Keamanan IAM"           │
        └────────────────┬──────────────────┘                         └──────────────────┬───────────────────┘
                         │                                                               │
                         │                                                               │
        ┌────────────────┴──────────────────┐                                            │
        │ 1. Tab Mutasi Data (Advanced Log) │                                            │
        │ 2. Tab Keamanan IAM (IAM Log)     │◀───────────────────────────────────────────┘
        │ 3. Tab Verifikasi Integritas Hash │       (Contextual IAM Stream + Quick Link)
        └───────────────────────────────────┘
```

### 2.1 Prinsip Penataan
1. **Single Source of Truth di System Center $\rightarrow$ Audit Trail**:
   - Menjadi **Pusat Rekam Jejak Terpadu (Unified Audit Hub)**.
   - Menyediakan navigasi Tab mulus:
     - **Tab 1: Log Perubahan Data (Data Mutation Trail)**: Menampilkan seluruh mutasi model database (Create, Update, Delete) dengan Smart Diff Viewer.
     - **Tab 2: Log Keamanan & Akses IAM (IAM Security Trail)**: Menampilkan seluruh aktivitas otoritas, peran, dan hak akses.
     - **Tab 3: Integritas Kriptografis (Tamper-Proof Verification)**: Menjalankan audit validasi integritas rantai SHA-256.
2. **Peran Kontekstual di IAM Center $\rightarrow$ Audit Keamanan IAM**:
   - Menu di IAM Center tetap dipertahankan namun **diperjelas label & deskripsinya** menjadi **"Audit Keamanan IAM"** (`Log Kebijakan & Hak Akses`).
   - Tampilan ini difokuskan khusus bagi petugas keamanan/IAM Officer untuk mengawasi privilege escalation, approval access request, dan override izin.
   - Dilengkapi **Callout Alert** yang memberikan informasi dan tautan langsung ke Pusat Audit Trail Sistem bagi administrator yang membutuhkan audit mutasi database umum.
3. **Penyelarasan Kode & Skema 100%**:
   - Memperbaiki komponen `IamAuditLogList.php` dan `iam-audit-log-list.blade.php` agar selaras sempurna dengan skema tabel `iam_audit_logs`.
   - Menambahkan Modal Detail Payload (nilai lama vs baru) pada log IAM sehingga tidak kalah informatif dibanding log model.

---

## 3. Matriks Komparasi Skema Basis Data

| Kolom Konseptual | `advanced_audit_logs` (System Center) | `iam_audit_logs` (IAM Center) | Keterangan Penyelarasan |
|---|---|---|---|
| **ID Aktor** | `user_id` (FK to `users.id`) | `actor_id` (FK to `users.id`) | Relasi `user()` vs `actor()` |
| **Nama Aktor** | `actor_name` (varchar 150) | `actor_name` (varchar 150) | Snapshot nama aktor saat aksi |
| **Peran Aktor** | `actor_role` (varchar 50) | `actor_role` (varchar 50) | Snapshot role aktor saat aksi |
| **Jenis Peristiwa** | `event_type` (`created`, `updated`, etc.) | `event_type` (`role.created`, `override_added`) | Format dotted namespace pada IAM |
| **Target Entitas** | `auditable_type` + `auditable_id` | `target_type` + `target_id` + `target_name` | Tipe entitas yang terdampak aksi |
| **Deskripsi** | - (diturunkan dari changed columns) | `description` (text naratif jelas) | Penjelasan human-readable |
| **Payload Perubahan** | `old_payload` & `new_payload` (JSONB) | `old_values` & `new_values` (JSONB) | Struktur data snapshot |
| **Daftar Kolom Ubah**| `changed_columns` (JSONB array) | Ditampung dalam `metadata` | Perbedaan kolom yang diedit |
| **Alamat IP & Agent**| `ip_address` & `user_agent` | `ip_address` & `user_agent` | Audit jejak jaringan klien |
| **Keamanan Rantai** | `hash_signature` (SHA-256 chained) | Mengikuti integritas tabel Postgres | Cryptographic proof |

---

## 4. Penataan Sidebar & Jalur Navigasi (Information Architecture)

### 4.1 IAM Center Sidebar (Reorganized)
Sebelum:
```php
[
    'label' => 'Audit Logs',
    'icon' => 'ni ni-list-check',
    'route' => 'admin.iam.audit-logs.index',
],
```
Sesudah:
```php
[
    'label' => 'Audit Keamanan IAM',
    'icon' => 'ni ni-shield-check',
    'route' => 'admin.iam.audit-logs.index',
    'desc' => 'Log Kebijakan & Hak Akses',
    'desc_color' => 'primary',
],
```

### 4.2 System Center Sidebar (Reorganized)
Sebelum:
```php
[
    'label' => 'Audit Trail',
    'icon' => 'ni ni-shield-star',
    'route' => 'admin.system.audit-trail.index',
    'desc' => 'Log Keamanan Lanjut',
    'desc_color' => 'success',
],
```
Sesudah:
```php
[
    'label' => 'Pusat Audit Trail',
    'icon' => 'ni ni-shield-star',
    'route' => 'admin.system.audit-trail.index',
    'desc' => 'Pusat Rekam Jejak Terpadu',
    'desc_color' => 'success',
],
```

---

## 5. Spesifikasi Komponen & Fitur

### 5.1 Komponen: `AdvancedAuditTrail` (System Center)
- **Multi-Tab Switcher**:
  - `tab = 'model'`: Menampilkan tabel `advanced_audit_logs` dengan pagination, filter per model/user/event, dan tombol "View Diff" (Smart Diff Modal).
  - `tab = 'iam'`: Menampilkan data aktivitas `iam_audit_logs` yang terintegrasi langsung di dalam Pusat Audit, lengkap dengan badge tipe event dan target entitas.
  - `tab = 'verify'`: Menjalankan verifikasi integritas hash SHA-256 (`AdvancedAuditTrailService::verifyLogs()`).
- **Support Query Parameter URL**: Pengguna dapat mengakses langsung via `route('admin.system.audit-trail.index', ['tab' => 'iam'])`.

### 5.2 Komponen: `IamAuditLogList` (IAM Center)
- **Refactoring Query**:
  - Menggunakan `IamAuditLog::with('actor')`.
  - Filter pencarian mencakup `actor_name`, `target_name`, `description`, `ip_address`, dan email aktor.
- **Tampilan Tabel Modern**:
  - Kolom Tanggal & Jam.
  - Kolom Aktor & Role (User avatar badge).
  - Kolom Event (Badge warna otomatis: hijau untuk `created/granted/approved`, merah untuk `deleted/revoked/rejected`, kuning untuk `updated/toggled`).
  - Kolom Target & Keterangan.
  - Kolom IP & Perangkat.
  - Tombol Aksi: "Lihat Detail" (Modal untuk melihat `old_values`, `new_values`, dan `metadata`).
- **Header Info Alert**:
  - Memberikan informasi domain scope: *"Halaman ini secara khusus mencatat riwayat otorisasi dan keamanan akses pengguna. Untuk memeriksa jejak mutasi database (CRUD entitas) secara menyeluruh, kunjungi Pusat Audit Trail Sistem."*

---

## 6. Rencana Implementasi & Migrasi

1. **Konfigurasi Sidebar (`config/sidebar.php`)**: Perjelas label dan deskripsi kedua modul audit agar tidak menimbulkan kerancuan istilah.
2. **Perbaikan Komponen IAM Audit Log (`app/Livewire/System/Iam/IamAuditLogList.php`)**:
   - Perbaiki pemanggilan relasi, filter, dan query search.
   - Tambahkan state modal detail perubahan nilai.
3. **Penyempurnaan Blade IAM Audit Log (`resources/views/livewire/system/iam/iam-audit-log-list.blade.php`)**:
   - Selaraskan seluruh variabel dengan atribut `iam_audit_logs`.
   - Tambahkan modal JSON payload inspector.
   - Tambahkan banner integrasi ke Pusat Audit Trail.
4. **Penyempurnaan Pusat Audit Trail (`app/Livewire/System/AdvancedAuditTrail.php` & Blade)**:
   - Tambahkan navigasi tab `model`, `iam`, dan `verify`.
   - Integrasikan tampilan log IAM ke dalam Pusat Audit Trail.
5. **Validasi & Verifikasi**:
   - Jalankan `php artisan test` / validasi komponen.
   - Verifikasi bahwa kedua halaman berjalan lancar tanpa error `undefined relationship` atau `column not found`.

---

## 7. Kesimpulan
Dengan penataan ulang ini:
1. **Pertanyaan pengguna terjawab secara tuntas**: Tidak ada lagi kerancuan mengapa ada "Audit Logs" dan "Audit Trail" yang terpisah. Keduanya kini terhubung dalam arsitektur yang harmonis: **Pusat Audit Trail Sistem** sebagai wadah global seluruh jejak audit, dan **Audit Keamanan IAM** sebagai lensa spesifik untuk tata kelola hak akses.
2. **Keamanan & Kepatuhan Meningkat**: Sistem memiliki pelacakan menyeluruh baik di level otorisasi maupun di level data, didukung verifikasi integritas kriptografis.
3. **Zero Data Loss**: Seluruh catatan log historis pada tabel `iam_audit_logs` dan `advanced_audit_logs` tetap terjaga utuh.
