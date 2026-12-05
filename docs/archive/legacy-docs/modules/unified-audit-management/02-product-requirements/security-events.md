# PRD — Security Events, Threat Defense & Firewall

> **Modul**: Security Center & Threat Defense / Unified Audit Management  
> **Komponen Target**: `App\Livewire\System\SecurityCenter`  
> **Tampilan Blade**: `resources/views/livewire/system/security-center.blade.php`  
> **Rute**: `/system/security-center` (`admin.system.security.index`)  

---

## 1. Peran & Nilai Bisnis Security Center

Security Center & Threat Defense bertindak sebagai **Benteng Pertahanan & Pemantauan Ancaman Real-time**. Berbeda dari log audit biasa yang bersifat retrospektif (meninjau kejadian masa lalu), Security Center berorientasi pada **Deteksi Aktif & Mitigasi Cepat** terhadap potensi serangan siber, percobaan pembobolan akun, dan anomali jaringan.

---

## 2. Fitur & Mekanisme Pertahanan

### 2.1 Deteksi Brute Force & Auto-Block IP
- **Pemicu**: Terjadi kegagalan login (`auth.session.login_failed`) berulang kali dari alamat IP yang sama.
- **Aturan Ambang Batas (Threshold Rules)**:
  - Cache counter melacak percobaan gagal per alamat IP: `failed_login_attempts:{ip}`.
  - Jika terjadi **5 kali percobaan gagal dalam rentang 5 menit**:
    1. Sistem secara otomatis mencatat entri ke tabel `ip_blacklists`.
    2. Durasi blokir otomatis: **24 jam (temporary)** atau **10 menit** tergantung konfigurasi keamanan.
    3. Merekam kejadian ber-severity `danger` ke `security_events`: `event_type = 'brute_force_blocked'`.
    4. Setiap request berikutnya dari IP tersebut langsung dipotong oleh middleware `SecurityHeaders` / `FirewallService` dengan respons HTTP 403 / Halaman Blokir Keamanan.

### 2.2 Sistem Peringatan Bertingkat (Strike System)
- Setiap kali suatu IP melakukan pelanggaran (misalnya mengirim payload injeksi atau mencoba mengakses route terlarang), sistem menambahkan jumlah `strikes`.
- Jika `strikes >= 3`: Blokir sementara 1 jam.
- Jika `strikes >= 10`: Blokir permanen (`blocked_until = NULL`).

### 2.3 Pengelolaan Daftar Cekal IP (IP Blacklist Management)
- **Tab Blacklist pada UI**:
  - Menampilkan daftar IP yang sedang diblokir aktif (Temporary vs Permanent).
  - Menampilkan sisa waktu blokir (`blocked_until`) dan alasan pemblokiran.
  - Aksi Administrator:
    - **Manual Block Form**: Admin dapat memasukkan IP tertentu, memilih durasi (10 menit, 1 jam, 24 jam, permanen), dan mengetikkan alasan blokir.
    - **Unblock Button**: Menghapus IP dari blacklist seketika.

### 2.4 Manajemen Sesi Aktif (Active Sessions)
- Memantau seluruh pengguna yang sedang online berdasarkan tabel `sessions` dan cache Redis.
- Menampilkan rincian IP, browser, aktivitas terakhir, dan waktu login.
- Tombol aksi: **Terminate Session** (mengakhiri paksa sesi pengguna tertentu) dan **Revoke All Sessions** (opsi darurat jika terjadi kebocoran kredensial massal).

---

## 3. Refactoring Spesifik: Menghilangkan Duplikasi dengan IAM Login History

Sesuai hasil audit:
1. **Masalah Sebelumnya**: Tab `events` menampilkan `login_success` dan `login_failed`. Tab `login_logs` juga menampilkan data login yang sama dari `iam_login_history`.
2. **Hasil Refactoring**:
   - **Tab `events`**: Diformulasikan ulang agar murni menampilkan **Security Incidents & Threats** (`brute_force_blocked`, `manual_ip_block`, `manual_unblock`, `unauthorized_route_attempt`, `sql_injection_attempt`). Event login normal **dihilangkan** dari tab ini.
   - **Tab `login_logs`**: Menjadi satu-satunya jendela untuk memeriksa riwayat login aparatur, bersumber dari `iam_login_history` yang sudah dibersihkan dari bug pendaftaran ganda di `AppServiceProvider`.
