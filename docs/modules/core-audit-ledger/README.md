# Core Module — Unified Audit Ledger

## 1. Tujuan Bisnis & Ruang Lingkup
**Core Audit Ledger** mengkonsolidasikan seluruh pencatatan aktivitas sistem, autentikasi, mutasi IAM, perubahan data model, akses data sensitif, keamanan, dan workflow ke dalam satu tabel *append-only* (`system_audit_logs`, `DEC-08`) yang tahan manipulasi melalui rantai kriptografi `HMAC-SHA-256`, redaksi PII otomatis, pelacakan `X-Correlation-ID`, dan pengarsipan bulanan terenkripsi.

---

## 2. Komponen & Traceability Kode

| Lapisan | File Implementasi Aktual |
| :--- | :--- |
| **Platform Audit Core** | `app/Platform/Audit/{CorrelationContextMiddleware,UnifiedAuditLogger,AuditPiiRedactor,RecordAuditEventJob,SystemAuditLog,AuditableModel,AuditIntegrityVerifier,AuditArchiveService,ActivityLog}.php` |
| **Livewire UI** | Kanonis: `app/Livewire/Platform/Audit/{UnifiedAuditExplorer,MyActivityLog}.php`, `app/Livewire/System/Iam/IamAuditLog.php`. **Broken Legacy:** `app/Livewire/System/Audit/UserActivityLogPage.php` |
| **Commands & Jobs** | `app/Console/Commands/{AuditVerifyIntegrityCommand,AuditArchiveCommand}.php`, `app/Jobs/Tracked/ExportAuditLogsJob.php` |
| **Policy & Proxy** | `app/Policies/AuditTrailPolicy.php`, proxy `app/Models/System/SystemAuditLog.php` |
| **Routes & Tables** | `GET /system/audit`, `GET /account/my-activity`, `GET /system/iam/audit-logs`; tabel `system_audit_logs` (`0001_01_03_000000`, drop tabel lama di `2026_12_04_000002`) |

---

## 3. Delapan Stream Audit Kanonis (`SystemAuditLog`)

| Stream | Sumber Utama | Catatan Aktual |
| :--- | :--- | :--- |
| `AUTH` | Reset OTP, forced password change | *Inkonsistensi:* `LogSuccessfulLogin`, `LogFailedLogin`, `LogLogout` justru mencatat pada `STREAM_SECURITY`, bukan `STREAM_AUTH`. |
| `IAM` | Sinkronisasi permission, role, overrides, feature flags, access requests | Ditampilkan khusus di `/system/iam/audit-logs`. |
| `SECURITY` | Firewall block/unblock, login/logout, unlock akun, CSP violation, scheduler RCE blocked | Aktif di `FirewallService`, `SecurityCenterService`, `Log*Login`. |
| `DATA_DIFF` | Trait `AuditableModel` (`old_values` & `new_values`) | Baru dipasang di 6 model (`User`, `FormAnswer`, `FormSubmission`, `OrganizationUnit`, `LetterFormat`, plus 2 model WA deprecated). |
| `SENSITIVE_ACCESS` | `EncryptedFieldService::revealForUser()` | Mencatat aktor & preview tersamar saat mengungkap field terenkripsi. |
| `USER_ACTIVITY` | Facade `ActivityLog` | Wrapper menuju `UnifiedAuditLogger`. |
| `SYSTEM` | Backup, restore, maintenance mode, storage quarantine, DB monitor | Aktif di layanan operasi sistem. |
| `WORKFLOW` | Transisi status workflow | Konstanta tersedia; ekstensi `workflow` belum dibangun. |

---

## 4. Prinsip Desain & Keterbatasan Terverifikasi (Dari Audit + Threat Model)
- **"Audit the Auditors" & STRIDE:** Ekspor log (`ExportAuditLogsJob`), verifikasi integritas (`audit:verify-integrity`), dan pengarsipan (`audit:archive`) dirancang untuk diaudit dan menjaga prinsip *non-repudiation*. Pada produksi PostgreSQL, direkomendasikan menjalankan `REVOKE UPDATE, DELETE ON system_audit_logs FROM app_user` di level DB karena Eloquent mass-delete masih melewati hook model.
- **5 Isu Kritis/High yang Harus Diperbaiki:**
  1. `UserActivityLogPage.php:108,110,139,184-186` crash SQL 500 (kolom `summary`/`actor_email` tidak ada + mismatch huruf besar/kecil `severity`).
  2. `AuditIntegrityVerifier.php:84-95` tidak mendeteksi penghapusan baris awal partisi (`1..k`).
  3. `RecordAuditEventJob.php:115-120` jatuh ke mode tanpa lock saat `LockTimeoutException`.
  4. Belum ada scheduler/command untuk membuat partisi bulanan baru di PostgreSQL (`system_audit_logs_YYYY_MM`).
  5. `hmac_secret` default terikat ke `APP_KEY` dengan literal fallback `'xproject-audit-fallback'` (`SystemAuditLog.php:189`), dan `AuditArchiveService` mengalami amplifikasi RAM ~4x + delete satu-per-satu.

---

## 5. Dokumen Terkait
- [Logging & Audit Mechanism](../../mechanisms/logging-audit.md)
- [Database Schema Overview](../../database/schema-overview.md)
- [Security Audit Findings](../../security/audit-findings.md)
