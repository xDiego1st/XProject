# Module & Extension Development Guide

Dokumen ini menjelaskan cara membangun **Platform Extension** baru (di `app/Extensions/`) atau **Downstream Business Module** (di `app/Modules/`) yang patuh terhadap arsitektur 4 lapisan **xProject**.

---

## 1. Memilih Lokasi: `app/Extensions/` vs. `app/Modules/`

| Kriteria | `app/Extensions/<Name>/` | `app/Modules/<Domain>/` |
| :--- | :--- | :--- |
| **Tujuan** | Kapabilitas lintas-industri reusable (mis. `Workflow`, `Approval`, `Reporting`, `Webhooks`) | Fitur bisnis spesifik proyek turunan (mis. `Procurement`, `Helpdesk`, `Inventory`) |
| **Kontrol Aktivasi** | 2-Lapis (`config/platform.php` Tier 1 + `iam_feature_flags` Tier 2) | Bisa selalu aktif untuk proyek turunan, atau memakai Feature Flag Tier 2 |
| **Aturan Impor** | Hanya mengimpor `App\Platform\*` & `App\Platform\Contracts\*` | Hanya mengimpor `App\Platform\*`, `Contracts\*`, & Extension publik yang dibutuhkan |

---

## 2. Langkah Membuat Platform Extension Baru

### Langkah 1: Buat Kelas Extension (`PlatformExtensionContract`)
Buat `app/Extensions/MyFeature/MyFeatureExtension.php` yang mengimplementasikan `App\Platform\Contracts\PlatformExtensionContract`:
- `key(): string` -> `'my_feature'` (cocok dengan kunci di `config/platform.php`).
- `featureFlagKey(): string` -> `'module.my_feature'`.
- `isEnabled(): bool` -> cek `config('platform.extensions.my_feature.enabled', true)` + `FeatureFlagService::isEnabled($this->featureFlagKey())`.
- `permissions(): array` -> daftar permission (`my-feature.view`, `my-feature.manage`).
- `sidebarItems(): array` -> item menu fallback (cek `config('sidebar')` dulu untuk menghindari duplikasi).
- `registerFileManifests(RegisteredFileManifestRegistry $registry): void` -> daftarkan seluruh path file yang disimpan modul ini di database agar tidak dikarantina oleh `StorageService`!
- `boot(): void` -> daftarkan Policy (`Gate::policy(...)`), adapter (`ImportAdapterRegistry`, `SidebarCounterRegistry`, `DashboardWidgetRegistry`), dan observer.

### Langkah 2: Migrasi Terisolasi
Letakkan migrasi modul di `database/migrations/extensions/my_feature/`. `PlatformExtensionsServiceProvider::loadExtensionMigrations()` otomatis memuatnya hanya bila ekstensi aktif di `config/platform.php`.
- **Wajib multi-driver (`DEC-04`):** hindari sintaks PostgreSQL-only tanpa cabang MySQL/SQLite; tambahkan indeks eksplisit pada setiap kolom FK (PostgreSQL tidak meng-index FK secara otomatis).
- **Hindari benturan `SoftDeletes` + `UNIQUE`:** gunakan partial unique index (PG) atau kolom penanda unik ramah soft-delete.

### Langkah 3: Registrasi & Gating 2-Lapis
1. Daftarkan kunci `'my_feature'` di `config/platform.php` dengan `env('EXT_MY_FEATURE_ENABLED', true)`.
2. Tambahkan flag `module.my_feature` di `IamDefaultSeeder` dan permission di `RolesAndPermissionsSeeder`.
3. Bungkus rute di `routes/web.php` dengan `['auth', AuthenticateSession, 'verified', 'ensure.has.set.profile', 'menu.access', 'feature:module.my_feature']`.

### Langkah 4: Integrasi Kontrak Platform
- **Data Scoping:** terapkan `App\Extensions\OrganizationScope\Traits\HasDataScope` bila data perlu dibatasi per unit organisasi.
- **Audit Trail:** gunakan `App\Platform\Audit\AuditableModel` untuk pencatatan otomatis `DATA_DIFF`, atau panggil `UnifiedAuditLogger::record(...)` untuk aksi kustom.
- **Enkripsi Field Sensitif:** gunakan `App\Platform\Security\EncryptedFieldService` (`encrypt()` + `blindIndex()` + `revealForUser()`).
- **Bulk / Export / Import:** turunkan job dari `App\Platform\TaskQueue\TrackedJob` (antrean `bulk`/`exports`/`imports`), gunakan `StreamingXlsxWriter` + `FormulaInjectionSanitizer`, dan ikuti *Gmail Exclusion Model*.
- **Media Privat:** gunakan disk `'private'`, trait `HasPolymorphicMedia` (agar aman terhadap `media.model_id VARCHAR(255)` di PostgreSQL), dan buat metode `viewMedia`/`downloadMedia` di Policy model Anda agar `MediaPolicy` bekerja fail-closed.

---

## 3. Checklist Keamanan & Kualitas Modul Baru (Terintegrasi 7-Gate PRD Compliance)
- [ ] Seluruh method mutasi Livewire memiliki `Gate::authorize(...)` eksplisit dan properti ID memakai `#[Locked]`.
- [ ] **Rule 1 (Confirmations):** Seluruh aksi hapus, bulk action (`bulkButton`), cancel, reset, revoke, dan status kritis memakai SweetAlert2 (`$confirmAction` / `$confirmBulkAction` / `WithSweetAlert`) — 0 `wire:confirm` / `window.confirm` / `alert` / modal Yes/No duplikat.
- [ ] **Rule 2 (Notifications):** Seluruh notifikasi keberhasilan memakai ToastMagic (`WithSweetAlert::alertMessageSuccess()` / `ToastMagic::success()` sebelum redirect / `window.toastMagic.success()`) — 0 dead dispatch (`sweet-alert`, `toast`, `alert`).
- [ ] **Rule 3 (Select2 + Clear `X`):** Seluruh `<select>` di form, modal, dan `filterFields()` (`'type' => 'select2'`, `:filterFields="$this->filterFields()"`) memakai `<x-custom.forms.select2>` dengan search aktif & tombol Clear (`X`) yang tersinkron penuh dengan Livewire/reset.
- [ ] Halaman admin menggunakan `WithProgressiveDeferredLoad` + `<x-custom.shimmer.*>` dan komponen kanonis `<x-custom.table.*>` + `<x-custom.table.pagination>` + `<x-custom.tabs.scrollable-nav>`.
- [ ] Zero inline `onclick`/`onchange` dan zero inline `<style>` besar; lulus Light Mode & 5 Quad-Ancestor Dark Mode.
- [ ] Menyertakan Factory dan Feature Test terisolasi (`RefreshDatabase` + `Storage::fake()`, tanpa mengubah password akun DB eksisting) serta melampirkan **Gate 7 Final Compliance Report** ([`09-Mandatory-UI-UX-And-PRD-Governance-Standard.md`](../standards/09-Mandatory-UI-UX-And-PRD-Governance-Standard.md)).

---

## 4. Dokumen Terkait
- [Module Architecture](../architecture/module-architecture.md)
- [Coding Conventions](coding-conventions.md)
- [Testing Strategy](../quality/testing-strategy.md)
