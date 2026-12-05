<?php

declare(strict_types=1);

namespace App\Jobs\CloudStorage;

use App\Models\CloudStorageConnection;
use App\Models\CloudStorageUpload;
use App\Platform\Storage\CloudStorageManager as PlatformCloudStorageManager;
use App\Platform\System\Backup\Backup;
use App\Platform\System\Backup\BackupService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class UploadBackupToCloudJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $timeout = 3600;

    protected string $uploadId;

    public function __construct(string|int $uploadId)
    {
        $this->uploadId = (string) $uploadId;
    }

    public function handle(PlatformCloudStorageManager $manager, BackupService $backupService): void
    {
        $upload = CloudStorageUpload::find($this->uploadId);

        if (! $upload || $upload->status === 'completed') {
            return;
        }

        $upload->update([
            'status' => 'uploading',
            'error_message' => null,
        ]);

        try {
            $connection = $upload->connection;
            if (! $connection instanceof CloudStorageConnection || ! $connection->is_active) {
                throw new RuntimeException('Koneksi Cloud Storage tidak ditemukan atau tidak aktif.');
            }

            $localFilePath = $this->resolveRealBackupPath($upload, $backupService);

            if (! is_file($localFilePath) || ! is_readable($localFilePath) || (int) filesize($localFilePath) <= 0) {
                throw new RuntimeException("File arsip backup sumber hilang, kosong, atau tidak dapat dibaca: [{$localFilePath}].");
            }

            $sizeBytes = (int) filesize($localFilePath);
            $sha256 = hash_file('sha256', $localFilePath) ?: null;
            $remoteName = $upload->remote_path ?: basename($localFilePath);

            $provider = $manager->driver($connection);
            $stream = fopen($localFilePath, 'rb');
            if (! is_resource($stream)) {
                throw new RuntimeException("Gagal membuka stream file backup: [{$localFilePath}].");
            }

            $options = [
                'mime_type' => 'application/zip',
            ];
            if ($connection->root_folder) {
                $options['folder_id'] = $connection->root_folder;
            }

            try {
                $uploaded = $provider->upload($remoteName, $stream, $options);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            if (! $uploaded) {
                throw new RuntimeException('Provider penyimpanan mengembalikan status gagal saat unggah.');
            }

            $upload->update([
                'status' => 'completed',
                'remote_path' => $remoteName,
                'size_bytes' => $sizeBytes,
                'sha256_checksum' => $sha256,
                'completed_at' => now(),
                'error_message' => null,
            ]);
        } catch (Throwable $e) {
            $upload->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            Log::error('Cloud upload failed', ['upload_id' => $upload->id, 'error' => $e->getMessage()]);

            throw $e;
        }
    }

    protected function resolveRealBackupPath(CloudStorageUpload $upload, BackupService $backupService): string
    {
        if (! empty($upload->local_path)) {
            $disk = Storage::disk($backupService->resolveBackupDisk());
            if ($disk->exists((string) $upload->local_path)) {
                return $disk->path((string) $upload->local_path);
            }
        }

        if (! empty($upload->subject_id)) {
            $backup = Backup::find($upload->subject_id);
            if ($backup && $backup->path) {
                $disk = Storage::disk($backupService->resolveBackupDisk($backup->disk));
                if ($disk->exists($backup->path)) {
                    return $disk->path($backup->path);
                }
            }
        }

        throw new RuntimeException('Source backup archive path tidak ditemukan atau tidak valid.');
    }
}
