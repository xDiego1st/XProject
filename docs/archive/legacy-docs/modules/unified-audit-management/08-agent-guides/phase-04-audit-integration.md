# Phase 04 Guide — Pusat Audit Hub & Auditable Trait Integration

> **Fase**: 04 dari 08  
> **Target**: Multi-Tab `AdvancedAuditTrail`, Trait `Auditable`, `DashboardService`  

---

## 1. Objective
Menjadikan `AdvancedAuditTrail` sebagai **Pusat Rekam Jejak Terpadu (Unified Audit Hub)** yang memuat tab User Activity dan Paten Audit, menyematkan `correlation_id` pada trait `Auditable`, serta menghidupkan kembali widget audit pada `DashboardService`.

---

## 2. Existing Files to Inspect
- `app/Livewire/System/AdvancedAuditTrail.php`
- `resources/views/livewire/system/advanced-audit-trail.blade.php`
- `app/Traits/Auditable.php`
- `app/Jobs/System/ProcessAuditLogJob.php`
- `app/Services/DashboardService.php`

---

## 3. Files to Modify
1. **Modify**: `app/Livewire/System/AdvancedAuditTrail.php`
2. **Modify**: `resources/views/livewire/system/advanced-audit-trail.blade.php`
3. **Modify**: `app/Traits/Auditable.php`
4. **Modify**: `app/Jobs/System/ProcessAuditLogJob.php`
5. **Modify**: `app/Services/DashboardService.php`

---

## 4. Implementation Steps

### Step 1: Perluas Tab pada `AdvancedAuditTrail.php`
- Ubah properti `$activeTab`: mendukung `'model'`, `'activity'`, `'iam'`, `'paten'`.
- Pada method `switchTab($tab)`: sesuaikan `$bulkModel` (`AdvancedAuditLog`, `UserActivityLog`, `IamAuditLog`, atau `PatenAuditLog`).
- Pada method `search()`:
  - Jika `$activeTab === 'activity'`: query `UserActivityLog::with('user')`.
  - Jika `$activeTab === 'paten'`: query `PatenAuditLog::with('actor')`.
  - Jika `$activeTab === 'iam'`: query `IamAuditLog::with('actor')`.
  - Default: query `AdvancedAuditLog::with('user')`.

### Step 2: Perbarui Tampilan Blade `advanced-audit-trail.blade.php`
- Tambahkan tombol tab navigasi `Log Aktivitas Pengguna` dan `Kepatuhan PATEN (Perwako 2026)`.
- Sediakan render tabel adaptif sesuai tab yang sedang aktif.

### Step 3: Sematkan `correlation_id` pada Trait `Auditable`
- Di dalam `app/Traits/Auditable.php`:
  Tambahkan `'correlation_id' => app()->bound('audit.correlation_id') ? app('audit.correlation_id') : null,` ke payload yang dikirimkan ke `ProcessAuditLogJob`.
- Di dalam `ProcessAuditLogJob.php`: simpan nilai `correlation_id` tersebut ke database.

### Step 4: Perbarui Query pada `DashboardService.php`
- Gantikan `AuditLog::count()` dengan:
  ```php
  \App\Models\System\UserActivityLog::count() + \App\Models\System\AdvancedAuditLog::count();
  ```
- Gantikan pemanggilan 6 event audit terkini dengan query ke `UserActivityLog::with('user')->latest('created_at')->take(6)->get()`.

---

## 5. Definition of Done (DoD)
- [ ] Tab `Log Aktivitas Pengguna` dapat dibuka di dalam Pusat Audit Trail Sistem (`/system/advanced-audit-trail?tab=activity`).
- [ ] Mutasi database yang dipicu oleh model otomatis menyimpan nilai `correlation_id` di `advanced_audit_logs`.
- [ ] Verifikasi hash SHA-256 (`verifyLogs()`) tetap berfungsi 100% valid.
- [ ] Dasbor utama admin (`admin.dashboard`) menampilkan angka metrik audit yang hidup dan akurat.
- [ ] Jalankan `vendor/bin/pint --dirty --format agent`.
