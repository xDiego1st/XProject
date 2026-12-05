# Code Quality & Maintainability Audit

## 1. Tujuan & Ruang Lingkup
Dokumen ini mengevaluasi kualitas teknis seluruh **580 file PHP di `app/`**, **270 Blade view**, **77 aset CSS/JS**, dan **12 seeder / 4 factory** berdasarkan prinsip SOLID, *type safety* PHP 8.5, konsistensi penamaan, duplikasi, kompleksitas, penanganan error, serta daftar bug runtime yang terbukti secara statis.

---

## 2. Metrik Kualitas Kode Terverifikasi

| Metrik | Hasil Audit Aktual | Penilaian |
| :--- | :--- | :--- |
| **PHP `declare(strict_types=1)`** | **427 / 580 file (73.62%)** — dominan tinggi di `app/Platform/` & `app/Extensions/`, rendah di legacy `app/Livewire/`, `Api/*`, `Traits/` | Baik (perlu diselesaikan di legacy) |
| **Return Type Coverage (non-magic)** | **3.248 / 3.603 method (90.15%)** | Sangat Baik |
| **God Classes (`> 1.000` baris)** | **7 file** (`StorageService` 1.811L, `DashboardService` 1.666L, `UniversalImportWizard` 1.355L, `StorageCenter` 1.315L, `JobProgress` 1.201L, `FormBuilder` 1.193L, `PageDinamisForm` 1.035L) | Buruk — perlu dekomposisi |
| **Duplikasi Nama Class** | **53 tabrakan basename**: **50 compatibility shims** + **4 duplikat implementasi nyata** (`GoogleDriveProvider`, `CloudStorageManager`, `UploadBackupToCloudJob`, `IamSimulatorService`) | Sedang–Buruk |
| **Silent `catch (\Throwable)`** | **247 blok** tanpa logging/rethrow (**95 kosong total** `catch (Throwable) {}`), termasuk yang menyembunyikan bug fatal (`LogFailedLogin.php:101`) | Risiko Operasional Tinggi |
| **Frontend Separation (Blade)** | **62 file Blade** memuat **11.710 baris inline** (`7.701L <style>` + `4.009L <script>`); terbesar `partials/sidebar.blade.php` (1.781L inline) | Melanggar aturan `AGENTS.md` |
| **Dead / Broken / Orphan Files** | **14 model orphan**, **2 modal broken AMANBG**, **5 middleware legacy/stub**, **4 controller/komponen unrouted**, **10+ view orphan**, **14 CSS unbundled** | Utang Teknis Tinggi |
| **Marker `TODO`/`FIXME`/`HACK`** | **0 temuan** di 580 file `app/` | Bersih |

---

## 3. Top 15 File PHP Terbesar (Indikator Kompleksitas Tinggi)

| Rank | Baris | File | Masalah SOLID Utama |
| :---: | :---: | :--- | :--- |
| 1 | 1.811 | `app/Services/System/StorageService.php` | SRP: mencampur scan orphan, quarantine, broken links, unused asset grep, deduplikasi, dan statistik |
| 2 | 1.666 | `app/Services/DashboardService.php` | SRP: agregasi semua modul, query legacy `shetabit_visits`, angka mock SLA hardcoded |
| 3 | 1.355 | `app/Livewire/Extensions/Import/UniversalImportWizard.php` | God Livewire Component 5-step + preview + inline edit + mapping |
| 4 | 1.315 | `app/Livewire/System/StorageCenter.php` | God Livewire Component mengelola seluruh tab Storage Center |
| 5 | 1.201 | `app/Platform/TaskQueue/JobProgress.php` | Mencampur cache store, lock, PID tracking, temp path registry, retry spec |
| 6 | 1.193 | `app/Livewire/Extensions/DynamicForms/FormBuilder.php` | God Studio Component + dead `WithProgressiveDeferredLoad` |
| 7 | 1.035 | `app/Livewire/Form/PageDinamisForm.php` | Renderer + draft + upload + SSRF HTTP action + auto-fill |
| 8 | 932 | `app/Extensions/ImportExport/Services/ValidationAndDeduplicationEngine.php` | Kompleksitas validasi + deduplikasi + lookup |
| 9 | 922 | `app/Extensions/ImportExport/Services/StreamingSpreadsheetReader.php` | Parser streaming kompleks (wajar secara domain) |
| 10 | 877 | `app/Platform/Security/FirewallService.php` | Mencampur rate limit, honeypot, WAF regex, bot, IP canonicalization, cache |
| 11 | 849 | `app/Traits/DinamisForm/WithFormDinamis.php` | Trait besar legacy paralel terhadap engine v2 |
| 12 | 831 | `app/Platform/Support/ErrorExperienceCatalog.php` | Katalog data 15 status HTTP (wajar, bisa dipisah ke config/data array) |
| 13 | 811 | `app/Livewire/Platform/System/QueueMonitor.php` | Livewire UI + aksi monitor antrean |
| 14 | 807 | `app/Livewire/System/DinamisForm/Service/ServiceSchemaBuilder.php` | Paralel terhadap `FormBuilder` |
| 15 | 796 | `app/Platform/Security/SecurityPolicyEnforcer.php` | 18 kebijakan + scorer (8 belum dipakai di runtime) |

