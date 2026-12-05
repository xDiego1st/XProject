# Phase 06 Guide — User Activity Timeline 360° & Sidebar Consolidation

> **Fase**: 06 dari 08  
> **Target**: Komponen `UserActivityTimeline` pada Detail Pengguna & Update `config/sidebar.php`  

---

## 1. Objective
Membangun komponen Livewire **User Activity Timeline 360°**, menyematkannya pada halaman Detail Pengguna (`PageUserDetail`) menggantikan dua sub-tabel lama yang terpisah, serta memperbarui navigasi sidebar `config/sidebar.php` sesuai proposal konsolidasi Opsi C.

---

## 2. Existing Files to Inspect
- `resources/views/livewire/page/system/user/page-user-detail.blade.php` (baris 815–850)
- `app/Livewire/Data/TableUserLoginHistory.php`
- `app/Livewire/Data/TableUserAuditTrail.php`
- `config/sidebar.php` (baris 285–372)

---

## 3. Files to Create or Modify
1. **Create**: `app/Livewire/System/User/UserActivityTimeline.php`
2. **Create**: `resources/views/livewire/system/user/user-activity-timeline.blade.php`
3. **Modify**: `resources/views/livewire/page/system/user/page-user-detail.blade.php`
4. **Modify**: `config/sidebar.php`

---

## 4. Implementation Steps

### Step 1: Buat Komponen Livewire `UserActivityTimeline.php`
- Properti: `public int $userId`, `public string $filterType = 'all'`.
- Method `getItems()`:
  - Mengambil data dari `user_activity_logs` (`WHERE user_id = :id`).
  - Mengambil data dari `iam_login_history` (`WHERE user_id = :id`).
  - Mengambil data dari `advanced_audit_logs` (`WHERE user_id = :id`).
  - Melakukan union/normalisasi menjadi satu array DTO terurut waktu (`created_at DESC`).
- Mendukung filter pill buttons: `all`, `auth`, `operation`, `mutation`, `security`.

### Step 2: Buat Tampilan Blade `user-activity-timeline.blade.php`
- Buat vertical timeline layout dengan garis vertikal berpenanda node bulat berwarna:
  - Biru untuk login/logout.
  - Hijau untuk verifikasi & operasional.
  - Kuning untuk mutasi data database.
  - Merah untuk insiden keamanan.
- Tambahkan timestamp relatif (*"15 menit lalu"*) dan timestamp absolut.
- Sertakan expander rincian data (metadata/diff).

### Step 3: Integrasikan ke `page-user-detail.blade.php`
- Buka `resources/views/livewire/page/system/user/page-user-detail.blade.php`.
- Temukan blok tab riwayat pengguna (sekitar baris 820–845).
- Gantikan pemanggilan `@livewire('data.table-user-login-history')` dan `@livewire('data.table-user-audit-trail')` dengan:
  ```html
  <div class="tab-pane active" id="user-timeline-pane">
      @livewire('system.user.user-activity-timeline', ['userId' => $userId], key('user-timeline-' . $userId))
  </div>
  ```

### Step 4: Perbarui Konfigurasi Sidebar `config/sidebar.php`
- Pada grup menu `System Center` (`'route' => 'admin.system.overview'`), sisipkan submenu baru tepat di atas `Pusat Audit Trail`:
  ```php
  [
      'label' => 'Log Aktivitas Pengguna',
      'icon' => 'ni ni-activity-round',
      'route' => 'admin.system.user-activity.index',
      'desc' => 'Rekam Jejak Operasional Aparatur',
      'desc_color' => 'rose',
      'roles' => ['SUPER-ADMIN', 'ADMINISTRATOR'],
      'permissions' => ['audit.view'],
  ],
  ```

---

## 5. Definition of Done (DoD)
- [ ] Submenu *"Log Aktivitas Pengguna"* muncul dengan icon dan deskripsi elegan di sidebar System Center.
- [ ] Halaman Detail Pengguna (`/system/users/detail/{id}`) menyajikan Timeline 360° yang memuat seluruh riwayat login, operasional, dan mutasi data pegawai tersebut.
- [ ] Filter timeline (Semua, Autentikasi, Operasional, Mutasi Data) berfungsi interaktif.
- [ ] Kompatibel penuh di Light Mode dan Dark Mode.
- [ ] Jalankan `vendor/bin/pint --dirty --format agent`.
