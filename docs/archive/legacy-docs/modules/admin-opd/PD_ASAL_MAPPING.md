# Master OPD & Mapping `pd_asal` (`opds.pd_asal` ↔ `users.pd_asal`)

> **Dokumen:** `docs/modules/admin-opd/PD_ASAL_MAPPING.md`  
> **Lingkup:** Penambahan field `pd_asal` pada Master Instansi OPD (`/opd/sources`), manajemen assignment `pd_asal` pada akun `ADMIN-OPD`, mekanisme normalisasi & resolver terpusat, strategi migrasi data existing `db_sidak`, dan proteksi terhadap manipulasi request.

---

## 1. Analisis Kondisi Aktual Database `db_sidak`

Hasil query langsung terhadap `db_sidak` menunjukkan **ketidakselarasan format** antara kode slug pada tabel `opds` dengan kode organisasi aktual pada `users.pd_asal`:

| ID `opds` | `opds.code` (Existing) | `opds.name` (Existing) | Nilai Aktual `users.pd_asal` di DB (`user_count`) | Status Kecocokan Jika Pakai `code` | Rekomendasi Nilai `opds.pd_asal` |
|---:|---|---|---|---|---|
| 1 | `bappeda` | Bappeda | `BAPPEDA` (1) | Cocok jika uppercase | `BAPPEDA` |
| 2 | `bapenda` | Bapenda (Aktif) | `BAPENDA` (31) | Cocok jika uppercase | `BAPENDA` |
| 3 | `dpmptsp` | DPMPTSP | `DPMPTSP` (25) | Cocok jika uppercase | `DPMPTSP` |
| 4 | `dinas-pupr` | Dinas PUPR | `DINAS PUPR` (30) | **BEDA** (hyphen vs spasi) | `DINAS PUPR` |
| 5 | `dinsos` | Dinas Sosial | `DINSOS` (2) | Cocok jika uppercase | `DINSOS` |
| 6 | `dinkes` | Dinas Kesehatan | `DINKES` (3) | Cocok jika uppercase | `DINKES` |
| 7 | `dp3a` | DP3A (`is_top_secret=true`) | **`DP3APM`** (3) | **BEDA TOTAL** | `DP3APM` |
| 8 | `disdalduk-kb` | Disdalduk KB | `DISDALDUK KB` (4) | **BEDA** (hyphen vs spasi) | `DISDALDUK KB` |
| 9 | `disnaker` | Disnaker | `DISNAKER` (1) | Cocok jika uppercase | `DISNAKER` |
| 10 | `dinas-koperasi-umkm` | Dinas Koperasi & UMKM | **`DISKOP UKM`** (3) | **BEDA TOTAL** | `DISKOP UKM` |
| 11 | `disperindag` | Disperindag | `DISPERINDAG` (10) | Cocok jika uppercase | `DISPERINDAG` |
| 12 | `disdik` | Disdik | `DISDIK` (10) | Cocok jika uppercase | `DISDIK` |

**Instansi OPD lain yang sudah ada di `users.pd_asal` tetapi belum terdaftar di `opds`:** `RSD MADANI` (45), `DISHUB` (39), `DLHK` (34), `BPBD` (28), `SETDA` (11), `SETWAN` (11), `DISDUKCAPIL` (10), `DINAS PERKIM` (10), `BPKAD` (5), `DISPUSIP` (5), `DINAS PERTANAHAN` (3), `BKPSDM` (2), `DISPORA` (2), `DISKETAPANG` (1), `DISBUDPAR` (1), `BPP` (1), `DISKOMINFOTIKSAN` (1).