---

## 4. Daftar Bug Runtime Terkonfirmasi secara Statis (18 Bug)

1. **`ScanStorageOrphansJob.php:50`:** memanggil `$this->progressSet(...)` non-eksis -> `BadMethodCallException`.
2. **`UserActivityLogPage.php:108,110,139,184-186`:** query kolom non-eksis `summary`/`actor_email` (SQL 500) + mismatch case `severity`.
3. **`TableUserList.php:5,474`:** mengimpor `App\Exports\UsersExport` (tidak ada; aktual `UserExport`) -> `ClassNotFoundError`, serta missing `return;` setelah gagal `decrypt()` (`:491-496,509-514`).
4. **`LogFailedLogin.php:77-82`:** mismatch named parameter PHP 8 (`ip:`/`expiresAt:` vs `$ipAddress`/`$blockedUntil`) pada `FirewallService::blockIp()`.
5. **`Api\UserController.php:183-184`:** `abort_unless($responseObject, 403)` selalu `true`.
6. **`Api\UserController` & `Api\RoleController`:** query kolom non-eksis (`nik`, `no_wa`, `kelurahan`, `kecamatan`, `rt`, `rw`) dan `scopeForActor` -> SQL 500.
7. **`Api\DashboardController.php:6` (`GET /{slug}/summary`):** mengimpor `App\Models\Survey` non-eksis -> 500 error.
8. **`BackupDatabaseJob.php:26`:** dispatch ke queue `'backup'` alih-alih `'backups'`.
9. **`BulkLogicActionJob.php:213`:** `property_exists($model, 'is_active')` selalu `false` pada Eloquent Model.
10. **`BulkFirewallActionJob.php:73-85`:** `while (true)` tanpa kursor `$lastId` (risiko infinite loop).
11. **`TableFilterService.php:103`:** bug presedensi operator `??` vs `===` membuat filter teks jatuh ke `'exact'`.
12. **`UniversalImportWizard.php:723`:** membaca `$field->isEditableInPreview` alih-alih `FieldSchema::$editableInPreview`.
13. **`PageDinamisForm.php:63` vs `routes/web.php:126`:** mismatch parameter route `{id?}` vs `mount($slug, $ids = null)`.
14. **`NotificationOrchestrator.php:244-264`:** menelan seluruh `Throwable` sehingga retry/backoff queue tidak pernah berjalan.
15. **`NotificationTemplate.php:141`:** `findActiveByEvent()` lupa menambahkan `where('is_active', true)`.
16. **`PageNotifikasiList.php:557-560`:** memanggil `resetForm()` sebelum mengecek `$this->notificationId` untuk pesan toast.
17. **`app/helpers.php:26-42,75-91,158`:** mendefinisikan `date_today()` dua kali, dan `convert_date4()` memakai `'h:m'` (mencetak **bulan**, bukan menit `'i'`).
18. **`MapLayout.php` & `BackupFactory.php`:** `MapLayout` mengembalikan view non-eksis `layouts.map`; `BackupFactory` gagal karena `Backup` tidak `use HasFactory`.

---

## 5. Dokumen Terkait
- [Performance Audit](performance-audit.md)
- [Technical Debt Register](technical-debt.md)
- [Testing Strategy](testing-strategy.md)
