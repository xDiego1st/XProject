# Integration Specifications & Auth Deduplication

> **Modul**: Unified Audit & User Activity Management  
> **Integrasi**: Fortify, Eloquent Auditable, IAM Center, Security Center  

---

## 1. Deduplikasi & Konsolidasi Pipeline Autentikasi

### 1.1 Masalah Kode Eksisting pada `app/Providers/AppServiceProvider.php`
Dalam audit ditemukan bahwa baris 105–168 dan baris 200–263 mendaftarkan `Event::listen(Login::class)` dan `Event::listen(Failed::class)` sebanyak **dua kali dalam berkas yang sama**.

### 1.2 Solusi Refactoring yang Wajib Dilakukan:
1. **Hapus seluruh blok listener ganda di `AppServiceProvider.php`**.
2. **Pindahkan penanganan event autentikasi secara bersih ke `app/Providers/EventServiceProvider.php`**:

```php
// app/Providers/EventServiceProvider.php
protected $listen = [
    \Illuminate\Auth\Events\Login::class => [
        \App\Listeners\Security\RecordUnifiedLoginHistory::class,
    ],
    \Illuminate\Auth\Events\Failed::class => [
        \App\Listeners\Security\RecordUnifiedFailedLogin::class,
    ],
    \Illuminate\Auth\Events\Logout::class => [
        \App\Listeners\Security\RecordUnifiedLogout::class,
    ],
];
```

---

## 2. Listener Terkonsolidasi: `RecordUnifiedLoginHistory`

```php
namespace App\Listeners\Security;

use App\Models\Iam\IamLoginHistory;
use App\Services\System\UserActivityLogger;
use Illuminate\Auth\Events\Login;

class RecordUnifiedLoginHistory
{
    public function handle(Login $event): void
    {
        $user = $event->user;
        $req = request();

        // 1. Simpan Single Record ke iam_login_history
        IamLoginHistory::create([
            'user_id' => $user?->id,
            'email' => $user?->email,
            'status' => 'success',
            'failure_reason' => null,
            'ip_address' => $req?->ip() ?? '127.0.0.1',
            'user_agent' => $req?->userAgent(),
            'device_type' => \App\Support\PatenSecurityHelper::detectDeviceType($req?->userAgent()),
            'browser' => \App\Support\PatenSecurityHelper::detectBrowser($req?->userAgent()),
            'os' => \App\Support\PatenSecurityHelper::detectOs($req?->userAgent()),
            'location_country' => 'Indonesia',
            'location_city' => 'Pekanbaru',
            'session_id' => session()->getId(),
            'metadata' => [
                'auth_guard' => $event->guard ?? 'web',
                'remember' => $event->remember ?? false,
            ],
            'created_at' => now(),
        ]);

        // 2. Catat ke User Activity Log secara asinkron
        UserActivityLogger::log(
            module: 'auth',
            category: 'AUTHENTICATION',
            action: 'LOGIN',
            description: "Pengguna {$user->name} ({$user->email}) berhasil masuk ke sistem.",
            status: 'SUCCESS',
            riskLevel: 'LOW'
        );

        // 3. Catatan: JANGAN membuat record di security_events untuk login normal!
    }
}
```

---

## 3. Integrasi dengan Trait `Auditable` (Model Database Changes)

Pada `app/Traits/Auditable.php`, sematkan `correlation_id` pada saat mendispatch `ProcessAuditLogJob`:

```php
dispatch(new ProcessAuditLogJob([
    'correlation_id' => app()->bound('audit.correlation_id') ? app('audit.correlation_id') : null,
    'user_id' => $user?->id,
    'actor_name' => $user?->name ?? 'System',
    'actor_role' => $actorRole,
    'event_type' => $action,
    'auditable_type' => get_class($this),
    'auditable_id' => $this->id,
    'old_payload' => empty($oldValues) ? null : $oldValues,
    'new_payload' => empty($newValues) ? null : $newValues,
    'changed_columns' => empty($changedColumns) ? null : $changedColumns,
    'ip_address' => $request?->ip(),
    'user_agent' => $request?->userAgent(),
    'request_url' => $request?->fullUrl(),
]));
```

---

## 4. Integrasi dengan `DashboardService`

Gantikan pemanggilan tabel mati `audit_logs` dengan query terpadu:

```php
// app/Services/DashboardService.php
use App\Models\System\UserActivityLog;
use App\Models\System\AdvancedAuditLog;

// Menggantikan AuditLog::count()
$totalAudits = UserActivityLog::count() + AdvancedAuditLog::count();

// Menggantikan 6 Event Operasional Terkini Berbasis AuditLog lama
public function getRecentAuditEvents(): \Illuminate\Support\Collection
{
    return UserActivityLog::with('user')
        ->latest('created_at')
        ->take(6)
        ->get();
}
```
Metrik dasbor admin seketika menjadi hidup dan menyajikan data operasional real-time!
