# Test Strategy & Quality Assurance Architecture

> **Modul**: Unified Audit & User Activity Management  
> **Framework Uji**: PHPUnit / Laravel Test Runner  
> **Kepatuhan Aturan**: Isolasi Transaksi Basis Data, Perlindungan Akun & Password  

---

## 1. Aturan Mutlak Pengujian (Non-Negotiable Testing Rules)

Sesuai aturan `AGENTS.md`:
1. **Perlindungan Password & Kredensial Akun**:
   **DILARANG KERAS** mengubah, menimpa, mereset, atau memodifikasi password akun pengguna/admin yang sudah ada di basis data (seperti `superadmin@example.com`).
2. **Isolasi Penuh Transaksi Basis Data**:
   Seluruh test case wajib menggunakan trait:
   ```php
   use Illuminate\Foundation\Testing\DatabaseTransactions;
   ```
   Setiap data pengujian yang di-insert akan di-rollback secara otomatis di akhir test case, sehingga state basis data lokal/produksi tetap bersih dan tidak tercemar.
3. **Penggunaan Akun Dummy via Factory**:
   Seluruh pengujian hak akses dan login wajib membuat user dummy terisolasi:
   ```php
   $testUser = User::factory()->create([
       'email' => 'test-audit-' . Str::random(8) . '@example.test',
       'password' => bcrypt('TestDummyPass123!'),
   ]);
   ```

---

## 2. Piramida Pengujian (Test Pyramid)

```
        ▲
       / \      [E2E / Browser Tests: Playwright MCP (Pemeriksaan Tampilan)]
      /   \
     /-----\    [Security & Integration Tests: Otorisasi 403, SHA-256 Chaining]
    /       \
   /---------\  [Feature Tests: Livewire UserActivityLogPage, Filter, Search]
  /           \
 /-------------\[Unit Tests: Event DTO, Sanitizer PII, Hash Recalculation]
```

---

## 3. Cakupan Pengujian (Test Coverage Target)

| Tingkat Pengujian | Area yang Diuji | Target Coverage |
|---|---|:---:|
| **Unit Testing** | `ActivityLogData`, `UserActivityLogger::sanitize()`, Hash Chaining math | **> 95%** |
| **Feature Testing** | Komponen Livewire `UserActivityLogPage`, Paginasi, Filter, Export | **> 90%** |
| **Integration Testing**| Pipeline Autentikasi (Zero Duplicate Write), Job Asinkron via Queue | **100% Pass** |
| **Security Testing** | Policy `UserActivityLogPolicy`, 403 Forbidden, PII Masking NIK | **100% Pass** |

---

## 4. Perintah Eksekusi Pengujian

Jalankan pengujian terfokus untuk modul audit:
```bash
# Eksekusi seluruh feature test audit secara terisolasi
php artisan test --compact tests/Feature/System/UserActivityLogTest.php

# Eksekusi security & integrity test
php artisan test --compact tests/Feature/System/AuditIntegrityTest.php
```