**Kesimpulan Audit:**
1. Pendekatan lama (`LOWER(name) LIKE '%pd_asal%'`) pada `OpdDashboard`, `TableImportOpdExcel`, dan `TableOpdDataRecap` **gagal fatal** pada `DP3APM` vs `dp3a`, `DISKOP UKM` vs `dinas-koperasi-umkm`, serta berisiko **cross-OPD match** jika `pd_asal` mengandung kata generik (`DINAS`).
2. Penambahan kolom eksplisit opsional **`opds.pd_asal`** yang dikelola `SUPER-ADMIN` menjadi satu-satunya mekanisme mapping yang akurat, deterministik, unik, dan kompatibel 100% dengan `users.pd_asal` yang sudah eksis.

---

## 2. Diagram Pemetaan User ke `pd_asal` & Master OPD (Mermaid #2)

```mermaid
flowchart LR
    subgraph USER_ASSIGN["1. Manajemen Pengguna (Khusus SUPER-ADMIN)"]
        UA["User A\nRole: ADMIN-OPD\nusers.pd_asal = 'DISNAKER'"]
        UB["User B\nRole: ADMIN-OPD\nusers.pd_asal = 'DISNAKER'"]
        UC["User C\nRole: ADMIN-OPD\nusers.pd_asal = 'BAPENDA'"]
        UD["User D\nRole: ADMIN-OPD\nusers.pd_asal = NULL / 'DISHUB'"]
        UE["User E (Surveyor Existing)\nRole: USER\nusers.pd_asal = 'BAPENDA'"]
    end

    subgraph NORMALIZER["2. OpdScopeResolverService"]
        NORM["Normalisasi Kanonik:\nUPPER(TRIM(preg_replace('/\\s+/', ' ', val)))\n+ Cek Role === ADMIN-OPD"]
    end

    subgraph OPD_MASTER["3. Master Instansi OPD (tabel opds)"]
        O9["opds #9: Disnaker\npd_asal = 'DISNAKER'\nis_active = true"]
        O2["opds #2: Bapenda\npd_asal = 'BAPENDA'\nis_active = true"]
        O3["opds #3: DPMPTSP\npd_asal = NULL\n(Hanya SUPER-ADMIN)"]
    end

    subgraph RESULT["4. Hasil Scope Efektif"]
        R1["Scope: DISNAKER (opd_id=9)\nMulti-user kolaboratif 1 OPD"]
        R2["Scope: BAPENDA (opd_id=2)\nTerisolasi penuh dari DISNAKER"]
        R3["DENIED (Fail-Closed)\nTidak ada akses data OPD"]
        R4["Bukan ADMIN-OPD\nTetap Scope Surveyor USER Biasa"]
    end

    UA & UB --> NORM --> O9 --> R1
    UC --> NORM --> O2 --> R2
    UD --> NORM -->|"Tidak cocok opds aktif"| R3
    UE --> NORM -->|"Tidak punya role ADMIN-OPD"| R4
```

---

## 3. Spesifikasi Field `pd_asal` pada Master OPD (`/opd/sources`)

### 3.1 Perubahan Skema Tabel `opds`
```php
// Migration: add_pd_asal_to_opds_table.php (Aditif, Non-Destructive)
Schema::table('opds', function (Blueprint $table) {
    $table->string('pd_asal', 100)->nullable()->after('code');
});

DB::statement("
    CREATE UNIQUE INDEX uq_opds_pd_asal_normalized
    ON opds (UPPER(TRIM(pd_asal)))
    WHERE pd_asal IS NOT NULL AND TRIM(pd_asal) <> '' AND deleted_at IS NULL
");
```

### 3.2 Perubahan Modal **"Tambah Instansi OPD Baru"** & **"Edit Instansi OPD"** (`#modalOpdForm`)
Lokasi file: `resources/views/livewire/opd/opd-list.blade.php` (baris 586–682) dan `app/Livewire/Opd/OpdList.php`.

