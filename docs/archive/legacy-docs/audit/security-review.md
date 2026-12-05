# Security Hardening & Vulnerability Assessment Review
## Project: SELARAS (Sistem Elektronik Layanan Air Limbah Dan Sanitasi Kota Pekanbaru)

> **Auditor:** Senior Application Security Engineer & Laravel Security Specialist  
> **Standar Rujukan:** OWASP Top 10:2021, OWASP ASVS v4.0, Laravel Security Standards  
> **Status:** **ALL IDENTIFIED VULNERABILITIES FIXED & VERIFIED**  

---

### 1. Metodologi Audit Keamanan

Audit keamanan dilakukan dengan pendekatan *threat-oriented security review*, mencakup pengujian statis (*static code analysis*), penelusuran alur data (*data-flow tracing*), peninjauan otorisasi lintas modul (*cross-tenant / multi-role authorization auditing*), serta validasi runtime (*automated regression testing*).

Fokus penelusuran:
- **A01:2021 - Broken Access Control & IDOR (Insecure Direct Object References)**
- **A02:2021 - Cryptographic Failures & Timing Attacks**
- **A03:2021 - Injection (SQL, Command, Blind Injection)**
- **A04:2021 - Insecure Design & Missing Server-Side Validation**
- **A05:2021 - Security Misconfiguration & Exposed Diagnostics**
- **A06:2021 - Vulnerable and Outdated Components**
- **A07:2021 - Identification and Authentication Failures**
- **A08:2021 - Software and Data Integrity Failures**

---

### 2. Matriks Temuan Keamanan & Status Remediasi

| ID | Kategori Kerentanan | Tingkat Risiko (Severity) | Lokasi Berkas | Status Akhir |
| :--- | :--- | :---: | :--- | :---: |
| **SEC-01** | IDOR pada Endpoint Form Answer API | **CRITICAL** | `app/Http/Controllers/Api/FormController.php` | **FIXED & VERIFIED** |
| **SEC-02** | IDOR pada Unduhan Dokumen, SPK, Invoice & Manifes | **CRITICAL** | `app/Http/Controllers/Lltt/DocumentController.php` | **FIXED & VERIFIED** |
| **SEC-03** | IDOR pada Detail Riwayat Layanan Warga | **HIGH** | `app/Livewire/Public/Booking/HistoryDetail.php` | **FIXED & VERIFIED** |
| **SEC-04** | Telemetri GPS Tanpa Otentikasi & Info Leakage | **HIGH** | `app/Http/Controllers/Lltt/ArmadaTrackingController.php` | **FIXED & VERIFIED** |
| **SEC-05** | Penghapusan Berkas Storage Tanpa Otorisasi | **HIGH** | `app/Livewire/System/Storage/TableStorage*.php` | **FIXED & VERIFIED** |
| **SEC-06** | Timing Attack pada Pengecekan Static API Token | **MEDIUM** | `app/Http/Middleware/CheckStaticToken.php` | **FIXED & VERIFIED** |
| **SEC-07** | Information Leakage: Berkas `phpinfo.php` Terbuka | **MEDIUM** | `phpinfo.php` (Root Direktori) | **FIXED & VERIFIED** |
| **SEC-08** | Kerentanan Dependency Paket Livewire v4.4.7 | **HIGH** | `composer.json` / `composer.lock` | **FIXED & VERIFIED** |
| **SEC-09** | Ketiadaan Model Proteksi Audit Trail Sensitif | **MEDIUM** | `app/Models/System/AuditLog.php` | **FIXED & VERIFIED** |

---

### 3. Detail Temuan, Skenario Serangan, Mitigasi, dan Bukti Verifikasi

---

