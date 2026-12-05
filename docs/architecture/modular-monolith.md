# Modular Monolith Assessment

> [!NOTE]
> **Pembaruan Pasca Stage 2 (`P1` — 5 Desember 2026):** Seluruh 5 dual-stack fungsional telah dikonsolidasi (`CloudStorage`, `UploadBackupToCloudJob`, `SessionInventoryService`, `web_analytics_visits`, `WhatsAppChannel`), DTO IAM kanonis dipindah ke `app/Platform/Iam/Dto/*`, `AuditableModel` didecouple dari `FormAnswer`/`User`, bug boot Tier-1 vs Tier-2 `PlatformExtensionsServiceProvider` diperbaiki, 14 model orphan & 5 paket unused dihapus, dan 0 `env()` tersisa di luar `config/` — seluruhnya dijaga otomatis oleh `tests/Feature/Architecture/PlatformBoundaryTest.php` (50 thin compatibility shims dipertahankan secara sadar sesuai keputusan A2). Tabel di bawah menyimpan penilaian baseline audit awal sebagai referensi historis.

## 1. Tujuan & Ruang Lingkup
Dokumen ini mengevaluasi secara objektif—berdasarkan bukti impor namespace, kepemilikan tabel, kohesi layanan, dan isolasi ekstensi, **bukan semata struktur folder**—sejauh mana **xProject** saat ini telah memenuhi karakteristik *Modular Monolith*.

---

## 2. Ringkasan Penilaian (10 Kriteria Modular Monolith)

| # | Kriteria | Skor Aktual | Bukti & Kondisi Nyata di Codebase |
| :---: | :--- | :---: | :--- |
| 1 | **Separation of Concerns** | **2.5 / 5** | `app/Platform/*` terpisah rapi secara vertikal, tetapi `User` (609L), `StorageService` (1.811L), `DashboardService` (1.666L), `UniversalImportWizard` (1.355L), dan `PageDinamisForm` (1.035L) masih berbentuk *God class* dengan banyak tanggung jawab campuran. |
| 2 | **Domain Boundaries** | **3.0 / 5** | Batas antara `Platform` dan `Extensions` terjaga baik (`0` upward import ke `App\Extensions\*`). Namun domain `DynamicForms` terbelah dua antara `app/Extensions/DynamicForms/*` dan `app/Models/DinamisForm/*` + `app/Services/DinamisForm/*` + `app/Traits/DinamisForm/*`. |
| 3 | **Module Isolation** | **2.5 / 5** | Ekstensi terisolasi melalui migrasi per folder (`database/migrations/extensions/<key>/`), namun `service_catalog` memiliki FK keras ke `forms` (`dynamic_forms`), `digital_signature` menulis langsung ke kolom tabel inti `users.signature_path`, dan `api_access_keys` menumpang tabel inti `personal_access_tokens`. |
| 4 | **Dependency Direction** | **3.0 / 5** | **Positif:** `app/Platform/*` memiliki **0 import** ke `App\Extensions\*` atau `App\Modules\*`. **Pelanggaran terverifikasi:** `app/Platform/Audit/AuditableModel.php:7` mengimpor langsung `App\Models\DinamisForm\FormAnswer`; `Platform\Iam` mengimpor DTO dari `App\Services\Iam\*` dan relasi model dari `App\Models\Iam\*` (siklus namespace). |
| 5 | **Shared Infrastructure** | **3.5 / 5** | 16 kontrak di `app/Platform/Contracts/` menstandarkan ekstensi, manifest berkas, counter sidebar, storage, notifikasi, dan DB inspector. Namun 4 kontrak belum dipakai (`DashboardWidgetRegistry`, `FileScannerContract`, `NotificationAudienceExtensionContract`, `LookupReconciliationContract`). |
| 6 | **Cross-Module Communication** | **2.5 / 5** | Komunikasi mulai memakai kontrak & event (`BackupCompleted`, `UserNotificationBroadcasted`, `SchedulerTaskInterrupted`), tetapi banyak komponen masih melakukan query langsung ke model lintas domain (mis. `DashboardService` membaca langsung tabel milik `shetabit_visits` & IAM, `FormSubmissions` memanggil kelas `WorkflowState` yang tidak ada). |
| 7 | **Service Boundaries** | **2.0 / 5** | Terdapat **50 file compatibility shim** ditambah **4 implementasi duplikat nyata** (`GoogleDriveProvider`, `CloudStorageManager`, `UploadBackupToCloudJob`, `IamSimulatorService`) serta `SessionInventoryService` (282L) yang menganggur sementara `SecurityCenterService` mengulang logikanya. |
| 8 | **Database Ownership** | **3.0 / 5** | Migrasi core (`0001_01_01..05`) terpisah jelas dari migrasi ekstensi (`0001_01_10..18`). Namun 5 tabel `workflow` tidak pernah dimuat, 14 model mengarah ke tabel non-eksis, dan beberapa kolom lintas-batas belum memiliki FK (`notification_deliveries.campaign_id`, `forms.current_published_version_id`). |
| 9 | **Reusability** | **3.5 / 5** | `PlatformInitCommand`, `scripts/create-project.sh`, 2-tier extension toggle, `EncryptedFieldService`, `UnifiedAuditLogger`, dan `UniversalImportWizard` bernilai guna ulang tinggi. Terbatas oleh residu domain lama (`FormSeeder` `data-warga-pku`, `fix-perms-laravel.sh` Pekanbaru, `laravel-mapku`). |
| 10 | **Extensibility** | **3.5 / 5** | Menambah ekstensi baru lewat `PlatformExtensionContract` + `config/platform.php` jelas dan terstruktur; namun bug boot di `PlatformExtensionsServiceProvider.php:109-112` (mengevaluasi `isEnabled()` saat `auth()->user() === null`) merusak rollout feature flag bertarget per role/user. |

