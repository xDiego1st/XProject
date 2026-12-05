<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\Backup\BackupCompleted;
use App\Jobs\Tracked\UploadBackupToCloudJob;
use App\Models\CloudStorageConnection;
use App\Models\CloudStorageUpload;
use App\Platform\System\Backup\Backup;
use Illuminate\Support\Facades\Schema;

class TriggerCloudUploadListener
{
    /**
     * Handle the event.
     */
    public function handle(BackupCompleted $event): void
    {
        if (! Schema::hasTable('cloud_storage_connections') || ! Schema::hasTable('cloud_storage_uploads')) {
            return;
        }

        $backup = Backup::find($event->backupLogId);
        if (! $backup || $backup->status !== 'completed') {
            return;
        }

        // Find active default cloud storage connections
        $connections = CloudStorageConnection::query()
            ->where('is_active', true)
            ->where('is_default', true)
            ->get();

        foreach ($connections as $connection) {
            $credentials = is_array($connection->credentials_encrypted) ? $connection->credentials_encrypted : [];
            $settings = $connection->upload_settings;
            $autoUpload = $settings['upload_policy']['auto_upload']
                ?? ($credentials['auto_upload'] ?? false);

            if (! (bool) $autoUpload) {
                continue;
            }

            $remotePath = trim((string) ($connection->root_folder ?? 'backups'), '/').'/'.$backup->filename;

            $upload = CloudStorageUpload::create([
                'connection_id' => $connection->id,
                'subject_type' => Backup::class,
                'subject_id' => (string) $backup->id,
                'local_path' => $backup->path,
                'remote_path' => $remotePath,
                'size_bytes' => (int) $backup->size_bytes,
                'sha256_checksum' => $backup->sha256_checksum,
                'status' => 'pending',
            ]);

            UploadBackupToCloudJob::dispatch($upload->id, $backup->id, $connection->id)->onQueue('backups');
        }
    }
}
