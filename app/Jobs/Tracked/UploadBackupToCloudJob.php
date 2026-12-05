<?php

declare(strict_types=1);

namespace App\Jobs\Tracked;

use App\Models\CloudStorageConnection;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Storage\CloudStorageManager;
use App\Platform\System\Backup\Backup;
use App\Platform\System\Backup\BackupService;
use App\Platform\TaskQueue\AbortIfTaskCancelled;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class UploadBackupToCloudJob extends TrackedJob
{
    public int $tries = 3;

    public int $timeout = 3600;

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [60, 180, 300];
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public int|string $uploadId,
        public int|string $backupId = 0,
        public int|string $connectionId = 0,
        string $token = '',
        array $meta = []
    ) {
        parent::__construct($token, $meta);
    }

    public function handle(mixed $manager = null, ?BackupService $backupService = null): void
    {
        $resolvedManager = $manager instanceof CloudStorageManager
            ? $manager
            : app(CloudStorageManager::class);
        $resolvedBackupService = $backupService instanceof BackupService
            ? $backupService
            : app(BackupService::class);

        $uploadRow = Schema::hasTable('cloud_storage_uploads')
            ? DB::table('cloud_storage_uploads')->where('id', $this->uploadId)->first()
            : null;

        if ($uploadRow && ($uploadRow->status ?? null) === 'completed') {
            return;
        }

        $resolvedBackupId = $this->backupId ?: ($uploadRow->subject_id ?? 0);
        $resolvedConnectionId = $this->connectionId ?: ($uploadRow->connection_id ?? 0);

        $backup = $resolvedBackupId ? Backup::find($resolvedBackupId) : null;
        $connection = $resolvedConnectionId ? CloudStorageConnection::find($resolvedConnectionId) : null;

        if ($this->token !== '') {
            $this->progressInit($this->token, 3);
        }

        $this->updateUploadStatus('uploading');

        try {
            if (! $backup) {
                throw new RuntimeException("Rekaman backup #{$resolvedBackupId} tidak ditemukan.");
            }

            if ($backup->status !== 'completed') {
                throw new RuntimeException("Backup #{$backup->id} belum selesai (status: {$backup->status}).");
            }

            $diskName = $resolvedBackupService->resolveBackupDisk($backup->disk);
            $disk = Storage::disk($diskName);

            if (! $backup->path || ! $disk->exists($backup->path)) {
                throw new RuntimeException("File arsip backup sumber tidak ditemukan: [{$diskName}://{$backup->path}].");
            }

            $sizeBytes = (int) $disk->size($backup->path);
            if ($sizeBytes <= 0) {
                throw new RuntimeException("File arsip backup sumber kosong (0 byte): [{$diskName}://{$backup->path}].");
            }

            $localFilePath = $disk->path($backup->path);
            if (! is_file($localFilePath) || ! is_readable($localFilePath)) {
                throw new RuntimeException("File arsip backup sumber tidak dapat dibaca: [{$localFilePath}].");
            }

            $integrity = $resolvedBackupService->verifyBackupIntegrity($backup);
            if (! $integrity['valid']) {
                throw new RuntimeException('Verifikasi checksum SHA-256 gagal sebelum unggah cloud: '.$integrity['message']);
            }

            if ($this->token !== '') {
                $this->checkCancelled();
                $this->progressTick($this->token, 1, 'Arsip terverifikasi, mengunggah ke cloud storage...');
            }

            if (! $connection || ! $connection->is_active) {
                throw new RuntimeException("Koneksi Cloud Storage #{$resolvedConnectionId} tidak ditemukan atau tidak aktif.");
            }

            $remotePath = trim((string) ($connection->root_folder ?? 'backups'), '/').'/'.$backup->filename;
            $provider = $resolvedManager->driver($connection);

            $options = [
                'mime_type' => 'application/zip',
            ];
            if ($connection->root_folder) {
                $options['folder_id'] = $connection->root_folder;
            }

            $stream = $disk->readStream($backup->path);
            if (! is_resource($stream)) {
                throw new RuntimeException("Gagal membuka stream file backup [{$backup->path}].");
            }

            try {
                $uploaded = $provider->upload($remotePath, $stream, $options);
                if (! $uploaded) {
                    throw new RuntimeException("Provider penyimpanan [{$connection->driver}] mengembalikan status gagal saat unggah.");
                }
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            if ($this->token !== '') {
                $this->progressTick($this->token, 1, 'Menyimpan metadata unggahan...');
            }

            if (Schema::hasTable('cloud_storage_uploads') && $uploadRow) {
                DB::table('cloud_storage_uploads')
                    ->where('id', $this->uploadId)
                    ->update([
                        'local_path' => $backup->path,
                        'remote_path' => $remotePath,
                        'size_bytes' => $sizeBytes,
                        'sha256_checksum' => $integrity['actual'],
                        'status' => 'completed',
                        'error_message' => null,
                        'completed_at' => now(),
                        'updated_at' => now(),
                    ]);
            }

            $backup->update([
                'cloud_connection_id' => $connection->id,
                'cloud_upload_status' => 'completed',
            ]);

            $resolvedBackupService->log($backup, 'info', "Unggah cloud ke [{$connection->name}] selesai ({$remotePath}).");

            try {
                UnifiedAuditLogger::record(
                    stream: SystemAuditLog::STREAM_SYSTEM,
                    action: 'backup.cloud_upload_completed',
                    subject: $backup,
                    metadata: [
                        'connection_id' => $connection->id,
                        'driver' => $connection->driver,
                        'remote_path' => $remotePath,
                        'size_bytes' => $sizeBytes,
                        'sha256_checksum' => $integrity['actual'],
                    ],
                    module: 'backup_center',
                    status: 'success',
                    severity: 'info',
                );
            } catch (Throwable) {
            }

            if ($this->token !== '') {
                $this->progressDone($this->token, "Backup #{$backup->id} berhasil diunggah ke {$connection->name}.");
            }
        } catch (AbortIfTaskCancelled $e) {
            $this->updateUploadStatus('cancelled', $e->getMessage());

            throw $e;
        } catch (Throwable $e) {
            $this->updateUploadStatus('failed', $e->getMessage());

            if ($backup) {
                $backup->update(['cloud_upload_status' => 'failed']);
                $resolvedBackupService->log($backup, 'error', 'Unggah cloud gagal: '.$e->getMessage());
            }

            Log::error('UploadBackupToCloudJob failed', [
                'upload_id' => $this->uploadId,
                'backup_id' => $resolvedBackupId,
                'connection_id' => $resolvedConnectionId,
                'error' => $e->getMessage(),
            ]);

            if ($this->token !== '') {
                $this->progressFail($this->token, $e->getMessage());
            }

            throw $e;
        }
    }

    protected function updateUploadStatus(string $status, ?string $errorMessage = null): void
    {
        if (! Schema::hasTable('cloud_storage_uploads') || ! $this->uploadId) {
            return;
        }

        $payload = [
            'status' => $status,
            'updated_at' => now(),
        ];

        if ($errorMessage !== null) {
            $payload['error_message'] = $errorMessage;
        }

        DB::table('cloud_storage_uploads')
            ->where('id', $this->uploadId)
            ->update($payload);
    }
}
