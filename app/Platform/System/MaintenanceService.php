<?php

declare(strict_types=1);

namespace App\Platform\System;

use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Iam\SudoModeService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * FR-SYS-002 / NFR-SEC-009: Hardened maintenance & cache service.
 * Requires 10-minute server-side SudoModeService verification and returns
 * a cryptographic bypass URL BEFORE calling `artisan down`.
 */
class MaintenanceService
{
    public function __construct(
        protected SudoModeService $sudoMode,
        protected LogTailViewerService $logViewer,
    ) {}

    /**
     * Clear application cache.
     *
     * @return array{status: bool, message: string}
     */
    public function clearAppCache(): array
    {
        try {
            Artisan::call('cache:clear');
            $this->audit('system.cache.clear', ['type' => 'app']);

            return ['status' => true, 'message' => 'Application cache cleared successfully.'];
        } catch (\Throwable $e) {
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Clear route cache.
     *
     * @return array{status: bool, message: string}
     */
    public function clearRouteCache(): array
    {
        try {
            Artisan::call('route:clear');
            $this->audit('system.cache.clear', ['type' => 'route']);

            return ['status' => true, 'message' => 'Route cache cleared successfully.'];
        } catch (\Throwable $e) {
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Clear config cache.
     *
     * @return array{status: bool, message: string}
     */
    public function clearConfigCache(): array
    {
        try {
            Artisan::call('config:clear');
            $this->audit('system.cache.clear', ['type' => 'config']);

            return ['status' => true, 'message' => 'Configuration cache cleared successfully.'];
        } catch (\Throwable $e) {
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Clear view cache.
     *
     * @return array{status: bool, message: string}
     */
    public function clearViewCache(): array
    {
        try {
            Artisan::call('view:clear');
            $this->audit('system.cache.clear', ['type' => 'view']);

            return ['status' => true, 'message' => 'Compiled views cleared successfully.'];
        } catch (\Throwable $e) {
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Clear all standard framework caches.
     *
     * @return array{status: bool, message: string}
     */
    public function clearAllCaches(): array
    {
        try {
            Artisan::call('cache:clear');
            Artisan::call('config:clear');
            Artisan::call('route:clear');
            Artisan::call('view:clear');
            $this->audit('system.cache.clear', ['type' => 'all']);

            return ['status' => true, 'message' => 'Semua cache sistem telah dibersihkan.'];
        } catch (\Throwable $e) {
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Read tail of a log file safely via LogTailViewerService (path-confined & masked).
     */
    public function readLogFile(string $filename = 'laravel.log', int $lines = 100): string
    {
        return $this->logViewer->readTailContent($filename, $lines);
    }

    /**
     * Clear a specific .log file safely within storage/logs.
     *
     * @return array{status: bool, message: string}
     */
    public function clearLogFile(string $filename = 'laravel.log'): array
    {
        try {
            $path = $this->logViewer->resolveSafeLogPath($filename);
            File::put($path, '');
            $this->audit('system.log.cleared', ['filename' => basename($path)]);

            return ['status' => true, 'message' => 'Log file cleared successfully.'];
        } catch (\Throwable $e) {
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Generate a cryptographic bypass secret, prepare full bypass URL, audit, and put app into maintenance mode.
     *
     * @return array{status: bool, message: string, secret?: string, bypass_url?: string}
     *
     * @throws AuthorizationException
     */
    public function enableMaintenanceMode(?string $secret = null, string $message = ''): array
    {
        $this->sudoMode->requireActive('Konfirmasi password (sudo mode 10 menit) diperlukan sebelum mengaktifkan Maintenance Mode.');

        $resolvedSecret = $this->resolveBypassSecret($secret);
        $bypassUrl = url('/'.$resolvedSecret);

        // Audit BEFORE calling `down` so the event and bypass URL metadata (masked secret) are recorded
        $this->audit('system.maintenance.enabled', [
            'message' => Str::limit(trim($message), 200),
            'bypass_url_ready' => true,
        ]);

        try {
            Artisan::call('down', [
                '--secret' => $resolvedSecret,
                '--render' => 'errors::503',
            ]);

            return [
                'status' => true,
                'secret' => $resolvedSecret,
                'bypass_url' => $bypassUrl,
                'message' => 'Application is now in maintenance mode.',
            ];
        } catch (\Throwable $e) {
            return [
                'status' => false,
                'secret' => $resolvedSecret,
                'bypass_url' => $bypassUrl,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Bring application out of maintenance mode.
     *
     * @return array{status: bool, message: string}
     */
    public function disableMaintenanceMode(): array
    {
        try {
            Artisan::call('up');
            $this->audit('system.maintenance.disabled');

            return ['status' => true, 'message' => 'Application is now live.'];
        } catch (\Throwable $e) {
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Signal queue workers to restart gracefully.
     *
     * @return array{status: bool, message: string}
     */
    public function restartQueue(): array
    {
        try {
            Artisan::call('queue:restart');
            $this->audit('system.queue.restart');

            return ['status' => true, 'message' => 'Queue workers telah diperintahkan untuk restart.'];
        } catch (\Throwable $e) {
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Generate a cryptographically secure URL-safe bypass secret.
     */
    public function generateBypassSecret(): string
    {
        return bin2hex(random_bytes(24));
    }

    private function resolveBypassSecret(?string $customSecret): string
    {
        $candidate = trim((string) $customSecret);
        if ($candidate === '') {
            return $this->generateBypassSecret();
        }

        // Allow only URL-safe characters [A-Za-z0-9_-], minimum 12 chars; otherwise generate cryptographic secret
        $sanitized = preg_replace('/[^A-Za-z0-9_-]/', '', $candidate) ?? '';
        if (strlen($sanitized) < 12) {
            return $this->generateBypassSecret();
        }

        return $sanitized;
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function audit(string $action, array $metadata = []): void
    {
        try {
            if (! Schema::hasTable('system_audit_logs')) {
                return;
            }

            UnifiedAuditLogger::record(
                stream: SystemAuditLog::STREAM_SYSTEM,
                action: $action,
                subject: null,
                oldValues: null,
                newValues: null,
                metadata: $metadata,
                module: 'system_maintenance',
                status: 'success',
                severity: str_contains($action, 'maintenance') ? 'warning' : 'info',
            );
        } catch (\Throwable) {
            // Never break maintenance control flow if audit table is unavailable
        }
    }
}
