# Phase 02 Guide — Unified Ingestion Engine & Queue Pipeline

> **Fase**: 02 dari 08  
> **Target**: Context Middleware, DTO, Logger Service, Asynchronous Job  

---

## 1. Objective
Membangun mesin penangkap aktivitas pengguna (*Ingestion Engine*) yang menyuntikkan `correlation_id` (UUIDv7) pada setiap siklus request web, memproses sanitasi dan redaksi PII, serta mendispatch pekerjaan penulisan database secara asinkron via Laravel Queue.

---

## 2. Existing Files to Inspect
- `app/Http/Middleware/UserActivity.php` (middleware lama yang hanya update `last_seen` dan cache online)
- `app/Jobs/System/ProcessAuditLogJob.php` (acuan struktur job asinkron)
- `bootstrap/app.php` (lokasi pendaftaran middleware di Laravel 11)

---

## 3. Files to Create or Modify
1. **Create**: `app/DTO/Audit/ActivityLogData.php`
2. **Create**: `app/Services/System/UserActivityLogger.php`
3. **Create**: `app/Jobs/System/ProcessUserActivityLogJob.php`
4. **Create**: `app/Http/Middleware/CorrelationContextMiddleware.php`
5. **Modify**: `bootstrap/app.php` (daftarkan `CorrelationContextMiddleware` ke dalam web middleware stack)

---

## 4. Implementation Steps

### Step 1: Buat DTO `ActivityLogData`
Salin spesifikasi DTO dari [Backend Specifications](file:///Users/rasyidabdulhalim/Herd/PATEN/docs/modules/unified-audit-management/06-implementation/backend-specification.md). Pastikan helper deteksi perangkat, browser, dan OS berjalan dengan regex efisien.

### Step 2: Buat Job `ProcessUserActivityLogJob`
Implementasikan `ShouldQueue`. Di dalam method `handle()`, panggil `UserActivityLog::create($this->payload)`. Set `$tries = 3` dan antrean default `audit-logs`.

### Step 3: Buat Service `UserActivityLogger`
- Sediakan metode utama: `log(...)`, `logOperation(...)`, `logExport(...)`.
- Buat metode `sanitize(array $data)` yang menyensor kunci-kunci rahasia (password, pin, secret, token) dan memotong NIK menjadi `147101******0001`.

### Step 4: Buat & Daftarkan `CorrelationContextMiddleware`
- Di dalam middleware:
  ```php
  $correlationId = $request->header('X-Correlation-ID') ?: (string) Str::uuid();
  app()->instance('audit.correlation_id', $correlationId);
  $response = $next($request);
  $response->headers->set('X-Correlation-ID', $correlationId);
  return $response;
  ```
- Daftarkan pada `bootstrap/app.php` di dalam `$middleware->web(...)`.

---

## 5. Definition of Done (DoD)
- [ ] Header HTTP Response memuat `X-Correlation-ID`.
- [ ] Pemanggilan `UserActivityLogger::log()` mendispatch `ProcessUserActivityLogJob`.
- [ ] Worker queue dapat memproses job dan memasukkan record ke `user_activity_logs`.
- [ ] Kata sandi dan token otomatis disensor menjadi `******** [REDACTED SENSITIVE DATA]`.
- [ ] Jalankan `vendor/bin/pint --dirty --format agent`.
