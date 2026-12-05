<?php

declare(strict_types=1);

namespace App\Platform\Audit;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class AuditArchiveService
{
    /**
     * Archive audit rows older than retention days outside the active monthly partition
     * into an encrypted .jsonl.gz archive with a SHA-256 manifest on the private disk,
     * then prune archived rows safely.
     *
     * @return array{
     *     archived_count: int,
     *     disk: string|null,
     *     archive_path: string|null,
     *     manifest_path: string|null,
     *     sha256: string|null,
     *     retention_days: int
     * }
     */
    public function archive(?int $retentionDays = null): array
    {
        $days = max(1, $retentionDays ?? (int) config('platform.audit.retention_days', 180));

        if (! Schema::hasTable('system_audit_logs')) {
            return [
                'archived_count' => 0,
                'disk' => null,
                'archive_path' => null,
                'manifest_path' => null,
                'sha256' => null,
                'retention_days' => $days,
            ];
        }

        $cutoff = now()->subDays($days);
        $activePartition = now()->format('Y-m');

        $baseQuery = SystemAuditLog::query()
            ->where('occurred_at', '<', $cutoff)
            ->where(static function ($q) use ($activePartition): void {
                $q->whereNull('partition_key')
                    ->orWhere('partition_key', '!=', $activePartition);
            });

        $totalEligible = (clone $baseQuery)->count();
        if ($totalEligible === 0) {
            return [
                'archived_count' => 0,
                'disk' => null,
                'archive_path' => null,
                'manifest_path' => null,
                'sha256' => null,
                'retention_days' => $days,
            ];
        }

        $tempJsonlPath = tempnam(sys_get_temp_dir(), 'audit_archive_');
        if ($tempJsonlPath === false) {
            throw new RuntimeException('Failed to create temporary archive file.');
        }

        $handle = fopen($tempJsonlPath, 'wb');
        if ($handle === false) {
            @unlink($tempJsonlPath);
            throw new RuntimeException('Failed to open temporary archive file for writing.');
        }

        $archivedIds = [];

        try {
            (clone $baseQuery)->orderBy('id')->chunkById(500, static function ($rows) use ($handle, &$archivedIds): void {
                foreach ($rows as $row) {
                    $line = json_encode($row->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    if ($line !== false) {
                        fwrite($handle, $line."\n");
                        $archivedIds[] = (int) $row->id;
                    }
                }
            });
        } finally {
            fclose($handle);
        }

        if ($archivedIds === []) {
            @unlink($tempJsonlPath);

            return [
                'archived_count' => 0,
                'disk' => null,
                'archive_path' => null,
                'manifest_path' => null,
                'sha256' => null,
                'retention_days' => $days,
            ];
        }

        $rawJsonl = file_get_contents($tempJsonlPath);
        @unlink($tempJsonlPath);

        if ($rawJsonl === false) {
            throw new RuntimeException('Failed to read temporary archive file.');
        }

        $gzBytes = gzencode($rawJsonl, 9);
        if ($gzBytes === false) {
            throw new RuntimeException('Failed to gzip audit archive payload.');
        }

        $encryptedPayload = Crypt::encryptString(base64_encode($gzBytes));
        $sha256 = hash('sha256', $encryptedPayload);

        try {
            $disk = Storage::disk('private');
            $diskName = 'private';
        } catch (\Throwable) {
            $diskName = (string) config('platform.storage.private_disk', 'local');
            $disk = Storage::disk($diskName);
        }

        $timestamp = now()->format('Ymd-His');
        $archiveFilename = "audit-archive-{$timestamp}.jsonl.gz";
        $archivePath = "audit-archives/{$archiveFilename}";
        $manifestPath = "{$archivePath}.sha256";

        $storedArchive = $disk->put($archivePath, $encryptedPayload);
        $storedManifest = $disk->put($manifestPath, "{$sha256}  {$archiveFilename}\n");

        if (! $storedArchive || ! $storedManifest || ! $disk->exists($archivePath) || ! $disk->exists($manifestPath)) {
            throw new RuntimeException("Failed to persist archive or manifest on disk [{$diskName}]. Database rows were NOT deleted.");
        }

        $deletedCount = SystemAuditLog::withoutImmutabilityForArchive(static function () use ($archivedIds): int {
            $count = 0;
            foreach (array_chunk($archivedIds, 500) as $idChunk) {
                $rows = SystemAuditLog::query()->whereIn('id', $idChunk)->get();
                foreach ($rows as $row) {
                    if ($row->delete()) {
                        $count++;
                    }
                }
            }

            return $count;
        });

        return [
            'archived_count' => $deletedCount,
            'disk' => $diskName,
            'archive_path' => $archivePath,
            'manifest_path' => $manifestPath,
            'sha256' => $sha256,
            'retention_days' => $days,
        ];
    }
}
