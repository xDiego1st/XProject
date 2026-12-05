# Integration Test Cases & Cross-System Verification

> **Modul**: Unified Audit & User Activity Management  
> **Fokus**: Asynchronous Queue Workers, Correlation Propagation, Hash Verification  

---

## 1. Skenario Pengujian Integrasi

### TC-I01: Propagasi Correlation ID Lintas Request
- **Tujuan**: Memastikan `CorrelationContextMiddleware` menyuntikkan UUIDv7 ke request context dan menyematkannya ke log audit.
- **Langkah Pengujian**:
  1. Kirim HTTP request dengan header `X-Correlation-ID: 018c2b74-8d9e-71a0-9c12-426614174000`.
  2. Di dalam controller/action, panggil `UserActivityLogger::log(...)`.
  3. Periksa respons HTTP header dan rekaman database.
- **Ekspektasi**:
  - Respons membawa header `X-Correlation-ID: 018c2b74-8d9e-71a0-9c12-426614174000`.
  - Record `user_activity_logs` memiliki `correlation_id = '018c2b74-8d9e-71a0-9c12-426614174000'`.

---

### TC-I02: Pemrosesan Antrean Asinkron (Queue Worker Execution)
- **Tujuan**: Memastikan `ProcessUserActivityLogJob` dieksekusi dengan benar oleh queue worker tanpa error serialisasi.
- **Langkah Pengujian**:
  ```php
  Queue::fake();
  UserActivityLogger::log('e-surat', 'OPERATION', 'TEST_ACTION', 'Deskripsi test');
  Queue::assertPushedOn('audit-logs', ProcessUserActivityLogJob::class);
  ```
- **Ekspektasi**: Job didispatch ke antrean `audit-logs`.

---

### TC-I03: Verifikasi Rantai Kriptografis SHA-256 (`verifyLogs()`)
- **Tujuan**: Memastikan service `AdvancedAuditTrailService::verifyLogs()` berhasil mendeteksi manipulasi data.
- **Langkah Pengujian**:
  1. Buat 3 log mutasi berturut-turut dengan hash chaining yang valid.
  2. Jalankan `verifyLogs()` $\rightarrow$ Ekspektasi: `valid = true`.
  3. Ubah secara paksa kolom `new_payload` pada log baris kedua langsung via SQL:
     `DB::table('advanced_audit_logs')->where('id', 2)->update(['new_payload' => '{"tampered": true}']);`
  4. Jalankan kembali `verifyLogs()`.
- **Ekspektasi**:
  - `verifyLogs()` mengembalikan `valid = false`.
  - `corrupted_id = 2`.

---

### TC-I04: Cross-Linking Korelasi Antara User Activity & Mutasi Database
- **Tujuan**: Memastikan aktivitas user dan mutasi model yang terjadi dalam 1 request berbagi `correlation_id` yang sama.
- **Langkah Pengujian**:
  1. Simulasikan aksi admin: Mengklik tombol update data via HTTP request.
  2. Request memicu `UserActivityLogger::log()` dan `Model::update()`.
- **Ekspektasi**:
  - Baris di `user_activity_logs` dan baris di `advanced_audit_logs` memiliki nilai `correlation_id` yang persis sama.
  - Query join antar kedua tabel menghasilkan relasi yang valid.

---

### TC-I05: Integrasi Widget Dasbor Utama (`DashboardService`)
- **Tujuan**: Memastikan `DashboardService::getRecentAuditEvents()` mengembalikan data dari `user_activity_logs` (bukan tabel mati `audit_logs`).
- **Langkah Pengujian**:
  1. Insert 2 baris log ke `user_activity_logs`.
  2. Panggil `app(DashboardService::class)->getRecentAuditEvents()`.
- **Ekspektasi**: Koleksi berisi 2 entri terbaru lengkap dengan relasi aktor.
