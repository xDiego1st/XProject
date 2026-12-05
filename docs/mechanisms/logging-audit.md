# Logging & Unified Audit Ledger Mechanism

## 1. Tujuan & Ruang Lingkup
Dokumen ini memaparkan arsitektur pencatatan log aplikasi dan **Unified Append-Only Audit Ledger (`DEC-08`)** di **xProject**: alur korelasi request, redaksi PII, rantai kriptografi `HMAC-SHA-256`, partisi bulanan PostgreSQL, verifikasi integritas, pengarsipan terenkripsi, log aplikasi/Telescope/Debugbar, serta celah kritis yang ditemukan saat audit.

**Referensi Implementasi Utama:**
- `app/Platform/Audit/{CorrelationContextMiddleware,UnifiedAuditLogger,AuditPiiRedactor,RecordAuditEventJob,SystemAuditLog,AuditableModel,AuditIntegrityVerifier,AuditArchiveService,ActivityLog}.php`
- `app/Livewire/Platform/Audit/{UnifiedAuditExplorer,MyActivityLog}.php` *(komponen legacy `UserActivityLogPage` dihapus pada Stage 1; `/system/audit/user-activity` kini dialihkan ke `/system/audit?stream=USER_ACTIVITY`)*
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

## 4. Temuan Audit, Status Remediasi Stage 1 & Item Lanjutan

| Severitas | Temuan | Bukti / Catatan Kode | Status |
| :---: | :--- | :--- | :---: |
| **Critical Bug** | SQL 500 & filter severity rusak pada komponen legacy `UserActivityLogPage` (kolom non-eksis `summary`/`actor_email`). | Komponen legacy dihapus pada Stage 1 (`commit 5ff075a`); route `/system/audit/user-activity` dialihkan ke `/system/audit?stream=USER_ACTIVITY` (`UnifiedAuditExplorer`). | **Resolved (Stage 1)** |
| **High Integrity** | Prefix-deletion blindspot pada `AuditIntegrityVerifier` (genesis `prev_hmac` tidak diperiksa jika baris awal `1..k` dihapus via SQL). | `app/Platform/Audit/AuditIntegrityVerifier.php` — kini memverifikasi baris pertama partisi wajib `chain_seq === 1` dan `prev_hmac === GENESIS_HASH`; diuji oleh `Stage1SecurityPoliciesAndAuditTest`. | **Resolved (Stage 1)** |
| **High Concurrency** | Lock-timeout fallthrough pada `RecordAuditEventJob` yang menulis tanpa lock saat `LockTimeoutException`. | `app/Platform/Audit/RecordAuditEventJob.php` — kini melempar ulang `LockTimeoutException` agar job melakukan retry aman tanpa memecah rantai `chain_seq`. | **Resolved (Stage 1)** |
| **High Crypto** | Literal fallback `'xproject-audit-fallback'` saat secret kosong di produksi. | `app/Platform/Audit/SystemAuditLog.php`, `config/platform.php` — melempar `RuntimeException` di produksi apabila `AUDIT_HMAC_SECRET`/`APP_KEY` kosong (tanpa fallback literal). Pemisahan total `AUDIT_HMAC_SECRET` direkomendasikan di `.env` produksi. | **Resolved (Stage 1)** |
| **High Operational** | **PostgreSQL Monthly Partitioning Rot:** belum ada scheduler/command untuk membuat partisi bulanan baru secara otomatis (`system_audit_logs_YYYY_MM`). | `database/migrations/0001_01_03_000000_create_settings_audit_and_security_tables.php`, `routes/console.php` | **Open (Stage 2)** |
| **High Perf/OOM** | **Amplifikasi RAM 4x & Delete Satuan di `AuditArchiveService`** saat mengarsipkan JSONL bulanan. | `app/Platform/Audit/AuditArchiveService.php` | **Open (Stage 2)** |
| **Medium** | Auth listeners (`LogSuccessfulLogin`, `LogFailedLogin`, `LogLogout`) sebelumnya mencatat di `STREAM_SECURITY`; `AuditableModel` baru terpasang di 6 model & `User` belum memiliki relasi `iamScopes()`. | Auth listeners kini mencatat ke `STREAM_AUTH` (`SecurityCenter` membaca `[STREAM_AUTH, STREAM_SECURITY]`) di Stage 1; perluasan `AuditableModel` & `User::iamScopes()` dijadwalkan di Stage 2–3. | **Partially Resolved (Stage 1 / Stage 2)** |

---

## 5. Dokumen Terkait
- [Core Audit Ledger Module](../modules/core-audit-ledger/README.md)
- [Database Schema Overview](../database/schema-overview.md)
- [Monitoring & Diagnostics](../operations/monitoring.md)
