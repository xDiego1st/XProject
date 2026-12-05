# PRD — Modul 42: Alur Penundaan Lapangan (Status PENDING) & Pembatalan Otomatis Pengajuan Armada LLTT

## Modul 42: Field Exception Handling — Dynamic Pending Status, Customer Resume Action & Automated Cancellation Scheduler

> **Document ID:** `PRD-42-OPERATOR-PENDING-CANCELLATION-WORKFLOW-01`  
> **Priority:** P1 (High Operational Reliability, SLA Enforcement & Field Exception Handling)  
> **Sprint Target:** Sprint 10.5  
> **Role Access:** Operator Armada, USER (Warga/Pelanggan), Admin UPT PAL, Kepala UPT PAL, SUPER-ADMIN  
> **Status:** 📋 Draft & Proposed Architecture  
> **Tanggal:** 30 Oktober 2026 | **Versi:** 1.0.0  

---

## 1. Executive Summary

Layanan Lumpur Tinja Terjadwal (LLTT) dan Penyedotan Kakus Reguler UPT PAL Dinas PUPR Kota Pekanbaru melibatkan mobilitas armada truk tangki di lapangan. Dalam dinamika operasional nyata, operator armada sering menghadapi kendala eksternal setibanya di lokasi pelanggan (`SAMPAI_LOKASI`) atau saat menuju lokasi (`DALAM_PERJALANAN`), antara lain:
1. **Pelanggan tidak berada di tempat** / rumah kosong / gerbang terkunci tanpa orang di rumah.
2. **Kontak telepon/WhatsApp pelanggan tidak merespons** panggilan dan pesan petugas armada.
3. **Akses masuk terhalang sementara** (misal: hajatan warga, bongkar muat material, atau parkir liar yang sedang dikoordinasikan).

Sebelum adanya modul ini, pengajuan yang terkendala akan tertahan pada status `SAMPAI_LOKASI` tanpa kejelasan batas waktu, mengunci produktivitas armada, menghambat antrean misi pemohon lain, atau memaksa pembatalan manual secara sepihak yang rawan komplain.

**Modul 42** menghadirkan solusi komprehensif berupa **Sistem Penundaan Lapangan (*Field Pending Mechanism*) Terintegrasi**:
- **Aksi Pending Operator:** Operator armada dapat menunda misi dengan memilih batas waktu toleransi tunggu dinamis (pilihan: 30 menit, 45 menit, 60 menit / 1 jam default, 90 menit, hingga 120 menit) disertai catatan alasan faktual di lapangan.
- **Notifikasi Multi-Channel:** Sistem seketika mengirimkan pesan WhatsApp resmi UPT PAL ke nomor pelanggan berisi alasan penundaan, batas waktu tunggu, dan tautan langsung untuk melanjutkan pengajuan.
- **Aksi Konfirmasi Pelanggan (*Customer Resume Action*):** Halaman riwayat pemohon menampilkan pita peringatan darurat dengan hitung mundur (*live countdown timer*). Pelanggan wajib menekan tombol *"Saya Sudah di Lokasi / Lanjutkan Pengajuan"* sebelum batas waktu berakhir untuk melanjutkan layanan.
- **Pembatalan Otomatis (*Auto-Cancellation Scheduler*):** Apabila durasi toleransi habis tanpa ada aksi konfirmasi dari pelanggan, sistem secara otomatis mengubah status tiket menjadi `DIBATALKAN`, membebaskan armada untuk misi berikutnya, mencatat riwayat audit, dan mengirimkan pesan WhatsApp pembatalan final kepada pelanggan.

---

## 2. Problem Statement & Dampak Bisnis

