# Dokumentasi Teknis: Redesign Autentikasi SIDAK & Pemulihan Kata Sandi WhatsApp OTP (Waku)

## 1. Ringkasan Arsitektur

Pembaruan modul autentikasi **SIDAK (Sistem Informasi Data Kependudukan & Kewilayahan)** menyatukan seluruh halaman autentikasi ke dalam satu sistem desain pemerintahan geospasial modern yang konsisten (Light Mode, Dark Mode 5 Quad-Ancestor, dan Mobile-First Responsive), serta menambahkan mekanisme pemulihan kata sandi ganda:

1. **Pemulihan melalui Email** (terintegrasi penuh dengan Laravel Fortify Password Broker & `password_reset_tokens`).
2. **Pemulihan melalui WhatsApp OTP** (terintegrasi langsung dengan gateway **Waku** existing via `WaIntegration\Laravel\Facades\WhatsApp` & `WaNotificationService`).

---

## 2. Pemetaan Alur Autentikasi & Pemulihan

### A. Login (`GET /login`, `POST /login`)
- Mempertahankan seluruh mekanisme autentikasi Laravel Fortify + `JetstreamServiceProvider::boot()` (`Fortify::authenticateUsing`) yang mendukung `username`, `email`, atau `nik`.
- Mempertahankan seluruh fitur halaman login lama: tombol Beranda, tombol Pemberitahuan Sistem (`open-login-notice` + `partials.login-notice-modal`), tombol Bantuan (`openLegalSidebar('help')` + drawer Ketentuan/Privasi/FAQ), Remember Me, toggle tampil/sembunyikan kata sandi, loading state, pembatasan percobaan masuk (`RateLimiter::for('login')` & `LogFailedLogin`), redirect berbasis role (`LoginResponse`), seam toggle panel visual, dan trust badges SSL/TLS/Audit Sesi.
- Panel visual kanan direkonstruksi menjadi **SIDAK Geospatial Showcase** (peta vektor batas wilayah & blok bangunan, koordinat Pekanbaru, kartu petugas pendataan, serta carousel 4 slide dengan navigasi Prev/Next dan indikator dot).

### B. Pemulihan Kata Sandi melalui Email
1. Pengguna memilih kartu **Melalui Email** di `/forgot-password`.
2. Form mengirim `POST /forgot-password` (`password.email`) ke Fortify `PasswordResetLinkController`.
3. Anti-enumerasi aktif via binding `FailedPasswordResetLinkRequestResponse` di `FortifyServiceProvider`: alamat email yang tidak terdaftar tetap menerima pesan status generik (kecuali jika terkena throttle `Password::RESET_THROTTLED`).
4. Tautan reset membuka `GET /reset-password/{token}` (`auth.reset-password` mode `email`) dan memperbarui kata sandi melalui `ResetUserPassword` (menggunakan `PasswordValidationRules`, rotasi `remember_token`, dan pencatatan ke `UserActivityLogger`).

### C. Pemulihan Kata Sandi melalui WhatsApp OTP (Integrasi Waku)
1. **Tahap 1a — Identifikasi Akun (`POST /forgot-password/whatsapp/lookup`)**:
   - Pengguna memasukkan `username`, `email`, atau `nik`.
   - Backend memvalidasi rate limit IP, mencari akun, dan memvalidasi nomor `no_wa` terdaftar (`SendWhatsAppNotification::normalizePhone`).
   - Jika tidak ditemukan / tidak memiliki nomor WA / nomor WA tidak valid, sistem mengembalikan respons seragam (anti-enumerasi).
   - Jika valid, backend menyimpan sesi lookup singkat (`sidak_pwd_reset_wa_pending`) dan mengembalikan nomor ter-masking (`+62 812****5678`).
2. **Tahap 1b & 2 — Pengiriman OTP (`POST /forgot-password/whatsapp/send`)**:
   - `PasswordResetOtpService::sendOtp()` memeriksa rate limit IP + akun serta cooldown pengiriman ulang.
   - Menghasilkan 6 digit OTP dengan `random_int()` (CSPRNG), menyimpan **hash** (`Hash::make`) pada tabel `password_reset_otps`, dan menonaktifkan OTP aktif sebelumnya secara atomik.
   - Menyusun pesan melalui `WaNotificationService::getCompiledPreview()` (memanfaatkan template `password_reset_otp` jika aktif) dan mengirim secara sinkron via `WhatsApp::send($normalizedPhone, $message, null, $idempotencyKey)`.
   - **Strategi kegagalan Waku**: Jika Waku gagal/timeout/terputus (`!$response->isSuccessful()` atau exception), record OTP langsung ditandai `delivery_status = 'failed'` dan `consumed_at = now()` sehingga tidak ada OTP aktif yang menggantung, dan pesan error ramah ditampilkan tanpa membocorkan API key atau detail internal.
3. **Tahap 3 — Verifikasi OTP (`GET/POST /forgot-password/whatsapp/verify`, `POST /forgot-password/whatsapp/resend`)**:
   - UI menampilkan 6 kotak input OTP interaktif (dukungan paste 6 digit, navigasi keyboard, `inputmode="numeric"`), nomor ter-masking, countdown masa berlaku (5 menit), sisa percobaan, dan tombol Kirim Ulang dengan cooldown 60 detik.
   - Verifikasi dilakukan di dalam `DB::transaction()` dengan `lockForUpdate()` untuk mencegah race condition & replay attack.
   - Setelah valid, sistem menerbitkan token reset sekali pakai 64-karakter (`reset_token_hash = hash('sha256', $token)`) dan menyimpannya di session server (`sidak_pwd_reset_wa_verified`), **tidak pernah di URL**.
