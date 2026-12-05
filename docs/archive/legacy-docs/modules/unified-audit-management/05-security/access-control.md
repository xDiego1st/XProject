# Security Access Control & Authorization Policies

> **Modul**: Unified Audit & User Activity Management  
> **Standar Otorisasi**: Spatie Laravel Permission, Laravel Policies, Multi-Layer Defense  

---

## 1. Arsitektur Pertahanan Berlapis (Defense-in-Depth)

Sistem audit menerapkan pertahanan 4 lapis untuk mencegah akses tidak sah:

```
[Layer 1: Network & Firewall]     --> IP Blacklisting, Rate Limiting, CSP Headers
[Layer 2: HTTP Route Middleware]  --> 'auth', 'verified', 'can:audit.view'
[Layer 3: Livewire Component Auth]--> $this->authorize('viewAny', UserActivityLog::class)
[Layer 4: Row-Level Scoping (RLS)]--> Filtering data kewilayahan (Kelurahan / Kecamatan)
```

---

## 2. Kebijakan Otorisasi (Policy Definitions)

Dibuat policy khusus `App\Policies\UserActivityLogPolicy`:

```php
namespace App\Policies;

use App\Models\System\UserActivityLog;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserActivityLogPolicy
{
    use HandlesAuthorization;

    /**
     * Membuka halaman daftar aktivitas pengguna.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN') || 
               $user->can('audit.user_activity') ||
               $user->highestRoleLevel() >= 4;
    }

    /**
     * Membuka modal detail aktivitas tertentu.
     */
    public function view(User $user, UserActivityLog $log): bool
    {
        if ($user->hasRole('SUPER-ADMIN') || $user->highestRoleLevel() >= 5) {
            return true;
        }

        // Jika peran Camat/Lurah, hanya boleh melihat aktivitas staf di wilayahnya
        if (! empty($user->kecamatan_id) && $log->actor_unit_id == $user->kecamatan_id) {
            return true;
        }

        return false;
    }

    /**
     * Mengekspor data log aktivitas ke Excel / PDF.
     */
    public function export(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN') || $user->can('audit.export');
    }

    /**
     * Menghapus log: DILARANG KERAS untuk siapapun (Immutable).
     */
    public function delete(User $user, UserActivityLog $log): bool
    {
        return false; // Append-only, tidak ada hak hapus melalui UI!
    }
}
```

---

## 3. Row-Level Security Scoping (Pembatasan Wilayah)

Untuk pejabat tingkat kewilayahan (Camat dan Lurah):
- Jika Camat Bukit Raya membuka log aktivitas:
  Sistem secara otomatis menginjeksi scope query:
  ```php
  if ($user->hasRole('CAMAT') && ! empty($user->kecamatan_id)) {
      $query->where('actor_unit_id', $user->kecamatan_id)
            ->where('actor_unit_type', 'KECAMATAN');
  }
  ```
- Pejabat kewilayahan tidak dapat mengintip aktivitas pejabat dari kecamatan lain, namun Super-Admin Kota Pekanbaru tetap memiliki pandangan global tanpa batas (*Full Oversight*).