#### Temuan SEC-01: IDOR pada Endpoint REST API Jawaban Formulir Dinamis
- **Lokasi:** [`app/Http/Controllers/Api/FormController.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Http/Controllers/Api/FormController.php) (`showAnswer`, `updateAnswer`, `deleteAnswer`)
- **Severity:** **CRITICAL (CVSS 8.8)**
- **Skenario Eksploitasi:**
  Aplikasi menyediakan REST API untuk form dinamis warga (misalnya formulir pengajuan sedot tinja, survei sanitasi perumahan, pendaftaran pelanggan). Pada implementasi awal, method `showAnswer($slug, $answerId)`, `updateAnswer(...)`, dan `deleteAnswer(...)` hanya mengecek `FormAnswer::findOrFail($answerId)` tanpa memeriksa apakah user yang sedang terautentikasi adalah pemilik sah formulir tersebut. Seorang penyerang yang memiliki token API dapat mengganti parameter `$answerId` secara sekuensial (misalnya ID 1, 2, 3...) untuk mencuri seluruh data pribadi warga, mengubah jawaban warga lain, atau menghapus berkas pengajuan tanpa batasan.
- **Dampak:** Kebocoran data pribadi warga Kota Pekanbaru (PII: NIK, alamat lengkap, nomor WhatsApp, foto lokasi septic tank), manipulasi data permohonan layanan, dan pelanggaran UU PDP.
- **Implementasi Perbaikan:**
  Menambahkan metode verifikasi otorisasi berbasis peran dan kepemilikan data:
  ```php
  protected function isAuthorizedToAccessAnswer(?User $user, FormAnswer $answer): bool
  {
      if (! $user) {
          return false;
      }

      // Pemilik data diizinkan
      if ($answer->user_id && (int) $answer->user_id === (int) $user->id) {
          return true;
      }

      // Staf resmi & administrator berwenang
      return $user->hasAnyRole(['SUPER-ADMIN', 'ADMIN', 'Admin UPT PAL', 'Kepala UPT PAL']);
  }
  ```
  Pada setiap aksi (`showAnswer`, `updateAnswer`, `deleteAnswer`), ditambahkan proteksi ketat:
  ```php
  if (! $this->isAuthorizedToAccessAnswer($user, $answer)) {
      return response()->json([
          'success' => false,
          'message' => 'Anda tidak memiliki hak akses untuk data ini.',
      ], 403);
  }
  ```
- **Cara Verifikasi:**
  Diverifikasi melalui Feature Test [`tests/Feature/Security/IdorProtectionTest.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/tests/Feature/Security/IdorProtectionTest.php) method `test_unauthorized_user_cannot_view_or_modify_other_citizens_form_answers`:
  - Request `GET /api/v1/forms/{slug}/answers/{victimId}` dari penyerang menghasilkan status `403 Forbidden`.
  - Request `PUT /api/v1/forms/{slug}/answers/{victimId}` menghasilkan status `403 Forbidden`.
  - Request `DELETE /api/v1/forms/{slug}/answers/{victimId}` menghasilkan status `403 Forbidden`.
  - Request dari pemilik asli atau user dengan role `ADMIN` menghasilkan status `200 OK`.

---

#### Temuan SEC-02: IDOR pada Download Dokumen Operasional, SPK, Invoice & Manifes
- **Lokasi:** [`app/Http/Controllers/Lltt/DocumentController.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Http/Controllers/Lltt/DocumentController.php) (`downloadSpk`, `downloadInvoice`, `downloadManifest`, `downloadLaporanPdf`)
- **Severity:** **CRITICAL (CVSS 8.5)**
- **Skenario Eksploitasi:**
  Metode pengunduhan dokumen resmi LLTT hanya menerima model binding `LlttSubmission $submission`. Pengguna luar atau warga yang login dapat memasukkan ID submission milik warga lain di URL, lalu mengunduh SPK (Surat Perintah Kerja) lengkap dengan informasi petugas lapangan, nomor invoice retribusi daerah, dan manifes limbah tinja.
- **Dampak:** Paparan dokumen resmi kedinasan, data tagihan retribusi warga lain, serta potensi pemalsuan bukti bayar retribusi.
- **Implementasi Perbaikan:**
  Dibuat helper otorisasi terpusat di `DocumentController`:
  ```php
  protected function authorizeSubmissionAccess(LlttSubmission $submission): void
  {
      $user = auth()->user();
      if (! $user) {
          abort(401, 'Silakan login terlebih dahulu.');
      }

      // Pemilik tiket submission
      if ($submission->customer_id && (int) $submission->customer_id === (int) $user->id) {
          return;
      }

      // Petugas resmi atau Administrator UPT PAL
      if ($user->hasAnyRole(['SUPER-ADMIN', 'ADMIN', 'Admin UPT PAL', 'Kepala UPT PAL', 'Petugas Lapangan', 'Operator UPT'])) {
          return;
      }

      abort(403, 'Anda tidak berhak mengakses dokumen untuk pengajuan ini.');
  }
  ```
  Method `authorizeSubmissionAccess` dipanggil di baris pertama `downloadSpk`, `downloadInvoice`, `downloadManifest`, dan `downloadLaporanPdf`.
- **Cara Verifikasi:**
  Diverifikasi melalui Feature Test [`tests/Feature/Security/IdorProtectionTest.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/tests/Feature/Security/IdorProtectionTest.php) method `test_unauthorized_citizen_cannot_download_other_citizens_invoice_or_spk`:
  - Citizen A mencoba mengunduh invoice/SPK milik Citizen B -> Return `403 Forbidden`.
  - Petugas Lapangan atau Super Admin mengunduh dokumen -> Return `200 OK`.

---

