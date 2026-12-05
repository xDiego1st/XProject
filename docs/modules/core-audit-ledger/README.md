# Core Module — Unified Audit Ledger

## 1. Tujuan Bisnis & Ruang Lingkup
**Core Audit Ledger** mengkonsolidasikan seluruh pencatatan aktivitas sistem, autentikasi, mutasi IAM, perubahan data model, akses data sensitif, keamanan, dan workflow ke dalam satu tabel *append-only* (`system_audit_logs`, `DEC-08`) yang tahan manipulasi melalui rantai kriptografi `HMAC-SHA-256`, redaksi PII otomatis, pelacakan `X-Correlation-ID`, dan pengarsipan bulanan terenkripsi.

---

## 2. Komponen & Traceability Kode

| Lapisan | File Implementasi Aktual |
| :--- | :--- |
| **Platform Audit Core** | `app/Platform/Audit/{CorrelationContextMiddleware,UnifiedAuditLogger,AuditPiiRedactor,RecordAuditEventJob,SystemAuditLog,AuditableModel,AuditIntegrityVerifier,AuditArchiveService,ActivityLog}.php` |
| **Livewire UI** | Kanonis: `app/Livewire/Platform/Audit/{UnifiedAuditExplorer,MyActivityLog}.php`, `app/Livewire/System/Iam/IamAuditLog.php` *(legacy `UserActivityLogPage` dihapus di Stage 1; `/system/audit/user-activity` dialihkan ke `/system/audit?stream=USER_ACTIVITY`)* |
| **Commands & Jobs** | `app/Console/Commands/{AuditVerifyIntegrityCommand,AuditArchiveCommand}.php`, `app/Jobs/Tracked/ExportAuditLogsJob.php` |
| **Policy & Proxy** | `app/Policies/AuditTrailPolicy.php`, proxy `app/Models/System/SystemAuditLog.php` |
| **Routes & Tables** | `GET /system/audit`, `GET /account/my-activity`, `GET /system/iam/audit-logs`; tabel `system_audit_logs` (`0001_01_03_000000`, drop tabel lama di `2026_12_04_000002`) |

---

## 3. Delapan Stream Audit Kanonis (`SystemAuditLog`)

| Stream | Sumber Utama | Catatan Aktual |
| :--- | :--- | :--- |
| `AUTH` | Login/logout (`LogSuccessfulLogin`, `LogFailedLogin`, `LogLogout`), reset OTP, forced password change | Diselaraskan ke `STREAM_AUTH` pada Stage 1 (`SecurityCenter` membaca `[STREAM_AUTH, STREAM_SECURITY]` untuk kompatibilitas historis). |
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
- **Status 5 Isu Kritis/High (Update Stage 1):**
  1. **[Resolved — Stage 1]** Legacy `UserActivityLogPage` dihapus dan `/system/audit/user-activity` dialihkan ke `/system/audit?stream=USER_ACTIVITY`.
  2. **[Resolved — Stage 1]** `AuditIntegrityVerifier` kini mendeteksi penghapusan baris awal partisi (`1..k`) dengan mewajibkan `chain_seq === 1` & genesis `prev_hmac`.
  3. **[Resolved — Stage 1]** `RecordAuditEventJob` kini melempar ulang `LockTimeoutException` agar job melakukan retry aman (tidak lagi menulis tanpa lock).
  4. **[Resolved — Stage 1]** Fallback literal `'xproject-audit-fallback'` di `SystemAuditLog` dihapus pada mode produksi (wajib `AUDIT_HMAC_SECRET`/`APP_KEY` valid).
  5. **[Open — Stage 2]** Belum ada scheduler/command untuk membuat partisi bulanan baru di PostgreSQL (`system_audit_logs_YYYY_MM`), dan `AuditArchiveService` masih perlu streaming archive & batch delete agar bebas amplifikasi RAM ~4x.

---

## 5. Dokumen Terkait
- [Logging & Audit Mechanism](../../mechanisms/logging-audit.md)
- [Database Schema Overview](../../database/schema-overview.md)
- [Security Audit Findings](../../security/audit-findings.md)
