# Phase 03 Guide — User Activity Log UI & Livewire Feature

> **Fase**: 03 dari 08  
> **Target**: Livewire Component `UserActivityLogPage` & Blade View  
> **Acuan Desain Mutlak**: `App\Livewire\System\Iam\IamAuditLogList`  

---

## 1. Objective
Membangun antarmuka visual **User Activity Log** yang memadukan Hero Banner, Quick Navigation Pills, 4 Stat Cards, Panel Filter Modular, Responsive Table, dan Detail Modal dengan visual yang seragam 100% dengan IAM Audit Log.

---

## 2. Existing Files to Inspect (Wajib Dibaca Seksama)
- `app/Livewire/System/Iam/IamAuditLogList.php` (logika search, filter, modal)
- `resources/views/livewire/system/iam/iam-audit-log-list.blade.php` (markup HTML struktur)
- `resources/views/livewire/system/iam/partials/iam-styles.blade.php` (token CSS & Dark Mode)
- `resources/views/livewire/system/iam/partials/iam-navigation.blade.php` (navigasi tab bergulir)

---

## 3. Files to Create or Modify
1. **Create**: `app/Policies/UserActivityLogPolicy.php`
2. **Create**: `app/Livewire/System/Audit/UserActivityLogPage.php`
3. **Create**: `resources/views/livewire/system/audit/partials/audit-navigation.blade.php`
4. **Create**: `resources/views/livewire/system/audit/user-activity-log-page.blade.php`
5. **Modify**: `routes/web.php` (daftarkan route `/system/audit/user-activity`)

---

## 4. Implementation Steps

### Step 1: Buat Policy `UserActivityLogPolicy`
Terapkan izin: `viewAny` mengizinkan Super-Admin atau role level $\ge 4$ atau `audit.user_activity`. Method `delete` mengembalikan `false` (append-only). Daftarkan di `AppServiceProvider` / `AuthServiceProvider`.

### Step 2: Buat Livewire Component `UserActivityLogPage`
- Gunakan traits: `WithCustomPagination`, `WithSweetAlert`, `WithTableFilter`.
- Deklarasikan properti URL: `$search`, `$filter_category`, `$filter_module`, `$filter_risk`, `$filter_status`.
- Implementasikan `filterDefinitions()` dan `filterFields()`.
- Implementasikan `search()` dengan query ILIKE pada `actor_name`, `action`, `description`, `target_name`, dan `ip_address`.
- Implementasikan `viewDetail($id)` dan `closeDetailModal()`.

### Step 3: Buat Navigasi Partials `audit-navigation.blade.php`
Menggunakan `<x-custom.tabs.scrollable-nav>` dengan tabs:
- `user-activity` (Log Aktivitas Pengguna)
- `data-mutation` (Pusat Audit Trail / Mutasi Model)
- `iam-audit` (Audit Keamanan IAM)
- `security-events` (Security Center & Threats)

### Step 4: Buat Tampilan Blade `user-activity-log-page.blade.php`
- Sertakan `@include('livewire.system.iam.partials.iam-styles')`.
- Bangun Hero Banner dengan `<x-custom.badge.live-status color="rose" label="USER ACTIVITY • OPERATIONAL AUDIT" />`.
- Tampilkan 4 Stat Cards: Total Aktivitas, Hari Ini, Pengguna Aktif, Aktivitas Berisiko.
- Pasang Card Header dengan search input membulat dan toggle filter button.
- Pasang `<x-custom.table.filter-panel>` di dalam div `x-show="showFilters"`.
- Buat tabel data dengan avatar lingkaran inisial aktor, badge status, badge risiko, dan tombol mata detail.
- **Patuhi Aturan Anti-Premature Loading**: Tambahkan `style="display: none;"` dan `wire:target="viewDetail(...)` pada spinner.
- Tambahkan Modal Detail Activity dengan syntax JSON viewer untuk metadata.

### Step 5: Daftarkan Rute di `routes/web.php`
```php
Route::middleware(['auth', config('jetstream.auth_session'), 'verified', 'restrict.user.dashboard'])
    ->group(function () {
        Route::get('system/audit/user-activity', \App\Livewire\System\Audit\UserActivityLogPage::class)
            ->name('admin.system.user-activity.index');
    });
```

---

## 5. Definition of Done (DoD)
- [ ] Rute `/system/audit/user-activity` dapat dibuka dengan respons HTTP 200.
- [ ] Tampilan visual identik dan harmonis dengan IAM Audit Log.
- [ ] Pencarian teks memfilter baris tabel secara real-time (debounced 300ms).
- [ ] Panel filter modular dapat dibuka-tutup dengan lancar.
- [ ] Mengklik tombol mata membuka modal rincian aktivitas tanpa error.
- [ ] Diuji dan dipastikan tidak ada card bocor putih saat browser dalam Dark Mode.
- [ ] Jalankan `vendor/bin/pint --dirty --format agent`.
