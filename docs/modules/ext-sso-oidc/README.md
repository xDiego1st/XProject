# Extension Module — Opt-In Enterprise SSO / OIDC (`sso_oidc`)

> **Status Implementasi Terverifikasi: `Implemented — Strictly Opt-In` (Stage 4 — `EXT_SSO_OIDC_ENABLED=false` default per `DEC-12`, `PROP-INT-02`)**

---

## 1. Gambaran Umum & Prinsip `DEC-12`
- **Extension Class:** `app/Extensions/SsoOidc/SsoOidcExtension.php` (`key = 'sso_oidc'`, `featureFlagKey = 'module.sso_oidc'`).
- **Tier 1 Toggle (Opt-In Ketat):** `EXT_SSO_OIDC_ENABLED=false` secara default di `config/platform.php` dan `.env.example`. Saat nonaktif, seluruh rute `/auth/oidc/*` dan `/system/sso-oidc` gagal tertutup (**HTTP 404/403**) dan Core Auth tetap 100% lokal tanpa dependensi IdP eksternal.
- **Migrasi:** `database/migrations/2026_12_05_000015_create_sso_oidc_tables.php` (**2 tabel:** `sso_oidc_providers`, `sso_oidc_identities`).

---

## 2. Arsitektur & Hardening Keamanan OIDC
- **Models:**
  - `app/Extensions/SsoOidc/Models/SsoOidcProvider.php` — menyimpan `client_secret` terenkripsi, `issuer_url`, pemetaan grup-ke-role, dan flag `auto_provision_users`.
  - `app/Extensions/SsoOidc/Models/SsoOidcIdentity.php` — relasi subjek IdP (`sub`) ke `User`.
- **OIDC Client Service:** `app/Extensions/SsoOidc/Services/OidcClientService.php`:
  - Mendukung OIDC Discovery + **PKCE `S256`**, validasi **`state` & `nonce`** anti-CSRF/replay, verifikasi klaim JWT (`iss`, `aud`, `exp`, `nonce`), serta audit `SystemAuditLog::STREAM_AUTH`.
  - **Anti-Eskalasi `SUPER-ADMIN` Mutlak:** pemetaan klaim grup eksternal maupun *auto-provisioning* secara tidak bersyarat memblokir pemberian role `SUPER-ADMIN` atau role level >= 100.
  - Login lokal *break-glass* administrator selalu dipertahankan pada `resources/views/auth/login.blade.php`.
- **Controller, Policy & UI:**
  - `app/Http/Controllers/Extensions/SsoOidcController.php` (`GET /auth/oidc/{providerSlug}/redirect`, `GET /auth/oidc/{providerSlug}/callback`).
  - `app/Policies/SsoOidcPolicy.php` (`sso_oidc.manage`, fail-closed saat ekstensi mati).
  - `app/Livewire/Extensions/SsoOidc/SsoProviderManager.php` (`GET /system/sso-oidc`).

---

## 3. Pengujian
- `tests/Feature/Stage4/Step8SsoOidcExtensionTest.php` — memverifikasi default opt-in mati (404), alur PKCE/state/nonce, dan blokir eskalasi `SUPER-ADMIN`.

---

## 4. Dokumen Terkait
- [Modules Index](../README.md)
- [Core Auth & Users](../core-auth-and-users/README.md)
- [Product Evolution Roadmap](../../roadmap/product-roadmap.md)
