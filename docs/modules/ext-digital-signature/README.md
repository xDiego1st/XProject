# Extension Module — Digital Signature (`digital_signature`)

## 1. Tujuan Bisnis & Ruang Lingkup
Ekstensi **`digital_signature`** memungkinkan pejabat/role yang diizinkan mengunggah atau menggambar tanda tangan digital (raster `png`/`webp`) yang disanitasi ketat lewat GD re-encoding dan disimpan pada disk privat terisolasi untuk disematkan pada dokumen atau pratinjau terautentikasi.

- **Tier 1 Gate:** `EXT_DIGITAL_SIGNATURE_ENABLED` (`config/platform.php:84-87`, default `true`)
- **Tier 2 Gate:** `module.digital_signature` (`routes/web.php:114,117`, `config/sidebar.php:408-410`) + kebijakan peran `IamSetting::get('ttd.allowed_roles', ['SUPER-ADMIN', 'ADMIN'])`
- **Extension Class:** `App\Extensions\DigitalSignature\DigitalSignatureExtension`
- **Status Implementasi:** **Implemented**

---

## 2. Komponen & Traceability Kode

| Lapisan | File Implementasi Aktual |
| :--- | :--- |
| **Extension & Service** | `app/Extensions/DigitalSignature/DigitalSignatureExtension.php`, `app/Services/Signature/SignatureService.php` |
| **Controller & Livewire** | `app/Http/Controllers/Signature/SignatureController.php` (`GET /system/signature/preview/{userId}`), `app/Livewire/System/Signature/SignatureSetting.php` (`GET /system/signature/settings`) |
| **Storage & Database** | Menyimpan path pada kolom tabel inti `users.signature_path` & `users.signature_updated_at` (tidak memiliki folder migrasi ekstensi sendiri); file manifest `extension.digital_signature.user_signatures` (`private` disk, direktori `signatures/`) |
| **Permissions & Views** | `signature.manage`; `resources/views/livewire/system/signature/signature-setting.blade.php` (408L inline CSS/JS), `resources/views/components/custom/signature-pad.blade.php` |

---

## 3. Kekuatan & Temuan Teknis Terverifikasi
- **Kekuatan Keamanan:** `SignatureService` menerapkan pemeriksaan berlapis (*finfo* MIME, magic bytes, pemindaian polyglot, re-encoding GD, dan penyimpanan pada disk `private` bukan `public`). `UnifiedAuthorizationService` juga secara eksplisit menolak `signature.*` bagi role di luar `ttd.allowed_roles`.
- **Temuan:**
  1. `SignatureSetting` mewarisi `WithCustomTraits::setProperty()` (risiko bypass `#[Locked]`).
  2. Terdapat disk legacy bernama `'signatures'` di `config/filesystems.php:71-75` yang menunjuk ke `storage/app/public/signatures` — wajib dihapus agar tidak pernah salah pakai.
  3. Komponen Blade `components/custom/signature-pad.blade.php` terduplikasi identik di `components/custom/etc/signature-pad.blade.php` dan memuat `signature_pad@4.0.0` dari CDN jsDelivr tanpa SRI + `w.document.write(...)`.
  4. Kolom `signature_path`/`signature_updated_at` masih menempel pada migrasi Core `users` alih-alih tabel milik ekstensi.

---

## 4. Dokumen Terkait
- [Core Storage & Media Vault](../core-storage-media/README.md)
- [Core IAM Permissions](../core-iam/permissions.md)
