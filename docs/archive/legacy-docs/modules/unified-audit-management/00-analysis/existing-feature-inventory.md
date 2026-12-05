# Existing Feature Inventory — Sistem Audit, Aktivitas & Keamanan

> **Modul**: Unified Audit & User Activity Management  
> **Klasifikasi Standar**: `EXISTING` | `PARTIAL` | `REDUNDANT` | `UNUSED` | `MISSING` | `NEEDS_REFACTOR`  

---

## 1. Tabel Inventarisasi Fitur Lengkap

| ID | Nama Fitur | Menu & Rute | Berkas Komponen / Model / Service | Tabel Basis Data | Sumber Data & Pemicu | Status | Klasifikasi | Keterkaitan dengan Fitur Lain |
|:--:|---|---|---|---|---|:--:|:--:|---|
| **F-01** | **Security Center — IP Blacklist** | `System Center` $\rightarrow$ `Security Center` (`admin.system.security.index?activeTab=blacklist`) | `App\Livewire\System\SecurityCenter.php`<br>`App\Models\System\IpBlacklist.php`<br>`App\Services\System\FirewallService.php` | `ip_blacklists` | Auto-block via brute force listener (`LogFailedLogin`) & form manual admin | Aktif Berfungsi | `EXISTING` | Terkait dengan `SecurityEvent` dan login gagal |
| **F-02** | **Security Center — Security Events** | `System Center` $\rightarrow$ `Security Center` (`admin.system.security.index?activeTab=events`) | `App\Livewire\System\SecurityCenter.php`<br>`App\Models\System\SecurityEvent.php`<br>`App\Listeners\Security\LogSuccessfulLogin.php`<br>`App\Listeners\Security\LogFailedLogin.php`<br>`App\Listeners\Security\LogLogout.php` | `security_events` | Laravel Auth Events (`Login`, `Failed`, `Logout`) + SecurityCenter manual block | Aktif Berfungsi | `NEEDS_REFACTOR` | Tumpang tindih dengan `iam_login_history` pada pencatatan login/logout |
| **F-03** | **Security Center — Active Sessions** | `System Center` $\rightarrow$ `Security Center` (`admin.system.security.index?activeTab=sessions`) | `App\Livewire\System\SecurityCenter.php`<br>`App\Models\System\Session.php` | `sessions` | Driver sesi Laravel database & tracking Redis | Aktif Berfungsi | `EXISTING` | Memungkinkan force-logout dan revokasi sesi |
| **F-04** | **Security Center — Login Logs Tab** | `System Center` $\rightarrow$ `Security Center` (`admin.system.security.index?activeTab=login_logs`) | `App\Livewire\System\SecurityCenter.php`<br>`App\Models\Iam\IamLoginHistory.php` | `iam_login_history` | `AppServiceProvider.php` listener untuk event `Login` & `Failed` | Aktif (Bug Double Insert) | `REDUNDANT` | Duplikasi data login dengan tab `events` dan tabel `security_events` |
| **F-05** | **Pusat Audit Trail Sistem (Model Changes)** | `System Center` $\rightarrow$ `Pusat Audit Trail` (`admin.system.audit-trail.index?tab=model`) | `App\Livewire\System\AdvancedAuditTrail.php`<br>`App\Models\System\AdvancedAuditLog.php`<br>`App\Traits\Auditable.php`<br>`App\Jobs\System\ProcessAuditLogJob.php` | `advanced_audit_logs` | Eloquent model lifecycle hooks (`created`, `updated`, `deleted`, `restored`) via trait `Auditable` | Aktif Berfungsi | `EXISTING` | Menjadi tulang punggung audit perubahan data (CRUD) |
| **F-06** | **Pusat Audit Trail Sistem (IAM Security Tab)** | `System Center` $\rightarrow$ `Pusat Audit Trail` (`admin.system.audit-trail.index?tab=iam`) | `App\Livewire\System\AdvancedAuditTrail.php`<br>`App\Models\Iam\IamAuditLog.php` | `iam_audit_logs` | Query langsung ke `iam_audit_logs` | Aktif Berfungsi | `EXISTING` | Integrasi kontekstual IAM di dalam Pusat Audit Trail |
| **F-07** | **Pusat Audit Trail Sistem (Cryptographic Verification)** | `System Center` $\rightarrow$ `Pusat Audit Trail` (Aksi tombol: "Verifikasi Integritas Rantai Hash") | `App\Livewire\System\AdvancedAuditTrail.php`<br>`App\Services\System\AdvancedAuditTrailService.php` | `advanced_audit_logs` | Algoritma iterasi SHA-256 hash chaining | Aktif Berfungsi | `EXISTING` | Menjamin sifat tamper-evident pada log mutasi database |
| **F-08** | **Audit Keamanan IAM** | `Akses & Pengguna` $\rightarrow$ `IAM CENTER` $\rightarrow$ `Audit Log IAM` (`admin.iam.audit-logs.index`) | `App\Livewire\System\Iam\IamAuditLogList.php`<br>`App\Models\Iam\IamAuditLog.php`<br>`App\Services\Iam\IamAuditLogger.php` | `iam_audit_logs` | Pemanggilan eksplisit `IamAuditLogger::log()` saat aksi role, permission, override, feature flag | Aktif Berfungsi (UI Acuan Utama) | `EXISTING` | Desain UI/UX referensi emas untuk User Activity Log |
| **F-09** | **Audit Trail PATEN e-Surat (Kepatuhan Perwako)** | Rute `system/paten/audit-trail` (`admin.paten.audit-trail`) — Belum ada di sidebar | `App\Livewire\Paten\SecurityAuditTrailViewer.php`<br>`App\Models\Paten\PatenAuditLog.php`<br>`App\Services\Paten\PatenAuditLoggerService.php` | `paten_audit_logs` | Pemanggilan `PatenAuditLoggerService::log()` saat verifikasi, PII view, TTE, pencabutan | Aktif Berfungsi | `PARTIAL` | Rute aktif tapi belum terintegrasi ke navigasi sidebar utama |
| **F-10** | **User Detail — Login History Tab** | `Manajemen Pengguna` $\rightarrow$ Detail User (`/system/users/detail/{id}`) | `App\Livewire\Data\TableUserLoginHistory.php`<br>`resources/views/livewire/data/table-user-login-history.blade.php` | `security_events` | Query `SecurityEvent` filtered by `user_id` and `login_success`/`login_failed` | Aktif Berfungsi | `NEEDS_REFACTOR` | Menyajikan data mentah dari `security_events`; terpisah dari riwayat aksi |
| **F-11** | **User Detail — Audit Trail Tab** | `Manajemen Pengguna` $\rightarrow$ Detail User (`/system/users/detail/{id}`) | `App\Livewire\Data\TableUserAuditTrail.php`<br>`resources/views/livewire/data/table-user-audit-trail.blade.php` | `advanced_audit_logs` | Query `AdvancedAuditLog` filtered by `user_id` | Aktif Berfungsi | `NEEDS_REFACTOR` | Hanya mencakup mutasi model data; tidak ada timeline operasional |
| **F-12** | **Visitor & Device Tracking** | `System Center` $\rightarrow$ `Visitor & Devices` (`admin.system.visitor-device.index`) | `App\Livewire\System\VisitorDeviceCenter.php`<br>`Shetabit\Visitor\Models\Visit.php` | `visits` (shetabit_visits), `sessions` | Shetabit Visitor Package + HTTP Middleware | Aktif Berfungsi | `EXISTING` | Domain analitik trafik pengunjung publik; dipisahkan dari audit internal |
| **F-13** | **Legacy Audit Trail Service** | Tidak ada rute UI | `App\Services\System\AuditTrailService.php`<br>`App\Models\System\AuditLog.php` | `audit_logs` | Manual calls ke `AuditTrailService::logCustomAction()` (sudah tidak dipanggil) | Tidak Digunakan | `UNUSED` | Tabel lama yang ditinggalkan saat modul 16/37 dibangun |
| **F-14** | **Dashboard Operational Audits Widget** | `Dashboard Admin` (`admin.dashboard`) | `App\Services\DashboardService.php`<br>`resources/views/livewire/dashboard.blade.php` | `audit_logs` (Legacy) | `AuditLog::count()` dan `AuditLog::with('user')->latest()->take(6)->get()` | Menampilkan data kosong/0 | `NEEDS_REFACTOR` | Query harus diarahkan ke `AdvancedAuditLog` atau Unified Audit Event |
| **F-15** | **User Activity Log (Aktivitas Operasional)** | **BELUM TERSEDIA** | Rencana: `App\Livewire\System\Audit\UserActivityLogPage.php`<br>`App\Services\System\UserActivityLogger.php` | Direncanakan terpadu | HTTP Requests, Action buttons, Export/Download events, Dokumen view | Belum Ada | `MISSING` | **Target Utama PRD ini** |
| **F-16** | **User Activity Chronological 360° Timeline** | **BELUM TERSEDIA** | Rencana: `App\Livewire\System\User\UserActivityTimeline.php` (Drawer/Modal) | Unified Audit Stream | Agregasi terpadu login, CRUD, operasional, dan keamanan per user | Belum Ada | `MISSING` | Menggantikan pemisahan tab login dan audit di `PageUserDetail` |

