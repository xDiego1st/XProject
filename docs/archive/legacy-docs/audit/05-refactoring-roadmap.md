# REFACTORING ROADMAP & TECHNICAL DEBT ELIMINATION
## Project: SELARAS (Sistem Elektronik Layanan Air Limbah Dan Sanitasi Kota Pekanbaru)

> **Lead Architect:** Senior Laravel Architect & Refactoring Engineer  
> **Tanggal Audit:** 01 November 2026  
> **Prinsip Utama:** *Zero-Regression, Safe Step-by-Step Evolution, Preserve Existing Business Logic*  

---

## 1. INVENTARIS UTANG TEKNIS (TECHNICAL DEBT INVENTORY)

Audit mengidentifikasi 5 area utama utang teknis (*technical debt*) yang harus diselesaikan secara bertahap:

```
Peta Utang Teknis Codebase:
├── 1. Keamanan & Otorisasi Livewire : Ketiadaan barrier izin di level method publik
├── 2. Isolasi Database Pengujian    : Tes berjalan langsung di PostgreSQL aktif
├── 3. Indeks Database Kurang/Lebih  : 4 FK tidak terindeks, 1 indeks ganda redundan
├── 4. Dead Code & Artefak Cadangan  : Modul duplikat, file .bak, file komponen petir (⚡)
└── 5. Monolitik Livewire            : Komponen raksasa Booking\Index (5.458 baris)
```

---

## 2. DETAIL RENCANA REFACTORING PER AREA

### A. Security & Authorization Hardening (Prioritas P0)

