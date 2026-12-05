# Deep Codebase Audit — Sistem Pencatatan Aktivitas, Audit Trail & Keamanan

> **Modul**: Unified Audit & User Activity Management  
> **Status**: COMPLETED AUDIT  
> **Aplikasi**: PATEN Kota Pekanbaru (Laravel 11 / PHP 8.5 / Livewire 3-4 / PostgreSQL)  
> **Tanggal Audit**: November 2026  
> **Auditor**: Senior Enterprise Architect & Security Analyst  

---

## 1. Executive Summary Hasil Audit

Audit mendalam terhadap seluruh struktur direktori, basis data, listener event, Livewire component, service, model, dan rute aplikasi PATEN mengungkap bahwa pencatatan log dan jejak audit saat ini **terfragmentasi ke dalam 6 subsistem terpisah dengan tabel dan mekanisme logging yang berbeda-beda**.

Kondisi fragmentasi ini menyebabkan:
1. **Pencatatan Ganda (Duplicate Logging)** pada peristiwa autentikasi (login/logout/failed).
2. **Duplikasi Registrasi Event Listener** di tingkat framework (`AppServiceProvider.php` mendaftarkan listener `Login` dan `Failed` sebanyak dua kali dalam satu berkas).
3. **Penyimpanan Tak Seragam**: Sebagian event disimpan di `security_events`, sebagian di `iam_login_history`, sebagian di `advanced_audit_logs`, sebagian di `iam_audit_logs`, sebagian di `paten_audit_logs`, dan tabel lama `audit_logs` dibiarkan kosong/ditinggalkan namun masih di-query oleh `DashboardService`.
4. **Ketiadaan Fitur User Activity Log Umum**: Sistem mencatat perubahan model database (CRUD via `Auditable` trait) dan perubahan permission IAM, namun **belum memiliki pencatatan aktivitas operasional pengguna sehari-hari** (seperti akses menu, pencarian berkas, unduh/ekspor dokumen, verifikasi permohonan, dsb.).
5. **UI/UX yang Terpecah**: Halaman detail pengguna (`/system/users/detail/{id}`) memuat dua tabel audit terpisah (`TableUserLoginHistory` dan `TableUserAuditTrail`), belum menyajikan satu *Unified Chronological Timeline*.

---

## 2. Inventarisasi 6 Subsistem Logging Saat Ini

```
                                  KONDISI SAAT INI (FRAGMENTED)
┌────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│ 1. Security Center & Threat     │ 2. Pusat Audit Trail Sistem   │ 3. IAM Security Audit                │
│    Tabel: security_events       │    Tabel: advanced_audit_logs │    Tabel: iam_audit_logs             │
│           ip_blacklists         │    Trigger: Auditable Trait   │    Trigger: IamAuditLogger::log()    │
│           sessions              │    Fitur: JSON Diff, SHA-256  │    Fokus: Role, Override, Flag       │
├─────────────────────────────────┼───────────────────────────────┼──────────────────────────────────────┤
│ 4. IAM Login History            │ 5. PATEN Domain Audit Log     │ 6. Legacy Audit Trail                │
│    Tabel: iam_login_history     │    Tabel: paten_audit_logs    │    Tabel: audit_logs (deprecated)    │
│    Trigger: AppServiceProvider  │    Trigger: PatenAuditLogger  │    Model: AuditLog                   │
│    Fokus: Device, Browser, OS   │    Fokus: PII, TTE, Perwako   │    Dipanggil di DashboardService     │
└─────────────────────────────────┴───────────────────────────────┴──────────────────────────────────────┘
```

---

## 3. Investigasi Mendalam Setiap Subsistem

### 3.1 Subsistem A: Security Center & Threat Defense