---

## 3. Daftar Pelanggaran Batas (*Boundary Violations*) Terverifikasi

### 3.1 Pelanggaran Arah Ketergantungan (`app/Platform/*` -> Layer Luar/Legacy)
1. **`app/Platform/Audit/AuditableModel.php:7`** -> mengimpor `App\Models\DinamisForm\FormAnswer` (mengikat *Platform Audit Core* secara konkret ke model legacy milik ekstensi `dynamic_forms`).
2. **`app/Platform/Iam/UnifiedAuthorizationService.php:8-9`** & **`IamSimulatorService.php:8`** -> mengimpor DTO `EffectivePermissionResult`, `TraceStep`, `SimulationResult` dari namespace legacy `App\Services\Iam\*`.
3. **`app/Platform/UI/Traits/WithTableFilter.php:7`** -> mengimpor `App\Services\Filter\TableFilterService`.
4. **`app/Platform/UI/Traits/WithCustomPagination.php:7`** -> mengimpor `App\Traits\WithSweetAlert`.
5. **`app/Platform/UI/Traits/WithBulkAction.php:7`** & **`app/Platform/Security/FirewallService.php:7`** -> mengimpor concrete jobs dari `App\Jobs\Tracked\*`.
6. **Siklus Namespace Model IAM (`app/Platform/Iam/*` <-> `app/Models/Iam/*`)**: Model kanonis di `app/Platform/Iam/*` (seperti `Role`, `Permission`, `IamFeatureFlag`) mengembalikan `getMorphClass()` ke `App\Models\*` dan mendefinisikan relasi ke `App\Models\Iam\*`, sementara `app/Models/Iam/*` mewarisi `app/Platform/Iam/*`.

### 3.2 Dual-Stack & Duplikasi Fungsional Aktif
| Domain | Stack Kanonis (`Platform` / `Extensions`) | Stack Legacy yang Masih Aktif | Dampak Arsitektur |
| :--- | :--- | :--- | :--- |
| **Cloud Storage** | `app/Platform/Storage/{CloudStorageManager,Providers/GoogleDriveProvider}.php` + `app/Jobs/Tracked/UploadBackupToCloudJob.php` | `app/Services/CloudStorage/{CloudStorageManager,Providers/GoogleDriveProvider}.php` + `app/Jobs/CloudStorage/UploadBackupToCloudJob.php` (masih dipakai `Livewire/System/CloudStorage/*` & `UploadQueueIndex`) | Perubahan keamanan (seperti root-folder jail) tidak otomatis berlaku pada kedua stack. |
| **Dynamic Forms** | `app/Extensions/DynamicForms/*` (`FormVersion`, `FormSubmission`, `FormSubmissionValue`, `ConditionalLogicEvaluator`, `FormValidationCompiler`) | `app/Models/DinamisForm/*` (`FormAnswer`) + `app/Services/DinamisForm/*` + `app/Traits/DinamisForm/*` (`FormHelper`, `WithDynamicConfiguration`) | Dua model penyimpanan jawaban (`form_answers` vs `form_submissions`) dan dua mesin validasi berjalan paralel. |
| **WhatsApp Delivery** | `app/Platform/Notification/Channels/WhatsAppChannel.php` + `DispatchNotificationDeliveryJob` | `app/Services/WaNotificationService.php` + `app/Jobs/SendWhatsAppMessage.php` (bocor PII nomor HP) | Inkonsistensi masking PII, idempotensi, dan logging delivery. |
| **Session Management** | `app/Platform/Security/SessionInventoryService.php` (282L, **0 pemanggil**) | `app/Services/System/SecurityCenterService.php` (dipakai `SecurityCenter` & `DeviceList`) | Duplikasi logika sesi & kode mati di `Platform`. |
| **Visitor Analytics** | `WebAnalyticsVisit` (`web_analytics_visits`) via `AsyncVisitorTrackerMiddleware` | `Shetabit\Visitor\Models\Visit` (`shetabit_visits`) masih di-query oleh `DashboardService` | Statistik visitor di Dashboard selalu terputus (0) dari data kunjungan aktual. |

---

## 4. Kesimpulan Evaluasi Modular Monolith

**Verdict:** xProject berada pada status **"Transitional Modular Monolith" (Partially Structured -> Defined)**. Kerangka arsitektur 4 lapisan dan kontrak IoC sudah benar secara prinsip dan jauh melampaui aplikasi Laravel monolitik datar biasa, namun untuk disebut *Clean Modular Monolith* secara utuh, proyek perlu menyelesaikan konsolidasi 5 dual-stack di atas, memutus 6 pelanggaran arah impor, menghentikan 50 compatibility shim secara terencana, dan menyelesaikan ekstensi `workflow` (atau mencabut seluruh referensinya).

---

## 5. Dokumen Terkait
- [System Architecture](system-architecture.md)
- [Module Architecture](module-architecture.md)
- [Dependency Map](dependency-map.md)
- [Technical Debt Register](../quality/technical-debt.md)
