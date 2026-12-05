# PRD — Modul 39: Kebijakan Visibilitas Role & Scoping Hierarki Manajemen Pengguna

## Modul 39: Manajemen Pengguna — Role Visibility & Hierarchical Scoping Policy

> **Document ID:** `PRD-39-USER-ROLE-VISIBILITY-SCOPING-01`  
> **Priority:** P0 (Mission Critical Security & Governance)  
> **Sprint Target:** Sprint 10.2  
> **Role Access:** SUPER-ADMIN (Visibilitas Penuh ke Semua Role), Kepala UPT PAL & Admin UPT PAL (Scoped Subordinat)  
> **Status:** ✅ Approved & Implemented  
> **Tanggal:** 29 Oktober 2026 | **Versi:** 1.0.0  

---

## 1. Executive Summary

Modul Manajemen Pengguna (*User Management*) merupakan pusat kendali akun, hak akses, dan otentikasi di aplikasi SELARAS Pekanbaru. Sebelumnya, terdapat anomali di mana pejabat manajerial seperti **Kepala UPT PAL** dapat melihat anak menu *Kepala UPT PAL* di sidebar serta melihat daftar pengguna sesama pemegang role *Kepala UPT PAL* di datatable `TableUserList`.

Berdasarkan arahan pembaruan tata kelola dan keamanan sistem:
1. **Semua role hanya dapat dilihat oleh `SUPER-ADMIN`**.
2. Pengguna dengan role tertentu **tidak boleh melihat daftar pengguna maupun anak menu dari rolenya sendiri** (*Self-Role Concealment*).
3. Pengguna non-SUPER-ADMIN hanya diizinkan melihat dan mengelola akun pengguna dengan tingkat hierarki yang **lebih rendah secara ketat** (*Strict Downward Visibility* / $target\_level < actor\_level$).
4. Kebijakan ini diterapkan secara menyeluruh pada 5 lapisan pertahanan (*Defense-in-Depth*): **Sidebar Navigation**, **Authorization Policy**, **Livewire Datatable Query**, **Filter Dropdown**, dan **Sidebar Counter Badges**.

---

## 2. Problem Statement & Latar Belakang

### 2.1 Anomali Sistem Sebelumnya
1. **Kebocoran Informasi Rekan Sejawat (*Peer Visibility Leak*):** Ketika user login dengan role `Kepala UPT PAL` (Level 4), menu sidebar di bawah "Manajemen Pengguna" menampilkan anak menu "Kepala UPT PAL", dan tabel menampilkan akun Kepala UPT PAL lainnya.
2. **Kondisi Query Longgar ($level \le actorLevel$):** Filter query sebelumnya menggunakan operator $\le$, sehingga akun dengan level yang sama (peer) tetap ter-query dan dapat diinspeksi.
3. **Pelanggaran Prinsip *Separation of Duties*:** Seorang pimpinan teknis tidak seharusnya mengaudit atau mengelola akun pejabat setara di sistem operasional tanpa mandat *SUPER-ADMIN*.

### 2.2 Dampak Bisnis & Yuridis
- Akun pejabat eselon pimpinan tidak boleh terekspos datanya (status 2FA, nomor HP, email internal, riwayat sesi) ke pejabat setara.
- Meminimalisir celah eskalasi hak istimewa (*Privilege Escalation*) atau modifikasi akun sesama pemegang peran.
- Memberikan antarmuka yang bersih, relevan, dan terfokus hanya pada bawahan/subordinat yang berada di bawah wewenang operasionalnya.

---

## 3. Prinsip Desain & Tata Kelola Hak Akses

```mermaid
flowchart TD
    Actor["Pengguna Login (Aktor)"] --> CheckSA{"Apakah SUPER-ADMIN\n(Level 5)?"}
    CheckSA -->|Ya| FullAccess["✅ Akses Total:\nLihat SEMUA Role & SEMUA Akun Pengguna"]
    CheckSA -->|Tidak| CheckLevel{"Periksa Level Target Role:\n(target.level < actor.level) AND\n(target.role != actor.role)?"}
    CheckLevel -->|Ya| Allowed["✅ Diizinkan:\nTampilkan Submenu & Akun Subordinat"]
    CheckLevel -->|Tidak| Denied["❌ Ditolak / Disembunyikan:\nSembunyikan Menu, Tolak URL, Exclude Query"]

    style FullAccess fill:#22c55e,color:#fff
    style Allowed fill:#3b82f6,color:#fff
    style Denied fill:#ef4444,color:#fff
```