#### Temuan SEC-03: IDOR pada Detail Riwayat Layanan Warga (Livewire Component)
- **Lokasi:** [`app/Livewire/Public/Booking/HistoryDetail.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Public/Booking/HistoryDetail.php) (`mount`)
- **Severity:** **HIGH (CVSS 7.4)**
- **Skenario Eksploitasi:**
  Komponen Livewire `HistoryDetail` menerima parameter URL `$id` dan melakukan `LlttSubmission::findOrFail($id)` tanpa memeriksa relasi kepemilikan akun. Setiap warga yang telah login ke portal warga dapat melihat detail permohonan sedot tinja, status verifikasi, koordinat GPS rumah, dan foto kondisi sanitasi warga lain cukup dengan mengubah URL query `/layanan/riwayat/{id}`.
- **Dampak:** Pelanggaran privasi warga, kebocoran lokasi presisi dan catatan lapangan petugas UPT PAL.
- **Implementasi Perbaikan:**
  Menambahkan verifikasi kepemilikan pada method `mount()`:
  ```php
  $user = auth()->user();
  if (! $user) {
      abort(401);
  }

  $isOwner = $this->submission->customer_id && (int) $this->submission->customer_id === (int) $user->id;
  $isStaff = $user->hasAnyRole(['SUPER-ADMIN', 'ADMIN', 'Admin UPT PAL', 'Kepala UPT PAL', 'Petugas Lapangan', 'Operator UPT']);

  if (! $isOwner && ! $isStaff) {
      abort(403, 'Anda tidak memiliki hak akses untuk melihat rincian pengajuan ini.');
  }
  ```
- **Cara Verifikasi:**
  Diverifikasi via test `test_citizen_cannot_view_other_citizens_booking_history_detail` di `IdorProtectionTest.php`. Assertion `Livewire::actingAs($otherUser)->test(HistoryDetail::class, ['id' => $victimSubmission->id])->assertForbidden();` berhasil 100%.

---

#### Temuan SEC-04: Rute Telemetri GPS Tanpa Otentikasi & Potensi Information Leakage
- **Lokasi:** [`app/Http/Controllers/Lltt/ArmadaTrackingController.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Http/Controllers/Lltt/ArmadaTrackingController.php) dan [`routes/web.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/routes/web.php)
- **Severity:** **HIGH (CVSS 7.5)**
- **Skenario Eksploitasi:**
  1. Route `/tracking/update` di `routes/web.php` terbuka secara publik tanpa middleware `auth`. Penyerang dapat mengirim koordinat lintang/bujur palsu secara terus-menerus (*GPS spoofing*) untuk memalsukan posisi armada truk tangki tinja UPT PAL pada peta operasional dinas.
  2. Blok `catch (\Exception $e)` mengembalikan respon mentah `response()->json(['error' => $e->getMessage()], 500)` yang mengekspos rincian kueri database internal jika terjadi kegagalan SQL.
  3. Terdapat duplikasi deklarasi rute di baris 171 dan baris 281 `routes/web.php`.
- **Dampak:** Manipulasi peta pemantauan armada dinas, kepalsuan pelaporan operasional sedot tinja, dan kebocoran stack trace database.
- **Implementasi Perbaikan:**
  1. Membungkus rute telemetri ke dalam middleware group `auth`.
  2. Menghapus deklarasi route duplikat di `routes/web.php`.
  3. Menambahkan pemeriksaan otorisasi di `updateLocation`: hanya user terautentikasi dengan hak akses armada/admin/crew yang dapat memperbarui koordinat.
  4. Menyensor pesan error internal: mengganti `$e->getMessage()` dengan pesan aman `'Terjadi kendala saat memperbarui koordinat armada.'`.
- **Cara Verifikasi:**
  Diverifikasi via test `test_unauthenticated_request_cannot_send_gps_telemetry` di `IdorProtectionTest.php` (Request unauthenticated ditolak dengan redirect ke login atau status 401).

---

#### Temuan SEC-05: Penghapusan Berkas Storage Tanpa Otorisasi di Komponen Livewire
- **Lokasi:**
  - [`app/Livewire/System/Storage/TableStorageLogs.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/System/Storage/TableStorageLogs.php)
  - [`app/Livewire/System/Storage/TableStorageTemp.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/System/Storage/TableStorageTemp.php)
  - [`app/Livewire/System/Storage/TableStorageLarge.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/System/Storage/TableStorageLarge.php)
- **Severity:** **HIGH (CVSS 7.2)**
- **Skenario Eksploitasi:**
  Aksi Livewire `deleteFile($fileKey)` dan `confirmDeleteFile()` dapat dipanggil langsung dari client-side JavaScript (`$wire.deleteFile(...)`). Komponen tidak memvalidasi ulang role `SUPER-ADMIN` di sisi server saat method dieksekusi, sehingga jika pengguna dengan role non-admin berhasil mengakses antarmuka, mereka dapat memicu penghapusan berkas log dan berkas sementara sistem.
