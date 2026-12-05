# Logging & Unified Audit Ledger Mechanism

## 1. Tujuan & Ruang Lingkup
Dokumen ini memaparkan arsitektur pencatatan log aplikasi dan **Unified Append-Only Audit Ledger (`DEC-08`)** di **xProject**: alur korelasi request, redaksi PII, rantai kriptografi `HMAC-SHA-256`, partisi bulanan PostgreSQL, verifikasi integritas, pengarsipan terenkripsi, log aplikasi/Telescope/Debugbar, serta celah kritis yang ditemukan saat audit.

**Referensi Implementasi Utama:**
- `app/Platform/Audit/{CorrelationContextMiddleware,UnifiedAuditLogger,AuditPiiRedactor,RecordAuditEventJob,SystemAuditLog,AuditableModel,AuditIntegrityVerifier,AuditArchiveService,ActivityLog}.php`
- `app/Livewire/Platform/Audit/{UnifiedAuditExplorer,MyActivityLog}.php`, `app/Livewire/System/Audit/UserActivityLogPage.php`
- `app/Console/Commands/{AuditVerifyIntegrityCommand,AuditArchiveCommand}.php`
- `app/Listeners/Security/{LogSuccessfulLogin,LogFailedLogin,LogLogout}.php`
- `config/{logging,platform,telescope}.php`, `database/migrations/0001_01_03_000000_create_settings_audit_and_security_tables.php`, `2026_12_04_000002_drop_legacy_audit_tables.php`

---

## 2. Alur Pipeline Unified Audit Ledger

```mermaid
flowchart LR
    REQ["HTTP / CLI / Job"]
    COR["CorrelationContextMiddleware - Validasi/buat X-Correlation-ID"]
    LOG["UnifiedAuditLogger::record() - 8 Streams: AUTH, IAM, SECURITY, DATA_DIFF, - SENSITIVE_ACCESS, USER_ACTIVITY, SYSTEM, WORKFLOW"]
    RED["AuditPiiRedactor - Mask secret, password, OTP, enc:v1:*, nested JSON"]
    JOB["RecordAuditEventJob (queue: audit, afterCommit) - Cache::lock + SELECT FOR UPDATE"]
    HMAC["SystemAuditLog - Append-only + per-month chain_seq + HMAC-SHA-256"]
    VER["audit:verify-integrity & audit:archive - Verifikasi rantai & arsip JSONL.gz terenkripsi"]

    REQ --> COR --> LOG --> RED --> JOB --> HMAC --> VER
```

---

## 3. Komponen Utama & Mekanisme Internal

1. **Konsolidasi 1 Ledger (`DEC-08`):** Migrasi `2026_12_04_000002_drop_legacy_audit_tables.php` telah menghapus 6 tabel audit lama (`audit_logs`, `advanced_audit_logs`, `iam_audit_logs`, `security_events`, `iam_login_history`, `lltt_security_audits`). Seluruh jejak audit kini berpusat pada **`system_audit_logs`** (dipisahkan oleh kolom `stream`). Kelas `App\Platform\Audit\ActivityLog` bukanlah tabel terpisah melainkan facade statis tipis menuju `UnifiedAuditLogger` (`STREAM_USER_ACTIVITY`).
2. **Korelasi Request (`CorrelationContextMiddleware`, `bootstrap/app.php:57`):** diprepend di awal global middleware; membersihkan header `X-Correlation-ID` dengan regex `^[a-zA-Z0-9\-_]{8,64}$` atau menghasilkan UUIDv4 baru, lalu menyuntikkannya ke konteks log Laravel, header respons, dan setiap entri `system_audit_logs`.
3. **Redaksi Data Sensitif (`AuditPiiRedactor`):** membersihkan kunci sensitif (`password`, `token`, `otp`, `secret`, `authorization`, dll.), nilai ciphertext `enc:v1:*`, serta string JSON bersarang sebelum disimpan.
4. **Immutability & Rantai HMAC-SHA-256 (`SystemAuditLog`):**
   - Hook Eloquent `updating` & `deleting` melempar `LogicException` (kecuali bila dipanggil via `withoutImmutabilityForArchive()` oleh `AuditArchiveService`).
   - Setiap bulan (`partition_key = YYYY-MM`) memiliki urutan `chain_seq` monotonik dan hash `row_hmac = HMAC-SHA-256(prev_hmac + canonical_sorted_json, hmac_secret)`.