- **Visibilitas:** Modal `#modalOpdForm` dan tombol `Tambah OPD` / `Edit OPD` **HANYA** tampil dan dapat dieksekusi oleh `SUPER-ADMIN` (`opd.master.manage`).
- **Field Baru di Modal:**
  - **Label:** `Key pd_asal (Opsional)`
  - **Input:** Text/Combobox Select2 (`wire:model="opdPdAsal"`, `data-search="on"`, `dropdownParent: $('#modalOpdForm')`, *tagging* diperbolehkan atau input teks dengan daftar saran kode OPD eksisting dari `SELECT DISTINCT UPPER(TRIM(pd_asal)) FROM users WHERE pd_asal IS NOT NULL` agar `SUPER-ADMIN` tidak salah ketik kode seperti `DP3APM` / `DISKOP UKM`).
  - **Placeholder:** `Contoh: DISNAKER, BAPENDA, DINAS PUPR`
  - **Teks Bantuan Wajib di UI (Verbatim sesuai PRD):**
    > *"Key ini digunakan untuk menghubungkan instansi OPD dengan akun ADMIN-OPD. Pengguna yang memiliki pd_asal yang sama akan memperoleh akses pengelolaan dataset instansi ini."*
  - **Indikator Koneksi User (Saat Mode Edit):** Jika sedang mengedit instansi yang sudah memiliki `pd_asal`, tampilkan badge informasi: *"Saat ini terhubung dengan **N akun ADMIN-OPD** aktif."*
  - **Peringatan Dampak Perubahan `pd_asal` (Saat Mode Edit — Keputusan D2):** Jika `SUPER-ADMIN` mengubah atau mengosongkan `opdPdAsal` sementara ada akun `ADMIN-OPD` aktif yang memakai `pd_asal` lama, tampilkan kotak peringatan (`alert-warning`) mencantumkan jumlah akun terdampak dan **wajibkan pilihan aksi + konfirmasi eksplisit** sebelum menyimpan:
    - Opsi 1 *(Saat mengganti ke key baru)*: **Sinkronkan atomik `users.pd_asal`** pada akun ber-role `ADMIN-OPD` terkait ke key baru dalam 1 transaksi DB + audit log (**tidak pernah menyentuh** surveyor `USER`).
    - Opsi 2 *(Saat mengganti atau mengosongkan menjadi `NULL`)*: **Putuskan akses akun `ADMIN-OPD` lama** (`users.pd_asal` tidak diubah sehingga akun lama otomatis masuk mode `DENIED` fail-closed sampai diperbarui di Manajemen Pengguna). Pengosongan menjadi `NULL` saat masih ada akun `ADMIN-OPD` aktif **diblokir** jika checkbox konfirmasi eksplisit belum dicentang.

### 3.3 Aturan Normalisasi & Validasi Backend (`OpdList::saveOpd()`)
1. **Normalisasi Kanonik (`OpdScopeResolverService::normalizePdAsal`):**
   ```php
   public function normalizePdAsal(?string $value): ?string
   {
       if ($value === null) {
           return null;
       }
       $collapsed = preg_replace('/\s+/u', ' ', trim($value));
       if ($collapsed === null || $collapsed === '') {
           return null;
       }
       return mb_strtoupper($collapsed, 'UTF-8');
   }
   ```
2. **Validasi Karakter & Panjang:** `nullable|string|max:100|regex:/^[A-Za-z0-9\s\-_&\/\.]+$/`.
3. **Uniqueness Lintas Instansi (Case/Space-Insensitive):** Cek di PHP sebelum simpan (`Opd::whereRaw('UPPER(TRIM(pd_asal)) = ?', [$normalized])->where('id', '!=', $editingId)->exists()`) **plus** dijamin atomik oleh `uq_opds_pd_asal_normalized` di PostgreSQL. Jika konflik → tolak dengan pesan: *"Key pd_asal [{$normalized}] sudah digunakan oleh instansi OPD lain."*
4. **Otorisasi Mutlak:** `OpdList::saveOpd()` wajib mengecek `$this->authorize('manageMaster', Opd::class)` (`SUPER-ADMIN` only). `ADMIN-OPD` yang mencoba memanggil Livewire action `saveOpd` / `prepareEditOpd` langsung via payload JSON akan ditolak `403`.
5. **Audit Log Wajib:** Setiap penambahan, perubahan, atau penghapusan nilai `opds.pd_asal` dicatat ke `iam_audit_logs` (`event_type: 'opd.pd_asal_updated'`, `old_values`, `new_values`, `affected_admin_opd_count`) dan `advanced_audit_logs` (tambahkan trait `Auditable` pada `App\Models\Opd\Opd`), serta mem-flush cache `opd:pd_asal_map:v1`.
6. **Jika `opds.pd_asal` Kosong (`NULL`):** Instansi dan seluruh datasetnya tetap valid dan aktif, namun **hanya dapat dikelola oleh `SUPER-ADMIN`** (nol akun `ADMIN-OPD` bisa mengaksesnya).

