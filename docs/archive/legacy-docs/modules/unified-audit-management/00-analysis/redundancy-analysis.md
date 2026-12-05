# Redundancy Analysis & Decision Matrix

> **Modul**: Unified Audit & User Activity Management  
> **Standar Keputusan**: `KEEP` | `MERGE` | `RELOCATE` | `REFACTOR` | `REMOVE` | `NEW`  

---

## 1. Decision Matrix & Action Plan

Setiap komponen yang teridentifikasi dalam codebase audit dinilai berdasarkan 4 pilar arsitektur:
1. **Single Source of Truth**: Satu event hanya dicatat oleh satu mekanisme primer.
2. **Keterpisahan Tanggung Jawab (Separation of Concerns)**: Pembagian domain yang jelas antara Auth, Data Mutation, User Activity, IAM Governance, dan Security Defense.
3. **Efisiensi Penyimpanan & Performa**: Menghindari beban I/O database dan konsumsi penyimpanan akibat duplikasi data.
4. **Integritas & Kepatuhan**: Standar append-only, SHA-256 chain, dan auditability.

| Komponen / Fitur Existing | Status Saat Ini | Keputusan Final | Target Modul / Lokasi Akhir | Alasan Teknis & Bisnis |
|---|---|:---:|---|---|
| **Pendaftaran Event Login & Failed di `AppServiceProvider`** | Listener didaftarkan 2x (duplikat internal) | **REFACTOR** | `App\Providers\EventServiceProvider` | Menghapus pendaftaran duplikat di `AppServiceProvider`. Memindahkan seluruh pipeline event autentikasi ke `EventServiceProvider` atau Dedicated Listener agar 1 login hanya menghasilkan 1 baris di basis data. |
| **`security_events` (Login & Logout tracking)** | Mencatat `login_success` & `login_failed` yang tumpang tindih dengan `iam_login_history` | **REFACTOR** | `App\Models\System\SecurityEvent` | Hapus logging login biasa dari `SecurityEvent`. Fokuskan `security_events` hanya untuk *Anomali Keamanan & Ancaman* (`brute_force_blocked`, `unauthorized_access`, `suspicious_spike`, `ip_blocked`). Jejak login normal dikelola utuh oleh `iam_login_history`. |
| **`iam_login_history`** | Menyimpan riwayat login dengan device/browser/OS lengkap | **KEEP & REFACTOR** | `App\Models\Iam\IamLoginHistory` / Unified Auth Stream | Dipertahankan sebagai single source of truth untuk seluruh riwayat sesi masuk dan gagal login. Tambahkan relasi logis dengan User Activity. |
| **Tab `login_logs` pada `SecurityCenter`** | Mengambil query dari `iam_login_history` | **KEEP** | `App\Livewire\System\SecurityCenter` | Dipertahankan sebagai cermin pengawasan login admin, namun kini terbebas dari data duplikat setelah `AppServiceProvider` direfaktor. |
| **Tab `events` pada `SecurityCenter`** | Menampilkan log campuran antara login biasa dan security threats | **REFACTOR** | `App\Livewire\System\SecurityCenter` | Filter tab `events` difokuskan hanya menampilkan kejadian berstatus warning & critical (ancaman keamanan nyata). |
| **`advanced_audit_logs` (Advanced Audit Trail)** | Mencatat mutasi CRUD model database dengan hash SHA-256 | **KEEP** | `App\Livewire\System\AdvancedAuditTrail` | Fitur unggulan. Dipertahankan sebagai Pusat Audit Perubahan Data Sistem. |
| **`iam_audit_logs` (IAM Audit)** | Mencatat mutasi peran, izin, override, dan feature flag | **KEEP** | `App\Livewire\System\Iam\IamAuditLogList` | Fitur unggulan. Desain visualnya dijadikan patokan UI/UX standar untuk User Activity Log. |
| **`paten_audit_logs` (Kepatuhan Perwako 2026)** | Mencatat akses PII, verifikasi, dan TTE dengan unit wilayah | **KEEP & RELOCATE** | Tautan menu di `Pusat Audit Trail Sistem` | Tabel dipertahankan utuh untuk regulasi Perwako. Rute disatukan atau ditautkan ke menu navigasi Pusat Audit agar tidak menjadi "halaman siluman" yang tersembunyi. |
| **`audit_logs` (Tabel Lama Legacy)** | Ditinggalkan sejak Modul 16/37; data kosong | **REMOVE** | Dihapus / Dipensiunkan | Tabel lama yang sudah tidak dipakai. Buat migration pembersihan atau tandai deprecated tanpa mengganggu data aktif. |
| **`AuditTrailService::logCustomAction()`** | Tidak ada pemanggil aktif | **REMOVE** | Dihapus | Kode mati (*dead code*) yang berpotensi membingungkan developer. |
| **Widget Audit pada `DashboardService`** | Memanggil `AuditLog::count()` yang selalu 0 | **REFACTOR** | `App\Services\DashboardService` | Arahkan pemanggilan agregasi ke `AdvancedAuditLog` dan `UserActivityLog` sehingga metrik audit di dashboard admin menyajikan data yang akurat dan hidup. |
| **`TableUserLoginHistory` (User Detail Tab)** | Membaca `SecurityEvent` secara terpisah | **MERGE** | `App\Livewire\System\User\UserActivityTimeline` | Digabungkan ke dalam satu komponen *User Activity Timeline* terpadu pada halaman detail pengguna. |
| **`TableUserAuditTrail` (User Detail Tab)** | Membaca `AdvancedAuditLog` secara terpisah | **MERGE** | `App\Livewire\System\User\UserActivityTimeline` | Digabungkan ke dalam satu komponen *User Activity Timeline* terpadu pada halaman detail pengguna. |
| **User Activity Log (Aktivitas Operasional)** | Belum tersedia | **NEW** | `App\Livewire\System\Audit\UserActivityLogPage` | Dibangun baru sebagai modul pencatatan aktivitas pengguna selama interaksi dengan sistem, menggunakan UI yang identik dengan IAM Audit Log. |
| **User Activity Timeline (Drawer / Full View)** | Belum tersedia | **NEW** | `App\Livewire\System\User\UserActivityTimeline` | Dibangun baru untuk menampilkan riwayat 360° aktivitas pengguna dalam format kronologis visual yang elegan. |

