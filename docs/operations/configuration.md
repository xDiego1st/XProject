# Configuration Management Operations

## 1. Inventaris Konfigurasi Aktual (`config/` — 38 File)
**xProject** memuat **38 file konfigurasi** di `config/` dengan total **265 kunci `env()` unik** yang dirujuk kode PHP, dibandingkan **91 kunci** pada `.env.example` (**187 kunci belum terdokumentasi di `.env.example`**, sementara **13 kunci di `.env.example` tidak dirujuk PHP**).

### Kelompok Utama `config/`
- **Core Platform & Modularity:** `platform.php`, `sidebar.php`, `page-access.php`, `roles.php`, `permission.php`, `job-registry.php`.
- **Security & Auth:** `auth.php`, `fortify.php`, `jetstream.php`, `sanctum.php`, `security.php`, `csp.php`, `cors.php`, `session.php`, `hashing.php`.
- **Infrastructure & Storage:** `app.php`, `database.php`, `cache.php`, `queue.php`, `filesystems.php`, `media-library.php`, `backup.php`, `logging.php`, `broadcasting.php`, `reverb.php`, `mail.php`, `services.php`.
- **Notifications & UI:** `wa-notifications.php`, `waku.php`, `livewire.php`, `view.php`, `styles.php`, `laravel-toaster-magic.php`, `telescope.php`.
- **Extensions & Legacy:** `dinamis-form.php`, `visitor.php`, `dompdf.php` (unused/unsafe), `mapping.php` (legacy SIDAK).

---

## 2. Variabel Environment Kritis yang Hilang dari `.env.example`

| Domain | Variabel Wajib Produksi yang Tidak Ada di `.env.example` | Dampak Bila Dibiarkan Default |
| :--- | :--- | :--- |
| **Audit Ledger** | `AUDIT_HMAC_SECRET`, `AUDIT_RETENTION_DAYS`, `AUDIT_QUEUE` | `hmac_secret` jatuh ke `APP_KEY` + fallback literal `'xproject-audit-fallback'` |
| **Field Crypto** | `FIELD_ENCRYPTION_KEYRING_PATH`, `FIELD_ENCRYPTION_KEY_V1/V2`, `FIELD_BLIND_INDEX_*`, `PLATFORM_CRYPTO_KEYS` | Jatuh ke HKDF dari `APP_KEY` (tidak terpisah pool kunci) |
| **Backup** | `BACKUP_ARCHIVE_PASSWORD`, `BACKUP_DISK`, `BACKUP_NOTIFICATION_EMAIL` | Arsip backup **tidak terenkripsi (`null`)** & email alert ke `'admin@example.com'` |
| **CSP & Security** | `CSP_ENABLED`, `CSP_REPORT_ONLY`, `CSP_REPORT_URI`, `CSP_ALLOW_EVAL`, `SECURITY_*` (14 kunci) | Risiko patah UI produksi saat CSP ketat aktif (`SEC-C12`) |
| **Session & Storage** | `SESSION_SECURE_COOKIE`, `SESSION_DOMAIN`, `SESSION_SERIALIZATION`, `PLATFORM_PRIVATE_DISK`, `PLATFORM_SIGNED_URL_TTL` | Cookie `secure` bernilai `null`; `private_disk` default `'local'` bukan `'private'` |
| **Auth** | `AUTH_REGISTRATION_ENABLED`, `AUTH_EMAIL_VERIFICATION_REQUIRED`, `AUTH_OTP_TTL_MINUTES`, `AUTH_OTP_MAX_ATTEMPTS`, `PLATFORM_HOME_REDIRECT` | Tidak eksplisit saat audit env deployment |

---

## 3. Kunci Berbahaya, Mati, atau Melanggar `config:cache`
1. **Berbahaya di `.env.example:7`:** `DEBUGBAR_ENABLED=true` — wajib `false` di staging/produksi.
2. **Kunci Mati di `.env.example`:** `LIVEWIRE_CSP_SAFE=true` (`:103`) diabaikan karena `config/livewire.php:257` hardcode `false`; `EXT_WORKFLOW_ENABLED=true` (`:107`) tidak punya entri di `config/platform.php`.
3. **Bug Kunci Laravel 13 (`config/cache.php:18`):** membaca `CACHE_DRIVER`, bukan `CACHE_STORE`. `.env.example:23` juga memakai `BROADCAST_DRIVER` lama (tetap jalan lewat fallback `config/broadcasting.php:18`).
4. **2 Pemanggilan `env()` di Luar `config/` (Rusak Saat `config:cache`):** `CheckStaticToken.php:13` (`APP_STATIC_API_TOKEN`) dan `Api/AuthController.php:58` (`TOKEN_EXPIRES_IN`).

---

## 4. Dokumen Terkait
- [Settings Mechanism](../mechanisms/settings.md)
- [Deployment Overview](deployment-overview.md)
- [Local Setup](../development/local-setup.md)