---

## 4. Pengaturan `pd_asal` pada Akun Pengguna (Manajemen Pengguna)

### 4.1 Audit & Perubahan pada `UserFormModal` dan `TableUserList`
Berdasarkan audit, `UserFormModal.php` (baris 85–140) saat ini hanya memiliki 6 field (`name`, `email`, `username`, `password`, `role_name`, `no_wa`) dan belum menampilkan `pd_asal`.

Perubahan yang dispesifikasikan:
1. **Field `pd_asal` di `UserFormModal` (Hanya untuk `SUPER-ADMIN`):**
   - Ditampilkan secara dinamis saat `role_name === 'ADMIN-OPD'` (wajib diisi) dan opsional saat `role_name === 'USER'` (surveyor ASN).
   - Untuk `role_name === 'ADMIN-OPD'`, dropdown **Select2 dengan pencarian aktif (`data-search="on"`, `minimumResultsForSearch: 0`, `dropdownParent`)** memuat **hanya daftar instansi aktif pada `opds` yang sudah memiliki `pd_asal` terisi** (`label: "{opd.name} ({opd.pd_asal})"`, `value: "{opd.pd_asal}"`).
   - Jika belum ada instansi OPD yang punya `pd_asal`, tampilkan panduan langsung menuju `/opd/sources` agar `SUPER-ADMIN` menetapkan `pd_asal` pada instansi OPD terlebih dahulu.
2. **Validasi Backend Ketat (`UserFormModal::rules()` & `TableUserList::saveChangeRole()`):**
   - Jika `role_name === 'ADMIN-OPD'`:
     - `pd_asal` **WAJIB (`required`)** dan harus cocok dengan `opds.pd_asal` yang aktif (`is_active = true`, `deleted_at IS NULL`).
   - Jika `TableUserList::saveChangeRole()` mengubah user menjadi `ADMIN-OPD`, modal ubah role wajib menyediakan dropdown pilih instansi OPD (`pd_asal`) sebelum menyimpan; jika user sebelumnya sudah punya `pd_asal` (misal eks surveyor ASN `BAPENDA`) dan nilainya cocok dengan `opds.pd_asal`, otomatis pre-selected untuk dikonfirmasi `SUPER-ADMIN`.
   - Non-`SUPER-ADMIN` **tidak boleh** melihat atau mengirim `pd_asal` di payload (stripped paksa di `buildPayloadFromDynamicFields()`).
3. **Proteksi Anti-Self-Modification:**
   - Pertahankan penolakan `pd_asal` di `UpdateUserProfileInformation`, `PageSetProfile`, `AuthController::updateProfile`, dan `OAuthSSOPKUController`.
   - Tambahkan perlindungan *model-level* (guard pada `User::updating` atau whitelist eksplisit) agar setiap perubahan `users.pd_asal` pada user ber-role `ADMIN-OPD` hanya diizinkan bila `Auth::user()?->hasRole('SUPER-ADMIN')` atau dijalankan via CLI Artisan terotorisasi.
   - Catat seluruh assignment/perubahan `users.pd_asal` dan perubahan role ke `IamAuditLogger::log('user.opd_assignment_updated', ...)`.

---

