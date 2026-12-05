# Phase 05 Guide — Authentication Deduplication & Security Center Refactor

> **Fase**: 05 dari 08  
> **Target**: Eliminasi Bug Duplikasi `AppServiceProvider` & Refactor Security Center  

---

## 1. Objective
Menghilangkan bug pendaftaran listener ganda di `AppServiceProvider.php`, memastikan setiap peristiwa login hanya tercatat tepat satu kali di `iam_login_history`, mengeliminasi pencatatan event login biasa dari `security_events`, serta memfokuskan tab `events` pada Security Center murni untuk ancaman keamanan.

---

## 2. Existing Files to Inspect (Wajib Dibaca)
- `app/Providers/AppServiceProvider.php` (baris 105–198 dan baris 200–290)
- `app/Providers/EventServiceProvider.php` (baris 23–36)
- `app/Listeners/Security/LogSuccessfulLogin.php`
- `app/Listeners/Security/LogFailedLogin.php`
- `app/Livewire/System/SecurityCenter.php`

---

## 3. Files to Modify
1. **Modify**: `app/Providers/AppServiceProvider.php`
2. **Modify**: `app/Listeners/Security/LogSuccessfulLogin.php`
3. **Modify**: `app/Listeners/Security/LogFailedLogin.php`
4. **Modify**: `app/Livewire/System/SecurityCenter.php`

---

## 4. Implementation Steps

### Step 1: Bersihkan Duplikasi di `AppServiceProvider.php`
- Buka `app/Providers/AppServiceProvider.php`.
- Perhatikan bahwa baris 200–263 merupakan **duplikat persis** dari baris 105–168 (`Event::listen(Login::class)` dan `Event::listen(Failed::class)`).
- **Hapus blok duplikat tersebut** (baris 200–263) sehingga hanya ada 1 listener aktif.

### Step 2: Refactor `LogSuccessfulLogin.php`
- Hapus pembuatan record `SecurityEvent::create(['event_type' => 'login_success'])` karena peristiwa login normal sudah dicatat lengkap di `iam_login_history`.
- Pertahankan penyimpanan active session ID di Redis.
- Catat aktivitas login ke `UserActivityLogger::log('auth', 'AUTHENTICATION', 'LOGIN', ...)`.

### Step 3: Refactor `LogFailedLogin.php`
- Pertahankan logika deteksi brute force: jika attempts $\ge 5$, lakukan pemblokiran IP di `ip_blacklists` dan barulah buat record di `security_events` dengan `event_type = 'brute_force_blocked'` dan `severity = 'danger'`.
- Jangan membuat record `login_failed` biasa di `security_events` untuk kegagalan login pertama s.d. keempat, karena kegagalan biasa sudah tercatat di `iam_login_history`.

### Step 4: Refactor Tab `events` pada `SecurityCenter.php`
- Pada method `search()`, saat tab `events` aktif, terapkan filter:
  `$query->whereIn('severity', ['warning', 'critical', 'danger']);`
- Ini memastikan tab `events` murni menampilkan insiden keamanan nyata dan firewall block, bukan deretan login pengguna biasa.

---

## 5. Definition of Done (DoD)
- [ ] Dilakukan simulasi login 1x via tinker atau browser:
  - Jumlah baris bertambah di `iam_login_history` **tepat 1 baris** (bukan 2 baris).
  - Jumlah baris bertambah di `security_events` **tepat 0 baris**.
- [ ] Percobaan login gagal 5x berturut-turut memicu pencatatan `brute_force_blocked` di `security_events` dan memasukkan IP ke `ip_blacklists`.
- [ ] Tab `login_logs` pada Security Center menampilkan log login yang bersih tanpa entri ganda.
- [ ] Jalankan `vendor/bin/pint --dirty --format agent`.