4. **Tahap 4 — Reset Kata Sandi (`GET/POST /forgot-password/whatsapp/reset`)**:
   - Memvalidasi keberadaan dan masa berlaku token reset di session + database. Akses langsung tanpa verifikasi OTP selalu ditolak dan diarahkan kembali ke `/forgot-password`.
   - Memvalidasi kata sandi baru dengan `PasswordValidationRules`, mengonsumsi token secara atomik, memperbarui kata sandi dengan `Hash::make()`, merotasi `remember_token`, mencatat ke `UserActivityLogger`, dan mengarahkan ke `/login` dengan notifikasi sukses.

---

## 3. Struktur Tabel `password_reset_otps`

Migration: `database/migrations/2026_11_22_110000_create_password_reset_otps_table.php`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | `bigIncrements` | Primary key |
| `user_id` | `foreignId` | Relasi ke `users.id` (cascade delete) |
| `challenge_id` | `uuid` (unique) | ID sesi challenge opaque |
| `purpose` | `string(40)` | Default `password_reset` |
| `otp_hash` | `string(255)` | Hash bcrypt OTP (tidak pernah plaintext) |
| `phone_masked` | `string(32)` | Nomor WA ter-masking (`+62 812****5678`) |
| `delivery_status` | `string(20)` | `pending`, `sent`, `failed` |
| `attempts` / `max_attempts` | `unsignedTinyInteger` | Pelacakan percobaan verifikasi |
| `resend_count` | `unsignedTinyInteger` | Jumlah pengiriman ulang |
| `last_sent_at` | `timestamp` | Referensi cooldown resend |
| `expires_at` | `timestamp` | Masa berlaku OTP |
| `verified_at` | `timestamp` | Waktu verifikasi OTP berhasil |
| `reset_token_hash` | `string(255)` | SHA-256 hash token reset sekali pakai |
| `reset_token_expires_at` | `timestamp` | Masa berlaku token reset |
| `consumed_at` | `timestamp` | Penanda konsumsi atomik |
| `ip_address` / `user_agent` | `string` | Jejak keamanan permintaan |

---

## 4. Konfigurasi OTP (`config/auth_otp.php`)

Seluruh parameter dapat diatur melalui `.env`:

| Variabel `.env` | Default | Keterangan |
|---|---|---|
| `AUTH_OTP_DIGITS` | `6` | Jumlah digit kode OTP |
| `AUTH_OTP_TTL_MINUTES` | `5` | Masa berlaku OTP (menit) |
| `AUTH_OTP_MAX_ATTEMPTS` | `5` | Maksimal percobaan verifikasi salah |
| `AUTH_OTP_RESEND_COOLDOWN` | `60` | Jeda minimal kirim ulang OTP (detik) |
| `AUTH_OTP_MAX_RESENDS` | `3` | Maksimal kirim ulang per sesi |
| `AUTH_OTP_RESET_TOKEN_TTL` | `15` | Masa berlaku token reset pasca-OTP (menit) |
| `AUTH_OTP_RL_LOOKUP_IP` | `10` | Batas lookup per IP / menit |
| `AUTH_OTP_RL_SEND_IP` | `10` | Batas kirim OTP per IP / menit |
| `AUTH_OTP_RL_SEND_ACCOUNT` | `5` | Batas kirim OTP per akun / 15 menit |
| `AUTH_OTP_RL_VERIFY_IP` | `15` | Batas verifikasi per IP / menit |

---

## 5. Daftar File yang Dibuat & Dimodifikasi

### File Baru
- `config/auth_otp.php`
- `database/migrations/2026_11_22_110000_create_password_reset_otps_table.php`
- `app/Models/PasswordResetOtp.php`
- `app/Services/Auth/PasswordResetOtpService.php`
- `app/Http/Controllers/Auth/WhatsAppPasswordResetController.php`
- `resources/views/auth/partials/sidak-visual-panel.blade.php`
- `resources/views/auth/verify-otp.blade.php`
- `tests/Feature/Auth/SidakAuthAndWhatsAppOtpResetTest.php`
- `docs/modules/auth/sidak-login-and-whatsapp-otp-reset.md`

### File Dimodifikasi
- `routes/web.php`
- `app/Providers/FortifyServiceProvider.php`
- `app/Actions/Fortify/ResetUserPassword.php`
- `config/wa-notifications.php`
- `resources/views/layouts/guest.blade.php`
- `resources/views/auth/login.blade.php`
- `resources/views/auth/forgot-password.blade.php`
- `resources/views/auth/reset-password.blade.php`
- `resources/css/auth-login.css`
- `resources/js/modules/auth/login-controller.js`

---

## 6. Spesifikasi Maskot Resmi 3D SIDAK

- **Konsep**: *SIDAK Digital Surveyor — Smart Government Data Specialist* (full-body 3D stylized character mengenakan vest utilitas navy/cobalt beraksen teal, polo putih, celana navy formal-casual, lanyard ID polos, memegang tablet peta digital geospasial berikon pin lokasi).
- **Lokasi Asset**:
  - `public/images/login/worker-character-3d.png` (asset utama yang menggantikan maskot lama, menjaga kompatibilitas seluruh referensi & pengujian).
  - `public/images/login/sidak-mascot-3d.png` (salinan master untuk penggunaan lintas modul seperti empty state, bantuan, dan notifikasi).
- **Spesifikasi Teknis**: PNG RGBA (alpha channel transparan penuh tanpa background solid), resolusi `1200 × 1600 px`, rasio `3:4`, ukuran terkompresi `~867 KB`, ditampilkan dengan `object-fit: contain` dan atribut `width="1200" height="1600"` untuk mencegah CLS.