- **Komponen Livewire**: `App\Livewire\System\SecurityCenter` (`app/Livewire/System/SecurityCenter.php`)
- **Tampilan Blade**: `resources/views/livewire/system/security-center.blade.php`
- **Rute**: `/system/security-center` (`admin.system.security.index`)
- **Kebijakan Akses (Policy)**: `App\Policies\SecurityCenterPolicy` (Super-Admin / min level 4)
- **Tabel Basis Data**:
  - `security_events`: Menyimpan riwayat kejadian keamanan (`event_type`, `user_id`, `ip_address`, `user_agent`, `metadata`, `severity`).
  - `ip_blacklists`: Pengelolaan blokir IP otomatis dan manual (`ip_address`, `reason`, `blocked_until`, `strikes`, `metadata`).
  - `sessions`: Sesi pengguna aktif berbasis database/Redis.
- **Service Pendukung**: `App\Services\System\SecurityCenterService`, `App\Services\System\FirewallService`.
- **Temuan Kritis**:
  - Tab `events` pada SecurityCenter menampilkan rekaman dari `SecurityEvent`.
  - Tab `login_logs` pada SecurityCenter menampilkan rekaman dari `IamLoginHistory`.
  - Terjadi ketidaksinkronan data: Saat admin melihat tab `events`, terdapat event `login_success` dan `login_failed`. Ketika berpindah ke tab `login_logs`, terdapat data login yang serupa dengan format berbeda.

---

### 3.2 Subsistem B: Pusat Audit Trail Sistem (Advanced Audit Trail)

- **Komponen Livewire**: `App\Livewire\System\AdvancedAuditTrail` (`app/Livewire/System/AdvancedAuditTrail.php`)
- **Tampilan Blade**: `resources/views/livewire/system/advanced-audit-trail.blade.php`
- **Rute**: `/system/advanced-audit-trail` (`admin.system.audit-trail.index`)
- **Tabel Basis Data**: `advanced_audit_logs` (dan membaca `iam_audit_logs` pada tab IAM)
- **Mekanisme Pemicu**:
  - Model Eloquent menggunakan trait `App\Traits\Auditable`.
  - Event model (`created`, `updated`, `deleted`, `restored`) mendispatch asynchronous job `App\Jobs\System\ProcessAuditLogJob`.
  - `ProcessAuditLogJob` menghitung tanda tangan SHA-256 terantai (*cryptographic hash chaining*):
    $$\text{hash} = \text{SHA256}(\text{previous\_hash} + \text{payload} + \text{config('app.key')})$$
  - `AdvancedAuditTrailService::verifyLogs()` memverifikasi integritas seluruh rantai audit.
- **Karakteristik & Batasan**:
  - **Kelebihan**: Memiliki *Smart JSON Diff Viewer* (membandingkan `old_payload` vs `new_payload`) dan deteksi manipulasi basis data.
  - **Kelemahan**: **Hanya mencatat mutasi database pada model ber-trait `Auditable`**. Tidak ada jejak aktivitas navigasi pengguna, akses data sensitif, pencarian, ekspor data, atau aksi operasional tombol.

---

### 3.3 Subsistem C: Log Audit Keamanan Otorisasi (IAM) — *Acuan Desain UI/UX*

- **Komponen Livewire**: `App\Livewire\System\Iam\IamAuditLogList` (`app/Livewire/System/Iam/IamAuditLogList.php`)
- **Tampilan Blade**: `resources/views/livewire/system/iam/iam-audit-log-list.blade.php`
- **Rute**: `/system/iam/audit-logs` (`admin.iam.audit-logs.index`)
- **Tabel Basis Data**: `iam_audit_logs`
- **Service Pemicu**: `App\Services\Iam\IamAuditLogger::log()`
- **Struktur Kolom**:
  - `actor_id`, `actor_name`, `actor_role`
  - `event_type` (`role.created`, `role.updated`, `role.permission_synced`, `user.override_added`, `feature_flag.toggled`, dll.)
  - `target_type`, `target_id`, `target_name`
  - `description`, `old_values` (JSONB), `new_values` (JSONB)
  - `ip_address`, `user_agent`, `metadata` (JSONB), `created_at`
