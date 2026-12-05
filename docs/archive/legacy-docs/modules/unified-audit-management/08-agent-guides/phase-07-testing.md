# Phase 07 Guide — Automated Testing & Quality Verification

> **Fase**: 07 dari 08  
> **Target**: Test Suite Lengkap (Feature, Security, Unit)  
> **Kepatuhan Mutlak**: Isolasi `DatabaseTransactions`, DILARANG Mengubah Password Akun DB  

---

## 1. Objective
Membuat rangkaian pengujian otomatis (*automated test suite*) yang memvalidasi integritas pipeline audit, otorisasi RBAC, eliminasi duplikasi login, dan perlindungan append-only secara menyeluruh.

---

## 2. Files to Create
1. **Create**: `tests/Unit/Audit/UserActivityLoggerTest.php`
2. **Create**: `tests/Feature/System/UserActivityLogTest.php`
3. **Create**: `tests/Feature/System/AuditIntegrityTest.php`

---

## 3. Implementation Steps

### Step 1: Buat Unit Test `UserActivityLoggerTest.php`
- Test sanitasi data: pastikan array yang memuat `'password' => 'secret123'` dan `'nik' => '1471012508900001'` otomatis disensor menjadi string bertopeng.
- Test instansiasi DTO `ActivityLogData`.

### Step 2: Buat Feature Test `UserActivityLogTest.php`
- Gunakan trait `DatabaseTransactions`.
- Test TC-01: Super-Admin dapat mengakses rute `admin.system.user-activity.index` (HTTP 200).
- Test TC-02: User biasa (role `USER`) menerima HTTP 403 Forbidden.
- Test TC-03: Pencarian teks menyaring record yang cocok.
- Test TC-04: Filter kategori `OPERATION` hanya menampilkan record operasional.
- Test TC-05: Pemanggilan `viewDetail` mengisi data `$selectedLog` dan menyetel `$showDetailModal = true`.

### Step 3: Buat Security Test `AuditIntegrityTest.php`
- Gunakan trait `DatabaseTransactions`.
- Test TC-06 (Append-Only): Mencoba memanggil `$log->update()` dan `$log->delete()` melempar `\RuntimeException`.
- Test TC-07 (Zero Duplicate Login): Memicu event `Login` hanya menambah tepat 1 baris di `iam_login_history` dan 0 baris di `security_events`.
- Test TC-08 (Brute Force Auto-Block): 5 kali login gagal dari 1 IP menyebabkan IP tersebut tercatat di `ip_blacklists`.

### Step 4: Eksekusi Test Suite
```bash
php artisan test --compact tests/Feature/System/UserActivityLogTest.php
php artisan test --compact tests/Feature/System/AuditIntegrityTest.php
php artisan test --compact tests/Unit/Audit/UserActivityLoggerTest.php
```

---

## 4. Definition of Done (DoD)
- [ ] Seluruh test case pass 100% tanpa error atau failure.
- [ ] Tidak ada password akun admin di database yang berubah atau ter-reset.
- [ ] Database lokal tetap bersih berkat rollback otomatis `DatabaseTransactions`.
- [ ] Jalankan `vendor/bin/pint --dirty --format agent`.
