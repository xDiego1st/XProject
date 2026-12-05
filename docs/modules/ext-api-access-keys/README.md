# Extension Module — API Access Keys (`api_access_keys`)

## 1. Tujuan Bisnis & Ruang Lingkup
Ekstensi **`api_access_keys`** menyediakan antarmuka manajemen token API berbasis **Laravel Sanctum** (`personal_access_tokens`) dengan *scoped abilities*, masa berlaku token, pemantauan jumlah permintaan (`request_count`), serta pencabutan token untuk integrasi mesin-ke-mesin.

- **Tier 1 Gate:** `EXT_API_ACCESS_KEYS_ENABLED` (`config/platform.php:88-91`, default `true`)
- **Tier 2 Gate:** `module.api_access_keys` (`routes/web.php:163`, `config/sidebar.php:287-289`)
- **Extension Class:** `App\Extensions\ApiAccessKeys\ApiAccessKeysExtension`
- **Status Implementasi:** **Implemented**

---

## 2. Komponen & Traceability Kode

| Lapisan | File Implementasi Aktual |
| :--- | :--- |
| **Extension & Policy** | `app/Extensions/ApiAccessKeys/ApiAccessKeysExtension.php`, `app/Policies/PersonalAccessTokenPolicy.php` (cek Tier 1 + Tier 2 + `access-keys.manage` atau owner) |
| **Service & Livewire** | `app/Services/System/AccessKeyService.php`, `app/Livewire/System/AccessKeyManagement/AccessKeyList.php` (`GET /system/access-key-management`) |
| **Table & Pruning** | `personal_access_tokens` (migrasi Core `0001_01_01_000000:194` menambahkan `request_count`); pembersihan token kedaluwarsa terjadwal harian `sanctum:prune-expired --hours=24` (`routes/console.php:32`) |
| **Permissions** | `access-keys.view`, `access-keys.manage` |

---

## 3. Temuan Teknis & Kesenjangan Terverifikasi
1. **Celah Route Jetstream `/user/api-tokens` (`[M-1]`):** Meskipun `ProfileSettings.php:20` menyembunyikan tab API bagi non-SUPER-ADMIN, route vendor Jetstream `GET /user/api-tokens` tetap terbuka untuk seluruh pengguna terautentikasi dan menerbitkan token tanpa kedaluwarsa (`config/sanctum.php:52` `'expiration' => null`).
2. **Stub Middleware Pelacak Hit:** `app/Http/Middleware/TrackTokenUsage.php` berupa stub kosong yang tidak terdaftar di `bootstrap/app.php`, sehingga mekanisme penambahan `request_count` per request API perlu diverifikasi bila dipakai untuk kuota/billing.
3. **Progressive Load:** `AccessKeyList` belum mengadopsi `WithProgressiveDeferredLoad`.

---

## 4. Dokumen Terkait
- [API Architecture](../../api/README.md)
- [Core IAM Permissions](../core-iam/permissions.md)