5. **Partisi Bulanan PostgreSQL (`0001_01_03_000000`):** pada PostgreSQL, `system_audit_logs` dibuat dengan `PARTITION BY RANGE (occurred_at)`, `PRIMARY KEY (id, occurred_at)`, 3 kolom `JSONB` dengan indeks `GIN`, 1 partisi bulan berjalan (`system_audit_logs_YYYY_MM`), dan `system_audit_logs_default`. Pada MySQL/SQLite, dibuat sebagai tabel datar ber-PK `id`.
6. **Log Aplikasi & Diagnostik:** `config/logging.php` memakai kanal default `daily` (retensi 14 hari), dibaca secara aman via `LogTailViewerService` (jailed ke `storage/logs/*.log`, max 256 KB, masking regex rahasia). `Telescope` (`TELESCOPE_ENABLED=false` default) meredaksi 11 parameter & 5 header sensitif serta dibatasi gate `SUPER-ADMIN` / `system.diagnostics.telescope`. `Debugbar` aktif hanya saat `APP_DEBUG=true`.

---

## 4. Temuan Kritis, Bug & Celah Integritas Terverifikasi

| Severitas | Temuan | Bukti Kode | Dampak |
| :---: | :--- | :--- | :--- |
| **Critical Bug** | **SQL 500 & Filter Rusak di `UserActivityLogPage`** | `app/Livewire/System/Audit/UserActivityLogPage.php:108,110,139,184-186` | Mencari kolom non-eksis `summary` & `actor_email` (crash SQL 500) serta membandingkan `severity` dengan UPPERCASE `'INFO'/'WARNING'/'CRITICAL'` padahal DB menyimpan lowercase. *(Gunakan `UnifiedAuditExplorer` & `MyActivityLog`.)* |
| **High Integrity** | **Prefix-Deletion Blindspot di `AuditIntegrityVerifier`** | `app/Platform/Audit/AuditIntegrityVerifier.php:84-95` | Genesis `prev_hmac` hanya diverifikasi jika `$actualSeq === 1`. Jika penyerang menghapus baris `1..k` via SQL langsung, verifier memulai dari `k+1` dan melaporkan **VALID**. |
| **High Concurrency** | **Lock-Timeout Fallthrough di `RecordAuditEventJob`** | `app/Platform/Audit/RecordAuditEventJob.php:115-120` | `catch (\Throwable)` menangkap pesan berisi kata `'lock'` termasuk `LockTimeoutException`, lalu tetap menulis **tanpa lock** — berisiko memecah/menduplikasi rantai `chain_seq` (`(partition_key, chain_seq)` bukan `UNIQUE`). |
| **High Operational** | **PostgreSQL Monthly Partitioning Rot** | `database/migrations/0001_01_03_000000`, `routes/console.php` | **Tidak ada command/scheduler** untuk membuat partisi bulanan baru! Mulai tanggal 1 bulan berikutnya, seluruh baris tumpah ke `system_audit_logs_default`. |
| **High Crypto** | **HMAC Secret Terikat ke `APP_KEY` + Literal Fallback** | `app/Platform/Audit/SystemAuditLog.php:189`, `config/platform.php:38` | Merotasi `APP_KEY` mematahkan seluruh rantai HMAC historis; fallback hardcoded `'xproject-audit-fallback'` bila env kosong. |
| **High Perf/OOM** | **Amplifikasi RAM 4x & Delete Satuan di `AuditArchiveService`** | `app/Platform/Audit/AuditArchiveService.php:112-117,142-149` | Memuat seluruh JSONL bulanan ke memori (`file_get_contents` + `gzencode` + `base64` + `Crypt::encryptString`) lalu `$row->delete()` satu-per-satu (memindai semua partisi PG karena PK komposit). |
| **Medium** | **Cakupan Audit & Scope Tidak Lengkap** | `AuditableModel.php:7`, `UnifiedAuditLogger.php:279`, `LogSuccessfulLogin.php`, `User.php` | (1) `AuditableModel` hanya dipakai 6 model (tidak mencakup `Role`, `Permission`, `IamUserOverride`, `WebSettings`, `IpBlacklist`, `CloudStorageConnection`), dan mengimpor `FormAnswer` (pelanggaran boundary); (2) `User` tidak punya relasi `iamScopes()` sehingga `actor_scope_*` selalu `null`; (3) Auth listeners mencatat di `STREAM_SECURITY`, bukan `STREAM_AUTH`. |

---

## 5. Dokumen Terkait
- [Core Audit Ledger Module](../modules/core-audit-ledger/README.md)
- [Database Schema Overview](../database/schema-overview.md)
- [Monitoring & Diagnostics](../operations/monitoring.md)