### 2.1 Permasalahan di Lapangan
| Kondisi Saat Ini | Dampak Operasional | Kebutuhan Solusi |
|---|---|---|
| Armada tiba di lokasi namun rumah kosong / pagar terkunci | Truk berhenti beroperasi (*idle time tinggi*), solar dan jam kerja terbuang sia-sia | Operator memiliki wewenang menunda tugas dengan batas waktu terukur |
| Operator kesulitan menghubungi pelanggan | Tidak ada bukti formal bahwa petugas sudah tiba di lokasi dan mencoba menghubungi | Pesan WhatsApp resmi otomatis dari sistem dengan catatan riil supir |
| Pelanggan tidak mengetahui petugas sudah menunggu | Pelanggan merasa ditinggal sepihak oleh armada UPT PAL | Tampilan countdown timer transparan dan notifikasi peringatan di WhatsApp |
| Tiket bermasalah menggantung di dashboard | Metrik efisiensi armada terdistorsi dan jadwal rute armada lain terganggu | Pembatalan otomatis (*auto-cancel*) setelah waktu toleransi terlampaui |

### 2.2 Nilai Manfaat (*Business Value*)
- **Efisiensi Armada (*Fleet Utilization*):** Armada tidak terjebak berlama-lama di satu titik lokasi; operator dapat beralih ke tugas lain sementara satu tiket dalam masa pending.
- **Transparansi & Akuntabilitas Publik:** Alasan penundaan terdokumentasi rapi di audit log sistem dan diterima langsung oleh warga melalui WhatsApp resmi.
- **Penegakan SLA Layanan:** Menerapkan batas waktu toleransi yang jelas (maksimal 1–2 jam) sebelum sistem melepaskan alokasi armada secara otomatis.

---

## 3. Diagram Alur & State Machine

### 3.1 Alur Penundaan & Pembatalan Lapangan (Flowchart)

```mermaid
flowchart TD
    Start["Armada Bertugas\n(DALAM_PERJALANAN / SAMPAI_LOKASI)"] --> Obstacle{"Kendala Lapangan:\nPelanggan Tak Ada / Pagar Terkunci?"}
    Obstacle -->|Tidak| Work["Lanjutkan Pengerjaan Lapangan\n(PROSES_PENGERJAAN)"]
    Obstacle -->|Ya| PendingAction["Operator Klik: 'Tunda Misi (Pending)'\n- Pilih Waktu Tunggu (cth: 60 Menit)\n- Tulis Catatan Alasan Lapangan"]
    
    PendingAction --> SavePending["Database:\n- status_key = 'PENDING'\n- Set pending_expires_at = now() + Waktu\n- Simpan pending_reason & riwayat audit"]
    
    SavePending --> SendWANotif["Kirim WhatsApp Otomatis ke Pelanggan:\n- Alasan Penundaan Petugas\n- Countdown / Batas Waktu Menunggu\n- Link Lanjutkan Pengajuan"]
    
    SavePending --> CustomerScreen["Tampilan Pelanggan (History Detail):\n- Banner Kuning Alert PENDING\n- Live Countdown Timer\n- Tombol: 'Saya Sudah di Lokasi (Lanjutkan)'"]
    
    CustomerScreen --> CustomerAction{"Respon Pelanggan dalam\nJendela Waktu?"}
    
    CustomerAction -->|Pelanggan Klik Lanjutkan| ResumeService["Aksi Pelanggan:\n- Status kembali aktif (SAMPAI_LOKASI)\n- Kirim WA notifikasi ke Operator Armada\n- Timer pembatalan dibatalkan"]
    ResumeService --> Work
    
    CustomerAction -->|Tidak Ada Respon Hingga Waktu Habis| CronCancel["Scheduled Scheduler (Setiap Menit):\nnow() > pending_expires_at"]
    
    CronCancel --> AutoCancel["Sistem Batalkan Tiket Otomatis:\n- status_key = 'DIBATALKAN'\n- cancellation_reason = 'Batas Waktu Pending Habis'\n- Bebaskan Armada untuk Antrean Berikutnya"]
    
    AutoCancel --> SendWACancel["Kirim WhatsApp Otomatis ke Pelanggan:\nInformasi Pembatalan Otomatis & Saran Daftar Ulang"]
```