- **Karakteristik Visual & UX (Sangat Bagus)**:
  - Header Hero Banner modern dengan efek glow dan badge `<x-custom.badge.live-status color="rose" label="AUDIT TRAIL • IMMUTABLE SECURITY LOGS" />`.
  - 4 Summary Metric Cards bergradien (`sec-card-rose`, `sec-card-emerald`, `sec-card-amber`, `sec-card-indigo`).
  - Search input debounced terintegrasi dengan filter panel `<x-custom.table.filter-panel>`.
  - Tabel dengan avatar inisial aktor, badge peran, badge warna event (merah untuk delete/remove, hijau untuk create/add, biru untuk sync/update).
  - Modal detail payload dengan syntax viewer JSON untuk `old_values` vs `new_values`.

---

### 3.4 Subsistem D: IAM Login History & Temuan Bug Duplikasi

- **Tabel Basis Data**: `iam_login_history` (`database/migrations/02_iam/2026_07_05_000010_create_iam_login_history_table.php`)
- **Kolom**: `user_id`, `email`, `status`, `failure_reason`, `ip_address`, `user_agent`, `device_type`, `browser`, `os`, `location_country`, `location_city`, `session_id`, `metadata`, `created_at`.
- **Temuan Bug Fatal pada Codebase (`app/Providers/AppServiceProvider.php`)**:
  - Baris 105–168: Mendaftarkan listener `Event::listen(Login::class, ...)` dan `Event::listen(Failed::class, ...)`.
  - Baris 200–263: **Mendaftarkan KEMBALI listener yang sama persis** (`Event::listen(Login::class, ...)` dan `Event::listen(Failed::class, ...)`).
  - **Dampak Nyata**: Setiap kali ada pengguna berhasil atau gagal login, `AppServiceProvider` memasukkan **2 baris data identik** ke tabel `iam_login_history` pada detik yang sama (telah dibuktikan saat pengecekan basis data: `id: 1` dan `id: 2` tercatat duplikat persis).
  - Selain itu, `EventServiceProvider.php` (baris 27–32) juga mendengarkan `Login::class` dan `Failed::class` untuk memanggil `LogSuccessfulLogin` dan `LogFailedLogin`, yang memasukkan data ke tabel `security_events`.
  - **Kesimpulan**: 1 aksi login pengguna menghasilkan 3 insert ke basis data (1 ke `security_events` dan 2 ke `iam_login_history`).

---

### 3.5 Subsistem E: PATEN Domain Audit Log (Perwako 2026)

- **Komponen Livewire**: `App\Livewire\Paten\SecurityAuditTrailViewer` (`app/Livewire/Paten/SecurityAuditTrailViewer.php`)
- **Tampilan Blade**: `resources/views/livewire/paten/security-audit-trail-viewer.blade.php`
- **Rute**: `/system/paten/audit-trail` (`admin.paten.audit-trail`)
- **Tabel Basis Data**: `paten_audit_logs` (`database/migrations/05_features/2026_11_10_000001_create_paten_audit_logs_table.php`)
- **Model**: `App\Models\Paten\PatenAuditLog`
- **Service Pemicu**: `App\Services\Paten\PatenAuditLoggerService`
- **Fokus Regulasi**:
  - Dibuat khusus untuk memenuhi kepatuhan **Perwako PATEN Kota Pekanbaru 2026 Pasal 48 ayat (2) huruf d** (pencatatan akses PII pemohon) dan **Pasal 58** (audit kepatuhan penyelenggaraan administrasi perizinan/non-perizinan).
  - Kategori event: `PII_ACCESS`, `SUBMISSION`, `VERIFICATION`, `TTE_SIGNING`, `REVOCATION`, `COMPLAINT`, `ARCHIVE`, `EMERGENCY_MODE`, `SECURITY_DENIED`.
  - Karakteristik Model: Penegakan ketat *tamper-evident immutability* (`updating` dan `deleting` melempar `RuntimeException`).
  - Kondisi Menu: Rute aktif di `routes/web.php` namun belum disematkan pada navigasi `config/sidebar.php`.