### 3.1 Aturan Emas 1: Hak Eksklusif SUPER-ADMIN
> **"Semua role hanya dapat dilihat oleh SUPER-ADMIN."**
- Role `SUPER-ADMIN` (Level 5) adalah satu-satunya entitas dengan hak pandang menyeluruh (*Unrestricted Global Visibility*).
- Hanya `SUPER-ADMIN` yang melihat breakdown anak menu untuk seluruh role di sidebar.
- Hanya `SUPER-ADMIN` yang dapat melakukan filter, pencarian, dan pengelolaan terhadap seluruh tingkatan akun.

### 3.2 Aturan Emas 2: Isolasi Role Sendiri (*Self-Role Concealment*)
- Pengguna yang sedang login **tidak boleh melihat daftar user dari rolenya sendiri**.
- Contoh: Kepala UPT PAL tidak boleh melihat daftar user ber-role "Kepala UPT PAL".
- Contoh: Admin UPT PAL tidak boleh melihat daftar user ber-role "Admin UPT PAL".

### 3.3 Aturan Emas 3: Visibilitas Subordinat Ketat (*Strict Downward Visibility*)
- Pengguna non-SUPER-ADMIN hanya dapat melihat akun dengan level hierarki yang **lebih kecil secara mutlak** ($target\_level < actor\_level$).
- Akun dengan level setara ($target\_level = actor\_level$) dilarang dilihat maupun dikelola.

---

## 4. Matriks Level Hierarki & Visibilitas Role

### 4.1 Definisi Level Hierarki Role

| Role Name | Display Name | Level Hierarki | Deskripsi Kewenangan |
|---|---|:---:|---|
| `SUPER-ADMIN` | Super Admin | **5** | Otoritas penuh sistem, keamanan, dan IAM |
| `Kepala UPT PAL` | Kepala UPT PAL | **4** | Pimpinan eksekutif operasional pengelolaan air limbah |
| `ADMIN` | Administrator Sistem | **4** | Administrator teknis sistem |
| `Admin UPT PAL` | Admin UPT PAL | **3** | Pengelola administrasi layanan & tiket LLTT |
| `Pemeriksa IPAL` | Pemeriksa IPAL | **2** | Verifikator teknis fasilitas pengolahan |
| `Operator` | Operator Armada | **2** | Petugas lapangan armada penyedotan tinja |
| `USER` | Warga / Pelanggan | **1** | Masyarakat umum / pemohon layanan sanitasi |

---

### 4.2 Matriks Visibilitas Role (Tabel Pandang Antar Role)

| Role Aktor yang Login | `SUPER-ADMIN` (5) | `Kepala UPT PAL` (4) | `ADMIN` (4) | `Admin UPT PAL` (3) | `Pemeriksa IPAL` (2) | `Operator` (2) | `USER` (1) |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| **SUPER-ADMIN** | ✅ Tampil | ✅ Tampil | ✅ Tampil | ✅ Tampil | ✅ Tampil | ✅ Tampil | ✅ Tampil |
| **Kepala UPT PAL** | ❌ Sembunyi | ❌ **Sembunyi (Own)** | ❌ Sembunyi (Peer) | ✅ Tampil | ✅ Tampil | ✅ Tampil | ✅ Tampil |
| **ADMIN** | ❌ Sembunyi | ❌ Sembunyi (Peer) | ❌ **Sembunyi (Own)** | ✅ Tampil | ✅ Tampil | ✅ Tampil | ✅ Tampil |
| **Admin UPT PAL** | ❌ Sembunyi | ❌ Sembunyi | ❌ Sembunyi | ❌ **Sembunyi (Own)** | ✅ Tampil | ✅ Tampil | ✅ Tampil |
| **Pemeriksa IPAL** | ❌ Menu Blok | ❌ Menu Blok | ❌ Menu Blok | ❌ Menu Blok | ❌ Menu Blok | ❌ Menu Blok | ❌ Menu Blok |
| **Operator** | ❌ Menu Blok | ❌ Menu Blok | ❌ Menu Blok | ❌ Menu Blok | ❌ Menu Blok | ❌ Menu Blok | ❌ Menu Blok |
| **USER** | ❌ Menu Blok | ❌ Menu Blok | ❌ Menu Blok | ❌ Menu Blok | ❌ Menu Blok | ❌ Menu Blok | ❌ Menu Blok |

*Keterangan:*
- **Menu Blok**: Pengguna tidak memiliki permission `user.view`, modul Manajemen Pengguna tidak dapat diakses sama sekali.
- **Sembunyi**: Anak menu disembunyikan dari sidebar, opsi filter di dropdown tidak muncul, dan URL langsung dicegat dengan error 403 / Redirect.

---

## 5. Arsitektur Teknis & 5 Lapisan Pengamanan

