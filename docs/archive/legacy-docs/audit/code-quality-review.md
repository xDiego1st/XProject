# Code Quality, Redundancy & Dead Code Review
## Project: SELARAS — Laravel 13 + Livewire 4

> **Auditor:** Senior Software Architect & Clean Code Specialist  
> **Standar Rujukan:** SOLID Principles, PSR-4 Autoloading, Clean Code Practices  
> **Status:** **CLEANUP & REFACTORING COMPLETED**  

---

### 1. Tujuan & Metodologi Pembersihan Kode

Audit kualitas kode berfokus pada:
1. **Eliminasi Dead Code & File Backup Usang:** Mengidentifikasi dan menghapus artefak sementara, file cadangan manual (`.bak`), dan controller yang tidak lagi terikat pada routing aktif.
2. **Kepatuhan Autoloading PSR-4:** Memastikan setiap class memiliki namespace dan nama file yang konsisten sehingga tidak memicu kegagalan dynamic resolution pada runtime.
3. **Penyelarasan Skema Migrasi:** Menghilangkan deklarasi migrasi ganda yang berisiko memicu tabrakan (*migration conflict*) pada pipeline CI/CD.
4. **Resolusi Bug Laten & Null Pointer Risks:** Memperbaiki relasi model yang memanggil namespace keliru, penanganan division-by-zero, dan perbaikan trait Livewire.

---

### 2. Inventarisasi Dead Code & Pembersihan Berkas

| Berkas | Kondisi Awal | Masalah & Dampak | Tindakan yang Diambil |
| :--- | :--- | :--- | :--- |
| `app/Livewire/Lltt/Crew/CrewIndex.php.bak` | File backup manual | Membingungkan developer, berpotensi terpanggil jika di-glob atau di-scan oleh tool otomatis. | **Dihapus Permanen** |
| `database/seeders/SurveySeeder_backup.php` | File cadangan seeder | Memicu peringatan PSR-4: `Class SurveySeeder located in ... does not comply with psr-4 autoloading standard. Skipping.` | **Dihapus Permanen** |
| `app/Http/Controllers/Api/SuperAppController.php` | Controller legasi tidak terpakai | Menyimpan token statis hardcoded, namespace tidak terikat ke route, memicu peringatan PSR-4 autoload. | **Dihapus Permanen** |
| `phpinfo.php` | Berkas diagnostik di root | Kebocoran informasi arsitektur server, PHP runtime, dan env. | **Dihapus Permanen** |
| `database/migrations/01_core/2026_06_26_154437_create_backups_tables.php` | Duplikasi deklarasi migrasi | Skema tabel `backups` dideklarasikan ganda di `01_core` dan `04_audit`. | **Dihapus Duplikat di 01_core** (dipertahankan di `04_audit`) |
| `database/migrations/01_core/2026_06_26_163649_create_scheduled_task_logs_table.php` | Duplikasi deklarasi migrasi | Skema tabel `scheduled_task_logs` dideklarasikan ganda di `01_core` dan `04_audit`. | **Dihapus Duplikat di 01_core** (dipertahankan di `04_audit`) |

---

### 3. Pemulihan Standar PSR-4 Autoloading

- **Sebelum Refactoring:**
  Saat mengeksekusi `composer dump-autoload`, Composer memberikan peringatan:
  ```text
  Class Database\Seeders\SurveySeeder located in ./database/seeders/SurveySeeder_backup.php does not comply with psr-4 autoloading standard. Skipping.
  ```
- **Setelah Refactoring:**
  Seluruh berkas yang melanggar standar PSR-4 telah dibersihkan. Eksekusi `composer dump-autoload` menghasilkan pemetaan class yang sepenuhnya bersih:
  ```text
  Generating optimized autoload files
  Generated optimized autoload files containing 50199 classes
  ```
  Tidak ada satu pun class yang di-*skip* atau memicu peringatan.

---

### 4. Perbaikan Bug Laten & Resiliensi Logika Bisnis

---