---

### 3.2 State Machine Pengajuan (Status Lifecycle)

```mermaid
stateDiagram-v2
    [*] --> DITUGASKAN
    DITUGASKAN --> DALAM_PERJALANAN : Operator Berangkat
    DALAM_PERJALANAN --> SAMPAI_LOKASI : Operator Tiba di Titik GPS
    
    state "PENDING (Tertunda di Lapangan)" as PENDING {
        [*] --> MenungguKonfirmasi : Timer Berjalan (15m - 120m)
    }
    
    DALAM_PERJALANAN --> PENDING : Operator Tunda (Akses Terhalang/dll)
    SAMPAI_LOKASI --> PENDING : Operator Tunda (Pelanggan Tidak Ada)
    
    PENDING --> SAMPAI_LOKASI : Pelanggan Konfirmasi "Lanjutkan"
    PENDING --> DIBATALKAN : Timeout Tercapai (Auto-Cancel oleh Scheduler)
    PENDING --> DIBATALKAN : Pelanggan Batalkan Mandiri
    
    SAMPAI_LOKASI --> PROSES_PENGERJAAN : Mulai Sedot/Pengerjaan
    PROSES_PENGERJAAN --> PENGERJAAN_SELESAI : Input Volume Faktual & Foto
    PENGERJAAN_SELESAI --> MENUNGGU_PEMBAYARAN : Verifikasi Data
    MENUNGGU_PEMBAYARAN --> PEMBAYARAN_LUNAS : Bayar QRIS / Kasir
    PEMBAYARAN_LUNAS --> SELESAI : Tanda Tangan Berita Acara & Review
    SELESAI --> [*]
```

---

## 4. Spesifikasi Perubahan Basis Data & Model

### 4.1 Tambahan Kolom pada Tabel `lltt_submissions`

Migration file: `database/migrations/06_lltt/2026_10_30_160000_add_pending_workflow_columns_to_lltt_submissions_table.php`

```php
Schema::table('lltt_submissions', function (Blueprint $table) {
    // Alur Status Pending Lapangan
    $table->text('pending_reason')->nullable()->after('status_key')
        ->comment('Catatan/alasan operator saat menunda pengajuan di lapangan');
    $table->timestamp('pending_at')->nullable()->after('pending_reason')
        ->comment('Waktu tepat ketika status diubah menjadi PENDING');
    $table->integer('pending_duration_minutes')->nullable()->default(60)->after('pending_at')
        ->comment('Durasi maksimal waktu tunggu dalam menit yang dipilih operator');
    $table->timestamp('pending_expires_at')->nullable()->after('pending_duration_minutes')
        ->comment('Batas waktu kedaluwarsa toleransi pending (deadline auto-cancel)');
    $table->string('pending_previous_status', 50)->nullable()->after('pending_expires_at')
        ->comment('Status sebelum penundaan (misal: SAMPAI_LOKASI atau DALAM_PERJALANAN)');
    $table->timestamp('pending_resumed_at')->nullable()->after('pending_previous_status')
        ->comment('Waktu pelanggan melakukan aksi melanjutkan kembali pengajuan');
    
    // Alur Pembatalan Otomatis
    $table->text('cancellation_reason')->nullable()->after('pending_resumed_at')
        ->comment('Alasan pembatalan (otomatis oleh sistem karena timeout atau manual)');
    $table->timestamp('canceled_at')->nullable()->after('cancellation_reason')
        ->comment('Waktu pengajuan dibatalkan');
    $table->string('canceled_by_type', 30)->nullable()->after('canceled_at')
        ->comment('Aktor pembatal: system_auto, customer, operator, admin');
});
```

