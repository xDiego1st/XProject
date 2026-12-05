<?php

declare(strict_types=1);

namespace App\Platform\System\Backup;

use App\Events\Backup\BackupCompleted;
use App\Models\CloudStorageConnection;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\TaskQueue\AnomalyAlertService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Backup\Config\Config as SpatieBackupConfig;
use Spatie\Backup\Tasks\Backup\BackupJobFactory;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BackupService
{
    public function resolveBackupDisk(?string $preferredDisk = null): string
    {
        $candidate = $preferredDisk ?: (string) config('backup.backup.destination.disks.0', config('platform.storage.private_disk', 'local'));
        if ($candidate !== '' && config("filesystems.disks.{$candidate}") !== null) {
            return $candidate;
        }

        return 'local';
    }

    public function createDatabaseBackup(
        string $strategy = 'manual',
        ?int $createdBy = null,
        string $backupType = 'database'
    ): Backup {
        $allowedTypes = ['database', 'media', 'full'];
        $resolvedType = in_array($backupType, $allowedTypes, true) ? $backupType : 'database';

        $disk = $this->resolveBackupDisk();
        $appPrefix = (string) config('backup.backup.name', 'backups');
        $filename = $resolvedType.'_backup_'.date('Ymd_His').'_'.Str::lower(Str::random(6)).'.zip';
        $path = trim($appPrefix, '/').'/'.$filename;

        $isEncrypted = ! empty(config('backup.backup.password'));

        $backup = Backup::create([
            'backup_type' => $resolvedType,
            'strategy' => $strategy,
            'filename' => $filename,
            'path' => $path,
            'disk' => $disk,
            'status' => 'pending',
            'is_encrypted' => $isEncrypted,
            'created_by' => $createdBy,
            'retention_until' => now()->addDays(30),
        ]);

        $this->audit('backup.created_record', $backup, 'info', 'success', [
            'backup_type' => $resolvedType,
            'strategy' => $strategy,
            'disk' => $disk,
        ]);

        return $backup;
    }

    public function executeDatabaseBackup(Backup $backup): Backup
    {
        $backup->update([
            'status' => 'running',
            'started_at' => now(),
            'error_message' => null,
        ]);

        try {
            $diskName = $this->resolveBackupDisk($backup->disk);
            $destinationDir = trim(dirname((string) $backup->path), './');
            if ($destinationDir === '' || $destinationDir === '.') {
                $destinationDir = (string) config('backup.backup.name', 'backups');
            }
            $filename = basename((string) $backup->path);
            if (! str_ends_with(strtolower($filename), '.zip')) {
                $filename .= '.zip';
            }

            $rawConfig = config('backup');
            $rawConfig['backup']['destination']['disks'] = [$diskName];

            $spatieConfig = SpatieBackupConfig::fromArray($rawConfig);
            app()->instance(SpatieBackupConfig::class, $spatieConfig);
            $backupJob = BackupJobFactory::createFromConfig($spatieConfig)
                ->disableSignals()
                ->onlyBackupTo($diskName)
                ->setDestinationPath($destinationDir)
                ->setFilename($filename);

            if ($backup->backup_type === 'database') {
                $backupJob->dontBackupFilesystem();
            } elseif ($backup->backup_type === 'media') {
                $backupJob->dontBackupDatabases();
            }

            $backupJob->run();

            $storedPath = $destinationDir.'/'.$filename;
            $disk = Storage::disk($diskName);

            if (! $disk->exists($storedPath)) {
                throw new RuntimeException("Arsip backup [{$storedPath}] tidak ditemukan di disk [{$diskName}] setelah Spatie BackupJob selesai.");
            }

            $sizeBytes = (int) $disk->size($storedPath);
            if ($sizeBytes <= 0) {
                throw new RuntimeException("Ukuran arsip backup [{$storedPath}] tidak valid ({$sizeBytes} bytes).");
            }

            $sha256 = $this->computeStreamSha256($diskName, $storedPath);
            $isEncrypted = ! empty($rawConfig['backup']['password']) && $rawConfig['backup']['encryption'] !== null;
            $durationSeconds = $backup->started_at ? (int) abs(now()->diffInSeconds($backup->started_at)) : 0;

            $backup->update([
                'disk' => $diskName,
                'path' => $storedPath,
                'filename' => $filename,
                'status' => 'completed',
                'completed_at' => now(),
                'size_bytes' => $sizeBytes,
                'size_human' => $this->formatBytes($sizeBytes),
                'sha256_checksum' => $sha256,
                'is_encrypted' => $isEncrypted,
                'duration_seconds' => $durationSeconds,
                'metadata' => array_merge($backup->metadata ?? [], [
                    'engine' => 'spatie/laravel-backup',
                    'encryption' => $isEncrypted ? 'AES-256' : 'none',
                ]),
            ]);

            $this->log($backup, 'info', "Backup selesai: {$filename} ({$this->formatBytes($sizeBytes)}), SHA-256: {$sha256}");
            $this->audit('backup.completed', $backup, 'info', 'success', [
                'size_bytes' => $sizeBytes,
                'sha256_checksum' => $sha256,
                'is_encrypted' => $isEncrypted,
                'duration_seconds' => $durationSeconds,
            ]);

            if (Schema::hasTable('cloud_storage_connections')) {
                event(new BackupCompleted((int) $backup->id));
            }

            return $backup->fresh() ?? $backup;
        } catch (Throwable $e) {
            $backup->update([
                'status' => 'failed',
                'completed_at' => now(),
                'error_message' => $e->getMessage(),
            ]);

            $this->log($backup, 'error', 'Backup failed: '.$e->getMessage());
            $this->audit('backup.failed', $backup, 'error', 'failed', [
                'error' => $e->getMessage(),
            ]);

            try {
                app(AnomalyAlertService::class)->alertSuperAdmins(
                    fingerprint: "backup_failed:{$backup->backup_type}:{$backup->strategy}",
                    title: "Backup Sistem Gagal (#{$backup->id})",
                    message: "Eksekusi backup [{$backup->filename}] ({$backup->backup_type}/{$backup->strategy}) gagal: {$e->getMessage()}",
                    context: [
                        'backup_id' => $backup->id,
                        'filename' => $backup->filename,
                        'backup_type' => $backup->backup_type,
                        'strategy' => $backup->strategy,
                        'error' => $e->getMessage(),
                    ],
                    cooldownSeconds: AnomalyAlertService::DEFAULT_COOLDOWN_SECONDS,
                    category: 'backup_failure',
                    actionUrl: '/system/backup-center',
                );
            } catch (Throwable) {
            }

            throw $e;
        }
    }

    /**
     * Verify archive existence, size > 0, and SHA-256 integrity.
     *
     * @return array{valid: bool, expected: ?string, actual: ?string, size_bytes: int, message: string}
     */
    public function verifyBackupIntegrity(Backup $backup): array
    {
        $diskName = $this->resolveBackupDisk($backup->disk);
        $disk = Storage::disk($diskName);

        if (! $backup->path || ! $disk->exists($backup->path)) {
            $this->audit('backup.checksum_verify', $backup, 'warning', 'failed', ['reason' => 'missing_file']);

            return [
                'valid' => false,
                'expected' => $backup->sha256_checksum,
                'actual' => null,
                'size_bytes' => 0,
                'message' => 'File arsip backup tidak ditemukan di storage.',
            ];
        }

        $sizeBytes = (int) $disk->size($backup->path);
        if ($sizeBytes <= 0) {
            $this->audit('backup.checksum_verify', $backup, 'warning', 'failed', ['reason' => 'empty_archive']);

            return [
                'valid' => false,
                'expected' => $backup->sha256_checksum,
                'actual' => null,
                'size_bytes' => $sizeBytes,
                'message' => 'Ukuran file arsip backup adalah 0 byte (korup).',
            ];
        }

        $actualHash = $this->computeStreamSha256($diskName, $backup->path);
        $expectedHash = $backup->sha256_checksum;

        if (! $expectedHash || ! hash_equals($expectedHash, $actualHash)) {
            $this->audit('backup.checksum_verify', $backup, 'error', 'failed', [
                'expected' => $expectedHash,
                'actual' => $actualHash,
            ]);

            return [
                'valid' => false,
                'expected' => $expectedHash,
                'actual' => $actualHash,
                'size_bytes' => $sizeBytes,
                'message' => $expectedHash
                    ? 'Checksum SHA-256 TIDAK COCOK! Arsip kemungkinan telah dimodifikasi atau korup.'
                    : 'Checksum SHA-256 belum tercatat pada metadata backup.',
            ];
        }

        $this->audit('backup.checksum_verify', $backup, 'info', 'success', [
            'sha256' => $actualHash,
            'size_bytes' => $sizeBytes,
        ]);

        return [
            'valid' => true,
            'expected' => $expectedHash,
            'actual' => $actualHash,
            'size_bytes' => $sizeBytes,
            'message' => 'Integritas arsip terverifikasi: SHA-256 cocok ('.$this->formatBytes($sizeBytes).').',
        ];
    }

    public function downloadResponse(Backup $backup): StreamedResponse
    {
        $diskName = $this->resolveBackupDisk($backup->disk);
        $disk = Storage::disk($diskName);

        if (! $backup->path || ! $disk->exists($backup->path)) {
            throw new RuntimeException('File arsip backup tidak ditemukan untuk diunduh.');
        }

        if ((int) $disk->size($backup->path) <= 0) {
            throw new RuntimeException('Arsip backup kosong dan tidak dapat diunduh.');
        }

        $this->audit('backup.downloaded', $backup, 'info', 'success', [
            'filename' => $backup->filename,
            'disk' => $diskName,
        ]);

        return $disk->download($backup->path, $backup->filename, [
            'Content-Type' => 'application/zip',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * DEC-11: Web UI restore is disabled; restore is strictly CLI-only via platform:backup-restore.
     */
    public function restore(Backup $backup): void
    {
        if (! app()->runningInConsole()) {
            throw new RuntimeException('Restore database via Web UI dinonaktifkan (DEC-11). Jalankan perintah CLI: php artisan platform:backup-restore '.$backup->id);
        }

        $verification = $this->verifyBackupIntegrity($backup);
        if (! $verification['valid']) {
            throw new RuntimeException($verification['message']);
        }
    }

    public function delete(Backup $backup): void
    {
        $diskName = $this->resolveBackupDisk($backup->disk);
        if ($backup->path && Storage::disk($diskName)->exists($backup->path)) {
            Storage::disk($diskName)->delete($backup->path);
        }

        $this->audit('backup.deleted', $backup, 'warning', 'success', [
            'filename' => $backup->filename,
            'path' => $backup->path,
        ]);

        $backup->delete();
    }

    /**
     * Save/update a cloud backup connection (SudoMode enforced by caller).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function saveCloudConnection(array $attributes, ?int $connectionId = null, ?User $actor = null): CloudStorageConnection
    {
        $driver = (string) ($attributes['driver'] ?? 'local');
        $credentials = $attributes['credentials'] ?? [];

        $existing = $connectionId ? CloudStorageConnection::find($connectionId) : null;
        if ($existing && is_array($existing->credentials_encrypted)) {
            // Preserve existing secret fields if omitted/empty on edit
            foreach ($existing->credentials_encrypted as $k => $v) {
                if (! isset($credentials[$k]) || $credentials[$k] === '') {
                    $credentials[$k] = $v;
                }
            }
        }

        $payload = [
            'name' => (string) ($attributes['name'] ?? 'Cloud Backup Connection'),
            'driver' => $driver,
            'is_default' => (bool) ($attributes['is_default'] ?? false),
            'is_active' => (bool) ($attributes['is_active'] ?? true),
            'root_folder' => $attributes['root_folder'] ?? null,
            'credentials_encrypted' => $credentials,
            'updated_by' => $actor?->id,
        ];

        if ($payload['is_default']) {
            CloudStorageConnection::query()->update(['is_default' => false]);
        }

        if ($existing) {
            $existing->update($payload);
            $connection = $existing->fresh() ?? $existing;
        } else {
            $payload['created_by'] = $actor?->id;
            $connection = CloudStorageConnection::create($payload);
        }

        $this->audit('backup.cloud_connection_saved', $connection, 'warning', 'success', [
            'driver' => $driver,
            'name' => $connection->name,
        ], $actor);

        return $connection;
    }

    /**
     * Single-pass SQL conditional aggregation for Backup statistics (NFR-PERF-002).
     *
     * @return array{total_backups: int, total_size: int, last_backup: ?Backup, failed_count: int, encrypted_count: int}
     */
    public function getStatistics(): array
    {
        $driver = Backup::query()->getConnection()->getDriverName();

        if ($driver === 'pgsql') {
            $row = Backup::query()
                ->selectRaw("
                    COUNT(*) FILTER (WHERE status = 'completed') AS total_backups,
                    COALESCE(SUM(size_bytes) FILTER (WHERE status = 'completed'), 0) AS total_size,
                    COUNT(*) FILTER (WHERE status = 'failed') AS failed_count,
                    COUNT(*) FILTER (WHERE status = 'completed' AND is_encrypted = true) AS encrypted_count
                ")
                ->first();
        } else {
            $row = Backup::query()
                ->selectRaw("
                    COUNT(CASE WHEN status = 'completed' THEN 1 END) AS total_backups,
                    COALESCE(SUM(CASE WHEN status = 'completed' THEN size_bytes ELSE 0 END), 0) AS total_size,
                    COUNT(CASE WHEN status = 'failed' THEN 1 END) AS failed_count,
                    COUNT(CASE WHEN status = 'completed' AND is_encrypted = 1 THEN 1 END) AS encrypted_count
                ")
                ->first();
        }

        $lastBackup = Backup::query()
            ->where('status', 'completed')
            ->latest('completed_at')
            ->first();

        return [
            'total_backups' => (int) ($row->total_backups ?? 0),
            'total_size' => (int) ($row->total_size ?? 0),
            'last_backup' => $lastBackup,
            'failed_count' => (int) ($row->failed_count ?? 0),
            'encrypted_count' => (int) ($row->encrypted_count ?? 0),
        ];
    }

    public function log(Backup $backup, string $level, string $message): void
    {
        if (Schema::hasTable('backup_logs')) {
            try {
                $backup->logs()->create([
                    'level' => $level,
                    'message' => $message,
                ]);
            } catch (Throwable) {
            }
        }

        if ($level === 'error') {
            Log::error("Backup [{$backup->id}]: {$message}");
        } else {
            Log::info("Backup [{$backup->id}]: {$message}");
        }
    }

    protected function computeStreamSha256(string $diskName, string $path): string
    {
        $stream = Storage::disk($diskName)->readStream($path);
        if (! is_resource($stream)) {
            throw new RuntimeException("Tidak dapat membuka stream arsip [{$path}] pada disk [{$diskName}].");
        }

        try {
            $ctx = hash_init('sha256');
            hash_update_stream($ctx, $stream);

            return hash_final($ctx);
        } finally {
            fclose($stream);
        }
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    protected function audit(
        string $action,
        mixed $subject,
        string $severity = 'info',
        string $status = 'success',
        array $metadata = [],
        ?User $actor = null
    ): void {
        try {
            UnifiedAuditLogger::record(
                stream: SystemAuditLog::STREAM_SYSTEM,
                action: $action,
                subject: $subject,
                metadata: $metadata,
                module: 'backup_center',
                status: $status,
                severity: $severity,
                actor: $actor,
            );
        } catch (Throwable) {
        }
    }

    private function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = $bytes > 0 ? floor(log($bytes) / log(1024)) : 0;
        $pow = (int) min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, $precision).' '.$units[$pow];
    }
}
