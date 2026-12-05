# Extension Module — Organization Scope & Units (`organization_scope`)

## 1. Tujuan Bisnis & Ruang Lingkup
Ekstensi **`organization_scope`** menyediakan fondasi multi-unit organisasi hierarkis (`organization_units`), penugasan ruang lingkup data pengguna (`iam_user_scopes`), serta trait **`HasDataScope`** berprinsip *fail-closed* untuk membatasi visibilitas baris data (Row-Level Security) per unit kerja/cabang/departemen.

- **Tier 1 Gate:** `EXT_ORGANIZATION_SCOPE_ENABLED` (`config/platform.php:76-79`, default `true`)
- **Tier 2 Gate:** `module.organization_scope` (`routes/web.php:166,192`, `config/sidebar.php:189-191,198-200`)
- **Extension Class:** `App\Extensions\OrganizationScope\OrganizationScopeExtension`
- **Status Implementasi:** **Implemented (Unattached — 0 Model Menggunakan `HasDataScope`)**

---

## 2. Komponen & Traceability Kode

| Lapisan | File Implementasi Aktual |
| :--- | :--- |
| **Extension, Service & Trait** | `app/Extensions/OrganizationScope/{OrganizationScopeExtension,Services/OrganizationScopeService,Traits/HasDataScope}.php` (proxy `app/Traits/HasDataScope.php`) |
| **Livewire UI & Routes** | `app/Livewire/Extensions/OrganizationScope/OrganizationUnitManager.php` (`GET /system/organization-units`), `app/Livewire/System/Iam/IamUserScopeManager.php` (`GET /system/iam/scopes`) |
| **Models & 2 Tables** | `App\Extensions\OrganizationScope\Models\OrganizationUnit` (`organization_units`), `App\Platform\Iam\IamUserScope` (`iam_user_scopes`) (`database/migrations/extensions/organization_scope/0001_01_15_000000_create_organization_scope_tables.php`) |
| **Policy & Permissions** | `OrganizationUnitPolicy` (cek Tier 1 + Tier 2); `organization_scope.view`, `organization_scope.manage`, `iam.scopes.view`, `iam.scopes.manage` |

---

## 3. Temuan Teknis & Kesenjangan Terverifikasi
1. **Belum Terpasang pada Model Bisnis Mana Pun:** Grep seluruh repositori membuktikan **0 model** menggunakan `HasDataScope` (termasuk `User`, `FormSubmission`, `FormAnswer`, `ImportJob`). Modul ini siap pakai sebagai fondasi untuk `app/Modules/*`, tetapi belum aktif membatasi data bawaan.
2. **Audit Actor Scope Selalu `null`:** `UnifiedAuditLogger::resolveActor():279` memeriksa `method_exists($actor, 'iamScopes')`, tetapi `App\Models\User` tidak mendefinisikan relasi `iamScopes()`, sehingga `actor_scope_type` & `actor_scope_id` di `system_audit_logs` selalu kosong.
3. **Referential Integrity & Performa:** Relasi `OrganizationUnit <-> IamUserScope` terhubung secara longgar via string `scope_value = code` tanpa FK (mengubah `code` memutus scope). `organization_units` memiliki `UQ(code)` + `SoftDeletes` (bentrok saat re-create), tidak ada indeks `parent_id`, dan `OrganizationUnit::descendantIds()` (`:120-122`) memuat seluruh tabel ke RAM pada setiap pemanggilan.

---

## 4. Dokumen Terkait
- [Core IAM Module](../core-iam/README.md)
- [Data Integrity Audit](../../database/data-integrity.md)
- [Module Development Guide](../../development/module-development.md)
