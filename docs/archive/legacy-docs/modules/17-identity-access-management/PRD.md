# Identity & Access Management (IAM) Center — Module PRD

## Module 17: Identity & Access Management (IAM) Center

> **Priority**: P0 (Mission Critical) | **Sprint**: 6.2 | **Effort**: 25 days
> **Role Access**: SUPER-ADMIN (Full Access), ADMIN (Read-Only / Scoped)
> **Status**: 📝 Draft / Concept
> **Tanggal**: 5 Juli 2026 | **Versi**: 1.0.0

---

## Daftar Isi

1. [Overview](#1-overview)
2. [Role and Permission Model](#2-role-and-permission-model)
3. [Access Control Features](#3-access-control-features)
4. [IAM Console UI](#4-iam-console-ui)
5. [Business Rules](#5-business-rules)
6. [Database Design](#6-database-design)
7. [Livewire Standards](#7-livewire-standards)
8. [Sidebar Integration](#8-sidebar-integration)
9. [Spatie Permission Integration](#9-spatie-permission-integration)
10. [Security & Audit](#10-security--audit)
11. [Notifications](#11-notifications)
12. [Edge Cases / Special Cases](#12-edge-cases--special-cases)
13. [Acceptance Criteria](#13-acceptance-criteria)
14. [Future Enhancement](#14-future-enhancement)

---

## 1. Overview

### 1.1 Latar Belakang

Aplikasi SURVEYOR mengelola data warga yang bersifat sangat krusial dan sensitif — termasuk data PII seperti NIK, Nomor KK, alamat, dan data demografi lainnya. Dengan kompleksitas organisasi yang terus bertambah, kebutuhan akan sistem kontrol akses yang canggih menjadi mutlak. Sistem role dan permission dasar yang hanya mengandalkan Spatie Permission secara "as-is" tidak lagi cukup untuk menangani skenario akses dunia nyata.

Contoh nyata permasalahan:
- **Dua operator** dengan role `OPERATOR` yang sama, namun satu bertugas di Kecamatan A dan yang lain di Kecamatan B. Keduanya seharusnya **hanya bisa melihat data wilayah masing-masing**, bukan seluruh data.
- **Seorang admin** yang perlu akses ke module tertentu yang biasanya tidak tersedia untuk role-nya.
- **Seorang user** yang harus di-blokir dari fitur tertentu meskipun role-nya memiliki izin tersebut.
- **Fitur baru** yang sedang dalam tahap beta dan hanya boleh diakses oleh user tertentu.

### 1.2 Masalah yang Ingin Diselesaikan

| # | Masalah | Dampak |
|---|---------|--------|
| 1 | Tidak ada mekanisme permission override per user | Admin harus membuat role baru untuk setiap variasi kebutuhan akses |
| 2 | Tidak ada konsep data scope | User bisa melihat data di luar wilayah kerjanya |
| 3 | Tidak ada deny permission | Tidak bisa memblokir akses spesifik tanpa mengubah seluruh role |
| 4 | Tidak ada feature flag | Setiap fitur baru langsung aktif untuk semua user |
| 5 | Tidak ada audit trail khusus IAM | Perubahan akses tidak terlacak secara khusus |
| 6 | Tidak ada dashboard terpusat untuk IAM | Admin harus memeriksa akses user satu per satu |
| 7 | Tidak ada simulator permission | Sulit memverifikasi apakah konfigurasi akses sudah benar sebelum diterapkan |
| 8 | Tidak ada access request workflow | Perubahan akses tidak melalui proses approval formal |

### 1.3 Tujuan Module

Module **Identity & Access Management (IAM) Center** bertujuan untuk:

1. **Menyediakan kontrol akses berlapis** yang melampaui CRUD role/permission biasa, dengan mendukung role template, permission override (allow/deny), data scope, dan feature flag.
2. **Memberikan visibilitas penuh** atas siapa yang bisa mengakses apa, melalui dashboard IAM, permission matrix, dan effective permission preview.
3. **Memastikan keamanan data** dengan audit trail lengkap untuk setiap perubahan akses, session management, dan login history.
4. **Menyederhanakan administrasi** dengan menyediakan tools seperti permission simulator, role comparison, bulk editor, dan access request approval.
5. **Menjaga kompatibilitas** penuh dengan Spatie Permission sebagai engine dasar, sambil menambahkan lapisan enterprise di atasnya.

### 1.4 Value Bisnis

| Value | Deskripsi |
|-------|-----------|
| **Keamanan Data** | Data PII warga terlindungi dengan kontrol akses granular berdasarkan wilayah dan fungsi |
| **Compliance** | Audit trail lengkap memenuhi kebutuhan regulasi perlindungan data |
| **Efisiensi Operasional** | Admin tidak perlu membuat puluhan role untuk variasi akses yang berbeda |
| **Transparansi** | Setiap perubahan akses terdokumentasi dan bisa di-trace |
| **Fleksibilitas** | Konfigurasi akses bisa disesuaikan per individu tanpa merusak struktur role |
| **Risk Mitigation** | Feature flag dan deny permission mencegah akses yang tidak diinginkan |

### 1.5 Ruang Lingkup (Scope)

#### Dalam Scope

| Area | Cakupan |
|------|---------|
| Role Management | CRUD role, role template, role hierarchy, role cloning |
| Permission Management | CRUD permission, permission grouping, permission inheritance |
| User Override | Allow/deny permission per user di atas role assignment |
| Data Scope | Pembatasan akses berdasarkan wilayah (kecamatan, kelurahan, RT/RW) atau unit kerja |
| Access Control | Sidebar, menu, route, action, button, dan module-level access |
| Feature Flag | On/off control untuk fitur tertentu per user/role |
| IAM Dashboard | Dashboard ringkasan dengan metrik dan visualisasi |
| Session Management | Monitor, revoke, dan manage sesi aktif |
| Login History | Riwayat login lengkap dengan detail IP, device, geo |
| Access Request | Workflow request dan approval untuk perubahan akses |
| Permission Preview | Effective permission calculation dan preview real-time |
| Role Comparison | Perbandingan side-by-side antara dua role |
| Permission Simulator | Simulasi akses user terhadap resource/action tertentu |
| Audit Log | Jejak audit untuk seluruh aktivitas IAM |
| IAM Settings | Konfigurasi global module (policy, default, dll) |

#### Non-Scope (Di Luar Cakupan)

| Area | Alasan |
|------|--------|
| OAuth / SSO Integration | Akan dipertimbangkan di phase selanjutnya |
| Multi-tenancy | Arsitektur saat ini single-tenant |
| LDAP / Active Directory | Tidak relevan untuk deployment saat ini |
| Biometric Authentication | Di luar scope module IAM |
| API Rate Limiting | Sudah di-handle oleh Module 15 (Access Key) |
| Two-Factor Authentication (2FA) | Sudah di-handle oleh Module 09 (Security Center) |

---

## 2. Role and Permission Model

### 2.1 Filosofi Desain

Sistem IAM ini mengadopsi prinsip **"Role as Template, User as Override"**. Artinya:

- **Role** berfungsi sebagai **template awal** yang mendefinisikan set permission default.
- **User** bisa memiliki **tambahan permission** (allow override) atau **pengurangan permission** (deny override) di atas template role-nya.
- **Effective permission** adalah **hasil akhir kalkulasi** dari semua layer.

```mermaid
graph TD
    A["Role Template"] -->|Base Permissions| B["User Base Access"]
    C["Allow Override"] -->|Tambah Permission| B
    D["Deny Override"] -->|Blokir Permission| B
    E["Data Scope"] -->|Batasi Cakupan Data| B
    F["Feature Flag"] -->|On/Off Fitur| B
    B --> G["Effective Permission"]
    
    style A fill:#4a90d9,color:#fff
    style C fill:#27ae60,color:#fff
    style D fill:#e74c3c,color:#fff
    style E fill:#f39c12,color:#fff
    style F fill:#8e44ad,color:#fff
    style G fill:#2c3e50,color:#fff
```

### 2.2 Role Template

Role berfungsi sebagai **template permission** yang mendefinisikan set kemampuan default. Setiap role memiliki:

| Field | Tipe | Deskripsi |
|-------|------|-----------|
| `name` | string | Nama unik role (dari Spatie) |
| `display_name` | string | Nama tampilan yang user-friendly |
| `description` | text | Deskripsi lengkap role |
| `level` | integer | Level hierarki (1-10), semakin tinggi semakin berkuasa |
| `is_system` | boolean | Apakah role ini built-in dan tidak bisa dihapus |
| `is_template` | boolean | Apakah role ini bisa dijadikan template untuk cloning |
| `color` | string | Warna badge untuk UI |
| `icon` | string | NioIcon untuk representasi visual |
| `metadata` | jsonb | Data tambahan fleksibel |

**Role bawaan sistem:**

| Role | Level | Deskripsi | System |
|------|-------|-----------|--------|
| `SUPER-ADMIN` | 8 | Akses penuh tanpa batasan | ✅ |
| `ADMIN` | 6 | Administrasi umum, tidak bisa manage IAM | ✅ |
| `SUPERVISOR` | 5 | Supervisi lapangan, akses read pada beberapa module | ✅ |
| `OPERATOR` | 3 | Operator data entry, akses berdasarkan scope wilayah | ✅ |
| `VIEWER` | 1 | Hanya bisa melihat data sesuai scope | ✅ |

### 2.3 Permission Grouping

Permission diorganisasi dalam **group** untuk memudahkan manajemen:

```
📂 Permission Groups
├── 📁 User Management
│   ├── user.view
│   ├── user.create
│   ├── user.update
│   ├── user.delete
│   └── user.export
├── 📁 Data Warga
│   ├── warga.view
│   ├── warga.create
│   ├── warga.update
│   ├── warga.delete
│   ├── warga.export
│   └── warga.import
├── 📁 Survey Management
│   ├── survey.view
│   ├── survey.create
│   ├── survey.assign
│   ├── survey.approve
│   └── survey.export
├── 📁 System Management
│   ├── system.view
│   ├── system.manage
│   ├── system.backup
│   └── system.maintenance
├── 📁 IAM Center
│   ├── iam.dashboard
│   ├── iam.roles.view
│   ├── iam.roles.manage
│   ├── iam.permissions.view
│   ├── iam.permissions.manage
│   ├── iam.override.manage
│   ├── iam.scope.manage
│   ├── iam.feature-flag.manage
│   ├── iam.session.manage
│   ├── iam.audit.view
│   ├── iam.simulator
│   └── iam.settings
└── 📁 Reports
    ├── report.view
    ├── report.generate
    └── report.export
```

Setiap **permission group** memiliki:

| Field | Tipe | Deskripsi |
|-------|------|-----------|
| `name` | string | Nama unik group |
| `display_name` | string | Nama tampilan |
| `description` | text | Deskripsi group |
| `icon` | string | NioIcon |
| `color` | string | Warna badge |
| `sort_order` | integer | Urutan tampilan |

### 2.4 Direct Permission

User bisa memiliki permission yang langsung di-assign tanpa melalui role. Ini berguna untuk kasus di mana user membutuhkan akses spesifik yang tidak ada di role-nya.

```php
// Contoh: User dengan role OPERATOR mendapat akses tambahan report.export
$user->givePermissionTo('report.export');
```

### 2.5 Permission Inheritance & Hierarki Akses Pengguna

Permission mengikuti **hierarki level role**:
- Role dengan level lebih tinggi **secara otomatis** bisa melakukan semua hal yang bisa dilakukan role dengan level lebih rendah.
- Namun, inheritance ini bisa di-override dengan **deny permission** jika diperlukan.

> [!IMPORTANT]
> **Prinsip Visibilitas Role (Role Visibility Policy)**:
> 1. **Semua role hanya dapat dilihat oleh SUPER-ADMIN**. Hanya `SUPER-ADMIN` yang memiliki visibilitas total atas seluruh akun dan seluruh role di dalam sistem.
> 2. **Self-Role Concealment**: Pengguna non-SUPER-ADMIN yang sedang login **tidak dapat melihat daftar pengguna yang memiliki role yang sama dengan dirinya**.
> 3. **Strict Downward Visibility**: Pengguna non-SUPER-ADMIN hanya dapat melihat dan mengelola akun pengguna dengan level hierarki yang **lebih rendah secara ketat** (`target_level < actor_level`).
> 4. **Sidebar Child Menu Scoping**: Pada menu *Manajemen Pengguna*, anak menu role yang setara atau lebih tinggi (termasuk role pengguna itu sendiri) disembunyikan secara otomatis. Submenu role lengkap hanya dirender untuk role `SUPER-ADMIN`.

```mermaid
graph BT
    V["VIEWER (Level 1)"] --> O["OPERATOR (Level 3)"]
    O --> S["SUPERVISOR (Level 5)"]
    S --> A["ADMIN (Level 6)"]
    A --> SA["SUPER-ADMIN (Level 8)"]
    
    style SA fill:#e74c3c,color:#fff
    style A fill:#f39c12,color:#fff
    style S fill:#3498db,color:#fff
    style O fill:#27ae60,color:#fff
    style V fill:#95a5a6,color:#fff
```

### 2.6 Deny Permission

**Deny permission** adalah mekanisme untuk **memblokir** permission tertentu dari user, bahkan jika role-nya memiliki permission tersebut.

**Aturan deny:**
1. Deny permission **selalu menang** atas allow dari role maupun direct permission.
2. Deny bersifat **eksplisit** — hanya permission yang di-deny yang terblokir.
3. Deny bisa memiliki **alasan** (reason) dan **tanggal kedaluwarsa** (expires_at).
4. Deny yang sudah kedaluwarsa otomatis menjadi **tidak aktif**.

```php
// Contoh: User punya role ADMIN tapi di-deny akses ke warga.delete
// Meskipun role ADMIN punya warga.delete, user ini tidak bisa hapus data warga
$override = IamUserOverride::create([
    'user_id' => $user->id,
    'permission_id' => $permission->id,
    'type' => 'deny',
    'reason' => 'Sedang dalam masa probation',
    'granted_by' => auth()->id(),
    'expires_at' => now()->addMonths(3),
]);
```

### 2.7 Allow Permission

**Allow permission** adalah mekanisme untuk **menambahkan** permission khusus ke user, di luar template role-nya.

**Aturan allow:**
1. Allow **menambahkan** kemampuan di atas apa yang diberikan role.
2. Allow **kalah** dari deny — jika ada deny dan allow untuk permission yang sama, deny yang berlaku.
3. Allow bisa memiliki **tanggal kedaluwarsa** (expires_at).
4. Allow bisa memiliki **alasan** (reason) untuk dokumentasi.

### 2.8 Fallback Behavior

Ketika sistem tidak menemukan konfigurasi eksplisit untuk sebuah akses:

| Kondisi | Behavior |
|---------|----------|
| Tidak ada role assignment | User tidak punya akses apa pun (default deny) |
| Permission tidak terdaftar di sistem | Akses ditolak (fail-safe) |
| Feature flag tidak terdefinisi | Fitur dianggap **aktif** (opt-out model) |
| Data scope tidak terdefinisi | Akses ke **semua data** (untuk backward compatibility) |
| Role dihapus saat user masih login | Permission dari role tersebut segera hilang |
| Override expired | Override dianggap **tidak aktif**, fallback ke role |

### 2.9 Effective Permission Calculation

**Effective permission** adalah hasil akhir dari kalkulasi semua layer permission. Berikut algoritma kalkulasinya:

```
EFFECTIVE_PERMISSION = f(Role, DirectAllow, DirectDeny, DataScope, FeatureFlag)

Algoritma:
1. Kumpulkan semua permission dari ROLE(s) user
2. Tambahkan semua ALLOW OVERRIDE yang aktif (belum expired)
3. Hapus semua DENY OVERRIDE yang aktif (belum expired)
4. Filter berdasarkan DATA SCOPE user (jika ada)
5. Filter berdasarkan FEATURE FLAG (jika fitur dimatikan, permission terkait tidak berlaku)
6. Hasil = EFFECTIVE PERMISSION
```

```mermaid
flowchart LR
    A["Role Permissions\n(Template)"] --> E["Merge"]
    B["Allow Override\n(Tambahan)"] --> E
    E --> F["Subtract"]
    C["Deny Override\n(Blokir)"] --> F
    F --> G["Apply Scope"]
    D["Data Scope\n(Wilayah)"] --> G
    G --> H["Check Feature Flag"]
    FF["Feature Flags\n(On/Off)"] --> H
    H --> I["EFFECTIVE\nPERMISSION"]
    
    style I fill:#2c3e50,color:#fff,stroke:#fff,stroke-width:2px
    style A fill:#3498db,color:#fff
    style B fill:#27ae60,color:#fff
    style C fill:#e74c3c,color:#fff
    style D fill:#f39c12,color:#fff
    style FF fill:#8e44ad,color:#fff
```

**Prioritas kalkulasi (dari tertinggi ke terendah):**

| Prioritas | Layer | Deskripsi |
|-----------|-------|-----------|
| 1 (Tertinggi) | **Deny Override** | Selalu menang — memblokir permission apa pun |
| 2 | **Feature Flag (Off)** | Jika fitur dimatikan, permission terkait tidak berlaku |
| 3 | **Allow Override** | Menambahkan permission di atas role |
| 4 | **Role Permission** | Permission bawaan dari template role |
| 5 (Terendah) | **Default** | Jika tidak ada konfigurasi, akses ditolak |

**Contoh Kalkulasi:**

```
User: Budi (Role: OPERATOR)

Role OPERATOR permissions:
  ✅ warga.view, warga.create, warga.update, survey.view, survey.create

Allow Override (aktif):
  ✅ report.export (diberikan karena kebutuhan proyek khusus)

Deny Override (aktif):
  ❌ warga.update (sedang dalam masa probation)

Data Scope:
  🗺️ Hanya Kecamatan: "Cilandak"

Feature Flag:
  🚩 survey.create: OFF (fitur sedang maintenance)

EFFECTIVE PERMISSION Budi:
  ✅ warga.view (dari role, scope: Cilandak)
  ❌ warga.create (dari role, tapi tidak bisa create karena role tidak grant create secara eksplisit — salah, OPERATOR punya warga.create)
  Koreksi:
  ✅ warga.view (dari role, scope: Cilandak)
  ✅ warga.create (dari role, scope: Cilandak)
  ❌ warga.update (dari role, tapi DI-DENY)
  ✅ survey.view (dari role)
  ❌ survey.create (dari role, tapi FEATURE FLAG OFF)
  ✅ report.export (dari ALLOW OVERRIDE)
```

---

## 3. Access Control Features

### 3.1 Sidebar Access Control

Sidebar menu visibility dikontrol oleh kombinasi:

| Mekanisme | Deskripsi | Prioritas |
|-----------|-----------|-----------|
| `min_role_level` | Level minimum role untuk melihat menu item | Primer |
| `permissions` | Array permission yang diperlukan | Sekunder |
| `feature_flag` | Feature flag yang harus aktif | Tersier |
| `iam_visibility` | Override visibility dari IAM Center | Override |

```php
// config/sidebar.php — contoh menu item dengan IAM integration
[
    'label' => 'Data Warga',
    'icon' => 'ni ni-users',
    'route' => 'warga.index',
    'min_role_level' => 3,
    'permissions' => ['warga.view'],
    'feature_flag' => 'module_data_warga',  // baru: dari IAM
    'iam_visibility' => true,               // baru: bisa di-override dari IAM UI
]
```

**Proses pengecekan sidebar visibility:**

```mermaid
flowchart TD
    A["Menu Item"] --> B{"IAM Override\nAktif?"}
    B -->|Ya, Hidden| Z["HIDDEN"]
    B -->|Ya, Visible| C
    B -->|Tidak Ada Override| C
    C{"Feature Flag\nAktif?"}
    C -->|Tidak| Z
    C -->|Ya| D{"User Level >=\nmin_role_level?"}
    D -->|Tidak| Z
    D -->|Ya| E{"User punya\npermission?"}
    E -->|Tidak| Z
    E -->|Ya| F["VISIBLE ✅"]
    
    style Z fill:#e74c3c,color:#fff
    style F fill:#27ae60,color:#fff
```

### 3.2 Menu Access Control

Berbeda dari sidebar access, menu access control mengelola **navigasi internal** di dalam sebuah module:

| Level | Contoh | Mekanisme |
|-------|--------|-----------|
| Tab/Sub-menu | Tab "Overview", "Detail", "Statistik" | Permission-based |
| Dropdown menu | Dropdown action pada table row | Permission per action |
| Context menu | Right-click menu | Permission per action |
| Breadcrumb links | Navigasi breadcrumb | Route-based permission |

### 3.3 Route Access Control

Setiap route dilindungi oleh middleware yang terintegrasi dengan IAM:

```php
// Middleware IAM yang enhanced
Route::middleware(['auth:sanctum', 'iam.access'])->group(function () {
    Route::get('/warga', WargaList::class)
        ->name('warga.index')
        ->middleware('iam.permission:warga.view');
    
    Route::get('/warga/create', WargaCreate::class)
        ->name('warga.create')
        ->middleware('iam.permission:warga.create');
});
```

**IAM Route Matrix** — tabel yang mendaftarkan semua route dan permission yang diperlukan:

| Route Name | Path | Method | Permission | Feature Flag |
|------------|------|--------|------------|--------------|
| `warga.index` | `/warga` | GET | `warga.view` | `module_warga` |
| `warga.create` | `/warga/create` | GET | `warga.create` | `module_warga` |
| `warga.store` | `/warga` | POST | `warga.create` | `module_warga` |
| `system.iam` | `/system/iam` | GET | `iam.dashboard` | `module_iam` |

### 3.4 Action-Level Access

Kontrol akses pada level **aksi/operasi** yang dilakukan user:

| Aksi | Permission | Deskripsi |
|------|------------|-----------|
| View list | `{module}.view` | Melihat daftar data |
| View detail | `{module}.view` | Melihat detail data |
| Create | `{module}.create` | Membuat data baru |
| Update | `{module}.update` | Mengubah data |
| Delete | `{module}.delete` | Menghapus data |
| Export | `{module}.export` | Mengekspor data |
| Import | `{module}.import` | Mengimpor data |
| Approve | `{module}.approve` | Menyetujui data/request |
| Assign | `{module}.assign` | Assign data ke user lain |
| Bulk Action | `{module}.bulk` | Aksi massal |

### 3.5 Module-Level Access

Setiap module bisa diaktifkan/dinonaktifkan secara keseluruhan menggunakan **feature flag**:

| Module | Feature Flag | Default |
|--------|-------------|---------|
| Dashboard | `module_dashboard` | ON |
| Data Warga | `module_warga` | ON |
| Survey | `module_survey` | ON |
| System Center | `module_system` | ON |
| IAM Center | `module_iam` | ON |

### 3.6 Button-Level Access

Kontrol visibilitas dan state tombol di UI:

```blade
{{-- Blade directive untuk button-level access --}}
@iamCan('warga.create')
    <button wire:click="create" class="btn btn-primary">
        Tambah Data Warga
    </button>
@endIamCan

@iamCan('warga.delete')
    <button wire:click="confirmDelete({{ $id }})" class="btn btn-danger">
        Hapus
    </button>
@endIamCan

{{-- Disabled state jika feature flag off --}}
@iamFeature('bulk_export')
    <button wire:click="exportAll" class="btn btn-outline-primary">
        Export Semua
    </button>
@else
    <button class="btn btn-outline-secondary" disabled title="Fitur sedang tidak aktif">
        Export Semua (Tidak Tersedia)
    </button>
@endIamFeature
```

### 3.7 Data Scope Access

Data scope membatasi **cakupan data** yang bisa diakses user berdasarkan:

| Scope Type | Deskripsi | Contoh |
|-----------|-----------|--------|
| `wilayah_provinsi` | Filter berdasarkan provinsi | User hanya bisa lihat data DKI Jakarta |
| `wilayah_kota` | Filter berdasarkan kota/kabupaten | User hanya bisa lihat data Jakarta Selatan |
| `wilayah_kecamatan` | Filter berdasarkan kecamatan | User hanya bisa lihat data Cilandak |
| `wilayah_kelurahan` | Filter berdasarkan kelurahan | User hanya bisa lihat data Cilandak Barat |
| `unit_kerja` | Filter berdasarkan unit kerja/tim | User hanya bisa lihat data Tim A |
| `custom` | Filter kustom berdasarkan field tertentu | Didefinisikan per kasus |

**Implementasi data scope di query:**

```php
// Trait untuk auto-apply data scope
trait HasDataScope
{
    public function scopeApplyUserScope($query)
    {
        $scopes = app(IamScopeService::class)->getUserScopes(auth()->user());
        
        foreach ($scopes as $scope) {
            match ($scope->scope_type) {
                'wilayah_kecamatan' => $query->where('kecamatan_id', $scope->scope_value),
                'wilayah_kelurahan' => $query->where('kelurahan_id', $scope->scope_value),
                'unit_kerja' => $query->where('unit_kerja_id', $scope->scope_value),
                default => null,
            };
        }
        
        return $query;
    }
}
```

---

## 4. IAM Console UI

### 4.1 IAM Dashboard

Dashboard utama IAM Center yang menampilkan ringkasan komprehensif:

```
┌─────────────────────────────────────────────────────────────────────┐
│                    IAM CENTER — DASHBOARD                            │
├─────────────────────────────────────────────────────────────────────┤
│                                                                      │
│  ┌───────────┐  ┌───────────┐  ┌───────────┐  ┌───────────┐       │
│  │ Total     │  │ Total     │  │ Active    │  │ Pending   │       │
│  │ Roles     │  │ Permissions│  │ Sessions  │  │ Requests  │       │
│  │ 5         │  │ 48        │  │ 23        │  │ 3         │       │
│  └───────────┘  └───────────┘  └───────────┘  └───────────┘       │
│                                                                      │
│  ┌───────────┐  ┌───────────┐  ┌───────────┐  ┌───────────┐       │
│  │ Users w/  │  │ Active    │  │ Deny      │  │ Feature   │       │
│  │ Override  │  │ Scopes    │  │ Overrides │  │ Flags Off │       │
│  │ 12        │  │ 8         │  │ 4         │  │ 2         │       │
│  └───────────┘  └───────────┘  └───────────┘  └───────────┘       │
│                                                                      │
│  ┌──────────────────────────────┐  ┌────────────────────────────┐  │
│  │ 📊 Role Distribution         │  │ 📈 Login Activity (7 hari) │  │
│  │ ██████████ SUPER-ADMIN: 2   │  │ ▁▂▃▅▇▅▃ Mon-Sun            │  │
│  │ ████████ ADMIN: 5           │  │                              │  │
│  │ ██████ SUPERVISOR: 8        │  │ Total: 156 logins           │  │
│  │ ████████████ OPERATOR: 15   │  │ Failed: 7                   │  │
│  │ ██████ VIEWER: 10           │  │                              │  │
│  └──────────────────────────────┘  └────────────────────────────┘  │
│                                                                      │
│  ┌──────────────────────────────────────────────────────────────┐  │
│  │ 🔔 Recent IAM Activities                                      │  │
│  │ • [2 menit lalu] Admin menambahkan allow override untuk Budi  │  │
│  │ • [15 menit lalu] Role OPERATOR diperbarui (+2 permissions)   │  │
│  │ • [1 jam lalu] Access request dari Siti: "Akses report.export"│  │
│  │ • [3 jam lalu] Session user Andi di-revoke oleh Admin         │  │
│  └──────────────────────────────────────────────────────────────┘  │
│                                                                      │
└─────────────────────────────────────────────────────────────────────┘
```

**Komponen dashboard:**

| Komponen | Deskripsi | Update |
|----------|-----------|--------|
| Summary Cards | 8 kartu ringkasan metrik utama | Real-time (`wire:poll.15s`) |
| Role Distribution Chart | Bar chart distribusi user per role | On load |
| Login Activity Chart | Line chart aktivitas login 7 hari terakhir | `wire:poll.60s` |
| Recent Activities | Feed aktivitas IAM terbaru (10 item) | Real-time (`wire:poll.15s`) |
| Quick Actions | Shortcut ke fitur yang sering digunakan | Static |
| Alert Banner | Notifikasi pending request atau anomali | Real-time |

### 4.2 Daftar Role (Role List)

Tabel daftar role dengan fitur lengkap:

| Kolom | Deskripsi | Sortable | Filterable |
|-------|-----------|----------|------------|
| Nama Role | Display name dengan badge warna | ✅ | ✅ |
| Level | Level hierarki | ✅ | ✅ |
| Permission Count | Jumlah permission yang di-assign | ✅ | - |
| User Count | Jumlah user yang memiliki role ini | ✅ | - |
| System | Badge apakah role bawaan sistem | - | ✅ |
| Status | Active / Inactive | - | ✅ |
| Created At | Tanggal dibuat | ✅ | ✅ |
| Actions | View, Edit, Clone, Delete | - | - |

**Filter:**
- Status (Active / Inactive)
- System Role (Yes / No)
- Level Range
- Search by name

**Actions per row:**
- 👁️ View Detail
- ✏️ Edit Role
- 📋 Clone Role (duplikasi sebagai template baru)
- 🔄 Sync Permissions
- ⚖️ Compare with…
- 🗑️ Delete (hanya jika bukan system role dan tidak ada user yang menggunakan)

### 4.3 Detail Role

Halaman detail role menampilkan:

| Bagian | Isi |
|--------|-----|
| **Role Info** | Nama, display name, deskripsi, level, warna, icon |
| **Permission List** | Daftar semua permission yang di-assign, dikelompokkan per group |
| **User List** | Daftar semua user yang memiliki role ini, dengan info override jika ada |
| **Effective Summary** | Ringkasan kemampuan efektif role ini |
| **Change Log** | Riwayat perubahan pada role ini |

### 4.4 Daftar Permission (Permission List)

Tabel daftar permission dengan fitur:

| Kolom | Deskripsi | Sortable | Filterable |
|-------|-----------|----------|------------|
| Permission | Nama permission | ✅ | ✅ |
| Group | Group tempat permission berada | ✅ | ✅ |
| Guard | Guard name (biasanya "web") | - | ✅ |
| Roles Count | Jumlah role yang memiliki permission ini | ✅ | - |
| Users Direct | Jumlah user yang punya direct assignment | ✅ | - |
| Override Count | Jumlah allow/deny override | ✅ | - |
| Created At | Tanggal dibuat | ✅ | - |

### 4.5 Permission Group Manager

UI untuk mengelola pengelompokan permission:

- **Drag & Drop** — Pindahkan permission antar group
- **Create Group** — Buat group baru
- **Edit Group** — Ubah nama, deskripsi, icon, warna
- **Delete Group** — Hapus group (permission tetap ada, hanya menjadi uncategorized)
- **Bulk Assign** — Assign seluruh group ke sebuah role
- **Bulk Revoke** — Revoke seluruh group dari sebuah role

### 4.6 User Access Override

Halaman untuk mengelola override permission per user:

```
┌─────────────────────────────────────────────────────────────────┐
│  USER ACCESS OVERRIDE — Budi Santoso                             │
├─────────────────────────────────────────────────────────────────┤
│                                                                   │
│  Role: OPERATOR (Level 3)                                        │
│  Data Scope: Kecamatan Cilandak                                  │
│                                                                   │
│  ┌───────────────────────────────────────────────────────────┐   │
│  │ ALLOW OVERRIDES                                     [+Add] │   │
│  │ ┌──────────────────┬──────────┬───────────┬───────────┐   │   │
│  │ │ Permission       │ Reason   │ Expires   │ Action    │   │   │
│  │ ├──────────────────┼──────────┼───────────┼───────────┤   │   │
│  │ │ report.export    │ Proyek X │ 31 Dec 26 │ 🗑️ Remove │   │   │
│  │ │ warga.import     │ Migrasi  │ Never     │ 🗑️ Remove │   │   │
│  │ └──────────────────┴──────────┴───────────┴───────────┘   │   │
│  └───────────────────────────────────────────────────────────┘   │
│                                                                   │
│  ┌───────────────────────────────────────────────────────────┐   │
│  │ DENY OVERRIDES                                      [+Add] │   │
│  │ ┌──────────────────┬──────────┬───────────┬───────────┐   │   │
│  │ │ Permission       │ Reason   │ Expires   │ Action    │   │   │
│  │ ├──────────────────┼──────────┼───────────┼───────────┤   │   │
│  │ │ warga.update     │ Probation│ 01 Oct 26 │ 🗑️ Remove │   │   │
│  │ └──────────────────┴──────────┴───────────┴───────────┘   │   │
│  └───────────────────────────────────────────────────────────┘   │
│                                                                   │
│  ┌───────────────────────────────────────────────────────────┐   │
│  │ EFFECTIVE PERMISSIONS (Hasil Akhir)                         │   │
│  │ ✅ warga.view     ✅ warga.create    ❌ warga.update      │   │
│  │ ✅ survey.view    ✅ survey.create   ✅ report.export      │   │
│  │ ✅ warga.import                                             │   │
│  │                                                              │   │
│  │ 📊 Scope: Data Kecamatan Cilandak                           │   │
│  └───────────────────────────────────────────────────────────┘   │
│                                                                   │
└─────────────────────────────────────────────────────────────────┘
```

### 4.7 Access Simulator

Permission simulator memungkinkan admin untuk **menguji** apakah user tertentu bisa melakukan aksi tertentu **sebelum** konfigurasi diterapkan:

**Input simulator:**
- Pilih User (atau buat user hypothetical)
- Pilih Permission / Route / Action yang ingin diuji
- Opsional: tambahkan override sementara untuk simulasi

**Output simulator:**
- ✅ GRANTED / ❌ DENIED
- **Alasan detail** mengapa granted/denied:
  - "Granted via role OPERATOR"
  - "Denied via deny override (reason: Probation, expires: 01 Oct 2026)"
  - "Denied via feature flag module_survey = OFF"
  - "Granted via allow override (reason: Proyek X)"
- **Trace path** — urutan evaluasi dari setiap layer

```
┌────────────────────────────────────────────────────────┐
│  🔬 PERMISSION SIMULATOR                                │
├────────────────────────────────────────────────────────┤
│                                                         │
│  User:       [Budi Santoso          ▼]                 │
│  Permission: [warga.update          ▼]                 │
│                                                         │
│  [▶ Simulate]                                          │
│                                                         │
│  ┌──────────────────────────────────────────────────┐  │
│  │ Result: ❌ DENIED                                 │  │
│  │                                                    │  │
│  │ Trace:                                             │  │
│  │ 1. ✅ Role OPERATOR has warga.update              │  │
│  │ 2. ❌ DENY OVERRIDE active                        │  │
│  │    Reason: "Sedang dalam masa probation"          │  │
│  │    Granted by: Admin (01 Jul 2026)                │  │
│  │    Expires: 01 Oct 2026                           │  │
│  │                                                    │  │
│  │ Final: DENIED (deny override takes precedence)    │  │
│  └──────────────────────────────────────────────────┘  │
│                                                         │
└────────────────────────────────────────────────────────┘
```

### 4.8 Role Comparison

Fitur untuk membandingkan dua role secara side-by-side:

```
┌─────────────────────────────────────────────────────────────────┐
│  ⚖️ ROLE COMPARISON                                              │
├─────────────────────────────────────────────────────────────────┤
│                                                                   │
│  Role A: [OPERATOR     ▼]    vs    Role B: [SUPERVISOR   ▼]    │
│                                                                   │
│  [▶ Compare]                                                     │
│                                                                   │
│  ┌────────────────────┬──────────┬──────────┐                   │
│  │ Permission          │ OPERATOR │ SUPERVISOR│                   │
│  ├────────────────────┼──────────┼──────────┤                   │
│  │ warga.view          │ ✅       │ ✅        │                   │
│  │ warga.create        │ ✅       │ ✅        │                   │
│  │ warga.update        │ ✅       │ ✅        │                   │
│  │ warga.delete        │ ❌       │ ✅        │  ← Berbeda       │
│  │ warga.export        │ ❌       │ ✅        │  ← Berbeda       │
│  │ survey.view         │ ✅       │ ✅        │                   │
│  │ survey.create       │ ✅       │ ✅        │                   │
│  │ survey.approve      │ ❌       │ ✅        │  ← Berbeda       │
│  │ report.view         │ ❌       │ ✅        │  ← Berbeda       │
│  │ report.generate     │ ❌       │ ✅        │  ← Berbeda       │
│  └────────────────────┴──────────┴──────────┘                   │
│                                                                   │
│  Summary:                                                        │
│  • OPERATOR: 5 permissions                                       │
│  • SUPERVISOR: 10 permissions                                    │
│  • Shared: 5 | Only OPERATOR: 0 | Only SUPERVISOR: 5           │
│                                                                   │
└─────────────────────────────────────────────────────────────────┘
```

### 4.9 Permission Matrix

Tabel matrix yang menampilkan **semua kombinasi** role × permission:

| Permission | SUPER-ADMIN | ADMIN | SUPERVISOR | OPERATOR | VIEWER |
|-----------|:-----------:|:-----:|:----------:|:--------:|:------:|
| warga.view | ✅ | ✅ | ✅ | ✅ | ✅ |
| warga.create | ✅ | ✅ | ✅ | ✅ | ❌ |
| warga.update | ✅ | ✅ | ✅ | ✅ | ❌ |
| warga.delete | ✅ | ✅ | ✅ | ❌ | ❌ |
| warga.export | ✅ | ✅ | ✅ | ❌ | ❌ |
| survey.approve | ✅ | ✅ | ✅ | ❌ | ❌ |
| system.manage | ✅ | ❌ | ❌ | ❌ | ❌ |
| iam.manage | ✅ | ❌ | ❌ | ❌ | ❌ |

Fitur matrix:
- **Inline editing** — Klik cell untuk toggle permission
- **Bulk assign** — Pilih kolom atau baris untuk bulk toggle
- **Highlight perbedaan** — Warna berbeda untuk cell yang baru diubah
- **Export** — Download matrix sebagai CSV/Excel

### 4.10 Login History

Tabel riwayat login user:

| Kolom | Deskripsi |
|-------|-----------|
| User | Nama dan email user |
| Status | Success / Failed |
| IP Address | Alamat IP login |
| Device | Browser + OS (parsed dari User Agent) |
| Location | Estimasi lokasi dari IP (GeoIP) |
| Login At | Timestamp login |
| Duration | Durasi sesi (jika success) |

**Filter:** User, Status, IP, Date Range, Device Type

### 4.11 Session Manager

Mengelola sesi aktif seluruh user:

| Fitur | Deskripsi |
|-------|-----------|
| Active Sessions List | Daftar semua sesi aktif dengan detail |
| Force Logout | Terminate sesi tertentu |
| Bulk Force Logout | Terminate semua sesi user tertentu |
| Force Logout All | Terminate semua sesi kecuali current (emergency) |
| Session Detail | IP, device, last activity, created at |

### 4.12 Access Request & Approval

Workflow untuk permintaan dan persetujuan akses:

```mermaid
stateDiagram-v2
    [*] --> Drafted: User buat request
    Drafted --> Submitted: User submit
    Submitted --> UnderReview: Admin review
    UnderReview --> Approved: Admin approve
    UnderReview --> Rejected: Admin reject
    UnderReview --> NeedInfo: Admin minta info
    NeedInfo --> Submitted: User lengkapi
    Approved --> Applied: System apply perubahan
    Applied --> [*]
    Rejected --> [*]
```

**Fields pada Access Request:**

| Field | Tipe | Deskripsi |
|-------|------|-----------|
| Requester | user | User yang meminta |
| Request Type | enum | `role_change`, `permission_add`, `permission_remove`, `scope_change`, `feature_access` |
| Target Permission/Role | string | Permission atau role yang diminta |
| Reason | text | Alasan permintaan |
| Business Justification | text | Justifikasi bisnis |
| Duration | datetime | Durasi akses yang diminta (bisa permanent) |
| Priority | enum | `low`, `medium`, `high`, `urgent` |
| Status | enum | `drafted`, `submitted`, `under_review`, `approved`, `rejected`, `need_info`, `applied` |
| Reviewer | user | Admin yang mereview |
| Reviewer Notes | text | Catatan reviewer |
| Applied At | timestamp | Kapan perubahan diterapkan |

### 4.13 Audit Trail Viewer

Log audit khusus untuk seluruh aktivitas IAM:

| Event Type | Deskripsi |
|-----------|-----------|
| `role.created` | Role baru dibuat |
| `role.updated` | Role diperbarui (nama, level, deskripsi) |
| `role.deleted` | Role dihapus |
| `role.permission_synced` | Permission role di-sync |
| `permission.created` | Permission baru dibuat |
| `permission.deleted` | Permission dihapus |
| `user.role_assigned` | Role di-assign ke user |
| `user.role_revoked` | Role di-revoke dari user |
| `user.override_added` | Override (allow/deny) ditambahkan |
| `user.override_removed` | Override dihapus |
| `user.scope_changed` | Data scope user diubah |
| `feature_flag.toggled` | Feature flag diaktifkan/dinonaktifkan |
| `session.revoked` | Sesi user di-revoke |
| `access_request.submitted` | Access request disubmit |
| `access_request.approved` | Access request disetujui |
| `access_request.rejected` | Access request ditolak |
| `iam.settings_changed` | Pengaturan IAM diubah |

### 4.14 IAM Settings Page

Konfigurasi global module IAM:

| Setting | Tipe | Default | Deskripsi |
|---------|------|---------|-----------|
| `iam.default_role` | string | `VIEWER` | Role default untuk user baru |
| `iam.require_approval` | boolean | `true` | Apakah perubahan akses perlu approval |
| `iam.max_sessions` | integer | `5` | Maksimum sesi aktif per user |
| `iam.session_lifetime` | integer | `120` | Lifetime sesi dalam menit |
| `iam.password_policy.min_length` | integer | `8` | Minimum panjang password |
| `iam.password_policy.require_uppercase` | boolean | `true` | Wajib huruf besar |
| `iam.password_policy.require_number` | boolean | `true` | Wajib angka |
| `iam.password_policy.require_symbol` | boolean | `true` | Wajib simbol |
| `iam.login_attempts.max` | integer | `5` | Maksimum percobaan login gagal |
| `iam.login_attempts.lockout_minutes` | integer | `15` | Durasi lockout |
| `iam.override.require_reason` | boolean | `true` | Wajib isi alasan saat membuat override |
| `iam.override.require_expiry` | boolean | `false` | Wajib isi tanggal kedaluwarsa override |
| `iam.audit.retention_days` | integer | `365` | Berapa hari audit log disimpan |
| `iam.notification.on_role_change` | boolean | `true` | Notifikasi saat role berubah |
| `iam.notification.on_override_change` | boolean | `true` | Notifikasi saat override berubah |
| `iam.notification.on_access_request` | boolean | `true` | Notifikasi saat ada access request |

---

## 5. Business Rules

### 5.1 Dua User dengan Role Sama tetapi Akses Berbeda

**Skenario:** Budi dan Siti sama-sama memiliki role `OPERATOR`, tetapi Budi hanya boleh mengakses data Kecamatan Cilandak, sedangkan Siti hanya boleh mengakses data Kecamatan Kebayoran.

**Solusi:**

```
User: Budi
├── Role: OPERATOR (template permissions)
├── Data Scope: wilayah_kecamatan = "Cilandak"
└── Effective: Semua permission OPERATOR, tapi hanya data Cilandak

User: Siti
├── Role: OPERATOR (template permissions)  
├── Data Scope: wilayah_kecamatan = "Kebayoran"
└── Effective: Semua permission OPERATOR, tapi hanya data Kebayoran
```

**Implementasi:**
1. Kedua user di-assign role `OPERATOR` (sama).
2. Masing-masing user diberikan **data scope** yang berbeda melalui tabel `iam_user_scopes`.
3. Setiap query yang melibatkan data warga secara otomatis difilter oleh trait `HasDataScope`.
4. UI tidak perlu diubah — filter diterapkan secara transparan di level query.

### 5.2 Penanganan Deny Override

**Skenario:** User Andi memiliki role `ADMIN` yang mencakup `warga.delete`, tetapi admin ingin memblokir akses `warga.delete` untuk Andi karena sedang dalam investigasi.

**Mekanisme:**

```
Proses Deny:
1. Admin buka halaman User Access Override untuk Andi
2. Admin tambahkan deny override untuk permission "warga.delete"
3. Admin isi alasan: "Dalam investigasi internal"
4. Admin set tanggal kedaluwarsa: 30 Sep 2026
5. System simpan override ke tabel iam_user_overrides
6. System log perubahan ke iam_audit_logs
7. System kirim notifikasi ke Andi (opsional, configurable)
8. Effective permission Andi langsung terupdate
```

**Dampak:**
- Tombol "Hapus" di UI menjadi **hidden** untuk Andi
- Route `warga.delete` akan mengembalikan **403** jika Andi mencoba akses langsung
- Permission `warga.delete` muncul dengan badge **❌ DENIED** di halaman effective permission Andi
- Setelah 30 Sep 2026, deny override otomatis kedaluwarsa dan akses kembali normal

### 5.3 Permission Tambahan untuk User Tertentu

**Skenario:** User Budi (role `OPERATOR`) membutuhkan akses `report.export` untuk proyek khusus selama 3 bulan.

**Mekanisme:**

```
Proses Allow Override:
1. Budi atau Admin membuat access request dengan type "permission_add"
2. Request masuk ke antrian approval
3. Admin mereview dan menyetujui
4. System otomatis membuat allow override untuk Budi
5. System set expires_at = 3 bulan dari sekarang
6. Budi mendapat akses report.export
7. Setelah 3 bulan, override kedaluwarsa dan akses dicabut otomatis
```

### 5.4 Pembatasan Scope Wilayah / Unit Kerja

**Implementasi detail:**

1. **Konfigurasi scope** dilakukan di halaman User Access Override
2. **Scope disimpan** di tabel `iam_user_scopes` dengan `scope_type` dan `scope_value`
3. **Scope diterapkan** secara otomatis di setiap query melalui trait `HasDataScope`
4. **Multiple scope** bisa di-assign (misalnya: 2 kecamatan)
5. **Scope hierarchy** — jika user punya scope `wilayah_kota`, maka semua kecamatan di kota tersebut otomatis ter-include

```php
// Contoh: User punya scope multiple kecamatan
$scopes = [
    ['scope_type' => 'wilayah_kecamatan', 'scope_value' => 'cilandak'],
    ['scope_type' => 'wilayah_kecamatan', 'scope_value' => 'kebayoran_baru'],
];

// Query otomatis menjadi:
// WHERE kecamatan_id IN ('cilandak', 'kebayoran_baru')
```

### 5.5 Kalkulasi Effective Permission

**Service class yang bertanggung jawab:**

```php
class EffectivePermissionService
{
    public function calculate(User $user): EffectivePermissionResult
    {
        // Step 1: Kumpulkan permission dari role
        $rolePermissions = $this->getRolePermissions($user);
        
        // Step 2: Kumpulkan allow overrides (aktif & belum expired)
        $allowOverrides = $this->getActiveAllowOverrides($user);
        
        // Step 3: Kumpulkan deny overrides (aktif & belum expired)  
        $denyOverrides = $this->getActiveDenyOverrides($user);
        
        // Step 4: Merge role permissions + allow overrides
        $merged = $rolePermissions->merge($allowOverrides);
        
        // Step 5: Subtract deny overrides (deny SELALU menang)
        $afterDeny = $merged->diff($denyOverrides);
        
        // Step 6: Apply feature flag filter
        $afterFeatureFlag = $this->applyFeatureFlags($afterDeny);
        
        // Step 7: Get data scopes
        $scopes = $this->getUserScopes($user);
        
        return new EffectivePermissionResult(
            permissions: $afterFeatureFlag,
            scopes: $scopes,
            trace: $this->buildTrace(), // untuk debugging/simulator
        );
    }
}
```

### 5.6 Penanganan Feature Flag

Feature flag beroperasi dengan model **opt-out**:
- Secara default, semua fitur **aktif** (ON)
- Admin bisa menonaktifkan fitur tertentu secara **global** (untuk semua user) atau **per user/role**
- Ketika feature flag OFF, permission yang terkait dengan fitur tersebut **tidak berlaku**

| Tipe Feature Flag | Cakupan | Contoh |
|-------------------|---------|--------|
| Global | Semua user | `module_survey = OFF` → semua user tidak bisa akses modul survey |
| Per-Role | Semua user dengan role tertentu | `bulk_export:OPERATOR = OFF` → operator tidak bisa bulk export |
| Per-User | User spesifik | `beta_feature:user_5 = ON` → hanya user 5 bisa akses fitur beta |

### 5.7 Aturan Visibilitas Role & Isolasi Pengguna Berdasarkan Hierarki (Role Scoping)

**Latar Belakang & Prinsip Yuridis:**
Pada modul Manajemen Pengguna (*User Management*), seorang pejabat manajerial seperti Kepala UPT PAL tidak boleh melihat daftar pengguna yang memegang role setara atau rolenya sendiri. Hal ini bertujuan untuk:
1. Mencegah manipulasi horizontal antar pejabat berlevel setara (peer tampering).
2. Menegakkan prinsip *Separation of Duties* dan menjaga kerahasiaan operasional akun eselon pimpinan.
3. Menjamin bahwa **semua role secara utuh hanya dapat dilihat oleh `SUPER-ADMIN`**.

**Aturan Bisnis (Enforcement Rules):**

| Entitas / Aktor | Role Sendiri | Role Setara / Lebih Tinggi | Role Subordinat | Role Breakdown di Sidebar |
|---|---|---|---|---|
| **SUPER-ADMIN (Level 5)** | ✅ Dapat Dilihat | ✅ Dapat Dilihat | ✅ Dapat Dilihat | ✅ Menampilkan **SEMUA** role (Super Admin, Kepala UPT PAL, Administrator, Admin UPT PAL, Pemeriksa IPAL, Operator, User) |
| **Kepala UPT PAL (Level 4)** | ❌ **Dilarang (Hidden)** | ❌ **Dilarang (Hidden)** | ✅ Admin UPT PAL (3), Pemeriksa IPAL (2), Operator (2), User (1) | ❌ Menu *Kepala UPT PAL*, *Super Admin*, *Administrator* disembunyikan |
| **ADMIN (Level 4)** | ❌ **Dilarang (Hidden)** | ❌ **Dilarang (Hidden)** | ✅ Admin UPT PAL (3), Pemeriksa IPAL (2), Operator (2), User (1) | ❌ Menu *Kepala UPT PAL*, *Super Admin*, *Administrator* disembunyikan |
| **Admin UPT PAL (Level 3)** | ❌ **Dilarang (Hidden)** | ❌ **Dilarang (Hidden)** | ✅ Pemeriksa IPAL (2), Operator (2), User (1) | ❌ Menu *Admin UPT PAL*, *Kepala UPT PAL*, *Administrator*, *Super Admin* disembunyikan |
| **Operator / User (Level 1-2)** | ❌ Akses Ditolak | ❌ Akses Ditolak | ❌ Akses Ditolak | ❌ Menu *Manajemen Pengguna* tidak tampil (tidak memiliki permission `user.view`) |

**Defense-in-Depth Implementation:**
- **Sidebar Layer (`SidebarService.php`):** Menyaring role dinamis dengan kondisi `!$isSuperAdmin && (role.level >= actorLevel || hasRole(role.name)) -> continue`.
- **Policy Layer (`UserPolicy::viewAny`):** Menolak akses eksplisit jika `!$actor->hasRole('SUPER-ADMIN') && ($actorLevel <= $targetRoleLevel || $actor->hasRole($targetRole->name))`.
- **Query Builder Layer (`TableUserList::applyUserRoleFilter`):** Menyaring query pengguna pada daftar umum (ALL) ke `level < actorLevel` dan mengecualikan role aktif actor.
- **Badge Layer (`SidebarCounterBadge`):** Menghitung total data hanya untuk pengguna subordinat yang berhak dilihat oleh aktor yang sedang login.

---

## 6. Database Design

### 6.1 Daftar Tabel

Tabel-tabel berikut **menambah** (bukan mengganti) tabel bawaan Spatie Permission:

| Tabel | Deskripsi | Baru/Extend |
|-------|-----------|-------------|
| `roles` | Tabel role Spatie — ditambah field custom | Extend |
| `permissions` | Tabel permission Spatie — ditambah field custom | Extend |
| `iam_role_metadata` | Metadata tambahan untuk role | Baru |
| `iam_permission_groups` | Pengelompokan permission | Baru |
| `iam_permission_group_items` | Relasi permission ↔ group | Baru |
| `iam_user_overrides` | Allow/deny permission override per user | Baru |
| `iam_user_scopes` | Data scope restriction per user | Baru |
| `iam_feature_flags` | Feature flag definition | Baru |
| `iam_feature_flag_targets` | Target feature flag (global/role/user) | Baru |
| `iam_access_requests` | Access request & approval | Baru |
| `iam_access_request_comments` | Komentar pada access request | Baru |
| `iam_login_history` | Riwayat login | Baru |
| `iam_sessions` | Data sesi aktif (extend session table) | Baru |
| `iam_audit_logs` | Audit log khusus IAM | Baru |
| `iam_route_permissions` | Mapping route ↔ permission | Baru |
| `iam_settings` | Konfigurasi IAM | Baru |

### 6.2 Schema Detail

```sql
-- ============================================================
-- 1. IAM Role Metadata (extends Spatie roles table)
-- ============================================================
CREATE TABLE iam_role_metadata (
    id              BIGSERIAL PRIMARY KEY,
    role_id         BIGINT NOT NULL REFERENCES roles(id) ON DELETE CASCADE,
    display_name    VARCHAR(150) NOT NULL,
    description     TEXT,
    level           SMALLINT NOT NULL DEFAULT 1 CHECK (level BETWEEN 1 AND 10),
    is_system       BOOLEAN NOT NULL DEFAULT FALSE,
    is_template     BOOLEAN NOT NULL DEFAULT TRUE,
    color           VARCHAR(20) DEFAULT 'primary',
    icon            VARCHAR(50) DEFAULT 'ni ni-user',
    metadata        JSONB DEFAULT '{}',
    created_by      BIGINT REFERENCES users(id) ON DELETE SET NULL,
    updated_by      BIGINT REFERENCES users(id) ON DELETE SET NULL,
    created_at      TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    
    CONSTRAINT uq_iam_role_metadata_role UNIQUE (role_id)
);

CREATE INDEX idx_iam_role_meta_level ON iam_role_metadata(level);
CREATE INDEX idx_iam_role_meta_system ON iam_role_metadata(is_system);

-- ============================================================
-- 2. Permission Groups
-- ============================================================
CREATE TABLE iam_permission_groups (
    id              BIGSERIAL PRIMARY KEY,
    name            VARCHAR(100) NOT NULL UNIQUE,
    display_name    VARCHAR(150) NOT NULL,
    description     TEXT,
    icon            VARCHAR(50) DEFAULT 'ni ni-layers',
    color           VARCHAR(20) DEFAULT 'primary',
    sort_order      SMALLINT NOT NULL DEFAULT 0,
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    created_by      BIGINT REFERENCES users(id) ON DELETE SET NULL,
    updated_by      BIGINT REFERENCES users(id) ON DELETE SET NULL,
    created_at      TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_iam_perm_group_order ON iam_permission_groups(sort_order);

-- ============================================================
-- 3. Permission Group Items (many-to-many)
-- ============================================================
CREATE TABLE iam_permission_group_items (
    id              BIGSERIAL PRIMARY KEY,
    group_id        BIGINT NOT NULL REFERENCES iam_permission_groups(id) ON DELETE CASCADE,
    permission_id   BIGINT NOT NULL REFERENCES permissions(id) ON DELETE CASCADE,
    sort_order      SMALLINT NOT NULL DEFAULT 0,
    created_at      TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    
    CONSTRAINT uq_iam_perm_group_item UNIQUE (group_id, permission_id)
);

CREATE INDEX idx_iam_perm_gi_group ON iam_permission_group_items(group_id);
CREATE INDEX idx_iam_perm_gi_perm ON iam_permission_group_items(permission_id);

-- ============================================================
-- 4. User Permission Overrides (Allow / Deny)
-- ============================================================
CREATE TABLE iam_user_overrides (
    id              BIGSERIAL PRIMARY KEY,
    user_id         BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    permission_id   BIGINT NOT NULL REFERENCES permissions(id) ON DELETE CASCADE,
    type            VARCHAR(10) NOT NULL CHECK (type IN ('allow', 'deny')),
    reason          TEXT,
    granted_by      BIGINT NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    approved_by     BIGINT REFERENCES users(id) ON DELETE SET NULL,
    expires_at      TIMESTAMP WITH TIME ZONE,
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    metadata        JSONB DEFAULT '{}',
    created_at      TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    deleted_at      TIMESTAMP WITH TIME ZONE,          -- Soft delete
    
    CONSTRAINT uq_iam_user_override UNIQUE (user_id, permission_id, type) 
        WHERE deleted_at IS NULL
);

CREATE INDEX idx_iam_override_user ON iam_user_overrides(user_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_iam_override_perm ON iam_user_overrides(permission_id);
CREATE INDEX idx_iam_override_type ON iam_user_overrides(type);
CREATE INDEX idx_iam_override_expires ON iam_user_overrides(expires_at) 
    WHERE expires_at IS NOT NULL AND is_active = TRUE;
CREATE INDEX idx_iam_override_active ON iam_user_overrides(user_id, is_active) 
    WHERE deleted_at IS NULL;

-- ============================================================
-- 5. User Data Scopes
-- ============================================================
CREATE TABLE iam_user_scopes (
    id              BIGSERIAL PRIMARY KEY,
    user_id         BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    scope_type      VARCHAR(50) NOT NULL,   -- 'wilayah_provinsi', 'wilayah_kota', 'wilayah_kecamatan', 'wilayah_kelurahan', 'unit_kerja', 'custom'
    scope_value     VARCHAR(255) NOT NULL,  -- ID atau slug dari wilayah/unit
    scope_label     VARCHAR(255),           -- Label tampilan (e.g., "Kecamatan Cilandak")
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    granted_by      BIGINT NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    reason          TEXT,
    metadata        JSONB DEFAULT '{}',
    created_at      TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    deleted_at      TIMESTAMP WITH TIME ZONE,
    
    CONSTRAINT uq_iam_user_scope UNIQUE (user_id, scope_type, scope_value) 
        WHERE deleted_at IS NULL
);

CREATE INDEX idx_iam_scope_user ON iam_user_scopes(user_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_iam_scope_type ON iam_user_scopes(scope_type);
CREATE INDEX idx_iam_scope_value ON iam_user_scopes(scope_value);

-- ============================================================
-- 6. Feature Flags
-- ============================================================
CREATE TABLE iam_feature_flags (
    id              BIGSERIAL PRIMARY KEY,
    key             VARCHAR(100) NOT NULL UNIQUE,
    display_name    VARCHAR(150) NOT NULL,
    description     TEXT,
    is_enabled      BOOLEAN NOT NULL DEFAULT TRUE,      -- Global on/off
    category        VARCHAR(50) DEFAULT 'general',
    metadata        JSONB DEFAULT '{}',
    created_by      BIGINT REFERENCES users(id) ON DELETE SET NULL,
    updated_by      BIGINT REFERENCES users(id) ON DELETE SET NULL,
    created_at      TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_iam_ff_enabled ON iam_feature_flags(is_enabled);
CREATE INDEX idx_iam_ff_category ON iam_feature_flags(category);

-- ============================================================
-- 7. Feature Flag Targets (per-role or per-user override)
-- ============================================================
CREATE TABLE iam_feature_flag_targets (
    id              BIGSERIAL PRIMARY KEY,
    feature_flag_id BIGINT NOT NULL REFERENCES iam_feature_flags(id) ON DELETE CASCADE,
    target_type     VARCHAR(20) NOT NULL CHECK (target_type IN ('role', 'user')),
    target_id       BIGINT NOT NULL,        -- role.id atau user.id
    is_enabled      BOOLEAN NOT NULL,
    reason          TEXT,
    created_by      BIGINT REFERENCES users(id) ON DELETE SET NULL,
    created_at      TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    
    CONSTRAINT uq_iam_ff_target UNIQUE (feature_flag_id, target_type, target_id)
);

CREATE INDEX idx_iam_fft_flag ON iam_feature_flag_targets(feature_flag_id);
CREATE INDEX idx_iam_fft_target ON iam_feature_flag_targets(target_type, target_id);

-- ============================================================
-- 8. Access Requests
-- ============================================================
CREATE TABLE iam_access_requests (
    id                      BIGSERIAL PRIMARY KEY,
    requester_id            BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    request_type            VARCHAR(30) NOT NULL,   -- 'role_change', 'permission_add', 'permission_remove', 'scope_change', 'feature_access'
    target_type             VARCHAR(30) NOT NULL,   -- 'role', 'permission', 'scope', 'feature_flag'
    target_id               BIGINT,                 -- ID dari role/permission/scope/flag yang diminta
    target_name             VARCHAR(150),           -- Nama target (fallback jika target dihapus)
    reason                  TEXT NOT NULL,
    business_justification  TEXT,
    requested_duration      VARCHAR(50),            -- 'permanent', '30_days', '90_days', 'custom'
    requested_expires_at    TIMESTAMP WITH TIME ZONE,
    priority                VARCHAR(10) NOT NULL DEFAULT 'medium' CHECK (priority IN ('low', 'medium', 'high', 'urgent')),
    status                  VARCHAR(20) NOT NULL DEFAULT 'drafted' CHECK (status IN ('drafted', 'submitted', 'under_review', 'approved', 'rejected', 'need_info', 'applied', 'cancelled')),
    reviewer_id             BIGINT REFERENCES users(id) ON DELETE SET NULL,
    reviewer_notes          TEXT,
    reviewed_at             TIMESTAMP WITH TIME ZONE,
    applied_at              TIMESTAMP WITH TIME ZONE,
    applied_by              BIGINT REFERENCES users(id) ON DELETE SET NULL,
    metadata                JSONB DEFAULT '{}',
    created_at              TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    deleted_at              TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_iam_ar_requester ON iam_access_requests(requester_id);
CREATE INDEX idx_iam_ar_status ON iam_access_requests(status);
CREATE INDEX idx_iam_ar_reviewer ON iam_access_requests(reviewer_id);
CREATE INDEX idx_iam_ar_priority ON iam_access_requests(priority);
CREATE INDEX idx_iam_ar_created ON iam_access_requests(created_at DESC);

-- ============================================================
-- 9. Access Request Comments
-- ============================================================
CREATE TABLE iam_access_request_comments (
    id                  BIGSERIAL PRIMARY KEY,
    access_request_id   BIGINT NOT NULL REFERENCES iam_access_requests(id) ON DELETE CASCADE,
    user_id             BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    comment             TEXT NOT NULL,
    is_internal         BOOLEAN NOT NULL DEFAULT FALSE,  -- Internal note only for admins
    created_at          TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_iam_arc_request ON iam_access_request_comments(access_request_id);

-- ============================================================
-- 10. Login History
-- ============================================================
CREATE TABLE iam_login_history (
    id              BIGSERIAL PRIMARY KEY,
    user_id         BIGINT REFERENCES users(id) ON DELETE SET NULL,
    email           VARCHAR(255),               -- Fallback jika user dihapus
    status          VARCHAR(20) NOT NULL,        -- 'success', 'failed', 'blocked', 'locked_out'
    failure_reason  VARCHAR(100),               -- 'invalid_password', 'account_locked', 'ip_blocked', '2fa_failed'
    ip_address      INET,
    user_agent      TEXT,
    device_type     VARCHAR(30),                -- 'desktop', 'mobile', 'tablet', 'unknown'
    browser         VARCHAR(100),               -- Parsed browser name
    os              VARCHAR(100),               -- Parsed OS name
    location_country VARCHAR(100),
    location_city   VARCHAR(100),
    session_id      VARCHAR(255),               -- Session ID jika login berhasil
    metadata        JSONB DEFAULT '{}',
    created_at      TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_iam_login_user ON iam_login_history(user_id);
CREATE INDEX idx_iam_login_status ON iam_login_history(status);
CREATE INDEX idx_iam_login_ip ON iam_login_history(ip_address);
CREATE INDEX idx_iam_login_created ON iam_login_history(created_at DESC);

-- ============================================================
-- 11. IAM Audit Logs
-- ============================================================
CREATE TABLE iam_audit_logs (
    id              BIGSERIAL PRIMARY KEY,
    actor_id        BIGINT REFERENCES users(id) ON DELETE SET NULL,
    actor_name      VARCHAR(150),
    actor_role      VARCHAR(50),
    event_type      VARCHAR(80) NOT NULL,       -- 'role.created', 'user.override_added', dll
    target_type     VARCHAR(80),                -- 'role', 'permission', 'user', 'feature_flag', dll
    target_id       BIGINT,
    target_name     VARCHAR(200),
    description     TEXT NOT NULL,
    old_values      JSONB,
    new_values      JSONB,
    ip_address      INET,
    user_agent      TEXT,
    metadata        JSONB DEFAULT '{}',
    created_at      TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_iam_audit_actor ON iam_audit_logs(actor_id);
CREATE INDEX idx_iam_audit_event ON iam_audit_logs(event_type);
CREATE INDEX idx_iam_audit_target ON iam_audit_logs(target_type, target_id);
CREATE INDEX idx_iam_audit_created ON iam_audit_logs(created_at DESC);
CREATE INDEX idx_iam_audit_old_jsonb ON iam_audit_logs USING GIN (old_values);
CREATE INDEX idx_iam_audit_new_jsonb ON iam_audit_logs USING GIN (new_values);

-- ============================================================
-- 12. Route-Permission Mapping
-- ============================================================
CREATE TABLE iam_route_permissions (
    id              BIGSERIAL PRIMARY KEY,
    route_name      VARCHAR(200) NOT NULL,
    route_path      VARCHAR(500),
    http_method     VARCHAR(10) DEFAULT 'GET',
    permission_id   BIGINT REFERENCES permissions(id) ON DELETE SET NULL,
    feature_flag_id BIGINT REFERENCES iam_feature_flags(id) ON DELETE SET NULL,
    description     TEXT,
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    created_at      TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    
    CONSTRAINT uq_iam_route_perm UNIQUE (route_name, http_method)
);

CREATE INDEX idx_iam_route_name ON iam_route_permissions(route_name);
CREATE INDEX idx_iam_route_perm ON iam_route_permissions(permission_id);

-- ============================================================
-- 13. IAM Settings (key-value store)
-- ============================================================
CREATE TABLE iam_settings (
    id              BIGSERIAL PRIMARY KEY,
    key             VARCHAR(150) NOT NULL UNIQUE,
    value           TEXT,
    type            VARCHAR(20) NOT NULL DEFAULT 'string', -- 'string', 'integer', 'boolean', 'json'
    group           VARCHAR(50) DEFAULT 'general',
    display_name    VARCHAR(200),
    description     TEXT,
    is_public       BOOLEAN NOT NULL DEFAULT FALSE,
    updated_by      BIGINT REFERENCES users(id) ON DELETE SET NULL,
    created_at      TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_iam_settings_key ON iam_settings(key);
CREATE INDEX idx_iam_settings_group ON iam_settings(group);
```

### 6.3 Entity Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ MODEL_HAS_ROLES : has
    USERS ||--o{ IAM_USER_OVERRIDES : has
    USERS ||--o{ IAM_USER_SCOPES : has
    USERS ||--o{ IAM_ACCESS_REQUESTS : creates
    USERS ||--o{ IAM_LOGIN_HISTORY : logs
    
    ROLES ||--o{ MODEL_HAS_ROLES : assigned_to
    ROLES ||--|| IAM_ROLE_METADATA : has_metadata
    ROLES ||--o{ ROLE_HAS_PERMISSIONS : has
    
    PERMISSIONS ||--o{ ROLE_HAS_PERMISSIONS : belongs_to
    PERMISSIONS ||--o{ IAM_PERMISSION_GROUP_ITEMS : grouped_in
    PERMISSIONS ||--o{ IAM_USER_OVERRIDES : overridden_for
    PERMISSIONS ||--o{ IAM_ROUTE_PERMISSIONS : maps_to
    
    IAM_PERMISSION_GROUPS ||--o{ IAM_PERMISSION_GROUP_ITEMS : contains
    
    IAM_FEATURE_FLAGS ||--o{ IAM_FEATURE_FLAG_TARGETS : targets
    IAM_FEATURE_FLAGS ||--o{ IAM_ROUTE_PERMISSIONS : controls
    
    IAM_ACCESS_REQUESTS ||--o{ IAM_ACCESS_REQUEST_COMMENTS : has_comments
```

### 6.4 Index Strategy

| Tabel | Index | Tipe | Alasan |
|-------|-------|------|--------|
| `iam_user_overrides` | `(user_id) WHERE deleted_at IS NULL` | Partial B-tree | Query utama: cari override aktif per user |
| `iam_user_overrides` | `(expires_at) WHERE is_active = TRUE` | Partial B-tree | Cron job: cari override yang kedaluwarsa |
| `iam_user_scopes` | `(user_id) WHERE deleted_at IS NULL` | Partial B-tree | Query utama: cari scope aktif per user |
| `iam_login_history` | `(created_at DESC)` | B-tree | Sorting default: terbaru dulu |
| `iam_audit_logs` | `USING GIN (old_values)` | GIN | Full-text search di JSON audit data |
| `iam_audit_logs` | `(created_at DESC)` | B-tree | Sorting default: terbaru dulu |

### 6.5 Soft Delete

Tabel yang menggunakan soft delete (`deleted_at`):
- `iam_user_overrides` — Override yang dihapus masih perlu di-trace untuk audit
- `iam_user_scopes` — Scope yang dihapus masih perlu di-trace
- `iam_access_requests` — Request yang dibatalkan masih perlu arsip

### 6.6 Audit Fields

Semua tabel yang mendukung perubahan data memiliki:
- `created_at` — Timestamp pembuatan
- `updated_at` — Timestamp update terakhir
- `created_by` / `granted_by` — User yang membuat/memberikan
- `updated_by` — User yang terakhir mengubah

---

## 7. Livewire Standards

### 7.1 Trait Wajib

Semua Livewire component yang memiliki list/table **WAJIB** menggunakan:

```php
use WithCustomPagination, WithTableFilter;
```

### 7.2 Filter Pattern

Setiap component list **WAJIB** mengimplementasikan:

```php
// ✅ WAJIB: filterDefinitions() untuk logika filtering
protected function filterDefinitions(): array
{
    return [
        'filter_status' => ['field' => 'status', 'operator' => 'exact'],
        'filter_type'   => ['field' => 'type', 'operator' => 'exact'],
        'filter_role'   => ['field' => 'role_id', 'operator' => 'exact'],
        'filter_date'   => [
            'type' => 'callback',
            'callback' => function ($query, $value) {
                $query->whereDate('created_at', $value);
            },
        ],
    ];
}

// ✅ WAJIB: filterFields() untuk UI FilterPanel component
public function filterFields(): array
{
    return [
        [
            'key' => 'filter_status',
            'label' => 'Status',
            'type' => 'select',
            'options' => 'statusOptions',
            'placeholder' => 'Semua Status',
            'col' => 'col-md-3 col-sm-6',
        ],
        [
            'key' => 'filter_role',
            'label' => 'Role',
            'type' => 'select',
            'options' => 'roleOptions',
            'placeholder' => 'Semua Role',
            'col' => 'col-md-3 col-sm-6',
        ],
    ];
}
```

### 7.3 Table UI Pattern

Semua table mengikuti template `TableUserList`:

```blade
{{-- Template standar table list --}}
<div class="nk-block">
    {{-- Header dengan search dan actions --}}
    <div class="nk-block-head">
        <div class="nk-block-head-content">
            <h5 class="nk-block-title">{{ $title }}</h5>
        </div>
        <div class="nk-block-tools">
            {{-- Search bar --}}
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari..." />
            
            {{-- Action buttons --}}
            @iamCan('iam.roles.manage')
                <button wire:click="create" class="btn btn-primary">Tambah</button>
            @endIamCan
        </div>
    </div>
    
    {{-- FilterPanel component --}}
    <livewire:components.filter-panel :fields="$this->filterFields()" />
    
    {{-- Table body --}}
    <div class="nk-tb-list">
        {{-- Table header --}}
        <div class="nk-tb-item nk-tb-head">
            <div class="nk-tb-col"><span>Nama</span></div>
            {{-- ... more columns --}}
        </div>
        
        {{-- Table rows --}}
        @forelse($items as $item)
            <div class="nk-tb-item">
                {{-- ... row content --}}
            </div>
        @empty
            <div class="nk-tb-item">
                <div class="nk-tb-col"><span>Tidak ada data.</span></div>
            </div>
        @endforelse
    </div>
    
    {{-- Pagination --}}
    {{ $items->links('livewire.components.custom-pagination') }}
</div>
```

### 7.4 Daftar Livewire Components IAM

| Component | Trait | Tipe | Deskripsi |
|-----------|-------|------|-----------|
| `IamDashboard` | - | Dashboard | Halaman utama IAM |
| `IamRoleList` | `WithCustomPagination, WithTableFilter` | List | Daftar role |
| `IamRoleDetail` | - | Detail | Detail role + permission assignment |
| `IamRoleForm` | - | Form | Create/Edit role |
| `IamPermissionList` | `WithCustomPagination, WithTableFilter` | List | Daftar permission |
| `IamPermissionGroupManager` | - | Manager | Kelola permission groups |
| `IamUserOverrideManager` | `WithCustomPagination, WithTableFilter` | Manager | Kelola override per user |
| `IamPermissionMatrix` | - | Matrix | Matrix role × permission |
| `IamAccessSimulator` | - | Tool | Simulasi permission |
| `IamRoleComparison` | - | Tool | Perbandingan role |
| `IamLoginHistory` | `WithCustomPagination, WithTableFilter` | List | Riwayat login |
| `IamSessionManager` | `WithCustomPagination, WithTableFilter` | List | Kelola sesi |
| `IamAccessRequestList` | `WithCustomPagination, WithTableFilter` | List | Daftar access request |
| `IamAccessRequestForm` | - | Form | Buat access request |
| `IamAuditLog` | `WithCustomPagination, WithTableFilter` | List | Log audit IAM |
| `IamFeatureFlagManager` | `WithCustomPagination, WithTableFilter` | List | Kelola feature flags |
| `IamSettings` | - | Settings | Pengaturan IAM |

---

## 8. Sidebar Integration

### 8.1 Konfigurasi Sidebar

Module IAM Center ditambahkan ke `config/sidebar.php` sebagai child dari group **System Management**:

```php
// Tambahkan di config/sidebar.php, di dalam children System Center
[
    'label' => 'IAM Center',
    'icon' => 'ni ni-shield-star',
    'route' => 'system.iam',
    'min_role_level' => 8,  // SUPER-ADMIN only
    'permissions' => ['iam.dashboard'],
    'desc' => 'Kelola Akses & Identitas',
    'desc_color' => 'danger',
    'children' => [
        [
            'label' => 'IAM Dashboard',
            'icon' => 'ni ni-dashboard',
            'route' => 'system.iam.dashboard',
            'min_role_level' => 8,
            'permissions' => ['iam.dashboard'],
        ],
        [
            'label' => 'Roles',
            'icon' => 'ni ni-user-circle',
            'route' => 'system.iam.roles',
            'min_role_level' => 8,
            'permissions' => ['iam.roles.view'],
        ],
        [
            'label' => 'Permissions',
            'icon' => 'ni ni-lock-alt',
            'route' => 'system.iam.permissions',
            'min_role_level' => 8,
            'permissions' => ['iam.permissions.view'],
        ],
        [
            'label' => 'User Overrides',
            'icon' => 'ni ni-user-alt',
            'route' => 'system.iam.overrides',
            'min_role_level' => 8,
            'permissions' => ['iam.override.manage'],
        ],
        [
            'label' => 'Access Simulator',
            'icon' => 'ni ni-play-circle',
            'route' => 'system.iam.simulator',
            'min_role_level' => 8,
            'permissions' => ['iam.simulator'],
        ],
        [
            'label' => 'Feature Flags',
            'icon' => 'ni ni-flag',
            'route' => 'system.iam.feature-flags',
            'min_role_level' => 8,
            'permissions' => ['iam.feature-flag.manage'],
        ],
        [
            'label' => 'Sessions & Login',
            'icon' => 'ni ni-signin',
            'route' => 'system.iam.sessions',
            'min_role_level' => 8,
            'permissions' => ['iam.session.manage'],
        ],
        [
            'label' => 'Access Requests',
            'icon' => 'ni ni-check-circle',
            'route' => 'system.iam.access-requests',
            'min_role_level' => 8,
            'permissions' => ['iam.dashboard'],
            'counter' => [
                'model' => \App\Models\Iam\IamAccessRequest::class,
                'scope' => 'pending',
            ],
        ],
        [
            'label' => 'IAM Audit Log',
            'icon' => 'ni ni-file-text',
            'route' => 'system.iam.audit',
            'min_role_level' => 8,
            'permissions' => ['iam.audit.view'],
        ],
        [
            'label' => 'IAM Settings',
            'icon' => 'ni ni-setting',
            'route' => 'system.iam.settings',
            'min_role_level' => 8,
            'permissions' => ['iam.settings'],
        ],
    ],
],
```

### 8.2 Permission-Based Menu Visibility

Setiap menu item IAM dilindungi oleh:
1. **`min_role_level`** — Minimal level 8 (SUPER-ADMIN)
2. **`permissions`** — Permission spesifik IAM
3. **Dynamic visibility** — Sidebar engine membaca kedua syarat sebelum menampilkan menu

### 8.3 Menu Order

IAM Center diposisikan **setelah** Security Center dan Audit Trail di sidebar, karena secara logis merupakan evolusi dari kontrol akses:

```
System Center
├── System Overview
├── Queue Monitor
├── Scheduler Monitor
├── Notification Center
├── Database Monitor
├── Backup Center
├── Storage Center
├── Security Center
├── Audit Trail
├── Visitor & Devices
└── 🆕 IAM Center          ← Module 17
    ├── IAM Dashboard
    ├── Roles
    ├── Permissions
    ├── User Overrides
    ├── Access Simulator
    ├── Feature Flags
    ├── Sessions & Login
    ├── Access Requests (badge: pending count)
    ├── IAM Audit Log
    └── IAM Settings
```

### 8.4 Badge / Indicator

| Menu Item | Badge | Kondisi |
|-----------|-------|---------|
| Access Requests | Count badge (merah) | Jumlah request dengan status `submitted` atau `under_review` |
| IAM Dashboard | Alert dot (merah) | Jika ada anomali keamanan atau pending request |

---

## 9. Spatie Permission Integration

### 9.1 Spatie sebagai Engine Dasar

Module IAM Center menggunakan **Spatie Permission v6** sebagai engine dasar untuk:
- Menyimpan data role dan permission
- Mengelola relasi user ↔ role dan role ↔ permission
- Menyediakan method `hasRole()`, `hasPermissionTo()`, `can()`
- Caching permission secara otomatis

Namun, IAM Center **menambahkan lapisan logika** di atas Spatie:
- Override allow/deny (tidak ada di Spatie)
- Data scope (tidak ada di Spatie)
- Feature flag (tidak ada di Spatie)
- Effective permission calculation (custom, bukan dari Spatie langsung)
- Audit trail (custom, lebih detail dari Spatie)

### 9.2 Manajemen dari UI

| Operasi | Engine | Keterangan |
|---------|--------|------------|
| Create Role | Spatie `Role::create()` + IAM Metadata | Role disimpan di Spatie, metadata di `iam_role_metadata` |
| Edit Role | Spatie + IAM Metadata | Sync kedua tabel |
| Delete Role | Spatie `$role->delete()` + Cascade | Metadata otomatis terhapus (CASCADE) |
| Assign Permission ke Role | Spatie `$role->givePermissionTo()` | Disimpan di Spatie `role_has_permissions` |
| Revoke Permission dari Role | Spatie `$role->revokePermissionTo()` | Dihapus dari Spatie |
| Assign Role ke User | Spatie `$user->assignRole()` | Disimpan di Spatie `model_has_roles` |
| Add Allow Override | **Custom** `IamUserOverride::create()` | Disimpan di `iam_user_overrides` |
| Add Deny Override | **Custom** `IamUserOverride::create()` | Disimpan di `iam_user_overrides` |
| Set Data Scope | **Custom** `IamUserScope::create()` | Disimpan di `iam_user_scopes` |

### 9.3 Sinkronisasi Data

Untuk menjaga konsistensi antara Spatie dan IAM:

```php
class IamSyncService
{
    /**
     * Sync role permissions dari Spatie ke cache IAM
     * Dipanggil setiap kali ada perubahan permission pada role
     */
    public function syncRolePermissions(Role $role): void
    {
        // 1. Clear Spatie cache
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        
        // 2. Rebuild effective permission cache untuk semua user dengan role ini
        $users = User::role($role->name)->get();
        foreach ($users as $user) {
            $this->rebuildUserEffectivePermissions($user);
        }
        
        // 3. Log perubahan
        IamAuditLogger::log('role.permission_synced', $role);
    }
    
    /**
     * Rebuild effective permission cache untuk satu user
     */
    public function rebuildUserEffectivePermissions(User $user): void
    {
        $effective = app(EffectivePermissionService::class)->calculate($user);
        
        // Cache ke Redis dengan TTL 1 jam
        Cache::tags(['iam', "user:{$user->id}"])
            ->put("effective_permissions:{$user->id}", $effective, 3600);
    }
}
```

### 9.4 Mencegah Inconsistency

| Risiko | Pencegahan |
|--------|-----------|
| Role dihapus tapi user masih punya cache lama | Clear Spatie cache + rebuild effective cache |
| Permission dihapus tapi masih ada override | Cascade delete: override terhapus otomatis |
| Direct assign Spatie bypass IAM | Semua operasi Spatie dibungkus oleh IAM Service, direct access di-disable di level policy |
| Cache stale setelah override berubah | Observer pada model `IamUserOverride` trigger cache rebuild |
| Race condition saat bulk update | Database transaction + optimistic locking |

---

## 10. Security & Audit

### 10.1 Activity Log

Setiap aktivitas di module IAM di-log ke tabel `iam_audit_logs` dengan detail:

| Field | Contoh |
|-------|--------|
| `actor_id` | 1 (Admin) |
| `actor_name` | "Admin Utama" |
| `event_type` | "user.override_added" |
| `target_type` | "user" |
| `target_id` | 5 |
| `description` | "Menambahkan deny override 'warga.delete' untuk user Budi" |
| `old_values` | `null` |
| `new_values` | `{"permission": "warga.delete", "type": "deny", "reason": "Probation"}` |
| `ip_address` | "192.168.1.100" |

### 10.2 Audit Trail

Audit trail IAM mencakup seluruh lifecycle:

```mermaid
flowchart TD
    A["Perubahan Akses"] --> B["IAM Service Layer"]
    B --> C["Execute Change"]
    C --> D["Log ke iam_audit_logs"]
    C --> E["Log ke advanced_audit_logs\n(Module 16 integration)"]
    D --> F["Kirim Notifikasi\n(jika enabled)"]
    E --> F
    
    style A fill:#3498db,color:#fff
    style D fill:#e67e22,color:#fff
    style E fill:#e67e22,color:#fff
    style F fill:#27ae60,color:#fff
```

### 10.3 Failed Login Log

Setiap percobaan login gagal dicatat di `iam_login_history` dengan:
- IP address
- User agent / device info
- Alasan gagal (`invalid_password`, `account_locked`, `ip_blocked`, `2fa_failed`)
- Timestamp

Integrasi dengan Module 09 (Security Center) untuk:
- **Auto-block IP** setelah N kali gagal
- **Alert** untuk admin jika ada brute-force attempt
- **Lockout** akun setelah N kali gagal berturut-turut

### 10.4 Session Revoke

Admin bisa me-revoke sesi user melalui:
1. **Session Manager** — Pilih sesi spesifik untuk di-revoke
2. **User Override** — Saat deny override ditambahkan, opsi untuk auto-revoke sesi
3. **Emergency Kill-All** — Terminate semua sesi kecuali current SUPER-ADMIN
4. **Role Change** — Opsi auto-revoke sesi saat role user berubah

### 10.5 Access Change Trace

Setiap perubahan akses memiliki **trace lengkap**:

```
[2026-07-05 10:30:15] OVERRIDE_ADDED
├── Actor: Admin Utama (ID: 1, IP: 192.168.1.100)
├── Target: Budi Santoso (ID: 5)
├── Change: DENY warga.delete
├── Reason: "Sedang dalam masa probation"
├── Expires: 2026-10-01
├── Previous State: permission granted via role OPERATOR
└── New State: permission DENIED via override
```

### 10.6 Admin Approval Flow

Untuk perubahan akses yang signifikan (configurable di IAM Settings):

```mermaid
sequenceDiagram
    participant U as User/Admin
    participant S as System
    participant A as Approver (SUPER-ADMIN)
    
    U->>S: Submit access change request
    S->>S: Validate request
    S->>A: Notify: new request pending
    A->>S: Review request
    alt Approved
        A->>S: Approve with notes
        S->>S: Apply change
        S->>S: Log to audit
        S->>U: Notify: request approved
    else Rejected
        A->>S: Reject with reason
        S->>U: Notify: request rejected
    else Need More Info
        A->>S: Request more info
        S->>U: Notify: need more info
        U->>S: Provide additional info
        S->>A: Notify: info provided
    end
```

---

## 11. Notifications

### 11.1 Notifikasi saat Permission Berubah

| Trigger | Penerima | Channel | Pesan |
|---------|----------|---------|-------|
| Role permission di-update | Semua user dengan role tersebut | In-app, Email (opsional) | "Permission pada role {role} telah diperbarui oleh {admin}" |
| User role berubah | User yang bersangkutan | In-app | "Role Anda telah diubah dari {old} ke {new} oleh {admin}" |
| Override ditambahkan | User yang bersangkutan | In-app | "Permission {perm} telah {allow/deny} oleh {admin}. Alasan: {reason}" |
| Override dihapus | User yang bersangkutan | In-app | "Override permission {perm} telah dicabut oleh {admin}" |
| Override kedaluwarsa | User yang bersangkutan + Admin | In-app | "Override {type} untuk {perm} telah kedaluwarsa" |

### 11.2 Notifikasi saat Access Request Masuk

| Trigger | Penerima | Channel | Pesan |
|---------|----------|---------|-------|
| Request baru disubmit | Semua SUPER-ADMIN | In-app, Email | "Access request baru dari {user}: {type} - {target}" |
| Request priority urgent | Semua SUPER-ADMIN | In-app, Email, (SMS opsional) | "⚠️ URGENT access request dari {user}" |

### 11.3 Notifikasi saat Approval / Rejection

| Trigger | Penerima | Channel | Pesan |
|---------|----------|---------|-------|
| Request approved | Requester | In-app, Email | "✅ Access request Anda telah disetujui oleh {admin}" |
| Request rejected | Requester | In-app, Email | "❌ Access request Anda ditolak. Alasan: {reason}" |
| Request need info | Requester | In-app | "ℹ️ Admin membutuhkan informasi tambahan untuk request Anda" |
| Change applied | Requester + Admin | In-app | "Perubahan akses telah diterapkan untuk {user}" |

### 11.4 Notifikasi saat Suspicious Activity

| Trigger | Penerima | Channel | Pesan |
|---------|----------|---------|-------|
| Login dari IP baru | User + SUPER-ADMIN | In-app, Email | "🔔 Login dari lokasi baru terdeteksi: {ip} ({location})" |
| Brute-force attempt | SUPER-ADMIN | In-app, Email | "🚨 Brute-force attempt terdeteksi untuk {user} dari {ip}" |
| Multiple concurrent sessions | User + SUPER-ADMIN | In-app | "⚠️ {count} sesi aktif terdeteksi untuk {user}" |
| Permission escalation attempt | SUPER-ADMIN | In-app, Email | "🚨 Percobaan akses tidak sah: {user} mencoba {action}" |
| Mass override change | SUPER-ADMIN | In-app, Email | "⚠️ Perubahan massal: {count} overrides diubah dalam 5 menit" |

---

## 12. Edge Cases / Special Cases

### 12.1 User Tidak Punya Role tetapi Punya Allow Override

**Skenario:** User baru belum di-assign role, tetapi admin sudah memberikan allow override untuk beberapa permission.

**Handling:**
- Effective permission = **hanya dari allow override**.
- Sistem **tetap berfungsi** — user hanya memiliki permission yang di-allow secara eksplisit.
- Dashboard IAM menampilkan **warning badge** "User tanpa role" untuk perhatian admin.
- User mendapat **akses minimal** sesuai allow override saja.

### 12.2 User Punya Role tetapi Di-Deny Beberapa Permission

**Skenario:** User dengan role `ADMIN` (semua permission) tetapi di-deny `warga.delete` dan `system.manage`.

**Handling:**
- Effective permission = `role permissions - deny overrides`.
- Deny override **selalu menang**, tidak ada pengecualian.
- Di UI, permission yang di-deny ditampilkan dengan **strikethrough** dan badge merah.
- Audit log mencatat bahwa user mencoba akses yang di-deny (jika terjadi).

### 12.3 User Punya Multi-Role

**Skenario:** User memiliki role `OPERATOR` dan `SUPERVISOR` sekaligus.

**Handling:**
- Effective role permission = **union** dari semua permission kedua role.
- Level efektif = **level tertinggi** dari semua role yang dimiliki.
- Override (allow/deny) tetap berlaku di atas gabungan permission.
- UI menampilkan **semua role** yang dimiliki user dengan indikasi mana yang memberikan permission tertentu.

### 12.4 Role Berubah di Tengah Sesi Login

**Skenario:** Admin mengubah role user saat user tersebut sedang aktif login.

**Handling:**
1. Effective permission cache di-**invalidate** segera.
2. Pada **request berikutnya**, sistem me-**rebuild** effective permission.
3. Jika konfigurasi `iam.force_logout_on_role_change` = true, sesi user di-**revoke** dan user harus login ulang.
4. Jika false, perubahan berlaku **seamlessly** tanpa logout.
5. Notifikasi dikirim ke user: "Role Anda telah diperbarui."

### 12.5 Permission Dihapus tetapi Masih Dipakai User

**Skenario:** Admin menghapus permission `survey.approve` dari sistem, padahal ada user yang masih menggunakannya.

**Handling:**
1. Sebelum delete, sistem menampilkan **impact analysis**:
   - "Permission ini digunakan oleh 3 role dan 5 user"
   - "Menghapus akan mencabut akses dari user-user tersebut"
2. Admin harus **konfirmasi** dengan mengetik nama permission.
3. Setelah delete:
   - Relasi `role_has_permissions` terhapus (CASCADE)
   - Override terkait terhapus (CASCADE)
   - Route mapping menjadi `null` (SET NULL)
   - Audit log mencatat penghapusan beserta daftar user yang terdampak.

### 12.6 Sidebar Item Tidak Punya Permission

**Skenario:** Menu item di sidebar tidak memiliki atribut `permissions`.

**Handling:**
- Menu tetap ditampilkan berdasarkan **`min_role_level`** saja.
- IAM Center menampilkan **warning** di dashboard: "X menu items tanpa permission assignment".
- Admin bisa memetakan permission ke menu item melalui **Route-Permission Matrix**.

### 12.7 Permission Group Kosong

**Skenario:** Semua permission dipindahkan dari sebuah group, sehingga group menjadi kosong.

**Handling:**
- Group kosong tetap ditampilkan di UI dengan badge **"Empty"**.
- Group kosong **tidak dihapus otomatis** — admin harus hapus manual jika tidak diperlukan.
- Permission yang tidak termasuk group manapun ditampilkan di group **"Uncategorized"**.

### 12.8 Route Tidak Terdaftar di Matrix

**Skenario:** Route baru ditambahkan oleh developer tetapi belum didaftarkan di Route-Permission Matrix.

**Handling:**
- IAM Center secara berkala **scan** semua registered routes Laravel.
- Route yang belum terdaftar di matrix ditampilkan di dashboard dengan badge **"Unprotected"**.
- Admin bisa langsung memetakan permission ke route tersebut dari UI.
- Jika middleware `iam.access` aktif pada route tanpa mapping, default behavior: **deny** (fail-safe).

---

## 13. Acceptance Criteria

### 13.1 Role Management

| # | Kriteria | Prioritas | Status |
|---|---------|-----------|--------|
| AC-01 | SUPER-ADMIN dapat membuat role baru dengan semua field (nama, level, deskripsi, warna, icon) | Must | 🔲 |
| AC-02 | SUPER-ADMIN dapat mengedit role yang bukan system role | Must | 🔲 |
| AC-03 | System role tidak bisa dihapus atau diubah namanya | Must | 🔲 |
| AC-04 | SUPER-ADMIN dapat meng-clone role yang ada sebagai template baru | Should | 🔲 |
| AC-05 | Daftar role menampilkan jumlah user dan permission dengan benar | Must | 🔲 |
| AC-06 | Filter dan sorting berfungsi pada daftar role | Must | 🔲 |
| AC-07 | Penghapusan role menampilkan impact analysis sebelum konfirmasi | Must | 🔲 |

### 13.2 Permission Management

| # | Kriteria | Prioritas | Status |
|---|---------|-----------|--------|
| AC-08 | Daftar permission menampilkan semua permission dengan grouping | Must | 🔲 |
| AC-09 | SUPER-ADMIN dapat membuat permission baru dan assign ke group | Must | 🔲 |
| AC-10 | Permission group bisa di-manage (create, edit, delete, reorder) | Must | 🔲 |
| AC-11 | Drag & drop permission antar group berfungsi | Should | 🔲 |
| AC-12 | Bulk assign/revoke permission ke role berfungsi | Must | 🔲 |

### 13.3 User Override

| # | Kriteria | Prioritas | Status |
|---|---------|-----------|--------|
| AC-13 | Admin dapat menambahkan allow override untuk user | Must | 🔲 |
| AC-14 | Admin dapat menambahkan deny override untuk user | Must | 🔲 |
| AC-15 | Override dengan `expires_at` otomatis kedaluwarsa | Must | 🔲 |
| AC-16 | Deny override selalu menang atas allow dan role permission | Must | 🔲 |
| AC-17 | Effective permission preview menampilkan hasil kalkulasi yang benar | Must | 🔲 |
| AC-18 | Riwayat override tersimpan dengan soft delete | Must | 🔲 |

### 13.4 Data Scope

| # | Kriteria | Prioritas | Status |
|---|---------|-----------|--------|
| AC-19 | Admin dapat menetapkan data scope wilayah per user | Must | 🔲 |
| AC-20 | Query data otomatis terfilter sesuai scope user | Must | 🔲 |
| AC-21 | User tanpa scope bisa mengakses semua data (backward compatibility) | Must | 🔲 |
| AC-22 | Multiple scope (misal: 2 kecamatan) berfungsi dengan benar | Must | 🔲 |

### 13.5 Access Control

| # | Kriteria | Prioritas | Status |
|---|---------|-----------|--------|
| AC-23 | Sidebar menu hanya menampilkan item yang diizinkan untuk user | Must | 🔲 |
| AC-24 | Route middleware menolak akses yang tidak diizinkan dengan 403 | Must | 🔲 |
| AC-25 | Button/action di UI hanya muncul jika user punya permission | Must | 🔲 |
| AC-26 | Feature flag OFF menyembunyikan fitur dari semua user yang berlaku | Must | 🔲 |

### 13.6 IAM Tools

| # | Kriteria | Prioritas | Status |
|---|---------|-----------|--------|
| AC-27 | Permission simulator menampilkan hasil GRANTED/DENIED dengan trace detail | Must | 🔲 |
| AC-28 | Role comparison menampilkan perbedaan permission secara side-by-side | Must | 🔲 |
| AC-29 | Permission matrix menampilkan semua kombinasi role × permission | Must | 🔲 |
| AC-30 | Permission matrix mendukung inline editing | Should | 🔲 |

### 13.7 Session & Login

| # | Kriteria | Prioritas | Status |
|---|---------|-----------|--------|
| AC-31 | Login history mencatat semua percobaan login (success & failed) | Must | 🔲 |
| AC-32 | Session manager menampilkan semua sesi aktif | Must | 🔲 |
| AC-33 | Admin dapat force logout sesi tertentu | Must | 🔲 |
| AC-34 | Admin dapat force logout semua sesi user tertentu | Must | 🔲 |

### 13.8 Access Request

| # | Kriteria | Prioritas | Status |
|---|---------|-----------|--------|
| AC-35 | User/Admin dapat membuat access request | Should | 🔲 |
| AC-36 | Workflow approval berfungsi (submit → review → approve/reject) | Should | 🔲 |
| AC-37 | Approved request otomatis menerapkan perubahan akses | Should | 🔲 |
| AC-38 | Badge counter menampilkan jumlah pending request | Should | 🔲 |

### 13.9 Audit & Security

| # | Kriteria | Prioritas | Status |
|---|---------|-----------|--------|
| AC-39 | Semua aktivitas IAM tercatat di audit log | Must | 🔲 |
| AC-40 | Audit log searchable dan filterable | Must | 🔲 |
| AC-41 | Notifikasi dikirim sesuai konfigurasi | Must | 🔲 |
| AC-42 | Suspicious activity terdeteksi dan dilaporkan | Should | 🔲 |

### 13.10 Standar Teknis

| # | Kriteria | Prioritas | Status |
|---|---------|-----------|--------|
| AC-43 | Semua list/table menggunakan `WithCustomPagination` | Must | 🔲 |
| AC-44 | Semua filter menggunakan `FilterPanel` component | Must | 🔲 |
| AC-45 | Semua table mengikuti template `TableUserList` | Must | 🔲 |
| AC-46 | Non-SUPER-ADMIN mendapat 403 pada halaman IAM | Must | 🔲 |
| AC-47 | Responsive design di mobile dan desktop | Must | 🔲 |
| AC-48 | IAM Center muncul di sidebar untuk SUPER-ADMIN saja | Must | 🔲 |

---

## 14. Future Enhancement

Berikut adalah ide-ide lanjutan yang dapat dipertimbangkan setelah Module 17 versi 1.0 dirilis:

### 14.1 Temporary Permission (Izin Sementara)

Sistem izin sementara yang otomatis aktif dan kedaluwarsa berdasarkan jadwal:
- Admin bisa memberikan permission dengan waktu mulai dan selesai
- Berguna untuk: proyek jangka pendek, shift kerja, akses darurat
- Integrasi dengan Laravel Scheduler untuk auto-activate dan auto-expire

### 14.2 Time-Based Access (Akses Berbasis Waktu)

Kontrol akses berdasarkan jam operasional:
- Definisikan jam kerja per role/user (misal: hanya akses pukul 08:00-17:00)
- Di luar jam kerja, akses otomatis ditolak atau dibatasi
- Pengecualian untuk role tertentu (misal: SUPER-ADMIN 24/7)

### 14.3 Advanced Approval Workflow

Workflow approval multi-level:
- Approval berjenjang: Manager → Director → SUPER-ADMIN
- Auto-approve untuk perubahan minor (konfigurasi threshold)
- SLA monitoring: auto-escalate jika tidak di-review dalam X jam
- Approval delegation saat approver tidak tersedia

### 14.4 Delegated Admin

Mekanisme delegasi administrasi IAM:
- SUPER-ADMIN bisa mendelegasikan tugas IAM tertentu ke ADMIN
- Misalnya: ADMIN boleh manage override untuk user di wilayahnya saja
- Delegasi bersifat scoped dan time-limited

### 14.5 Scoped Role

Role yang hanya berlaku untuk konteks tertentu:
- Contoh: User adalah SUPERVISOR di Kecamatan A, tetapi OPERATOR di Kecamatan B
- Satu user bisa memiliki role berbeda di scope yang berbeda
- Effective permission dihitung berdasarkan konteks yang sedang diakses

### 14.6 Permission Simulator per User

Evolusi simulator:
- Simulasi "what-if" untuk perubahan role: "Apa yang terjadi jika role Budi diubah ke SUPERVISOR?"
- Bulk simulation: "Apa dampak jika permission X dihapus dari role Y?"
- Diff preview sebelum dan sesudah perubahan

### 14.7 Bulk Permission Editor

Editor massal untuk efisiensi administrasi:
- Spreadsheet-like interface untuk edit permission massal
- Import/export permission assignment dari CSV
- Template preset yang bisa di-apply ke banyak user sekaligus

### 14.8 Role Versioning

Sistem versioning untuk role:
- Setiap perubahan pada role membuat versi baru
- Admin bisa melihat histori versi dan melakukan rollback
- Diff antar versi menampilkan perubahan permission
- Rollback otomatis jika ada masalah setelah perubahan

### 14.9 Export/Import Role Schema

Portabilitas konfigurasi IAM:
- Export seluruh konfigurasi IAM (roles, permissions, groups, overrides) ke JSON/YAML
- Import konfigurasi dari file untuk deployment ke environment lain
- Validation sebelum import untuk mencegah konflik
- Merge strategy: replace, merge, skip-existing

### 14.10 IAM Analytics Dashboard

Dashboard analitik lanjutan:
- Heatmap akses: module/permission mana yang paling sering digunakan
- Unused permissions: permission yang tidak pernah dipakai dalam 90 hari
- Over-privileged users: user yang memiliki permission lebih dari yang diperlukan
- Access pattern anomaly: deteksi pola akses yang tidak biasa
- Compliance report: laporan kepatuhan periodik

---

*Dokumen ini adalah Product Requirements Document (PRD) untuk Module 17 — Identity & Access Management (IAM) Center. Dokumen ini bersifat living document dan akan diperbarui seiring perkembangan implementasi.*

*Terakhir diperbarui: 5 Juli 2026 | Versi: 1.0.0 | Penulis: AI Product Architect*

### Post-Implementation & Bugfixes
- **Custom Model Spatie Permission**: Sistem menggunakan `App\Models\Role` dan `App\Models\Permission` yang meng-*extend* model bawaan Spatie. Hal ini ditujukan agar kita dapat menambahkan relasi kustom seperti `metadata` pada Role dan `groupItems` pada Permission. Konfigurasi model pada `config/permission.php` wajib diarahkan ke model kustom ini.
- **Filter Panel Component**: Tag komponen untuk filter tabel wajib dideklarasikan menggunakan `<x-custom.table.filter-panel :component="$this" />` alih-alih `<x-filter-panel>`.
- **Role Badge Component**: Menambahkan `<x-role-badge>` sebagai reusable Blade component untuk merender label Role secara seragam lengkap dengan warnanya berdasarkan data `IamRoleMetadata`.
- **Embedded Table Search Toggle (Alpine.js)**: Modifikasi pada tombol *search-toggle* di seluruh 8 tampilan tabel (termasuk `table-user-list.blade.php`) agar mencabut dependensi Javascript bawaan tema (`NioApp.Ani.formSearch`) dan menggantinya secara total dengan implementasi Alpine.js (`x-data="{ showSearch: false }"`, `@click.prevent="showSearch = !showSearch"`, dan `:class="{ 'active': showSearch }"`). Hal ini menuntaskan secara permanen isu fungsionalitas tombol pencarian yang sering rusak akibat interupsi *DOM morphing* oleh Livewire.
- **Select2 Standardization**: Seluruh elemen `<select>` pada form di dalam modul IAM telah diwajibkan menggunakan plugin **Select2 dengan fitur pencarian**. Hal ini diimplementasikan dengan menambahkan class `js-select2`, atribut `data-search="on"`, dan event `onchange="return setSelectBox('id', 'model');"`. Untuk penggunaan di dalam form dinamis/komponen yang di-render ulang oleh Livewire (seperti Tab), pastikan pembungkusnya memiliki `wire:ignore` dan CSS global `.select2-container { width: 100% !important; }` aktif agar Select2 tidak ter-*reset* atau mengecil ukurannya (lebar 0px) pasca-*morphing* atau inisialisasi di dalam *hidden div* (`d-none`). **Khusus untuk tabel/komponen tersemat (embedded)**, wajib menggunakan `id="namaElemen_{{ $this->uniqueId }}"` agar tidak terjadi duplikasi ID DOM yang merusak Select2 antar Tab. Termasuk penghapusan inisialisasi kustom ganda (yang menyebabkan form tidak bisa diklik).
- **Security Settings Redesign**: Halaman *Security Settings* dirombak secara total (Deep Fix) menggunakan antarmuka Grid / Flexbox yang modern dengan membagi form ke dalam 3 kartu logis (*Authentication Rules*, *Protection Policies*, dan *Session Management*) yang dilengkapi ikon *dashlite* spesifik untuk kesan profesional.
- **Access Manager UI Reconception**: Membangun halaman sentral `/system/iam/access` sebagai *wrapper* utama (mirip arsitektur SPA) untuk manajemen Role, Permission, dan Module dengan desain Tab modern bergaya *Glassmorphism* (terinspirasi dari Tailwind/NextUI). Desain kustom ini telah didukung secara penuh untuk **Dark Mode** melalui penambahan varian kelas `body.dark-mode` pada deklarasi CSS lokal. Fitur unggulan dari UI baru ini adalah **State-Preserving Architecture**, di mana seluruh konten tab dirender di awal dan proses perpindahan tab dikendalikan mutlak melalui toggle CSS class (`d-block`/`d-none`) alih-alih kondisi `@if` Livewire. Arsitektur ini mengamankan state formulir Javascript (seperti opsi Select2) dari kehancuran *DOM Destroy/Re-create* sehingga UX terasa lebih mulus dan andal.