---

### 3.6 Subsistem F: Legacy Audit Trail (`audit_logs`)

- **Tabel Basis Data**: `audit_logs` (`database/migrations/04_audit/2026_06_26_180933_create_audit_logs_table.php`)
- **Model**: `App\Models\System\AuditLog`
- **Service**: `App\Services\System\AuditTrailService::logCustomAction()`
- **Status Audit**:
  - `AuditTrailService` sudah tidak dipanggil oleh modul bisnis mana pun.
  - Namun pada `App\Services\DashboardService.php` (baris 27, 190, 439), terdapat kode yang melakukan query: `AuditLog::count()` dan `AuditLog::with('user')->latest()->take(6)->get()`.
  - Karena tidak ada data baru yang masuk ke `audit_logs`, widget audit di dashboard menampilkan angka 0 atau data statis kosong.
  - Tabel ini merupakan *legacy redundant artifact* yang wajib dikonsolidasikan.

---

## 4. Analisis Akses Pengguna di Halaman Profil (`PageUserDetail`)

Pada berkas `resources/views/livewire/page/system/user/page-user-detail.blade.php`:
- Baris 824 memanggil: `@livewire('data.table-user-login-history', ['userId' => $userId])`. Komponen ini membaca `SecurityEvent` untuk event login/failed.
- Baris 838 memanggil: `@livewire('data.table-user-audit-trail', ['userId' => $userId])`. Komponen ini membaca `AdvancedAuditLog` untuk mutasi model.
- **Masalah**:
  1. Administrator harus membuka dua tab berbeda untuk mengawasi seorang pengguna.
  2. Tab pertama hanya berisi login dasar tanpa rincian perangkat/browser lengkap (karena `SecurityEvent` hanya menyimpan metadata sederhana).
  3. Aktivitas operasional pengguna (seperti permohonan yang diverifikasi, dokumen yang diunduh, profil yang diubah) tidak tampak sama sekali di tab mana pun.
  4. Sangat dibutuhkan **User Activity Timeline** terpadu yang memadukan login, operasional sistem, perubahan data, dan insiden keamanan dalam satu arus kronologis 360 derajat.

---

## 5. Ringkasan Kesimpulan Codebase Audit

| No | Parameter | Realitas Saat Ini | Solusi yang Dibutuhkan |
|:--:|---|---|---|
| 1 | **Sumber Pencatatan Autentikasi** | Tersebar di `security_events` dan `iam_login_history` (terjadi double insert) | Satu Ingestion Pipeline terpusat; eliminasi duplikasi di `AppServiceProvider` |
| 2 | **Pencatatan Aktivitas Pengguna (User Activity)** | Belum ada tabel & service khusus; hanya mencatat mutasi model database | Bangun modul User Activity Log terintegrasi untuk menangani aktivitas operasional |
| 3 | **Pusat Rekam Jejak Sistem** | `advanced_audit_logs` sudah berjalan baik dengan SHA-256 chaining | Pertahankan dan perluas agar terhubung mulus dengan User Activity Log |
| 4 | **Audit IAM** | `iam_audit_logs` memiliki UI/UX terbaik dan struktur event solid | Jadikan standar acuan UI/UX bagi seluruh halaman audit |
| 5 | **Regulasi PATEN** | `paten_audit_logs` mematuhi Perwako 2026 Pasal 48 & 58 | Integrasikan proyeksi event ke dalam portal audit terpadu |
| 6 | **Legacy Code** | `audit_logs` (lama) & query `DashboardService` belum tersinkronisasi | Relokasi query `DashboardService` ke sumber audit terpadu |