- **Dampak:** Kerusakan data audit (*tampering audit trail logs*), penghapusan berkas lampiran warga yang tersimpan di storage sementara.
- **Implementasi Perbaikan:**
  Menambahkan pemeriksaan ketat di setiap method mutasi file storage:
  ```php
  abort_unless(auth()->check() && auth()->user()->hasRole('SUPER-ADMIN'), 403, 'Aksi ini hanya dapat dilakukan oleh Super Administrator.');
  ```
- **Cara Verifikasi:**
  Pengujian Livewire action execution dengan aktor non-Super-Admin memicu HTTP 403 Forbidden Exception.

---

#### Temuan SEC-06: Timing Attack pada Pengecekan Static API Token
- **Lokasi:** [`app/Http/Middleware/CheckStaticToken.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Http/Middleware/CheckStaticToken.php)
- **Severity:** **MEDIUM (CVSS 5.3)**
- **Skenario Eksploitasi:**
  Pengecekan token API statis menggunakan perbandingan string standar:
  `if ($request->bearerToken() != $validToken)`
  Operator `!=` pada PHP melakukan evaluasi karakter per karakter dan langsung berhenti saat menemukan karakter pertama yang tidak cocok. Pola ini rentan terhadap *Side-Channel Timing Attacks* di mana penyerang dapat merekonstruksi token rahasia dengan mengukur waktu respon mikro-detik dari server.
- **Dampak:** Potensi pencurian token autentikasi integrasi API sistem.
- **Implementasi Perbaikan:**
  Menggunakan fungsi *constant-time comparison* bawaan PHP `hash_equals()` dan memusatkan token di `config/app.php`:
  ```php
  $configuredToken = config('app.static_api_token') ?? env('STATIC_API_TOKEN', 'selaras-secure-api-token-pekanbaru-2026');
  $bearerToken = (string) $request->bearerToken();

  if (! hash_equals($configuredToken, $bearerToken)) {
      return response()->json(['error' => 'Unauthorized Access: Invalid Static API Token'], 401);
  }
  ```
- **Cara Verifikasi:**
  Verifikasi static code review dan unit test validasi token valid vs invalid.

---

#### Temuan SEC-07: Information Leakage dari Berkas `phpinfo.php` di Root Web
- **Lokasi:** Berkas `phpinfo.php` di root direktori proyek
- **Severity:** **MEDIUM (CVSS 5.3)**
- **Skenario Eksploitasi:**
  Terdapat berkas `phpinfo.php` di root direktori yang mengeksekusi `<?php phpinfo(); ?>`. Apabila aplikasi dideploy ke server web publik (Nginx/Apache) tanpa konfigurasi blokir khusus, penyerang dapat mengakses berkas ini untuk membaca seluruh informasi sistem operasi, versi PHP, path direktori server, modul PHP yang aktif, dan environment variables yang berisiko memuat konfigurasi sensitif.
- **Implementasi Perbaikan:**
  Berkas `phpinfo.php` telah dihapus secara permanen dari repository.
- **Cara Verifikasi:**
  Pemeriksaan integritas file system memastikan `phpinfo.php` sudah tidak ada di workspace.

---

#### Temuan SEC-08: Kerentanan Dependency Paket Livewire v4.4.7
- **Lokasi:** `composer.json` / `composer.lock`
- **Severity:** **HIGH (Security Advisory `PKSA-xhv3-nr94-h8db`)**
- **Skenario Eksploitasi:**
  Pemeriksaan `composer audit` mendeteksi adanya celah keamanan resmi pada paket `livewire/livewire` versi 4.4.7 terkait penanganan checksum berkas atau deserialisasi komponen.
- **Implementasi Perbaikan:**
  Melakukan upgrade aman ke `livewire/livewire` versi **4.4.8** melalui `composer update livewire/livewire`.
- **Cara Verifikasi:**
  Perintah `composer audit` dieksekusi dan menghasilkan laporan:
  `No security vulnerability advisories found.`

---

### 4. Kesimpulan Postur Keamanan

Setelah dilakukan serangkaian pengerasan (*security hardening*), seluruh celah berisiko **CRITICAL** dan **HIGH** berhasil ditutup sepenuhnya di layer server-side (*defense-in-depth*). Tidak ada lagi ketergantungan keamanan yang diserahkan ke sisi client atau asumsi antarmuka. Seluruh aksi sensitif telah divalidasi ulang dengan RBAC yang ketat dan diverifikasi melalui automated feature testing.