### 4.2 Relasi Audit Log pada `lltt_status_histories`
Setiap perubahan status wajib mencatat entri baru pada tabel `lltt_status_histories`:
- `status`: `'PENDING'`, `'SAMPAI_LOKASI'`, `'DIBATALKAN'`
- `notes`: Berisi alasan penundaan atau ringkasan pembatalan otomatis beserta durasi.
- `created_by`: ID operator armada, ID pelanggan saat resume, atau `NULL` (System Cron).

---

## 5. Fitur & Interaksi Pengguna (UI/UX Specification)

### 5.1 Antarmuka Operator Armada (Mobile Worksheet)

**Lokasi File:**  
- [`app/Livewire/Lltt/Assignment/OperatorMobile.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Assignment/OperatorMobile.php)  
- [`resources/views/livewire/lltt/assignment/operator-mobile.blade.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/resources/views/livewire/lltt/assignment/operator-mobile.blade.php)

#### 1. Tombol Aksi "Tunda Misi (Pending)"
- **Kondisi Muncul:** Hanya tampil saat penugasan aktif berada pada status `DALAM_PERJALANAN` atau `SAMPAI_LOKASI`.
- **Gaya Visual:** Tombol bergaris luar / solid bernuansa amber-warning (`btn-outline-warning` atau gradient amber), ikon `ni ni-pause-circle` atau `fas fa-pause-circle`, teks: *"Tunda Tugas (Pending)"*.

#### 2. Modal Dialog Penundaan Tugas Lapangan
Modal interaktif memuat:
1. **Pilihan Cepat Waktu Maksimal Menunggu (*Pending Duration*):**
   - Radio / Pill buttons:
     - `30 Menit`
     - `45 Menit`
     - `60 Menit (1 Jam - Standar / Rekomendasi UPT PAL)` *(Default Selected)*
     - `90 Menit`
     - `120 Menit (2 Jam)`
2. **Tag Cepat Alasan (*Quick Reason Chips*):**
   - `"Pelanggan Tidak Ada di Tempat"`
   - `"Pintu Pagar Terkunci & WA Tak Menjawab"`
   - `"Nomor Telepon Tidak Aktif"`
   - `"Akses Jalan Terhalang Sementara"`
   - *"Klik tag untuk otomatis mengisi textarea alasan."*
3. **Input Textarea Catatan Faktual:**
   - Label: *"Alasan Penundaan & Catatan Lapangan (Wajib):"*
   - Placeholder: *"Contoh: Petugas sudah tiba di depan rumah pemohon, pagar terkunci, nomor WhatsApp telah ditelepon 3x tidak diangkat..."*
   - Validasi: `required|string|min:10|max:500`.
4. **Pemberitahuan Sistem:**
   - *"Pesan WhatsApp otomatis akan diteruskan ke pelanggan. Jika pelanggan tidak melanjutkan pengajuan dalam kurun waktu yang dipilih, sistem akan membatalkan tiket secara otomatis."*
5. **Tombol Eksekusi:**
   - Batal: *"Tutup / Kembali"*
   - Konfirmasi: *"Tunda Pengajuan & Kirim WA"* (Tombol warna amber/warning dengan konfirmasi loading state).

#### 3. Tampilan Kartu Tugas Saat Status `PENDING`
- Header kartu berwarna kuning/amber dengan badge status `PENDING (TERTUNDA)`.
- Menampilkan kotak countdown waktu tunggu yang tersisa (*live badge timer*).
- Menampilkan alasan yang dimasukkan petugas.
- Tindakan yang tersedia untuk operator:
  - Tombol **Hubungi Pelanggan** (shortcut WhatsApp & telepon seluler).
  - Tombol **Lanjutkan Manual (Jika Pelanggan Tiba)**: Membuka kembali status ke `SAMPAI_LOKASI` secara instan di lapangan.
  - Opsi navigasi untuk beralih mengecek daftar tugas armada lainnya.

---

### 5.2 Antarmuka Warga / Pelanggan (Superapp & Riwayat Pengajuan)

