# Security Overview, Cryptography Architecture & Threat Model

## 1. Kontrol Keamanan Aktif pada xProject

| Domain Keamanan | Mekanisme Aktif | Referensi Implementasi |
| :--- | :--- | :--- |
| **CSRF Protection** | `VerifyCsrfToken` dengan `$except = []` (0 pengecualian) | `app/Http/Middleware/VerifyCsrfToken.php`, `bootstrap/app.php:74` |
| **Transport & Security Headers** | `SecurityHeaders`: HSTS 2 tahun (`includeSubDomains; preload`), `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `COOP`, `CORP`, CSP Nonce | `app/Http/Middleware/SecurityHeaders.php`, `app/Platform/Security/CspNonceService.php`, `config/csp.php` |
| **Sudo Mode (10 Menit)** | Verifikasi ulang password (`auth.password_confirmed_at`) untuk aksi destruktif/sensitif (ubah role SUPER-ADMIN, DB kill/VACUUM, Maintenance, Scheduler run, Cloud cred edit) | `app/Platform/Iam/SudoModeService.php` |
| **Private Media & Path Jail** | Fail-closed `MediaPolicy`, `PathJail::resolveUnderRoot()`, signed URL (15m), `Content-Disposition: attachment` paksa untuk semua non-raster | `app/Http/Controllers/MediaController.php`, `app/Policies/MediaPolicy.php`, `app/Platform/Storage/Support/PathJail.php` |
| **Raster Upload Sanitizer** | Validasi magic bytes/`finfo`, blokir double-extension & payload skrip, **re-encoding GD** pada logo/branding, foto profil, dan tanda tangan | `RasterImageUploadService.php`, `SecureProfilePhoto.php`, `SignatureService.php` |
| **HTML Sanitizer** | DOMDocument allowlist untuk login notice & teks legal (menghapus `<script>`, atribut `on*`, dan skema URI berbahaya) | `app/Platform/Auth/Support/HtmlNoticeSanitizer.php` |
| **SSRF & Open Redirect Guard** | `UrlSafetyValidator`: HTTPS-only, DNS A+AAAA check memblokir RFC1918/loopback/CGNAT/link-local/metadata/ULA; validasi internal path | `app/Platform/Security/UrlSafetyValidator.php` |
| **Anti-RCE Scheduler & SQL Sandbox** | `SchedulerAllowlistService` (SHA-256 deterministic ID + denylist) & `DatabaseQueryAstValidator` (SELECT/WITH-only + rollback transaction sandbox + `DatabasePiiSanitizer`) | `app/Platform/System/SchedulerAllowlistService.php`, `app/Platform/System/Database/DatabaseQueryAstValidator.php` |
| **CLI-Only Disaster Restore** | Pemulihan backup diblokir dari Web UI (`DEC-11`); eksekusi CLI `platform:backup-restore` dengan verifikasi SHA-256, AES-256 ZIP, pre-restore snapshot, dan `Process::env()` tanpa interpolasi shell | `app/Console/Commands/BackupRestoreCommand.php`, `config/platform.php:55` |
| **Tamper-Evident Audit Ledger** | `system_audit_logs` append-only dengan rantai `HMAC-SHA-256` per partisi bulanan, `AuditPiiRedactor`, dan `CorrelationContextMiddleware` | `app/Platform/Audit/*` |

---

## 2. Arsitektur Enkripsi Field, Blind Index & Key Management

Spesifikasi kriptografi berikut diimplementasikan secara tergeneralisasi pada `app/Platform/Security/EncryptedFieldService.php` dan `config/security.php` (diserap dari spesifikasi desain `docs/archive/legacy-docs/security/data-protection/`):

### 2.1 Authenticated Encryption (`AES-256-GCM`)
- **Primitives:** `AES-256-GCM`, 96-bit CSPRNG nonce (`random_bytes(12)`), 128-bit authentication tag.
- **Domain-Bound AAD:** `{app_slug}:v1:{domain}:{key_version}` — mencegah serangan *ciphertext swapping* lintas kolom atau lintas tabel (*T4*).
- **Wire Format Self-Describing:** `enc:v1:{keyVersion}:{base64url(nonce || tag || ciphertext)}` dengan fallback dekripsi transparan untuk format lama Laravel `Crypt` (`v0`).
- **IAM-Gated Reveal & Export:** `revealForUser()` memeriksa izin `security.sensitive.reveal` dan mencatat akses masked ke `UnifiedAuditLogger` (`STREAM_SENSITIVE_ACCESS`); `canExport()` memeriksa `security.sensitive.export`.

### 2.2 Blind Indexing (`HMAC-SHA-256`)
- Memisahkan pool kunci enkripsi (`keys`) dari pool kunci blind index (`blind_index_keys`) dan `APP_KEY`.
- Normalisasi input (trim + kolaps spasi Unicode) sebelum menghitung `HMAC-SHA-256("{app_slug}:{domain}:{clean}", key)`.
- Mendukung rotasi kunci *zero-downtime*: `allBlindIndexes()` mengembalikan seluruh kandidat hash dari versi kunci aktif + terdahulu untuk query `WHERE ..._hash IN (...)`.

### 2.3 Manajemen Kunci & Rotasi
- Mendukung file keyring JSON eksternal (`FIELD_ENCRYPTION_KEYRING_PATH`, rekomendasi permission OS `0400`/`0440` di luar webroot dan di luar direktori backup), variabel environment (`FIELD_ENCRYPTION_KEY_V1/V2`, `PLATFORM_CRYPTO_KEYS`), serta fallback HKDF opsional (`allow_hkdf_fallback`).
- **Catatan Batasan:** Integrasi KMS/Vault *envelope encryption* belum dibangun di kode dan tetap menjadi panduan operasional/roadmap.

---

## 3. STRIDE Threat Model (`T1`–`T9`)

| ID | Ancaman | Mitigasi di xProject | Status & Batasan |
| :---: | :--- | :--- | :--- |
| **T1** | Pengungkapan Dump Database / Backup | Enkripsi `AES-256-GCM` field sensitif + backup terenkripsi AES-256 + `AuditPiiRedactor` | Kuat bila `BACKUP_ARCHIVE_PASSWORD` & `encryptSensitive: true` aktif (saat ini API `FormController` belum mengaktifkannya). |
| **T2** | Kebocoran via Log / Queue / Telescope | `AuditPiiRedactor`, `LogTailViewerService` regex mask, `TelescopeServiceProvider` hide 11 params + 5 headers | Masih ada kebocoran plaintext PII di `jobs.payload` (`NotificationOrchestrator`) & `SendWhatsAppMessage.php`. |
| **T3** | *Equality Leakage* & Brute-Force Offline Blind Index | Domain separation + kunci `HMAC-SHA-256` terpisah dari kunci enkripsi | Perlu pemisahan akses DB vs keyring; tidak cocok untuk data entropi sangat rendah tanpa salting tambahan. |
| **T4** | *Ciphertext Domain-Swap* (pindah ciphertext antar kolom/row) | AAD terikat `{app_slug}:v1:{domain}:{key_version}` | Terverifikasi pada `EncryptedFieldService`. |
| **T5** | Eskalasi Hak Akses / IDOR Aplikasi | `UnifiedAuthorizationService`, 23 Policy, Sudo Mode, `MediaPolicy` | **Terkompromi** oleh celah `SEC-C01`..`SEC-C08` di IAM/API/Livewire — wajib remediasi P0. |
| **T6** | Manipulasi & Penghapusan Jejak Audit | Append-only hook + rantai `HMAC-SHA-256` + `audit:verify-integrity` | Terbatas oleh *prefix-deletion blindspot* (`SEC-H09`), lock fallthrough (`SEC-H10`), dan belum ada `REVOKE` DB-level. |
| **T7** | SSRF, Open Redirect & Arbitrary File Overwrite | `UrlSafetyValidator`, `PathJail`, `SchedulerAllowlistService` | **Terkompromi** oleh SSRF `PageDinamisForm` (`SEC-C07`) & disk "private" di `storage/app/public` (`SEC-C09`). |
| **T8** | XSS & Script Injection | Blade auto-escape, `HtmlNoticeSanitizer`, GD re-encoding, CSP Nonce | **Terganggu di produksi** oleh konflik `livewire.csp_safe=false`, ~55 inline `on*`, dan `ToastMagic` tanpa nonce (`SEC-C12`). |
| **T9** | Kompromi Root OS / RCE Memori Aplikasi | Di luar batas proteksi enkripsi level aplikasi (jujur secara arsitektur) | Memerlukan isolasi OS/container, secret manager eksternal (KMS/Vault), dan patch CVE framework/runtime rutin. |

---

## 4. Dokumen Terkait
- [Security Audit Findings Register](audit-findings.md)
- [Security Remediation Recommendations](recommendations.md)
- [Core Security Center Module](../modules/core-security-center/README.md)