## 5. Mekanisme Resolver Terpusat (`OpdScopeResolverService`)

```php
// Kontrak Arsitektural OpdScopeResolverService::resolve(?User $user): OpdTenantContext
```

1. **Request-Level Memoization + Cache Ringan:**
   - Memetakan `UPPER(TRIM(pd_asal)) → Opd summary` (id, code, name, short_name, is_active, is_top_secret) yang di-cache di `opd:pd_asal_registry:v1` (TTL 300 detik, otomatis di-flush saat `Opd::saved` / `Opd::deleted` / `Opd::restored`).
   - Tidak ada query N+1 berulang dalam satu request HTTP/Livewire.
2. **Alur Resolusi:**
   - Jika `$user === null` → `OpdTenantContext::denied('Unauthenticated')`.
   - Jika `$user->hasRole('SUPER-ADMIN')` → `OpdTenantContext::global($user->id)`.
   - Jika `$user->hasRole('ADMIN-OPD')`:
     - Ambil `$raw = $user->pd_asal` langsung dari objek user terautentikasi (bukan dari `request()->input('pd_asal')`).
     - Normalisasi: `$key = $this->normalizePdAsal($raw)`.
     - Jika `$key === null` → `OpdTenantContext::denied('Akun ADMIN-OPD belum dihubungkan dengan kode pd_asal instansi.')`.
     - Cari pada peta `opds` aktif (`is_active = true`, `deleted_at IS NULL`) berdasarkan exact match `$key`.
     - Jika tidak ditemukan → `OpdTenantContext::denied("Kode pd_asal [{$key}] belum terdaftar atau instansi OPD sedang nonaktif.")`.
     - Jika ditemukan → `OpdTenantContext::opdScoped($user->id, $opd)`.
   - Role lain (`WALIKOTA`, `ADMIN`, admin wilayah, `USER`) → `OpdTenantContext::nonOpdRole($user->id)` (tidak masuk scope `ADMIN-OPD`).

---

## 6. Strategi Migrasi & Kompatibilitas Data Existing

1. **Zero Breaking Changes untuk 297 Surveyor ASN (`USER`):**
   - Nilai `users.pd_asal` milik 297 pengguna ber-role `USER` **tidak diubah dan tidak dihapus** sehingga seluruh fitur *Top Surveyor per OPD*, *Rekap Harian*, *Distribusi Verifikasi*, dan *Export Excel* tetap berjalan 100% identik.
2. **Migrasi Aditif & Pemetaan Bertahap oleh `SUPER-ADMIN`:**
   - Migrasi database menambahkan kolom `opds.pd_asal` bernilai `NULL` secara default (tidak langsung memaksa nilai hardcoded di migrasi agar tidak bentrok dengan nama organisasi produksi yang mungkin berbeda).
   - Disertakan **Command / Seeder opsional non-destruktif** (`php artisan opd:suggest-pd-asal-mapping` — mode `--dry-run` default) atau saran di UI `/opd/sources` untuk membantu `SUPER-ADMIN` mengisi `opds.pd_asal` pada 12 OPD existing secara terverifikasi.
3. **Pembaruan Relasi Saat Master OPD Diubah:**
   - Jika `SUPER-ADMIN` menonaktifkan sebuah `Opd` (`is_active = false`), `OpdScopeResolverService` segera mengembalikan `DENIED` untuk seluruh `ADMIN-OPD` di bawah instansi tersebut pada request berikutnya (karena cache `opd:pd_asal_registry:v1` langsung di-flush pada `Opd::saved`).
   - Jika `SUPER-ADMIN` mengganti `opds.pd_asal` dengan opsi "Sinkronkan akun ADMIN-OPD terkait", transaksi atomik (`DB::transaction`) memperbarui `opds.pd_asal` + `users.pd_asal` (hanya `whereHas('roles', fn($q) => $q->where('name', 'ADMIN-OPD'))`) + mencatat audit log + flush cache dalam satu unit kerja.
