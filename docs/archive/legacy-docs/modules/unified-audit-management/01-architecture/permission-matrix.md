# Access Control & Permission Matrix (IAM Integration)

> **Modul**: Unified Audit & User Activity Management  
> **Standar**: Spatie Laravel Permission v6 + IAM Access Center  

---

## 1. Prinsip Otorisasi Akses Log Audit

Pencatatan aktivitas dan jejak audit memuat informasi operasional yang sensitif. Sesuai prinsip **Least Privilege** dan regulasi perlindungan data:
1. **Pemisahan Peran Tegas**: Pengguna publik (`USER`) dan operator biasa tidak boleh memiliki akses ke modul audit sistem apa pun.
2. **Super-Admin Full Oversight**: Peran `SUPER-ADMIN` memiliki kewenangan penuh membaca, memverifikasi integritas hash, dan mengelola pertahanan keamanan.
3. **Auditor / IAM Officer Scoped Access**: Administrator berizin khusus dapat membaca log operasional tanpa memiliki hak untuk membersihkan atau mematikan firewall.
4. **Proteksi Backend Ganda**: Pengecekan izin tidak hanya dilakukan pada visibilitas menu sidebar (`@can`), tetapi **wajib ditegakkan di level Route Middleware dan method Livewire Component** (`$this->authorize()`).

---

## 2. Matriks Hak Akses (Permission Matrix)

| Izin Akses (Permission) | Deskripsi Fungsional | SUPER-ADMIN | ADMINISTRATOR | CAMAT / LURAH | VERIFIKATOR | USER |
|---|---|:---:|:---:|:---:|:---:|:---:|
| `menu.system_center` | Melihat grup menu System Center di sidebar | $\checkmark$ | $-$ | $-$ | $-$ | $-$ |
| `audit.view` | Membuka Pusat Audit Trail Sistem | $\checkmark$ | $\checkmark$ | $-$ | $-$ | $-$ |
| `audit.user_activity` | Membuka & mencari Log Aktivitas Pengguna | $\checkmark$ | $\checkmark$ | $\odot$ (Wilayah) | $-$ | $-$ |
| `audit.export` | Mengunduh berkas laporan rekap audit (Excel/CSV) | $\checkmark$ | $\checkmark$ | $-$ | $-$ | $-$ |
| `audit.verify_hash` | Menjalankan verifikasi integritas rantai SHA-256 | $\checkmark$ | $-$ | $-$ | $-$ | $-$ |
| `audit.timeline_view` | Membuka jejak aktivitas 360° pada detail user | $\checkmark$ | $\checkmark$ | $-$ | $-$ | $-$ |
| `iam.view` | Membuka IAM Center & Log Audit Keamanan IAM | $\checkmark$ | $-$ | $-$ | $-$ | $-$ |
| `iam.manage` | Mengubah role, permission matrix, override izin | $\checkmark$ | $-$ | $-$ | $-$ | $-$ |
| `security.view` | Membuka Security Center & Threat Events | $\checkmark$ | $\checkmark$ | $-$ | $-$ | $-$ |
| `security.manage` | Memblokir IP manual, force logout sesi, edit firewall| $\checkmark$ | $-$ | $-$ | $-$ | $-$ |
| `paten.archive.manage_jra`| Membuka Audit Trail Kepatuhan Perwako 2026 | $\checkmark$ | $\checkmark$ | $\checkmark$ | $-$ | $-$ |

Keterangan Simbol:
- $\checkmark$: Akses penuh diizinkan.
- $\odot$: Akses dibatasi pada unit kewilayahannya sendiri (Row-Level Security Scoping).
- $-$: Akses dilarang (HTTP 403 Forbidden).

---

## 3. Diagram Alur Evaluasi Hak Akses (Permission Flow)

```mermaid
flowchart TD
    Req["Request Akses: /system/audit/*"]
    --> CheckAuth{"Apakah Pengguna<br>Terautentikasi?"}

    CheckAuth -- Tidak --> RedirectLogin["Redirect ke /login"]
    CheckAuth -- Ya --> CheckSuper{"Memiliki Peran<br>SUPER-ADMIN?"}

    CheckSuper -- Ya --> AllowAll["Akses Diberikan Penuh (Bypass)"]
    CheckSuper -- Tidak --> CheckRoleLevel{"Role Level >= 4<br>(Administrator / Camat / Lurah)?"}

    CheckRoleLevel -- Tidak --> Deny["HTTP 403 Forbidden<br>Akses Ditolak"]
    CheckRoleLevel -- Ya --> CheckSpatie{"Memiliki Permission Spesifik?<br>(misal: audit.view)"}

    CheckSpatie -- Tidak --> Deny
    CheckSpatie -- Ya --> CheckScope{"Apakah Ada Pembatasan<br>Wilayah (IAM Scope)?"}

    CheckScope -- Tidak Ada (Global) --> AllowGlobal["Akses Diberikan (Data Seluruh Kota)"]
    CheckScope -- Ada (Scoped) --> ApplyScopeFilter["Terapkan Filter Query:<br>WHERE actor_unit_id = user.unit_id"]

    ApplyScopeFilter --> RenderScoped["Render Data Terfilter Wilayah"]

    classDef allow fill:#d1fae5,stroke:#059669,stroke-width:2px;
    classDef deny fill:#fee2e2,stroke:#ef4444,stroke-width:2px;
    classDef check fill:#e0e7ff,stroke:#4f46e5,stroke-width:2px;

    class CheckAuth,CheckSuper,CheckRoleLevel,CheckSpatie,CheckScope check;
    class AllowAll,AllowGlobal,RenderScoped allow;
    class Deny,RedirectLogin deny;
```

---

## 4. Penegakan Kebijakan di Kode (Code Enforcement)

### 4.1 Route Middleware Definition
```php
// routes/web.php
Route::middleware(['auth', 'verified', 'can:audit.view'])->prefix('system/audit')->group(function () {
    Route::get('/user-activity', UserActivityLogPage::class)->name('admin.system.user-activity.index');
});
```

### 4.2 Livewire Component Mount Authorization
```php
// app/Livewire/System/Audit/UserActivityLogPage.php
public function mount(): void
{
    abort_unless(
        auth()->user()->hasRole('SUPER-ADMIN') || 
        auth()->user()->can('audit.user_activity') ||
        auth()->user()->highestRoleLevel() >= 4,
        403, 
        'Anda tidak memiliki wewenang untuk memeriksa log aktivitas pengguna.'
    );
}
```