**Lokasi File:**  
- [`app/Livewire/Public/Booking/HistoryDetail.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Public/Booking/HistoryDetail.php)  
- [`resources/views/livewire/public/booking/history-detail.blade.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/resources/views/livewire/public/booking/history-detail.blade.php)

#### 1. Banner Peringatan Darurat (*High-Priority Pending Alert Box*)
Saat pengajuan berstatus `PENDING`, bagian atas lembar riwayat pelanggan menampilkan kartu peringatan khusus:
- **Warna & Ikon:** Amber gradient (`#fffbeb` border `#f59e0b`), ikon jam pasir berdenyut (*pulse clock*).
- **Judul:** *"Pemberitahuan: Petugas Armada Menunggu Konfirmasi Anda"*.
- **Pesan Faktual:** Menampilkan teks catatan yang dikirim oleh operator armada secara transparan.
- **Komponen Live Countdown Timer:**
  - Menghitung mundur waktu sisa hingga detik target `pending_expires_at` (contoh: `00:42:18`).
  - Bila waktu tersisa kurang dari 15 menit, warna timer berubah menjadi merah tegas (*danger pulse*).
- **Peringatan Pembatalan:**
  - *"Harap segera konfirmasi kehadiran Anda di lokasi. Pengajuan ini akan otomatis dibatalkan sistem dalam waktu di atas jika tidak ada tanggapan."*

#### 2. Tombol Aksi Pelanggan
1. **Tombol Utama: "Saya Sudah di Lokasi (Lanjutkan Pengajuan)"**
   - Gaya: Tombol hijau emerald besar (`btn-success rounded-pill shadow-lg`), ikon centang / play.
   - Efek: Membuka modal konfirmasi sederhana, memanggil method `$wire.resumePendingSubmission()`.
   - Hasil:
     - Mengubah status tiket kembali ke `SAMPAI_LOKASI` (atau status aktif sebelumnya).
     - Menghentikan dan membersihkan timer kedaluwarsa.
     - Mengirim notifikasi WhatsApp ke operator bahwa pemohon telah siap di tempat.
     - Memunculkan SweetAlert sukses dengan panduan persiapan penyedotan.
2. **Tombol Kontak: "Hubungi Petugas Armada (WhatsApp)"**
   - Menghubungkan nomor telepon supir/operator secara langsung via tautan `https://wa.me/...`.
3. **Tombol Sekunder: "Batalkan Pengajuan"**
   - Memberikan hak kepada pemohon untuk membatalkan tiket secara sukarela jika memang tidak dapat berada di lokasi hari ini.

---

## 6. Spesifikasi Sistem Notifikasi WhatsApp