---

## 2. Analisis Kritis Klasifikasi

### 2.1 Fitur yang `EXISTING` dan Sangat Baik
- **IAM Audit Log (`iam_audit_logs`)**: Arsitektur event metadata sangat rapi dan UI/UX-nya merupakan standar terbaik aplikasi. Menjadi fondasi visual dan struktur data.
- **Advanced Audit Trail (`advanced_audit_logs`)**: Mekanisme penjaminan integritas kriptografis SHA-256 chaining dan Smart JSON Diff Viewer sebelum vs sesudah perubahan adalah aset teknis unggulan yang wajib dipertahankan.
- **Paten Audit Log (`paten_audit_logs`)**: Penegakan hukum dan kepatuhan Perwako 2026 Pasal 48 & 58 dengan append-only immutability.

### 2.2 Fitur yang `REDUNDANT` & Memiliki Pencatatan Ganda
- **Login Tracking di `security_events` vs `iam_login_history`**:
  - `SecurityEvent` mencatat `login_success`, `login_failed`, `logout`.
  - `IamLoginHistory` juga mencatat `success`, `failed`, `blocked` lengkap dengan rincian perangkat, browser, OS, dan geo-lokasi.
  - Di `SecurityCenter`, administrator disuguhi tab `events` dan tab `login_logs` yang menampilkan peristiwa autentikasi yang sama.
  - Terjadi bug pendaftaran ganda di `AppServiceProvider.php` yang mengakibatkan 2 row `iam_login_history` tercipta untuk setiap login.

### 2.3 Fitur yang `UNUSED` / Menimbulkan Inkonsistensi
- `audit_logs` (tabel lama) dan `AuditTrailService` sudah tidak digunakan untuk input data baru, namun model `AuditLog` masih di-query oleh `DashboardService`. Akibatnya statistik di dasbor utama selalu menunjukkan angka 0 atau data basi.

### 2.4 Fitur yang `MISSING`
- **User Activity Log**: Saat ini belum ada sarana untuk mengetahui apakah seorang staf/verifikator telah:
  - Membuka halaman permohonan tertentu tanpa mengubahnya.
  - Menjalankan filter atau pencarian data pemohon.
  - Melakukan export data ke format Excel/PDF.
  - Mengunduh lampiran KTP/KK pemohon.
  - Melakukan update profil atau preferensi sendiri.
- **Unified 360° Activity Timeline**: Drawer atau riwayat lengkap seorang pengguna yang menggabungkan seluruh jejaknya (autentikasi, operasional, modifikasi database, dan kejadian keamanan).
