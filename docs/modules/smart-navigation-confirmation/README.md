# Core Feature Module — Smart Navigation Confirmation

## 1. Tujuan & Ruang Lingkup
Dokumen ini mendokumentasikan arsitektur aktual **Smart Navigation Confirmation** di **xProject** (menggantikan dokumen warisan SIDAK yang telah diarsipkan di `docs/archive/legacy-docs/modules/smart-navigation-confirmation/`, sekaligus mempertahankan jalur referensi dari `AGENTS.md`).

Smart Navigation Confirmation mencegah pengguna/admin kehilangan sesi kerja atau formulir yang sedang diisi ketika mengklik tautan sidebar yang mengarah ke layout berbeda (mis. fullscreen/map/portal terpisah) atau URL eksternal, melalui modal konfirmasi client-side 0ms yang menawarkan opsi **"Buka di Tab Baru"** atau **"Lanjutkan di Tab Ini"**.

---

## 2. Komponen & Traceability Kode

| Komponen | Lokasi File Aktual |
| :--- | :--- |
| **Service Kanonis** | `app/Platform/Settings/SmartNavigationService.php` *(proxies: `app/Services/Sidebar/SmartNavigationService.php`, `app/Services/Navigation/SmartNavigationService.php`)* |
| **Integrasi Sidebar** | `app/Platform/Settings/SidebarService.php`, `config/sidebar.php`, `resources/views/partials/sidebar.blade.php` |
| **Settings UI** | `app/Livewire/Platform/Settings/SmartNavigationSettings.php` |
| **Modal Client-Side (Persisted)** | `resources/views/components/custom/modal/navigation-confirmation.blade.php` (dimuat dalam `@persist('smart-nav-modal')` pada `resources/views/layouts/base.blade.php`) |
| **Security Validator** | `app/Platform/Security/UrlSafetyValidator.php` (`isInternalSafeUrl`, `isSafeExternalUrl`) |
| **Tests** | `tests/Feature/SettingsAndSmartNavAuthzTest.php` |

---

## 3. Mekanisme Kerja Internal

1. **Konfigurasi Deklaratif Leaf-Only:** Metadata `navigation_confirm` (`enabled`, `layout`, `layout_name`, `desc`, `allow_new_tab`, `allow_same_tab`) hanya boleh dipasang pada menu **leaf** (tidak pernah pada parent accordion `.has-sub` / `.nk-menu-toggle`).
2. **Evaluasi & Anotasi Menu:** `SidebarService` menggabungkan aturan dari `config/sidebar.php` dan override runtime dari `web_settings` melalui `SmartNavigationService` (cache otomatis di-flush saat `WebSettings` berubah).
3. **Trigger 0ms Client-Side:** Klik pada item yang terkonfirmasi memicu event client-side `open-smart-nav-modal` dengan payload tersanitasi (`@js()`), membuka modal Bootstrap secara instan tanpa roundtrip Livewire, disertai *self-healing* `purgeOrphanedBackdrops()` untuk menghindari backdrop nyangkut saat `wire:navigate`.
4. **Proteksi Open Redirect & Tabnabbing (`SmartNavigationService::isSafeDestination()` — `:213-252`):**
   - Tautan internal divalidasi lewat `UrlSafetyValidator::isInternalSafeUrl()` (menolak `//`, `/\`, `\`, karakter kontrol, dan host asing).
   - Tautan eksternal wajib HTTPS, lolos `UrlSafetyValidator::isSafeExternalUrl()` (blokir IP privat/loopback/metadata via DNS), dan cocok dengan daftar `trusted_external_domains`.
   - Opsi buka tab baru mengeksekusi `window.open(url, '_blank', 'noopener,noreferrer')` secara sinkron dalam click handler (mencegah popup blocker & reverse tabnabbing).

---

## 4. Temuan Audit Terverifikasi
- **Config Key Mismatch (`app/Platform/Settings/SmartNavigationService.php:26,225`):** `getDefaultRules()` membaca `config('sidebar.smart_navigation_defaults', [])` dan `isSafeDestination()` membaca `config('sidebar.trusted_external_domains', [])`. Namun `config/sidebar.php` saat ini hanya mengembalikan array numerik daftar item menu tanpa kedua kunci tersebut, sehingga keduanya selalu mengevaluasi menjadi `[]` kecuali diisi melalui `web_settings`.

---

## 5. Dokumen Terkait
- [Core Settings, Sidebar & UI Kit](../core-settings-and-ui/README.md)
- [Settings Mechanism](../../mechanisms/settings.md)
- [Security Overview](../../security/security-overview.md)