Sistem menggunakan [`app/Services/WaNotificationService.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Services/WaNotificationService.php) dan template konfigurasi pada `config/wa-notifications.php`.

### 6.1 Template Notifikasi 1: Pengajuan Ditunda Lapangan (`customer.submission_pending`)
- **Penerima:** Nomor WhatsApp Pemohon/Pelanggan (`$customer->no_wa`).
- **Pemicu:** Operator armada menekan tombol tunda pending di mobile worksheet.
- **Teks Pesan:**
```text
Halo Bapak/Ibu {{customer_name}},

Petugas Armada UPT PAL Dinas PUPR Kota Pekanbaru telah berada di lokasi/dalam perjalanan menuju alamat Anda untuk pelaksanaan layanan:
*No. Tiket:* {{ticket_number}}
*Armada:* {{armada_plate}} (Supir: {{operator_name}})

Saat ini pengajuan Anda *DITUNDA SEMENTARA (PENDING)* dengan catatan lapangan:
_{{pending_reason}}_

⚠️ *PENTING - BATAS WAKTU KONFIRMASI:*
Petugas memberikan batas waktu tunggu selama *{{pending_duration}} menit* (hingga pukul *{{pending_expires_at}} WIB*).

Mohon segera konfirmasi kehadiran Anda agar armada dapat langsung melanjutkan pengerjaan melalui tautan berikut:
👉 {{resume_url}}

_Catatan: Apabila tidak ada konfirmasi hingga batas waktu berakhir, sistem SELARAS akan membatalkan pengajuan ini secara otomatis._

Terima kasih.
*UPT PAL Dinas PUPR Kota Pekanbaru*
Sanitasi AMAN untuk Masa Depan Lebih Baik.
```

---

### 6.2 Template Notifikasi 2: Pembatalan Otomatis Akibat Timeout (`customer.submission_auto_canceled`)
- **Penerima:** Nomor WhatsApp Pemohon/Pelanggan.
- **Pemicu:** Cron scheduler mendeteksi waktu `pending_expires_at` telah terlewati.
- **Teks Pesan:**
```text
Yth. Bapak/Ibu {{customer_name}},

Kami informasikan bahwa pengajuan layanan penyedotan lumpur tinja dengan:
*No. Tiket:* {{ticket_number}}
*Alamat:* {{address}}

Telah *OTOMATIS DIBATALKAN* oleh sistem SELARAS Pekanbaru karena batas waktu toleransi penundaan (*{{pending_duration}} menit*) telah berakhir tanpa adanya konfirmasi kehadiran dari pemohon di lokasi.

Armada UPT PAL telah dialihkan untuk melayani antrean pemohon berikutnya.

Bila Anda masih membutuhkan layanan penyedotan tangki septik, silakan melakukan pengajuan jadwal baru melalui portal resmi:
👉 {{portal_url}}

Terima kasih atas pengertian dan kerja sama Anda.
*UPT PAL Dinas PUPR Kota Pekanbaru*
```

---

### 6.3 Template Notifikasi 3: Notifikasi Internal ke Operator saat Pelanggan Melanjutkan (`internal.submission_resumed`)
- **Penerima:** Nomor WhatsApp Operator Armada yang ditugaskan.
- **Pemicu:** Pelanggan menekan tombol *"Saya Sudah di Lokasi (Lanjutkan Pengajuan)"*.
- **Teks Pesan:**
```text
🚨 *INFO MISI DILANJUTKAN* 🚨

Pelanggan tiket *{{ticket_number}}* (Bpk/Ibu {{customer_name}}) telah *MENGONFIRMASI KEHADIRAN* di lokasi!

*Alamat:* {{address}}
*Kontak Pelanggan:* {{customer_phone}}

Status tiket otomatis dikembalikan ke *SAMPAI_LOKASI*. Silakan lanjutkan pengerjaan objek layanan.

Buka Lembar Kerja:
👉 {{worksheet_url}}
```

---

## 7. Arsitektur Background Worker & Scheduled Task

Untuk menjamin eksekusi pembatalan otomatis tepat waktu tanpa bergantung pada interaksi pengguna browser, dibangun task scheduling dedicated pada level server.

### 7.1 Artisan Command: `lltt:process-expired-pending`
File: `app/Console/Commands/ProcessExpiredPendingSubmissions.php`

```php
namespace App\Console\Commands;

use App\Models\LlttStatusHistory;
use App\Models\LlttSubmission;
use App\Services\WaNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessExpiredPendingSubmissions extends Command
{
    protected $signature = 'lltt:process-expired-pending';
    protected $description = 'Membatalkan pengajuan berstatus PENDING yang telah melampaui batas waktu toleransi secara otomatis';

    public function handle(WaNotificationService $waService): int
    {
        $expiredSubmissions = LlttSubmission::with(['customer', 'assignment.armada', 'assignment.operator'])
            ->where('status_key', 'PENDING')
            ->whereNotNull('pending_expires_at')
            ->where('pending_expires_at', '<=', now())
            ->get();

        if ($expiredSubmissions->isEmpty()) {
            return Command::SUCCESS;
        }

        foreach ($expiredSubmissions as $submission) {
            DB::transaction(function () use ($submission, $waService) {
                // Lock row to prevent race condition with customer resume
                $sub = LlttSubmission::lockForUpdate()->find($submission->id);
                if ($sub->status_key !== 'PENDING' || $sub->pending_expires_at > now()) {
                    return;
                }

                $cancelReason = "Dibatalkan otomatis oleh sistem SELARAS. Batas waktu penundaan ({$sub->pending_duration_minutes} menit) habis tanpa konfirmasi pelanggan di lokasi.";

                $sub->update([
                    'status_key' => 'DIBATALKAN',
                    'cancellation_reason' => $cancelReason,
                    'canceled_at' => now(),
                    'canceled_by_type' => 'system_auto',
                ]);

                LlttStatusHistory::create([
                    'submission_id' => $sub->id,
                    'status' => 'DIBATALKAN',
                    'notes' => $cancelReason,
                    'created_by' => null, // Sistem
                ]);

                // Kirim notifikasi WA pembatalan ke pelanggan
                $waService->notifyCustomer('submission_auto_canceled', $sub, [
                    'pending_duration' => $sub->pending_duration_minutes,
                ]);

                Log::info("[LLTT Auto-Cancel] Tiket {$sub->ticket_number} berhasil dibatalkan otomatis karena batas waktu pending habis.");
            });
        }

        return Command::SUCCESS;
    }
}
```

### 7.2 Pendaftaran di Kernel Scheduler
Pada `routes/console.php` (Laravel 11+):
```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('lltt:process-expired-pending')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();
```

---

## 8. Logika Bisnis, Keamanan & Kasus Khusus (*Edge Cases*)

### 8.1 Matriks Wewenang & Hak Aksi (*Authorization Matrix*)

| Aksi Sistem | Operator Armada | Pelanggan (USER) | Admin UPT PAL | Kepala UPT PAL | Super Admin |
|---|:---:|:---:|:---:|:---:|:---:|
| **Tunda Tugas (Set PENDING)** | ✅ (Tugas Aktifnya) | ❌ | ✅ | ✅ | ✅ |
| **Lanjutkan Tugas (Resume)** | ✅ (Di Lapangan) | ✅ (Tiket Miliknya) | ✅ | ✅ | ✅ |
| **Pilih Durasi Waktu Tunggu** | ✅ (15m - 120m) | ❌ | ✅ | ✅ | ✅ |
| **Batalkan Tiket saat Pending** | ❌ (Tunggu Timeout) | ✅ (Sukarela) | ✅ | ✅ | ✅ |

### 8.2 Pencegahan Kondisi Balapan (*Race Condition Prevention*)
- **Skenario:** Pelanggan menekan tombol *"Saya Sudah di Lokasi"* tepat pada detik yang sama ketika Cron Job scheduler sedang memproses pembatalan tiket.
- **Solusi Teknis:** 
  1. Menggunakan transaksi database dengan `DB::transaction()` dan pesimistic lock `lockForUpdate()`.
  2. Pengecekan ulang ganda (*double-checked locking*): memastikan tiket masih berstatus `PENDING` sebelum eksekusi update dilakukan.
  3. Jika pelanggan sudah berhasil mengonfirmasi sedetik lebih awal, proses pembatalan otomatis dibatalkan (*aborted*).

### 8.3 Ketersediaan Armada saat Tugas Berstatus PENDING
- **Aturan Operasional:** Selama satu tugas berstatus `PENDING`, armada **tidak diblokir** secara kaku. 
- Operator diizinkan membuka antrean tugas lain yang beralamat berdekatan untuk dikerjakan terlebih dahulu, lalu kembali ke tiket yang ditunda jika pelanggan sudah mengonfirmasi kehadirannya.

---

## 9. Rencana Implementasi & Estimasi Waktu (*Work Breakdown Structure*)

| Tahap | Aktivitas Pekerjaan | Target File | Estimasi |
|:---:|---|---|:---:|
| **Fase 1** | **Database Migration & Model Setup**<br>- Tambah kolom `pending_*` dan `cancellation_*`<br>- Update atribut fillable dan casting pada `LlttSubmission` | `database/migrations/`<br>`app/Models/LlttSubmission.php` | 0.5 Hari |
| **Fase 2** | **Backend Logic & WhatsApp Notifications**<br>- Registrasi event template WA di `config/wa-notifications.php`<br>- Penyesuaian `WaNotificationService.php` | `config/wa-notifications.php`<br>`app/Services/WaNotificationService.php` | 0.5 Hari |
| **Fase 3** | **Operator Mobile Interface**<br>- Tombol tunda tugas & modal durasi pending dinamis<br>- Validasi alasan & update status ke `PENDING`<br>- UI status pending di antrean tugas | `app/Livewire/Lltt/Assignment/OperatorMobile.php`<br>`resources/views/livewire/lltt/assignment/operator-mobile.blade.php` | 1.0 Hari |
| **Fase 4** | **Customer Public Interface**<br>- High-priority Alert Card dengan Live Countdown Timer<br>- Aksi pelanggan: *"Lanjutkan Pengajuan"* & notifikasi balik ke supir | `app/Livewire/Public/Booking/HistoryDetail.php`<br>`resources/views/livewire/public/booking/history-detail.blade.php` | 1.0 Hari |
| **Fase 5** | **Automated Cancellation Scheduler & Cron**<br>- Pembuatan Artisan Command `lltt:process-expired-pending`<br>- Pendaftaran schedule setiap menit & uji race condition | `app/Console/Commands/ProcessExpiredPendingSubmissions.php`<br>`routes/console.php` | 0.5 Hari |
| **Fase 6** | **Quality Assurance & Automated Testing**<br>- Pembuatan Feature Test PHPUnit untuk seluruh alur pending, resume, dan auto-cancellation | `tests/Feature/OperatorPendingWorkflowTest.php` | 0.5 Hari |
| **TOTAL** | **Durasi Keseluruhan Pengerjaan** | | **4.0 Hari** |

---

## 10. Kriteria Keberterimaan (*Acceptance Criteria*)

- [ ] **AC 1:** Operator armada pada status `DALAM_PERJALANAN` atau `SAMPAI_LOKASI` dapat membuka modal penundaan, memilih batas waktu (30m, 45m, 60m, 90m, 120m), dan wajib mengisi alasan minimal 10 karakter.
- [ ] **AC 2:** Setelah penundaan dikonfirmasi, status pengajuan berubah menjadi `PENDING`, tercatat di riwayat status audit, dan pesan WhatsApp pemberitahuan penundaan terkirim ke pelanggan secara otomatis.
- [ ] **AC 3:** Halaman riwayat pemohon (`HistoryDetail`) menampilkan peringatan status PENDING, catatan dari supir, dan live countdown timer yang menghitung mundur ke `pending_expires_at`.
- [ ] **AC 4:** Pelanggan dapat mengklik tombol *"Saya Sudah di Lokasi (Lanjutkan Pengajuan)"*, yang mengembalikan status ke aktif (`SAMPAI_LOKASI`), membersihkan deadline pembatalan, dan mengirimkan pesan WhatsApp ke operator armada.
- [ ] **AC 5:** Jika waktu toleransi habis tanpa ada konfirmasi dari pelanggan, Scheduled Command membatalkan tiket secara otomatis (`status_key = 'DIBATALKAN'`), mencatat riwayat pembatalan sistem, dan mengirim pesan WhatsApp pembatalan kepada pelanggan.
- [ ] **AC 6:** Seluruh suite pengujian fitur (`OperatorPendingWorkflowTest.php`) lulus uji tanpa regresi pada alur kerja armada yang sudah ada.

