# Backend Technical Specifications

> **Modul**: Unified Audit & User Activity Management  
> **Framework**: Laravel 11 / PHP 8.5  

---

## 1. Data Transfer Object (DTO): `ActivityLogData`

Untuk memastikan type-safety pada PHP 8.5:

```php
namespace App\DTO\Audit;

readonly class ActivityLogData
{
    public function __construct(
        public string $module,
        public string $eventCategory,
        public string $action,
        public string $description,
        public ?int $userId = null,
        public ?string $actorName = null,
        public ?string $actorRole = null,
        public ?string $actorUnitType = null,
        public ?int $actorUnitId = null,
        public ?string $targetType = null,
        public ?int $targetId = null,
        public ?string $targetName = null,
        public ?string $status = 'SUCCESS',
        public ?string $riskLevel = 'LOW',
        public ?int $executionTimeMs = null,
        public array $metadata = [],
    ) {}

    public function toArray(): array
    {
        return [
            'correlation_id' => app()->bound('audit.correlation_id') 
                ? app('audit.correlation_id') 
                : (string) \Illuminate\Support\Str::uuid(),
            'session_id' => session()->getId(),
            'user_id' => $this->userId ?? auth()->id(),
            'actor_name' => $this->actorName ?? (auth()->check() ? auth()->user()->name : 'System'),
            'actor_role' => $this->actorRole ?? (auth()->check() ? (auth()->user()->getRoleNames()->first() ?? 'User') : 'System'),
            'actor_unit_type' => $this->actorUnitType ?? (auth()->user()?->kelurahan_id ? 'KELURAHAN' : (auth()->user()?->kecamatan_id ? 'KECAMATAN' : 'KOTA')),
            'actor_unit_id' => $this->actorUnitId ?? (auth()->user()?->kelurahan_id ?? auth()->user()?->kecamatan_id),
            'module' => $this->module,
            'event_category' => $this->eventCategory,
            'action' => $this->action,
            'description' => $this->description,
            'target_type' => $this->targetType,
            'target_id' => $this->targetId,
            'target_name' => $this->targetName,
            'ip_address' => request()?->ip() ?? '127.0.0.1',
            'user_agent' => request()?->userAgent(),
            'device_type' => self::detectDeviceType(request()?->userAgent()),
            'browser' => self::detectBrowser(request()?->userAgent()),
            'os' => self::detectOs(request()?->userAgent()),
            'request_url' => request()?->fullUrl(),
            'http_method' => request()?->method(),
            'status' => $this->status,
            'risk_level' => $this->riskLevel,
            'execution_time_ms' => $this->executionTimeMs,
            'metadata' => \App\Services\System\UserActivityLogger::sanitize($this->metadata),
            'created_at' => now(),
        ];
    }
}
```

---

## 2. Service Utama: `UserActivityLogger`

```php
namespace App\Services\System;

use App\DTO\Audit\ActivityLogData;
use App\Jobs\System\ProcessUserActivityLogJob;
use Illuminate\Database\Eloquent\Model;

class UserActivityLogger
{
    /**
     * Catat aktivitas pengguna secara asinkron via queue.
     */
    public static function log(
        string $module,
        string $category,
        string $action,
        string $description,
        ?Model $target = null,
        string $status = 'SUCCESS',
        string $riskLevel = 'LOW',
        array $metadata = []
    ): void {
        try {
            $dto = new ActivityLogData(
                module: $module,
                eventCategory: $category,
                action: $action,
                description: $description,
                targetType: $target ? class_basename($target) : null,
                targetId: $target?->getKey(),
                targetName: $target?->name ?? $target?->nomor_surat ?? null,
                status: $status,
                riskLevel: $riskLevel,
                metadata: $metadata
            );

            // Dispatch asinkronus ke queue khusus audit
            dispatch(new ProcessUserActivityLogJob($dto->toArray()))
                ->onQueue('audit-logs');
        } catch (\Throwable $e) {
            // Log ke file jika terjadi kegagalan tanpa menghentikan request pengguna
            \Illuminate\Support\Facades\Log::error('UserActivityLogger failed: ' . $e->getMessage());
        }
    }

    /**
     * Shortcut untuk aktivitas operasional e-Surat.
     */
    public static function logOperation(string $action, string $description, ?Model $target = null, array $metadata = []): void
    {
        self::log('e-surat', 'OPERATION', $action, $description, $target, 'SUCCESS', 'MEDIUM', $metadata);
    }

    /**
     * Shortcut untuk pencatatan ekspor data.
     */
    public static function logExport(string $format, int $rowCount, string $scope): void
    {
        self::log(
            module: 'system',
            category: 'DATA_EXPORT',
            action: 'EXPORT_' . strtoupper($format),
            description: "Pengguna mengekspor data rekapitulasi ({$rowCount} baris) ke format {$format}",
            status: 'SUCCESS',
            riskLevel: 'HIGH',
            metadata: ['format' => $format, 'row_count' => $rowCount, 'scope' => $scope]
        );
    }
}
```

---

## 3. Middleware: `CorrelationContextMiddleware`

```php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CorrelationContextMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $correlationId = $request->header('X-Correlation-ID') ?: (string) Str::uuid();

        // Bind ke container
        app()->instance('audit.correlation_id', $correlationId);

        $response = $next($request);

        // Sematkan ke response header
        $response->headers->set('X-Correlation-ID', $correlationId);

        return $response;
    }
}
```
