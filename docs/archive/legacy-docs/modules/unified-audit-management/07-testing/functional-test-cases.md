# Functional Test Cases & Scenarios

> **Modul**: Unified Audit & User Activity Management  
> **Metodologi**: Arrange-Act-Assert (AAA), Livewire Test Helpers  

---

## 1. Skenario Pengujian Fungsional

### TC-F01: Pencatatan Aktivitas Pengguna (User Activity Ingestion)
- **Tujuan**: Memastikan pemanggilan `UserActivityLogger::log()` menghasilkan record di `user_activity_logs`.
- **Langkah Pengujian**:
  1. Authenticate sebagai dummy user.
  2. Eksekusi `UserActivityLogger::log('e-surat', 'OPERATION', 'VERIFY_TEST', 'Test verifikasi surat')`.
  3. Jalankan queue worker (`Queue::flush()`).
- **Ekspektasi**:
  - `assertDatabaseHas('user_activity_logs', ['action' => 'VERIFY_TEST', 'actor_name' => $dummyUser->name])`.

---

### TC-F02: Pencatatan Mutasi Model via Trait `Auditable`
- **Tujuan**: Memastikan update data pada model ber-trait `Auditable` mendispatch `ProcessAuditLogJob` dan tercatat di `advanced_audit_logs`.
- **Langkah Pengujian**:
  1. Authenticate sebagai dummy user.
  2. Ubah atribut pada record model (misal `PatenServiceCatalog::first()->update(['service_name' => 'Nama Baru'])`).
- **Ekspektasi**:
  - `ProcessAuditLogJob` ter-dispatch.
  - Record baru tercipta di `advanced_audit_logs` dengan `event_type = 'updated'`, memuat `old_payload` dan `new_payload`.

---

### TC-F03: Pencatatan Login Tunggal (Zero Duplicate Record)
- **Tujuan**: Memverifikasi bahwa peristiwa login hanya menghasilkan tepat 1 record di `iam_login_history` dan 0 record di `security_events`.
- **Langkah Pengujian**:
  1. Buat dummy user via factory.
  2. Simulasikan event `event(new Login('web', $dummyUser, false))`.
- **Ekspektasi**:
  - `IamLoginHistory::where('user_id', $dummyUser->id)->count() === 1`.
  - `SecurityEvent::where('user_id', $dummyUser->id)->where('event_type', 'login_success')->count() === 0`.

---

### TC-F04: Pencarian Debounced pada Komponen Livewire
- **Tujuan**: Memverifikasi fitur search input pada `UserActivityLogPage`.
- **Langkah Pengujian**:
  ```php
  Livewire::test(UserActivityLogPage::class)
      ->set('search', 'Aktivitas Khusus')
      ->assertSee('Aktivitas Khusus')
      ->assertDontSee('Aktivitas Lain');
  ```
- **Ekspektasi**: Komponen hanya me-render baris yang cocok dengan kata kunci.

---

### TC-F05: Filter Kategori & Modul
- **Tujuan**: Memverifikasi filter dropdown pada panel filter.
- **Langkah Pengujian**:
  ```php
  Livewire::test(UserActivityLogPage::class)
      ->set('filter_category', 'OPERATION')
      ->set('filter_module', 'e-surat')
      ->assertViewHas('data', function ($logs) {
          return $logs->every(fn ($log) => $log->event_category === 'OPERATION' && $log->module === 'e-surat');
      });
  ```
- **Ekspektasi**: Seluruh koleksi data hasil query memiliki `event_category = 'OPERATION'` dan `module = 'e-surat'`.

---

### TC-F06: Buka-Tutup Modal Rincian Aktivitas (`viewDetail`)
- **Tujuan**: Memverifikasi state modal detail saat tombol mata diklik.
- **Langkah Pengujian**:
  ```php
  $log = UserActivityLog::factory()->create();

  Livewire::test(UserActivityLogPage::class)
      ->call('viewDetail', $log->id)
      ->assertSet('showDetailModal', true)
      ->assertSet('selectedLog.id', $log->id)
      ->assertSee($log->description)
      ->call('closeDetailModal')
      ->assertSet('showDetailModal', false)
      ->assertSet('selectedLog', null);
  ```
- **Ekspektasi**: Modal terbuka dengan data log yang benar, dan tertutup bersih saat ditutup.

---

### TC-F07: User Activity Timeline pada Halaman Detail Pengguna
- **Tujuan**: Memverifikasi bahwa komponen `UserActivityTimeline` menggabungkan riwayat login, operasional, dan mutasi data milik pengguna target.
- **Langkah Pengujian**:
  1. Siapkan 1 event login di `iam_login_history` untuk `$user->id`.
  2. Siapkan 1 event aksi di `user_activity_logs` untuk `$user->id`.
  3. Siapkan 1 event mutasi di `advanced_audit_logs` untuk `$user->id`.
  4. Test render komponen `UserActivityTimeline` dengan parameter `userId: $user->id`.
- **Ekspektasi**: Ketiga event tersebut muncul dalam satu alur waktu berurutan descending.