```
┌────────────────────────────────────────────────────────────────────────┐
│                        LAPISAN PERTAHANAN SISTEM                       │
├────────────────────────────────────────────────────────────────────────┤
│ 1. Sidebar Service    : Filter anak menu dinamis & statis             │
│ 2. Policy Layer       : UserPolicy::viewAny mencegat akses route & URL │
│ 3. Livewire Table     : applyUserRoleFilter membatasi query database   │
│ 4. Filter Component   : roleOptions menyaring opsi dropdown filter     │
│ 5. Counter Badge      : SidebarCounterBadge menghitung data terisolasi │
└────────────────────────────────────────────────────────────────────────┘
```

### 5.1 Lapisan 1: Sidebar Service (`app/Services/Sidebar/SidebarService.php`)
Ketika menyusun anak menu Spatie roles secara dinamis:
```php
$userRoleNames = $user?->getRoleNames()->toArray() ?? [];

foreach ($roles as $role) {
    // PRD: Semua role hanya dapat dilihat oleh SUPER-ADMIN.
    // User non-SUPER-ADMIN tidak dapat melihat daftar user dari rolenya sendiri maupun role setara/lebih tinggi.
    if (! $isSuperAdmin) {
        if ((int) $role->level >= $actorLevel || in_array($role->name, $userRoleNames, true)) {
            continue;
        }
    }
    ...
}
```

### 5.2 Lapisan 2: Policy Layer (`app/Policies/UserPolicy.php`)
Ketika pengguna mengakses route dengan parameter role target:
```php
public function viewAny(User $actor, ?string $roleSlug = null): Response
{
    ...
    if ($actor->hasRole('SUPER-ADMIN')) {
        return Response::allow();
    }
    ...
    // PRD: Semua role hanya dapat dilihat oleh SUPER-ADMIN.
    if ($actorLevel <= $targetRoleLevel || $actor->hasRole($targetRole->name)) {
        return Response::deny('Ditolak: Anda tidak memiliki wewenang untuk melihat daftar pengguna pada role sendiri atau role dengan level setara/lebih tinggi. Semua role hanya dapat dilihat oleh SUPER-ADMIN.');
    }

    return Response::allow();
}
```

### 5.3 Lapisan 3: Datatable Query Layer (`app/Livewire/Data/TableUserList.php`)
Ketika datatable merender daftar pengguna (baik mode spesifik maupun mode `ALL`):
```php
private function applyUserRoleFilter($query)
{
    $user = Auth::user();

    if (! $user || $user->hasRole('SUPER-ADMIN')) {
        return;
    }

    $actorLevel = (int) ($user->roles()->max('level') ?? 0);
    $userRoleNames = $user->getRoleNames()->toArray();

    // Saring ketat: hanya akun dengan level < actorLevel dan bukan role milik user login
    $query->whereHas('roles', function ($q) use ($actorLevel, $userRoleNames) {
        $q->where('level', '<', $actorLevel);
        if (! empty($userRoleNames)) {
            $q->whereNotIn('name', $userRoleNames);
        }
    });
}
```

### 5.4 Lapisan 4: Dropdown Filter Options (`roleOptions()`)
Memastikan dropdown filter "Role Pengguna" pada antarmuka pencarian hanya memuat role yang berhak dilihat oleh aktor:
```php
public function roleOptions(): array
{
    $user = Auth::user();
    $query = Role::orderBy('name');
    if ($user && ! $user->hasRole('SUPER-ADMIN')) {
        $actorLevel = (int) ($user->roles()->max('level') ?? 0);
        $userRoleNames = $user->getRoleNames()->toArray();
        $query->where('level', '<', $actorLevel);
        if (! empty($userRoleNames)) {
            $query->whereNotIn('name', $userRoleNames);
        }
    }

    $roles = $query->get();
    ...
}
```

### 5.5 Lapisan 5: Sidebar Counter Badge (`SidebarCounterBadge.php`)
Memastikan angka indikator badge di sidebar mencerminkan data riil yang dapat diakses oleh pengguna tanpa membocorkan eksistensi akun tersembunyi:
```php
if ($model === User::class && $user && ! $user->hasRole('SUPER-ADMIN')) {
    $actorLevel = (int) ($user->roles()->max('level') ?? 0);
    $userRoleNames = $user->getRoleNames()->toArray();
    $query->whereHas('roles', function ($q) use ($actorLevel, $userRoleNames) {
        $q->where('level', '<', $actorLevel);
        if (! empty($userRoleNames)) {
            $q->whereNotIn('name', $userRoleNames);
        }
    });
}
```

---

