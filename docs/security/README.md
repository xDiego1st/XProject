# Security Documentation — Ringkasan Postur Keamanan xProject

Direktori ini mendokumentasikan arsitektur pertahanan aktif, model ancaman STRIDE, daftar lengkap temuan audit keamanan berbasis kode sumber & manifest dependensi, serta rencana remediasi terurut prioritas untuk **xProject (`ProjectStarter v2.0`)**.

---

## Ringkasan Eksekutif Postur Keamanan

**xProject** memiliki **rancangan kontrol keamanan inti yang sangat maju** (`EncryptedFieldService` AES-256-GCM + blind index, `UnifiedAuditLogger` HMAC-SHA-256, `MediaPolicy` fail-closed + `PathJail`, `UrlSafetyValidator` SSRF DNS check, `DatabaseQueryAstValidator` rollback EXPLAIN sandbox, `SchedulerAllowlistService` anti-RCE, `RasterImageUploadService` GD re-encoding, dan `SudoModeService`).

Namun, audit penuh terhadap 580 file PHP, 270 Blade view, 38 konfigurasi, 213 route, dan lockfile dependensi menemukan **kesenjangan penegakan (*enforcement gap*) serius pada implementasi aktual**, terutama pada beberapa endpoint IAM/API, utilitas Livewire umum, konfigurasi disk, serta CSP produksi:

| Severitas | Temuan Kode & Konfigurasi | Kerentanan Dependensi (`audit`) | Tindakan |
| :--- | :---: | :---: | :--- |
| **Critical** | **12** (`SEC-C01` .. `SEC-C12`) | **1** NPM (`form-data`) | **Wajib diperbaiki sebelum go-live (`P0`)** |
| **High** | **16** (`SEC-H01` .. `SEC-H16`) | **2** Composer (`laravel/framework`, `symfony/serializer`) + **11** NPM (`axios`, `vite`, `postcss`, dll.) | **Prioritas tinggi (`P0`–`P1`)** |
| **Medium** | **16** (`SEC-M01` .. `SEC-M16`) | **19+** Composer (`laravel/framework`, `symfony/*`, `phpunit`) + **7** NPM | **Stabilisasi (`P1`–`P2`)** |
| **Low & Info** | **9** (`SEC-L01`..`L07`, `SEC-I01`..`I02`) | **3** Composer Low + **18** Unspecified (`symfony/*`, `webauthn-lib`) | **Hardening (`P2`–`P3`)** |

> **Catatan Etika & Kebersihan Audit:** Seluruh pemeriksaan bersifat *read-only* tanpa eksploitasi aktif. Pemindaian secret pada `app/`, `config/`, `routes/`, dan `scripts/` menghasilkan **0 kredensial produksi hardcoded**; tidak ada nilai secret `.env` yang disalin ke dokumen mana pun.

---

## Navigasi Dokumen Keamanan

1. **[Security Overview & Threat Model](security-overview.md)** — Arsitektur kontrol keamanan aktif, spesifikasi AES-256-GCM / Blind Indexing / Key Rotation, dan STRIDE Threat Model (`T1`–`T9`).
2. **[Security Audit Findings Register](audit-findings.md)** — Daftar rinci seluruh **53 temuan kode/konfigurasi** + hasil `composer audit` (43 advisories) & `npm audit` (19 advisories) lengkap dengan bukti `file:line`, dampak, remediasi, dan status verifikasi.
3. **[Security Remediation Recommendations](recommendations.md)** — Playbook remediasi bertahap (`P0` Hotfix -> `P1` Hardening -> `P2` Defense-in-Depth) beserta matriks verifikasi pengujian.
