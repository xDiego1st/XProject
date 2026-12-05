# Core Module — Security Center, Firewall, CSP & Field Encryption

## 1. Tujuan Bisnis & Ruang Lingkup
Modul **Core Security Center** menyediakan kontrol pertahanan berlapis (*defense-in-depth*) untuk seluruh platform **xProject**: IP Firewall & Honeypot, Security Policy Enforcer (18 aturan + skor postur), Content Security Policy berbasis Nonce (`@nonce`), Field-Level Encryption (`AES-256-GCM`) dengan Blind Indexing (`HMAC-SHA-256`), serta validasi SSRF & Open Redirect (`UrlSafetyValidator`).

---

## 2. Komponen & Traceability Kode

| Lapisan | File Implementasi Aktual |
| :--- | :--- |
| **Platform Security Core** | `app/Platform/Security/{FirewallService,SecurityPolicyEnforcer,CspNonceService,EncryptedFieldService,UrlSafetyValidator,SessionInventoryService}.php` *(Catatan: `SessionInventoryService` 282L memiliki 0 pemanggil!)* |
| **Middleware & Controllers** | `app/Http/Middleware/{CheckIpBlacklist,SecurityHeaders,VerifyCsrfToken,CheckStaticToken}.php`, `app/Http/Controllers/Security/BlockedController.php`, `app/Http/Controllers/Api/Security/CspViolationReportController.php` |
| **UI & Services** | `app/Livewire/System/SecurityCenter.php`, `app/Livewire/System/Iam/IamSecuritySetting.php`, `app/Livewire/Modals/ModalSecurityOtp.php`, `app/Services/System/SecurityCenterService.php` (proxy `FirewallService.php`) |
| **Jobs, Commands & Policies** | `app/Jobs/Tracked/{BulkFirewallActionJob,BulkUnblockIpJob}.php`, `app/Console/Commands/{ResetSecurityFirewallBlockCommand,CspAuditAndRefactorCommand}.php`, `app/Policies/SecurityCenterPolicy.php` |
| **Config & Table** | `config/{security,csp,cors,hashing}.php`, tabel `ip_blacklists` (`App\Models\System\IpBlacklist`) |

---

## 3. Empat Pilar Kontrol Keamanan & Kondisi Aktual

### 3.1 Field-Level Encryption & Blind Index (`EncryptedFieldService` — Kekuatan Arsitektur)
- **Cipher & Wire Format:** `AES-256-GCM` dengan 96-bit CSPRNG nonce, 128-bit GCM auth tag, dan domain-bound AAD (`{app_slug}:v1:{domain}:{key_version}`). Format teks: `enc:v1:{keyVersion}:{base64url(nonce||tag||ciphertext)}` dengan fallback baca `v0` (Laravel `Crypt`).
- **Blind Indexing:** `HMAC-SHA-256` terpisah domain (`{app_slug}:{domain}:{normalized}`) menggunakan pool kunci terpisah (`blind_index_keys`). `allBlindIndexes()` mengembalikan seluruh kandidat hash dari versi kunci aktif + rotasi untuk query zero-downtime `WHERE ..._hash IN (...)`.
- **Key Management (`config/security.php`):** mendukung file JSON keyring eksternal (`FIELD_ENCRYPTION_KEYRING_PATH`, mode `0400`/`0440` di luar webroot & backup), peta kunci env (`FIELD_ENCRYPTION_KEY_V1/V2`, `PLATFORM_CRYPTO_KEYS`), serta fallback HKDF opsional.
- **IAM-Gated Reveal & Export:** `revealForUser()` memeriksa `security.sensitive.reveal` dan menulis audit `STREAM_SENSITIVE_ACCESS`; `canExport()` memeriksa `security.sensitive.export`.
- **Catatan Adopsi:** Saat ini baru dimanfaatkan oleh `DynamicForms` (`FormSubmissionService` dengan default `$encryptSensitive = false`, sehingga API `FormController` belum mengaktifkannya!), dan belum ada kolom `*_hash` blind index pada tabel migrasi aktif.

### 3.2 URL Safety Validator (`UrlSafetyValidator`)
- Melindungi SSRF (`isSafeExternalUrl`: HTTPS-only, blokir kredensial URL, DNS A+AAAA check memblokir RFC1918/loopback/CGNAT/link-local/metadata/ULA/IPv4-mapped-IPv6) dan Open Redirect (`isInternalSafeUrl`). Digunakan di 7 modul; terlewat di `PageDinamisForm::executeFieldAction()`.

### 3.3 IP Firewall & Security Policy Enforcer (Temuan Kritis)
- **Manual Block/Unblock, Bulk Unblock, Account Unlock, & Session Kill:** berfungsi di `/system/security-center`.
- **4 Celah Serius:**
  1. `trustProxies(at: '*')` (`bootstrap/app.php:39-46`) memungkinkan spoofing `X-Forwarded-For: 127.0.0.1` untuk melewati seluruh IP Firewall & rate limit (`C-5`).
  2. `FirewallService.php:361` keluar lebih awal pada seluruh registered route, sehingga inspeksi WAF SQLi/XSS/LFI & bad-bot (`:375,:383`) **tidak pernah berjalan pada route valid** (`H-4`).
  3. `LogFailedLogin.php:77-82` crash karena mismatch named parameter PHP 8 pada `blockIp()` (`H-3`).
  4. **8 dari 18 aturan `SecurityPolicyEnforcer`** (`require_2fa`, `mandatory_2fa_roles`, `remember_me_days`, `login_alert_notification`, `password_expiry_days`, `password_history_count`, `session_timeout_minutes`, `strict_session_ip`) tidak memiliki penegakan runtime, dan `ip_whitelist_enabled` bekerja terbalik (`H-5`).

### 3.4 Content Security Policy (`CspNonceService` + `SecurityHeaders` + `/api/csp-violations`)
- 100% tag `<script>` di 270 Blade view sudah menyertakan `@nonce`, dan `POST /api/csp-violations` (`throttle:60,1`) berjalan baik.
- **Blocker Produksi Kritis:** Di `production`, `SecurityHeaders.php:31-32` memaksa CSP ketat aktif tanpa `'unsafe-eval'`, sedangkan `config/livewire.php:257` meng-hardcode `'csp_safe' => false` (mengabaikan `LIVEWIRE_CSP_SAFE=true` di `.env.example`), ~55 atribut HTML inline `onclick`/`onchange` masih ada di Blade (termasuk tombol Logout), dan `ToastMagic::scripts()` tidak mengirim `nonce`!

---

## 4. Dokumen Terkait
- [Security Overview & Threat Model (T1–T9)](../../security/security-overview.md)
- [Security Audit Findings](../../security/audit-findings.md)
- [Security Recommendations](../../security/recommendations.md)