#### 1. Pengamanan Mutasi Livewire Action pada `SubmissionDetail.php`
- **Lokasi:** [`app/Livewire/Lltt/Submission/SubmissionDetail.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Submission/SubmissionDetail.php#L520-L760)
- **Kondisi Saat Ini:** Metode `confirmByKepalaUpt`, `rejectByKepalaUpt`, `saveInvoice`, `markInvoiceAsPaid`, dan `approveIpalByHead` dapat dipanggil oleh siapa saja yang dapat membuka halaman detail pengajuan.
- **Rencana Refactoring:**
  Menerapkan proteksi otorisasi eksplisit di awal setiap metode:
  ```php
  public function confirmByKepalaUpt(): void
  {
      // Barrier otorisasi pimpinan
      if (!auth()->user()->hasAnyRole(['SUPER-ADMIN', 'Kepala UPT PAL'])) {
          abort(403, 'Akses ditolak. Pengesahan SPK hanya wewenang Kepala UPT PAL.');
      }
      // ... lanjutkan logika bisnis
  }

  public function markInvoiceAsPaid(): void
  {
      if (!auth()->user()->hasAnyRole(['SUPER-ADMIN', 'Admin UPT PAL', 'ADMIN'])) {
          abort(403, 'Akses ditolak. Konfirmasi pelunasan invoice hanya wewenang Bendahara/Admin UPT PAL.');
      }
      // ... lanjutkan logika bisnis
  }
  ```

#### 2. Resolusi IDOR pada `OperatorMobile.php`
- **Lokasi:** [`app/Livewire/Lltt/Assignment/OperatorMobile.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Assignment/OperatorMobile.php#L228-L249)
- **Kondisi Saat Ini:** Metode `selectTask($assignmentId)` memuat data tanpa memvalidasi kepemilikan operator/armada.
- **Rencana Refactoring:**
  Tambahkan *scoping barrier* di kueri:
  ```php
  public function selectTask($assignmentId)
  {
      $user = auth()->user();
      $asg = LlttAssignment::with([...])
          ->where('id', $assignmentId)
          ->where(function ($q) use ($user) {
              $q->where('operator_id', $user->id)
                ->orWhere('helper_id', $user->id)
                ->orWhereHas('armada', fn($a) => $a->where('user_id', $user->id));
          })
          ->first();

      if (!$asg || !$asg->submission) {
          $this->alertMessageWarning('Penugasan tidak ditemukan atau Anda tidak berwenang mengakses tugas ini.');
          return;
      }
      // ...
  }
  ```

---

### B. Testing & Database Isolation (Prioritas P0)

#### Mengaktifkan Isolasi Database pada Automated Tests
- **Lokasi:** [`phpunit.xml`](file:///Users/rasyidabdulhalim/Herd/SELARAS/phpunit.xml#L25-L26) dan [`tests/TestCase.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/tests/TestCase.php)
- **Kondisi Saat Ini:** Konfigurasi DB in-memory SQLite dinonaktifkan. Tes menulis langsung ke PostgreSQL `db_selaras`, menyebabkan tabrakan role `RoleAlreadyExists` dan **20 tes gagal**.
- **Rencana Refactoring:**
  1. Buat database testing terpisah (misal `db_selaras_testing`) pada PostgreSQL atau gunakan SQLite in-memory untuk tes non-spasial.
  2. Tambahkan trait `Illuminate\Foundation\Testing\DatabaseTransactions` pada base [`tests/TestCase.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/tests/TestCase.php) agar setiap tes mengembalikan data (*rollback*) secara otomatis tanpa meninggalkan polusi state:
  ```php
  namespace Tests;

  use Illuminate\Foundation\Testing\DatabaseTransactions;
  use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

  abstract class TestCase extends BaseTestCase
  {
      use CreatesApplication;
      use DatabaseTransactions; // Mengisolasi modifikasi data uji
  }
  ```
  3. Jalankan ulang test suite untuk memastikan **100% tes lolos hijau**.

---

### C. Database Schema Optimization (Prioritas P1)

#### 1. Migrasi Penambahan Indeks Kunci Asing Vital
Buat berkas migrasi baru (misal: `2026_11_02_000001_add_performance_indexes_to_lltt_tables.php`) dengan prinsip aman:

```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('lltt_assignments', function (Blueprint $table) {
            $table->index('submission_id', 'idx_lltt_assignments_submission_id');
            $table->index('armada_id', 'idx_lltt_assignments_armada_id');
            $table->index('operator_id', 'idx_lltt_assignments_operator_id');
        });

        Schema::table('lltt_invoices', function (Blueprint $table) {
            $table->index('submission_id', 'idx_lltt_invoices_submission_id');
        });

        Schema::table('lltt_status_histories', function (Blueprint $table) {
            $table->index('submission_id', 'idx_lltt_status_histories_submission_id');
            $table->index('created_at', 'idx_lltt_status_histories_created_at');
        });

        Schema::table('lltt_manifests', function (Blueprint $table) {
            $table->index('submission_id', 'idx_lltt_manifests_submission_id');
        });

        Schema::table('lltt_submissions', function (Blueprint $table) {
            $table->index('customer_id', 'idx_lltt_submissions_customer_id');
            $table->index('service_id', 'idx_lltt_submissions_service_id');
            $table->index(['deleted_at', 'status_key', 'created_at'], 'idx_lltt_submissions_filter_composite');
        });
    }

    public function down(): void
    {
        // Drop index reversibel
    }
};
```

#### 2. Menghapus Indeks Ganda Redundan
Pada `lltt_submissions`, hapus indeks ganda `lltt_submissions_ticket_number_index` karena `ticket_number` sudah memiliki indeks unik:
```php
Schema::table('lltt_submissions', function (Blueprint $table) {
    $table->dropIndex('lltt_submissions_ticket_number_index');
});
```

---

### D. Dead Code & Artifact Cleanup (Prioritas P2)

Pembersihan berkas usang yang tidak lagi memiliki referensi:

1. **Hapus Direktori Modul Lama:**  
   `app/Livewire/Lltt/Service/` (3 berkas) beserta `resources/views/livewire/lltt/service/` (3 berkas) karena sudah digantikan sepenuhnya oleh `app/Livewire/System/DinamisForm/Service/`.
2. **Hapus Komponen Kosong:**  
   `app/Livewire/Data/TableNotifications.php` (komponen kosong tanpa route dan tanpa pemakaian di view).
3. **Hapus 8 Berkas Komponen Petir (⚡) Kosong:**  
   - `resources/views/components/lltt/service/⚡service-schema-builder.blade.php`  
   - `resources/views/components/lltt/service/⚡service-form.blade.php`  
   - `resources/views/components/lltt/service/⚡service-index.blade.php`  
   - `resources/views/components/system/⚡security-center.blade.php`  
   - `resources/views/components/public/⚡home.blade.php`  
   - `resources/views/components/public/berita/⚡index.blade.php`  
   - `resources/views/components/public/berita/⚡detail.blade.php`  
   - `resources/views/components/public/⚡profile.blade.php`  
4. **Hapus Berkas Cadangan (.bak):**  
   - `app/Livewire/Lltt/Manifest/ManifestVerification.php.bak`  
   - `app/Livewire/Lltt/Report/RetribusiIpltReport.php.bak`  
5. **Hapus Classmap Redundan di `composer.json`:**  
   Hapus `"classmap": ["app/Models"]` dari `composer.json` lalu jalankan `composer dump-autoload -o`.

---

### E. Clean Code & Domain Service Extraction (Prioritas P2)

Pindahkan logika bisnis manipulasi status dan penerbitan dokumen dari Livewire Component ke **Domain Action / Service Classes** yang reusable:

1. **`App\Actions\Lltt\ApproveSpkAction`:** Menangani validasi kewenangan Kepala UPT, perekaman tanda tangan, update status penugasan, pencatatan log riwayat status, dan pengiriman notifikasi WhatsApp ke operator.
2. **`App\Actions\Lltt\GenerateInvoiceAction`:** Menangani komputasi tarif dasar (Perda 1/2024), tarif jarak faktual, diskon, dan penomoran resmi invoice.
3. **`App\Actions\Lltt\ConfirmPaymentAction`:** Menangani pelunasan pembayaran, pencatatan kas BLUD, dan pembaruan status ke siap terbit manifest.

**Keuntungan Arsitektural:**
- Logika bisnis dapat diuji secara independen melalui Unit Test murni tanpa perlu mem-boot komponen UI Livewire.
- Memungkinkan pemanggilan aksi yang sama melalui Web, API seluler masa depan, maupun scheduled job.

---

## 3. ESTIMASI RISIKO & PROTOKOL KEAMANAN REFACTORING

| Area Pekerjaan | Tingkat Risiko | Potensi Dampak | Mitigasi / Protokol Pengamanan |
|---|:---:|---|---|
| **Penambahan Indeks Database** | Rendah | Lock penulisan sementara | Jalankan migrasi pada jam non-sibuk operasional UPT PAL. Di PostgreSQL, indeks dapat menggunakan flag `CONCURRENTLY` jika data sudah jutaan baris. |
| **Dekomposisi `Booking\Index`** | Sedang | Potensi regresi validasi form | Pertahankan field key dan struktur data `form_data` JSON yang sama. Jalankan automated test `UniversalDynamicFormAutoFillTest` sebelum dan sesudah refactoring. |
| **Penutupan IDOR Operator** | Rendah | Operator tidak bisa akses tugas | Pastikan kueri validasi mencakup relasi `operator_id`, `helper_id`, dan kepemilikan truk `armada.user_id`. |
| **Pembersihan Dead Code** | Nol | Tidak ada | Seluruh berkas yang dihapus telah diverifikasi tidak memiliki route aktif dan tidak direferensikan pada codebase. |