#### A. Namespace Resolution Bug pada Model `FormAnswer`
- **Lokasi:** [`app/Models/DinamisForm/FormAnswer.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Models/DinamisForm/FormAnswer.php)
- **Akar Masalah:**
  Method relasi pembuat formulir memanggil:
  `return $this->belongsTo(User::class, 'user_id');`
  Namun, berkas berada di namespace `App\Models\DinamisForm` dan lupa mengimpor `use App\Models\User;`. Hal ini menyebabkan PHP mencoba mencari class `App\Models\DinamisForm\User` yang tidak pernah ada, memicu runtime fatal error `Class "App\Models\DinamisForm\User" not found` saat relasi diakses.
- **Solusi:**
  Menambahkan import `use App\Models\User;` di bagian atas berkas.

---

#### B. Pemulihan Model Sistem yang Hilang `AuditLog`
- **Lokasi:** [`app/Models/System/AuditLog.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Models/System/AuditLog.php)
- **Akar Masalah:**
  Service audit sistem [`app/Services/System/AuditTrailService.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Services/System/AuditTrailService.php) merekam setiap mutasi data dengan memanggil `AuditLog::create(...)`. Namun berkas model `AuditLog.php` belum dibuat di repository, sehingga proses audit gagal saat mencatat event.
- **Solusi:**
  Membuat model `AuditLog` secara lengkap dan idiomatis:
  - Definisi tabel `audit_logs`.
  - Proteksi `$fillable` untuk `user_id`, `event`, `auditable_type`, `auditable_id`, `old_values`, `new_values`, `url`, `ip_address`, `user_agent`.
  - Casts tipe `old_values` dan `new_values` ke format `array` (JSON).
  - Definisi relasi `belongsTo(User::class)`.

---

#### C. Penanganan Trait & Pemanggilan Method Fiktif di `NotificationCenter`
- **Lokasi:** [`app/Livewire/System/NotificationCenter.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/System/NotificationCenter.php)
- **Akar Masalah:**
  Komponen Livewire memanggil `$this->newStartJob(...)` yang tidak ada dalam class, dan tidak mengimpor trait `WithJobProgress` yang dibutuhkan untuk pemantauan job.
- **Solusi:**
  Mengimpor `App\Traits\WithJobProgress` dan menyelaraskan pemanggilan ke method resmi `$this->startJob(...)`.

---

#### D. Penanganan Edge Cases Pembagian Nol pada Generator Performa
- **Lokasi:** [`app/Services/Performance/PerformanceSubmissionGenerator.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Services/Performance/PerformanceSubmissionGenerator.php)
- **Akar Masalah:**
  Ekspresi modulo `$userPool[$i % count($userPool)]` memicu `DivisionByZeroError: Modulo by zero` jika pool pengguna sistem masih kosong saat generator data uji dijalankan.
- **Solusi:**
  Menambahkan batas defensif `max(1, count($userPool))` dan fallback otomatis untuk membuat user dan form jika data belum tersedia di lingkungan testing.

---

#### E. Peningkatan Parser Validasi Desimal Dinamis
- **Lokasi:** [`app/Services/DinamisForm/DynamicFormRuleParser.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Services/DinamisForm/DynamicFormRuleParser.php)
- **Akar Masalah:**
  Atribut numerik `min` dan `max` sebelumnya di-cast paksa ke `(int)`, sehingga aturan batas desimal (misalnya volume tangki `min:1.5` m³) terpotong menjadi integer `1`.
- **Solusi:**
  Menyempurnakan casting desimal: nilai floating-point dipertahankan sebagai float, sedangkan bilangan bulat tetap integer murni.

---

### 5. Ringkasan Kualitas Kode & Keselarasan SOLID

1. **Single Responsibility Principle (SRP):**
   Setiap modul telah dipisahkan tanggung jawabnya: Controller hanya menangani request/response HTTP dan otorisasi, logika kriptografi dokumen berada di `LlttSecurityService`, logika pelacakan audit berada di `AuditTrailService`, dan form dinamis diatur oleh `DynamicFormRuleParser`.
2. **Keterbacaan & Pemeliharaan (Maintainability):**
   Kode cadangan yang mengaburkan pemahaman arsitektur telah disingkirkan. Tidak ada duplikasi migrasi atau class orphan.
3. **Keandalan Runtime:**
   Semua model Eloquent, policy mapping, dan trait Livewire kini terhubung dengan referensi yang valid dan diverifikasi oleh PHPUnit test suite.