---

## 2. Rincian Teknis Keputusan Utama

### 2.1 Mengapa Menghilangkan `login_success` dari `security_events`?
- **Masalah**: `security_events` dan `iam_login_history` sama-sama menyimpan data setiap kali seseorang berhasil login. Pada `security_events`, informasi yang disimpan sangat minim (hanya user_id, IP, dan user-agent). Sementara di `iam_login_history`, informasinya jauh lebih komprehensif (device type, browser name, operating system, session ID, status login, dan geo-lokasi).
- **Keputusan**: Seluruh aktivitas login normal (sukses/gagal) dialirkan ke `iam_login_history`. `security_events` hanya menampung peristiwa ketika terjadi **anomali**, seperti:
  1. Login dari IP yang masuk dalam daftar pantauan ancaman.
  2. Percobaan login gagal lebih dari 3 kali berturut-turut.
  3. Insiden auto-block IP oleh firewall.
  4. Akses tidak sah ke route Super-Admin oleh role non-otoritas.
- **Keuntungan**: Tabel `security_events` menjadi sangat bersih dan hanya berisi sinyal bahaya (*high signal-to-noise ratio*), memudahkan tim keamanan memantau ancaman nyata.

### 2.2 Mengapa `UserActivityLog` Tidak Disatukan Begitu Saja ke `advanced_audit_logs`?
- **Analisis Kebutuhan**:
  - `advanced_audit_logs` dirancang secara spesifik untuk **database model mutation** dengan struktur kolom `old_payload` (JSONB) dan `new_payload` (JSONB) serta tanda tangan SHA-256 berantai antar baris.
  - Aktivitas pengguna harian (User Activity) memiliki volume yang jauh lebih tinggi dan karakteristik berbeda:
    - Actor (Siapa).
    - Action / Activity (Apa yang dilakukan, misal `VIEW_CATALOG`, `EXPORT_EXCEL`, `SEARCH_APPLICANT`, `DOWNLOAD_ATTACHMENT`, `SUBMIT_FORM`).
    - Module / Subsystem (Di mana aksi berlangsung).
    - Target Context (ID dan nama objek yang disentuh).
    - Status & Response Time (Berhasil/Gagal, durasi eksekusi).
- **Keputusan Arsitektur**:
  - Gunakan pendekatan **Unified Audit Ecosystem with Specialized Projections**:
    - Memiliki standarisasi payload event yang sama (*Unified Event Schema*).
    - Tabel `user_activity_logs` menangani jejak operasional & perjalanan pengguna.
    - Tabel `advanced_audit_logs` menangani jejak perubahan integritas data database (CRUD level).
    - Keduanya saling bertaut via `correlation_id` dan `user_id`.

### 2.3 Solusi untuk Halaman Detail Pengguna (`PageUserDetail`)
- **Sebelumnya**: Halaman detail pengguna menyajikan Tab 1: "Riwayat Login" (tabel `SecurityEvent`) dan Tab 2: "Audit Trail" (tabel `AdvancedAuditLog`). Pengguna harus berpindah tab untuk merekonstruksi apa yang dilakukan oleh staf/admin tersebut.
- **Sesudah (Konsolidasi)**: Tab digantikan dengan **"Jejak Aktivitas Terpadu (User Activity Timeline)"**. Timeline ini menarik data secara *federated/aggregated* dari `user_activity_logs`, `iam_login_history`, dan `advanced_audit_logs`, lalu merendernya dalam satu alur waktu interaktif dengan filter tipe kejadian (Semua, Login/Logout, Aksi Operasional, Mutasi Data, Insiden Keamanan).