## 6. Acceptance Criteria (Kriteria Keberterimaan)

| ID | Skenario Pengujian | Target Hasil yang Diharapkan | Status |
|:---:|---|---|:---:|
| **AC-01** | Login sebagai `Kepala UPT PAL` dan inspeksi menu sidebar *Manajemen Pengguna*. | Anak menu *Kepala UPT PAL*, *Super Admin*, dan *Administrator* **TIDAK MUNCUL**. Anak menu *Admin UPT PAL*, *Pemeriksa IPAL*, *Operator Armada*, *Warga / Pelanggan*, dan *Semua Pengguna* muncul. | ✅ Pass |
| **AC-02** | Login sebagai `SUPER-ADMIN` dan inspeksi menu sidebar *Manajemen Pengguna*. | Seluruh anak menu role (Super Admin, Kepala UPT PAL, Administrator, Admin UPT PAL, Pemeriksa IPAL, Operator Armada, Warga / Pelanggan, Semua Pengguna) **LENGKAP MUNCUL**. | ✅ Pass |
| **AC-03** | Login sebagai `Admin UPT PAL` dan inspeksi menu sidebar *Manajemen Pengguna*. | Anak menu *Admin UPT PAL* **TIDAK MUNCUL**. Hanya role subordinat (*Pemeriksa IPAL*, *Operator Armada*, *Warga / Pelanggan*) yang muncul. | ✅ Pass |
| **AC-04** | `Kepala UPT PAL` mengakses langsung URL `admin.users.index?role=kepala-upt-pal`. | Akses ditolak oleh `UserPolicy::viewAny`, sesi menerima pesan error penolakan otorisasi, diarahkan ke dashboard. | ✅ Pass |
| **AC-05** | `Kepala UPT PAL` mengakses langsung URL `admin.users.index?role=super-admin` atau `admin`. | Akses ditolak karena level target $\ge$ level aktor. | ✅ Pass |
| **AC-06** | `Kepala UPT PAL` membuka halaman *Semua Pengguna* (`role=all`). | Tabel hanya menampilkan akun dengan role `Admin UPT PAL`, `Pemeriksa IPAL`, `Operator`, dan `USER`. Akun sesama Kepala UPT PAL, Admin, dan Super Admin tidak ter-query. | ✅ Pass |
| **AC-07** | `Kepala UPT PAL` membuka filter dropdown Role Pengguna. | Opsi role *Kepala UPT PAL*, *ADMIN*, dan *SUPER-ADMIN* tidak ada dalam pilihan dropdown. | ✅ Pass |
| **AC-08** | Badge counter sidebar pada menu *Semua Pengguna*. | Angka badge pada Kepala UPT PAL tepat sama dengan jumlah total baris pada query terisolasi (misal: 117), tidak mengikutsertakan 4 akun level setara/atas (total sistem: 121). | ✅ Pass |

---

## 7. Verifikasi & Pengujian Otomatis

Modul ini telah dilengkapi dengan rangkaian test otomatis pada `tests/Feature/UserRoleVisibilityScopingTest.php`:
- `test_super_admin_can_see_all_roles_in_sidebar_dynamic_children`: Memastikan SUPER-ADMIN melihat 8 children menu lengkap.
- `test_kepala_upt_pal_cannot_see_own_role_or_higher_in_sidebar`: Memastikan Kepala UPT PAL tidak melihat menu Kepala UPT PAL, Super Admin, dan Administrator.
- `test_admin_upt_pal_cannot_see_own_role_or_higher_in_sidebar`: Memastikan Admin UPT PAL tidak melihat menu Admin UPT PAL atau role atas.
- `test_user_policy_denies_kepala_upt_from_viewing_own_and_higher_roles`: Menguji penolakan otorisasi Policy pada role sendiri, setara, dan atas.
- `test_user_policy_allows_super_admin_to_view_all_roles`: Menguji bypass izin penuh untuk SUPER-ADMIN.
- `test_table_user_list_role_options_scoped_for_kepala_upt_pal`: Menguji dropdown filter hanya memuat role bawahan yang valid.

Hasil eksekusi:
```bash
php artisan test --filter=UserRoleVisibilityScopingTest
PASS  Tests\Feature\UserRoleVisibilityScopingTest
  ✓ super admin can see all roles in sidebar dynamic children
  ✓ kepala upt pal cannot see own role or higher in sidebar
  ✓ admin upt pal cannot see own role or higher in sidebar
  ✓ user policy denies kepala upt from viewing own and higher roles
  ✓ user policy allows super admin to view all roles
  ✓ table user list role options scoped for kepala upt pal

Tests:    6 passed (47 assertions)
```

