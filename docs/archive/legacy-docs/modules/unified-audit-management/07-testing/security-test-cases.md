# Security & Penetration Test Cases

> **Modul**: Unified Audit & User Activity Management  
> **Standar Pengujian**: OWASP ASVS v4.0, UU PDP Compliance  

---

## 1. Skenario Pengujian Keamanan

### TC-S01: Proteksi Akses Pengguna Tanpa Izin (403 Forbidden)
- **Tujuan**: Memastikan pengguna publik (`USER`) atau operator tanpa izin ditolak mengakses `/system/audit/user-activity`.
- **Langkah Pengujian**:
  ```php
  $regularUser = User::factory()->create();
  $regularUser->assignRole('USER');

  $this->actingAs($regularUser)
      ->get(route('admin.system.user-activity.index'))
      ->assertStatus(403);
  ```
- **Ekspektasi**: Respons HTTP 403 Forbidden. Tidak ada kebocoran data.

---

### TC-S02: Penegakan Append-Only (Immutability Enforcement)
- **Tujuan**: Memastikan tidak ada kode yang dapat mengubah atau menghapus record `UserActivityLog` via Eloquent.
- **Langkah Pengujian**:
  ```php
  $log = UserActivityLog::factory()->create();

  // 1. Coba Update
  $this->expectException(\RuntimeException::class);
  $log->update(['status' => 'MODIFIED']);

  // 2. Coba Delete
  $this->expectException(\RuntimeException::class);
  $log->delete();
  ```
- **Ekspektasi**: `RuntimeException` dilempar dengan pesan append-only protection.

---

### TC-S03: Penyensoran Otomatis Kredensial Sensitif (Credential Redaction)
- **Tujuan**: Memastikan kata sandi dan token rahasia tidak pernah masuk ke database log audit.
- **Langkah Pengujian**:
  ```php
  $payload = [
      'username' => 'budi',
      'password' => 'S4ngatR4hasia!',
      'password_confirmation' => 'S4ngatR4hasia!',
      'token' => 'bearer_xyz_secret',
  ];

  $sanitized = UserActivityLogger::sanitize($payload);
  ```
- **Ekspektasi**:
  - `$sanitized['password'] === '******** [REDACTED SENSITIVE DATA]'`.
  - `$sanitized['token'] === '******** [REDACTED SENSITIVE DATA]'`.
  - String asli kata sandi tidak ditemukan sama sekali di dalam database.

---

### TC-S04: Penyensoran Data Pribadi Kependudukan (PII Masking)
- **Tujuan**: Memastikan NIK 16 digit otomatis disensor sebagian sesuai UU PDP.
- **Langkah Pengujian**:
  ```php
  $payload = [
      'nik_pemohon' => '1471012508900001',
      'nama_pemohon' => 'Aminah',
  ];

  $sanitized = UserActivityLogger::sanitize($payload);
  ```
- **Ekspektasi**:
  - `$sanitized['nik_pemohon'] === '147101******0001'`.

---

### TC-S05: Deteksi Brute Force & Auto-Block IP
- **Tujuan**: Memastikan percobaan login gagal 5 kali berturut-turut memblokir alamat IP penyerang.
- **Langkah Pengujian**:
  1. Bersihkan cache failed login.
  2. Simulasikan 5x login gagal dari IP `198.51.100.44`.
- **Ekspektasi**:
  - `IpBlacklist::where('ip_address', '198.51.100.44')->exists() === true`.
  - Record ber-severity `danger` tercipta di `security_events`: `event_type = 'brute_force_blocked'`.
  - Request ke-6 dari IP tersebut menghasilkan HTTP 403.
