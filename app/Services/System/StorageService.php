<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Models\Media;
use App\Models\StorageBrokenLink;
use App\Models\StorageOrphanedFile;
use App\Models\StorageQuarantinedFile;
use App\Models\StorageRetentionRule;
use App\Models\StorageScanHistory;
use App\Models\StorageUnusedAsset;
use App\Models\StorageWhitelist;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Storage\Support\PathJail;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;
use ZipArchive;

class StorageService
{
    public const WHITELIST_RULE_KEY = 'storage_whitelist_patterns';

    /**
     * Get disk usage stats with caching.
     *
     * @return array{total: int|float, free: int|float, used: int|float, percentage: float, status: string, warning_threshold: float, critical_threshold: float}
     */
    public function getDiskUsage(): array
    {
        return Cache::remember('storage_disk_usage_v2', 1800, function (): array {
            $path = base_path();

            $total = @disk_total_space($path) ?: 1;
            $free = @disk_free_space($path) ?: 1;
            $used = max(0, $total - $free);
            $percentage = round(($used / $total) * 100, 2);

            $warningThreshold = (float) $this->getRetentionRule('warning_threshold', 80);
            $criticalThreshold = (float) $this->getRetentionRule('critical_threshold', 90);

            $status = 'Normal';
            if ($percentage >= $criticalThreshold) {
                $status = 'Critical';
            } elseif ($percentage >= $warningThreshold) {
                $status = 'Warning';
            }

            return [
                'total' => $total,
                'free' => $free,
                'used' => $used,
                'percentage' => $percentage,
                'status' => $status,
                'warning_threshold' => $warningThreshold,
                'critical_threshold' => $criticalThreshold,
            ];
        });
    }

    /**
     * Get storage breakdown across major directories.
     *
     * @return array<string, int>
     */
    public function getStorageBreakdown(): array
    {
        return Cache::remember('storage_breakdown_v5', 1800, function (): array {
            return [
                'root' => $this->getDirectorySize(storage_path('app')),
                'temp' => $this->getDirectorySize(storage_path('app/livewire-tmp')),
                'backups' => $this->getDirectorySize(storage_path('app/backups')),
                'public' => $this->getDirectorySize(storage_path('app/public')),
                'private' => $this->getDirectorySize(storage_path('app/private')),
                'quarantine' => $this->getDirectorySize(storage_path('app/quarantine')),
                'logs' => $this->getDirectorySize(storage_path('logs')),
            ];
        });
    }

    /**
     * Run Bi-Directional Reconciliation Scan using RegisteredFileManifestRegistry.
     *
     * @param  (callable(int, int, string): void)|null  $onProgress
     */
    public function runBiDirectionalScan(bool $deep = true, ?int $userId = null, ?callable $onProgress = null): StorageScanHistory
    {
        $startTime = microtime(true);

        $scan = StorageScanHistory::create([
            'scan_type' => $deep ? 'deep' : 'quick',
            'status' => 'running',
            'initiated_by' => $userId,
        ]);

        try {
            $registeredFiles = $this->getRegisteredDatabaseFiles();
            $registeredLookup = $this->buildRegisteredLookup($registeredFiles);
            $whitelists = $this->getActiveWhitelists();

            $scanRoots = $this->getScanRoots();
            $scannedFiles = [];
            $totalBytes = 0;
            $orphanedFiles = [];
            $duplicates = [];
            $hashRegistry = [];
            $processedCount = 0;

            foreach ($scanRoots as $diskLabel => $rootDir) {
                if (! File::exists($rootDir)) {
                    continue;
                }

                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($rootDir, \FilesystemIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::LEAVES_ONLY,
                    \RecursiveIteratorIterator::CATCH_GET_CHILD
                );

                foreach ($iterator as $fileInfo) {
                    try {
                        if (! $fileInfo->isFile()) {
                            continue;
                        }

                        $fullPath = str_replace('\\', '/', $fileInfo->getPathname());
                        $normalizedRoot = rtrim(str_replace('\\', '/', $rootDir), '/');
                        $relativePath = ltrim(substr($fullPath, strlen($normalizedRoot)), '/');

                        if ($this->shouldSkipSystemPath($diskLabel, $relativePath)) {
                            continue;
                        }

                        $processedCount++;
                        if ($onProgress !== null) {
                            $onProgress($processedCount, max($processedCount + 10, 100), "Memindai {$diskLabel}://{$relativePath}");
                        }

                        $filename = $fileInfo->getFilename();
                        $size = (int) $fileInfo->getSize();
                        $extension = strtolower($fileInfo->getExtension());
                        $mtime = date('Y-m-d H:i:s', (int) $fileInfo->getMTime());

                        $totalBytes += $size;
                        $scannedKey = $diskLabel.'://'.$relativePath;
                        $scannedFiles[$scannedKey] = true;

                        if ($this->isFileWhitelisted($relativePath, $filename, $extension, $whitelists)) {
                            continue;
                        }

                        $hash = null;
                        if ($deep && $size < 50 * 1024 * 1024) {
                            $hash = @hash_file('sha256', $fullPath) ?: null;
                            if ($hash && $size >= 51200) {
                                if (isset($hashRegistry[$hash])) {
                                    $duplicates[$hash][] = [
                                        'disk' => $diskLabel,
                                        'path' => $relativePath,
                                        'filename' => $filename,
                                        'size' => $size,
                                        'size_human' => $this->formatBytes($size),
                                        'mtime' => $mtime,
                                    ];
                                } else {
                                    $hashRegistry[$hash] = [
                                        'disk' => $diskLabel,
                                        'path' => $relativePath,
                                        'filename' => $filename,
                                        'size' => $size,
                                        'size_human' => $this->formatBytes($size),
                                        'mtime' => $mtime,
                                    ];
                                }
                            }
                        }

                        $isRegistered = $this->isPathInRegisteredRegistry($relativePath, $diskLabel, $registeredLookup);

                        if (! $isRegistered) {
                            $mime = @mime_content_type($fullPath) ?: 'application/octet-stream';
                            $orphanedFiles[] = [
                                'id' => substr(hash('sha256', $diskLabel.':'.$relativePath), 0, 16),
                                'scan_id' => (string) $scan->id,
                                'disk' => $diskLabel,
                                'file_path' => $relativePath,
                                'file_name' => $filename,
                                'file_extension' => $extension,
                                'mime_type' => $mime,
                                'file_size' => $size,
                                'file_hash_sha256' => $hash,
                                'file_last_modified' => $mtime,
                                'status' => 'detected',
                            ];
                        }
                    } catch (Throwable) {
                        continue;
                    }
                }
            }

            $orphanedBytes = (int) array_sum(array_column($orphanedFiles, 'file_size'));

            // Optional compatibility mirror if legacy table exists
            if (! empty($orphanedFiles) && Schema::hasTable('storage_orphaned_files')) {
                $rows = array_map(static fn (array $item): array => [
                    'scan_id' => $item['scan_id'],
                    'file_path' => $item['file_path'],
                    'file_name' => $item['file_name'],
                    'file_extension' => $item['file_extension'],
                    'mime_type' => $item['mime_type'],
                    'file_size' => $item['file_size'],
                    'file_hash_sha256' => $item['file_hash_sha256'],
                    'file_last_modified' => $item['file_last_modified'],
                    'status' => 'detected',
                    'created_at' => now(),
                    'updated_at' => now(),
                ], $orphanedFiles);

                foreach (array_chunk($rows, 200) as $chunk) {
                    StorageOrphanedFile::insert($chunk);
                }
            }

            // Broken links check
            $brokenLinks = [];
            foreach ($registeredFiles as $reg) {
                $path = (string) ($reg['path'] ?? '');
                if ($path === '') {
                    continue;
                }

                $cleanPath = $this->normalizeRelativePath($path);
                $existsOnPublic = File::exists(storage_path('app/public/'.$cleanPath)) || File::exists(storage_path('app/public/'.$path));
                $existsOnPrivate = File::exists(storage_path('app/private/'.$cleanPath)) || File::exists(storage_path('app/private/'.$path));
                $existsOnLocal = File::exists(storage_path('app/'.$cleanPath));

                if (! $existsOnPublic && ! $existsOnPrivate && ! $existsOnLocal) {
                    $brokenLinks[] = [
                        'scan_id' => (string) $scan->id,
                        'target_table' => $reg['table'],
                        'target_column' => $reg['column'],
                        'record_id' => (string) $reg['record_id'],
                        'missing_file_path' => $path,
                        'resolution_status' => 'unresolved',
                    ];
                }
            }

            if (! empty($brokenLinks) && Schema::hasTable('storage_broken_links')) {
                $rows = array_map(static fn (array $item): array => array_merge($item, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]), $brokenLinks);

                foreach (array_chunk($rows, 200) as $chunk) {
                    StorageBrokenLink::insert($chunk);
                }
            }

            $duplicateCount = 0;
            $duplicateBytes = 0;
            $duplicateGroups = [];
            foreach ($duplicates as $hash => $dupes) {
                $first = $hashRegistry[$hash] ?? null;
                $items = $first ? array_merge([$first], $dupes) : $dupes;
                $duplicateCount += count($dupes);
                $singleSize = (int) ($first['size'] ?? 0);
                $wasted = count($dupes) * $singleSize;
                $duplicateBytes += $wasted;

                $duplicateGroups[] = [
                    'hash' => $hash,
                    'count' => count($items),
                    'single_size' => $singleSize,
                    'single_size_human' => $this->formatBytes($singleSize),
                    'wasted_bytes' => $wasted,
                    'wasted_human' => $this->formatBytes($wasted),
                    'files' => $items,
                ];
            }

            $duration = round(microtime(true) - $startTime, 2);

            $scan->update([
                'total_files_scanned' => count($scannedFiles),
                'total_bytes_scanned' => $totalBytes,
                'orphaned_files_count' => count($orphanedFiles),
                'orphaned_bytes_count' => $orphanedBytes,
                'broken_links_count' => count($brokenLinks),
                'duplicates_count' => $duplicateCount,
                'duplicates_bytes_count' => $duplicateBytes,
                'duration_seconds' => $duration,
                'status' => 'completed',
                'scan_summary' => [
                    'orphaned_count' => count($orphanedFiles),
                    'broken_count' => count($brokenLinks),
                    'duplicate_groups' => count($duplicateGroups),
                    'recoverable_bytes' => $orphanedBytes + $duplicateBytes,
                    'timestamp' => now()->toIso8601String(),
                    'orphaned_files' => $orphanedFiles,
                    'broken_links' => $brokenLinks,
                    'duplicates' => $duplicateGroups,
                ],
            ]);

            $this->invalidateStorageCaches();

            return $scan->fresh() ?? $scan;
        } catch (Throwable $e) {
            $scan->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'duration_seconds' => round(microtime(true) - $startTime, 2),
            ]);
            Log::error('Storage Scan Failed: '.$e->getMessage(), ['exception' => $e]);

            throw $e;
        }
    }

    /**
     * Collect all registered file paths from RegisteredFileManifestRegistry + Spatie MediaLibrary.
     *
     * @return array<int, array{table: string, column: string, record_id: string|int, path: string}>
     */
    public function getRegisteredDatabaseFiles(): array
    {
        $registered = [];
        $seenPaths = [];

        // 1. RegisteredFileManifestRegistry (official single source of truth for modules & extensions)
        if (app()->bound(RegisteredFileManifestRegistry::class)) {
            $registry = app(RegisteredFileManifestRegistry::class);
            foreach ($registry->collectReferencedPaths() as $manifestPath) {
                $normalized = $this->normalizeRelativePath($manifestPath);
                if ($normalized === '' || isset($seenPaths[$normalized])) {
                    continue;
                }
                $seenPaths[$normalized] = true;
                $registered[] = [
                    'table' => 'manifest_registry',
                    'column' => 'registered_path',
                    'record_id' => md5($normalized),
                    'path' => $normalized,
                ];
            }
        }

        // 2. Spatie MediaLibrary active media records (if not explicitly added via registry)
        if (Schema::hasTable('media') && Schema::hasColumn('media', 'file_name')) {
            Media::query()
                ->select(['id', 'disk', 'file_name', 'model_type', 'model_id', 'custom_properties', 'manipulations', 'generated_conversions', 'responsive_images'])
                ->chunkById(500, function (Collection $chunk) use (&$registered, &$seenPaths): void {
                    foreach ($chunk as $media) {
                        $relPath = '';
                        try {
                            $relPath = $this->normalizeRelativePath((string) $media->getPathRelativeToRoot());
                        } catch (Throwable) {
                            $relPath = $this->normalizeRelativePath($media->id.'/'.$media->file_name);
                        }

                        if ($relPath !== '' && ! isset($seenPaths[$relPath])) {
                            $seenPaths[$relPath] = true;
                            $registered[] = [
                                'table' => 'media',
                                'column' => 'file_name',
                                'record_id' => $media->id,
                                'path' => $relPath,
                            ];
                        }
                    }
                });
        }

        return $registered;
    }

    /**
     * Retrieve active orphaned file items (compatible with clean-slate scan_summary JSON or legacy table).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getDetectedOrphanedItems(): Collection
    {
        if (Schema::hasTable('storage_orphaned_files')) {
            return StorageOrphanedFile::where('status', 'detected')
                ->latest('id')
                ->get()
                ->map(fn (StorageOrphanedFile $item): array => [
                    'id' => (string) $item->id,
                    'disk' => 'public',
                    'file_path' => $item->file_path,
                    'file_name' => $item->file_name,
                    'file_extension' => $item->file_extension,
                    'mime_type' => $item->mime_type,
                    'file_size' => $item->file_size,
                    'formatted_size' => $item->formatted_size,
                    'file_hash_sha256' => $item->file_hash_sha256,
                    'file_last_modified' => $item->file_last_modified?->format('d M Y, H:i') ?? '-',
                    'status' => $item->status,
                ]);
        }

        if (! Schema::hasTable('storage_scan_histories')) {
            return collect();
        }

        $latest = StorageScanHistory::where('status', 'completed')->latest()->first();
        $items = is_array($latest?->scan_summary['orphaned_files'] ?? null)
            ? $latest->scan_summary['orphaned_files']
            : [];

        return collect($items)
            ->filter(fn (mixed $item): bool => is_array($item) && ($item['status'] ?? 'detected') === 'detected')
            ->map(function (array $item): array {
                $size = (int) ($item['file_size'] ?? 0);

                return array_merge($item, [
                    'formatted_size' => $this->formatBytes($size),
                ]);
            })
            ->values();
    }

    /**
     * Move orphaned files (by ID or hash ID from scan_summary) to Safe Quarantine Vault.
     *
     * @param  array<int, int|string>  $orphanedIds
     * @return array{count: int, bytes: int, formatted_bytes: string, expires_at: string}
     */
    public function quarantineOrphanedFiles(array $orphanedIds, int $retentionDays = 14, ?int $userId = null): array
    {
        $quarantineBase = storage_path('app/quarantine/'.date('Ymd_His'));
        if (! File::exists($quarantineBase)) {
            File::makeDirectory($quarantineBase, 0755, true);
        }

        $quarantinedCount = 0;
        $quarantinedBytes = 0;
        $expiresAt = now()->addDays(max(1, $retentionDays));
        $stringIds = array_map('strval', $orphanedIds);

        if (Schema::hasTable('storage_orphaned_files')) {
            $files = StorageOrphanedFile::whereIn('id', array_map('intval', $orphanedIds))
                ->where('status', 'detected')
                ->get();

            foreach ($files as $file) {
                $fullOriginalPath = $this->resolveDiskFilePath('public', (string) $file->file_path);
                if (! $fullOriginalPath || ! File::exists($fullOriginalPath)) {
                    continue;
                }

                $safeName = Str::slug(pathinfo($file->file_name, PATHINFO_FILENAME)).'_'.uniqid().'.'.$file->file_extension;
                $fullQuarantinePath = $quarantineBase.'/'.$safeName;

                if ($this->moveFileSafely($fullOriginalPath, $fullQuarantinePath)) {
                    StorageQuarantinedFile::create([
                        'original_path' => $file->file_path,
                        'quarantine_path' => str_replace(storage_path('app/'), '', $fullQuarantinePath),
                        'file_name' => $file->file_name,
                        'file_size' => $file->file_size,
                        'file_hash_sha256' => $file->file_hash_sha256,
                        'quarantined_by' => $userId,
                        'expires_at' => $expiresAt,
                        'status' => 'active',
                    ]);

                    $file->update(['status' => 'quarantined']);
                    $quarantinedCount++;
                    $quarantinedBytes += $file->file_size;
                }
            }
        } elseif (Schema::hasTable('storage_scan_histories')) {
            $latest = StorageScanHistory::where('status', 'completed')->latest()->first();
            if ($latest && is_array($latest->scan_summary['orphaned_files'] ?? null)) {
                $summary = $latest->scan_summary;
                foreach ($summary['orphaned_files'] as $idx => $item) {
                    if (! in_array((string) ($item['id'] ?? ''), $stringIds, true) || ($item['status'] ?? '') !== 'detected') {
                        continue;
                    }

                    $diskLabel = (string) ($item['disk'] ?? 'public');
                    $relPath = (string) ($item['file_path'] ?? '');
                    $fullOriginalPath = $this->resolveDiskFilePath($diskLabel, $relPath);

                    if (! $fullOriginalPath || ! File::exists($fullOriginalPath)) {
                        continue;
                    }

                    $ext = (string) ($item['file_extension'] ?? pathinfo((string) $item['file_name'], PATHINFO_EXTENSION));
                    $safeName = Str::slug(pathinfo((string) $item['file_name'], PATHINFO_FILENAME)).'_'.uniqid().($ext !== '' ? '.'.$ext : '');
                    $fullQuarantinePath = $quarantineBase.'/'.$safeName;

                    if ($this->moveFileSafely($fullOriginalPath, $fullQuarantinePath)) {
                        StorageQuarantinedFile::create([
                            'original_path' => ($diskLabel === 'private' ? 'private/' : '').$relPath,
                            'quarantine_path' => str_replace(storage_path('app/'), '', $fullQuarantinePath),
                            'file_name' => (string) $item['file_name'],
                            'file_size' => (int) ($item['file_size'] ?? 0),
                            'file_hash_sha256' => $item['file_hash_sha256'] ?? null,
                            'quarantined_by' => $userId,
                            'expires_at' => $expiresAt,
                            'status' => 'active',
                        ]);

                        $summary['orphaned_files'][$idx]['status'] = 'quarantined';
                        $quarantinedCount++;
                        $quarantinedBytes += (int) ($item['file_size'] ?? 0);
                    }
                }

                $remainingCount = count(array_filter(
                    $summary['orphaned_files'],
                    fn (array $item): bool => ($item['status'] ?? '') === 'detected'
                ));
                $summary['orphaned_count'] = $remainingCount;

                $latest->update([
                    'orphaned_files_count' => $remainingCount,
                    'scan_summary' => $summary,
                ]);
            }
        }

        $this->invalidateStorageCaches();

        return [
            'count' => $quarantinedCount,
            'bytes' => $quarantinedBytes,
            'formatted_bytes' => $this->formatBytes($quarantinedBytes),
            'expires_at' => $expiresAt->format('d M Y H:i'),
        ];
    }

    /**
     * Whitelist orphaned paths in StorageWhitelist (if present) or StorageRetentionRule.
     *
     * @param  array<int, int|string>  $orphanedIds
     */
    public function whitelistOrphanedFiles(array $orphanedIds, ?int $userId = null): int
    {
        $stringIds = array_map('strval', $orphanedIds);
        $count = 0;

        if (Schema::hasTable('storage_orphaned_files') && Schema::hasTable('storage_whitelists')) {
            $files = StorageOrphanedFile::whereIn('id', array_map('intval', $orphanedIds))->get();
            foreach ($files as $file) {
                StorageWhitelist::firstOrCreate(
                    ['pattern_type' => 'path', 'pattern_value' => $file->file_path],
                    ['description' => 'Ditambahkan dari Storage Center', 'created_by' => $userId]
                );
                $file->update(['status' => 'whitelisted']);
                $count++;
            }

            return $count;
        }

        $latest = Schema::hasTable('storage_scan_histories')
            ? StorageScanHistory::where('status', 'completed')->latest()->first()
            : null;

        if ($latest && is_array($latest->scan_summary['orphaned_files'] ?? null)) {
            $summary = $latest->scan_summary;
            $patterns = $this->getStoredWhitelistPatterns();

            foreach ($summary['orphaned_files'] as $idx => $item) {
                if (! in_array((string) ($item['id'] ?? ''), $stringIds, true)) {
                    continue;
                }

                $path = (string) ($item['file_path'] ?? '');
                if ($path !== '' && ! in_array($path, $patterns, true)) {
                    $patterns[] = $path;
                }

                $summary['orphaned_files'][$idx]['status'] = 'whitelisted';
                $count++;
            }

            $this->saveStoredWhitelistPatterns($patterns, $userId);
            $remainingCount = count(array_filter(
                $summary['orphaned_files'],
                fn (array $item): bool => ($item['status'] ?? '') === 'detected'
            ));
            $summary['orphaned_count'] = $remainingCount;

            $latest->update([
                'orphaned_files_count' => $remainingCount,
                'scan_summary' => $summary,
            ]);
        }

        return $count;
    }

    /**
     * Permanently delete detected orphaned files.
     *
     * @param  array<int, int|string>  $orphanedIds
     */
    public function deleteOrphanedFilesPermanently(array $orphanedIds): int
    {
        $stringIds = array_map('strval', $orphanedIds);
        $count = 0;

        if (Schema::hasTable('storage_orphaned_files')) {
            $files = StorageOrphanedFile::whereIn('id', array_map('intval', $orphanedIds))->get();
            foreach ($files as $file) {
                $fullPath = $this->resolveDiskFilePath('public', (string) $file->file_path);
                if ($fullPath && File::exists($fullPath)) {
                    File::delete($fullPath);
                }
                $file->update(['status' => 'deleted_permanently']);
                $count++;
            }
        } elseif (Schema::hasTable('storage_scan_histories')) {
            $latest = StorageScanHistory::where('status', 'completed')->latest()->first();
            if ($latest && is_array($latest->scan_summary['orphaned_files'] ?? null)) {
                $summary = $latest->scan_summary;

                foreach ($summary['orphaned_files'] as $idx => $item) {
                    if (! in_array((string) ($item['id'] ?? ''), $stringIds, true)) {
                        continue;
                    }

                    $diskLabel = (string) ($item['disk'] ?? 'public');
                    $fullPath = $this->resolveDiskFilePath($diskLabel, (string) ($item['file_path'] ?? ''));
                    if ($fullPath && File::exists($fullPath)) {
                        File::delete($fullPath);
                    }
                    $summary['orphaned_files'][$idx]['status'] = 'deleted_permanently';
                    $count++;
                }

                $remainingCount = count(array_filter(
                    $summary['orphaned_files'],
                    fn (array $item): bool => ($item['status'] ?? '') === 'detected'
                ));
                $summary['orphaned_count'] = $remainingCount;

                $latest->update([
                    'orphaned_files_count' => $remainingCount,
                    'scan_summary' => $summary,
                ]);
            }
        }

        $this->invalidateStorageCaches();

        return $count;
    }

    /**
     * Restore a quarantined file back to original location.
     */
    public function restoreQuarantinedFile(int $quarantineId): bool
    {
        $item = StorageQuarantinedFile::findOrFail($quarantineId);
        $safeQuarantineRel = PathJail::assertSafeRelativePath((string) $item->quarantine_path);
        $fullQuarantinePath = storage_path('app/'.$safeQuarantineRel);

        $origRel = (string) $item->original_path;
        if (str_starts_with($origRel, 'private/')) {
            $safeOrig = PathJail::assertSafeRelativePath(substr($origRel, strlen('private/')));
            $fullOriginalPath = storage_path('app/private/'.$safeOrig);
        } else {
            $safeOrig = PathJail::assertSafeRelativePath($origRel);
            $fullOriginalPath = storage_path('app/public/'.$safeOrig);
        }

        if (! File::exists($fullQuarantinePath)) {
            return false;
        }

        $destDir = dirname($fullOriginalPath);
        if (! File::exists($destDir)) {
            File::makeDirectory($destDir, 0755, true);
        }

        if ($this->moveFileSafely($fullQuarantinePath, $fullOriginalPath)) {
            $item->update([
                'status' => 'restored',
                'restored_at' => now(),
            ]);

            $this->invalidateStorageCaches();

            return true;
        }

        return false;
    }

    /**
     * Permanently purge a quarantined file.
     */
    public function purgeQuarantinedFile(int $quarantineId): bool
    {
        $item = StorageQuarantinedFile::findOrFail($quarantineId);
        $safeQuarantineRel = PathJail::assertSafeRelativePath((string) $item->quarantine_path);
        $fullQuarantinePath = storage_path('app/'.$safeQuarantineRel);

        if (File::exists($fullQuarantinePath)) {
            File::delete($fullQuarantinePath);
        }

        $item->update([
            'status' => 'purged',
            'purged_at' => now(),
        ]);

        $this->invalidateStorageCaches();

        return true;
    }

    /**
     * Purge all expired quarantined files (called by scheduler command).
     */
    public function purgeExpiredQuarantine(bool $dryRun = false): int
    {
        if (! Schema::hasTable('storage_quarantined_files')) {
            return 0;
        }

        $expiredItems = StorageQuarantinedFile::where('status', 'active')
            ->where('expires_at', '<=', now())
            ->get();

        $count = 0;
        foreach ($expiredItems as $item) {
            if ($dryRun) {
                $count++;

                continue;
            }

            $safeQuarantineRel = PathJail::assertSafeRelativePath((string) $item->quarantine_path);
            $fullQuarantinePath = storage_path('app/'.$safeQuarantineRel);
            if (File::exists($fullQuarantinePath)) {
                File::delete($fullQuarantinePath);
            }

            $item->update([
                'status' => 'purged',
                'purged_at' => now(),
            ]);

            $count++;
        }

        if ($count > 0 && ! $dryRun) {
            $this->invalidateStorageCaches();
        }

        return $count;
    }

    /**
     * Identify duplicate files by checksum SHA-256.
     *
     * @return array{groups: array<int, array<string, mixed>>, total_wasted_bytes: int, total_wasted_human?: string, total_duplicates?: int}
     */
    public function getDuplicateFiles(): array
    {
        return Cache::remember('storage_duplicate_files_v1', 1800, function (): array {
            $publicPath = storage_path('app/public');
            if (! File::exists($publicPath)) {
                return [
                    'groups' => [],
                    'total_wasted_bytes' => 0,
                    'total_wasted_human' => '0 B',
                    'total_duplicates' => 0,
                ];
            }

            $sizeMap = [];
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($publicPath, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY,
                \RecursiveIteratorIterator::CATCH_GET_CHILD
            );

            $minSize = (int) $this->getRetentionRule('deduplication_min_size', 51200);
            foreach ($iterator as $fileInfo) {
                try {
                    if ($fileInfo->isFile() && $fileInfo->getSize() >= $minSize) {
                        $size = $fileInfo->getSize();
                        $sizeMap[$size][] = $fileInfo->getPathname();
                    }
                } catch (Throwable) {
                    continue;
                }
            }

            $hashGroups = [];
            foreach ($sizeMap as $size => $paths) {
                if (count($paths) > 1) {
                    foreach ($paths as $path) {
                        $hash = @hash_file('sha256', $path);
                        if ($hash) {
                            $hashGroups[$hash][] = [
                                'path' => str_replace($publicPath.'/', '', $path),
                                'full_path' => $path,
                                'filename' => basename($path),
                                'size' => $size,
                                'size_human' => $this->formatBytes($size),
                                'mtime' => date('Y-m-d H:i:s', (int) filemtime($path)),
                            ];
                        }
                    }
                }
            }

            $duplicateGroups = [];
            $totalWastedBytes = 0;
            foreach ($hashGroups as $hash => $items) {
                if (count($items) > 1) {
                    $itemSize = $items[0]['size'];
                    $wasted = (count($items) - 1) * $itemSize;
                    $totalWastedBytes += $wasted;

                    $duplicateGroups[] = [
                        'hash' => $hash,
                        'count' => count($items),
                        'single_size' => $itemSize,
                        'single_size_human' => $this->formatBytes($itemSize),
                        'wasted_bytes' => $wasted,
                        'wasted_human' => $this->formatBytes($wasted),
                        'files' => $items,
                    ];
                }
            }

            usort($duplicateGroups, static fn (array $a, array $b): int => $b['wasted_bytes'] <=> $a['wasted_bytes']);

            return [
                'groups' => $duplicateGroups,
                'total_wasted_bytes' => $totalWastedBytes,
                'total_wasted_human' => $this->formatBytes($totalWastedBytes),
                'total_duplicates' => array_sum(array_map(static fn (array $g): int => $g['count'] - 1, $duplicateGroups)),
            ];
        });
    }

    /**
     * Calculate Storage Health Score & Predictive Exhaustion.
     *
     * @return array<string, mixed>
     */
    public function calculateStorageHealth(): array
    {
        return Cache::remember('storage_health_score', 1800, function (): array {
            $disk = $this->getDiskUsage();
            $breakdown = $this->getStorageBreakdown();

            $latestScan = Schema::hasTable('storage_scan_histories')
                ? StorageScanHistory::where('status', 'completed')->latest()->first()
                : null;

            $orphanedCount = Schema::hasTable('storage_orphaned_files')
                ? StorageOrphanedFile::where('status', 'detected')->count()
                : (int) ($latestScan?->orphaned_files_count ?? 0);

            $orphanedBytes = Schema::hasTable('storage_orphaned_files')
                ? (int) StorageOrphanedFile::where('status', 'detected')->sum('file_size')
                : (int) ($latestScan?->orphaned_bytes_count ?? 0);

            $brokenLinksCount = Schema::hasTable('storage_broken_links')
                ? StorageBrokenLink::where('resolution_status', 'unresolved')->count()
                : (int) ($latestScan?->broken_links_count ?? 0);

            $score = 100;
            $recommendations = [];

            $usedPercentage = $disk['percentage'];
            if ($usedPercentage >= 90) {
                $score -= 40;
                $recommendations[] = 'Kapasitas disk kritis (>= 90%). Segera lakukan pembersihan darurat!';
            } elseif ($usedPercentage >= 80) {
                $score -= 20;
                $recommendations[] = 'Kapasitas disk waspada (>= 80%). Disarankan membersihkan file usang.';
            }

            if ($orphanedBytes > 1024 * 1024 * 1024) {
                $score -= 15;
                $recommendations[] = 'Ditemukan lebih dari 1 GB berkas hantu yang aman untuk dipindahkan ke karantina.';
            } elseif ($orphanedCount > 100) {
                $score -= 10;
                $recommendations[] = "Ditemukan {$orphanedCount} berkas hantu yang tidak terdaftar di database.";
            }

            if ($brokenLinksCount > 0) {
                $score -= 10;
                $recommendations[] = "Terdapat {$brokenLinksCount} referensi database yang file fisiknya hilang di disk.";
            }

            if ($breakdown['logs'] > 200 * 1024 * 1024) {
                $score -= 10;
                $recommendations[] = 'File log sistem membengkak (> 200 MB). Lakukan rotasi atau kosongkan log.';
            }

            $score = max(0, min(100, $score));

            $grade = 'A';
            $gradeColor = 'success';
            $gradeLabel = 'Sangat Sehat (Optimal)';

            if ($score >= 90) {
                $grade = 'A';
                $gradeColor = 'success';
                $gradeLabel = 'Sangat Sehat (Optimal)';
            } elseif ($score >= 75) {
                $grade = 'B+';
                $gradeColor = 'primary';
                $gradeLabel = 'Baik (Good)';
            } elseif ($score >= 60) {
                $grade = 'C';
                $gradeColor = 'warning';
                $gradeLabel = 'Perlu Perhatian (Needs Cleanup)';
            } elseif ($score >= 40) {
                $grade = 'D';
                $gradeColor = 'danger';
                $gradeLabel = 'Kapasitas Kritis (Critical)';
            } else {
                $grade = 'F';
                $gradeColor = 'danger';
                $gradeLabel = 'Bahaya Kerusakan Server (Severe Risk)';
            }

            $freeBytes = $disk['free'];
            $estDailyGrowth = 150 * 1024 * 1024;
            $daysRemaining = $estDailyGrowth > 0 ? (int) floor($freeBytes / $estDailyGrowth) : 999;
            $exhaustionDate = now()->addDays($daysRemaining)->format('d M Y');

            return [
                'score' => $score,
                'grade' => $grade,
                'grade_color' => $gradeColor,
                'grade_label' => $gradeLabel,
                'recommendations' => $recommendations,
                'orphaned_count' => $orphanedCount,
                'orphaned_bytes' => $orphanedBytes,
                'orphaned_formatted' => $this->formatBytes($orphanedBytes),
                'broken_links_count' => $brokenLinksCount,
                'days_remaining' => $daysRemaining,
                'exhaustion_date' => $exhaustionDate,
            ];
        });
    }

    /**
     * Read the last N lines of laravel.log via bounded tail streaming with secret redaction.
     */
    public function getLogTail(int $lines = 100): string
    {
        $logPath = storage_path('logs/laravel.log');
        if (! File::exists($logPath)) {
            return "File log 'laravel.log' belum memiliki catatan atau belum dibuat.";
        }

        $fileSize = (int) filesize($logPath);
        if ($fileSize === 0) {
            return 'File log masih kosong (0 Bytes).';
        }

        $buffer = '';
        $maxBytes = min($fileSize, 256 * 1024);
        $fp = fopen($logPath, 'rb');
        if ($fp) {
            try {
                fseek($fp, -$maxBytes, SEEK_END);
                $buffer = (string) fread($fp, $maxBytes);
            } finally {
                fclose($fp);
            }
        }

        $allLines = explode("\n", $buffer);
        $tailLines = array_slice($allLines, -$lines);
        $result = mb_convert_encoding(implode("\n", $tailLines), 'UTF-8', 'UTF-8');

        return preg_replace(
            '/(password|secret|token|api_key|authorization)\s*[:=]\s*([^\s,;\n]+)/i',
            '$1=[REDACTED]',
            $result
        ) ?? $result;
    }

    /**
     * Rotate and compress laravel.log into .gz archive.
     */
    public function rotateLogFile(): bool
    {
        $logPath = storage_path('logs/laravel.log');
        if (! File::exists($logPath) || filesize($logPath) === 0) {
            return false;
        }

        $archiveName = storage_path('logs/laravel-'.date('Y-m-d-His').'.log.gz');
        $in = fopen($logPath, 'rb');
        $gz = gzopen($archiveName, 'w9');

        if (! $in || ! $gz) {
            if (is_resource($in)) {
                fclose($in);
            }
            if (is_resource($gz)) {
                gzclose($gz);
            }

            return false;
        }

        try {
            while (! feof($in)) {
                $chunk = fread($in, 65536);
                if ($chunk !== false && $chunk !== '') {
                    gzwrite($gz, $chunk);
                }
            }
        } finally {
            fclose($in);
            gzclose($gz);
        }

        File::put($logPath, '');
        $this->invalidateStorageCaches();

        return true;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getLogFiles(): array
    {
        return $this->getFilesInDirectory(storage_path('logs'), 'log');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTempFiles(): array
    {
        return $this->getFilesInDirectory(storage_path('app/livewire-tmp'));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getLargeFiles(): array
    {
        return Cache::remember('storage_large_files_v3', 1800, function (): array {
            $pathsToScan = [
                storage_path('app/public'),
                storage_path('app/private'),
                storage_path('app/backups'),
                storage_path('app/quarantine'),
                storage_path('logs'),
            ];

            $largeFiles = [];
            $threshold = 10 * 1024 * 1024;

            foreach ($pathsToScan as $scanPath) {
                if (! File::exists($scanPath)) {
                    continue;
                }

                try {
                    $iterator = new \RecursiveIteratorIterator(
                        new \RecursiveDirectoryIterator($scanPath, \FilesystemIterator::SKIP_DOTS),
                        \RecursiveIteratorIterator::LEAVES_ONLY,
                        \RecursiveIteratorIterator::CATCH_GET_CHILD
                    );

                    foreach ($iterator as $file) {
                        try {
                            if ($file->isFile() && $file->getSize() > $threshold) {
                                $largeFiles[] = [
                                    'id' => md5($file->getPathname()),
                                    'filename' => $file->getFilename(),
                                    'path' => $file->getPathname(),
                                    'relative_path' => str_replace(base_path().'/', '', $file->getPathname()),
                                    'size' => $file->getSize(),
                                    'size_human' => $this->formatBytes($file->getSize()),
                                    'date' => date('Y-m-d H:i:s', (int) $file->getMTime()),
                                    'extension' => strtoupper($file->getExtension() ?: 'FILE'),
                                    'type' => 'large',
                                ];
                            }
                        } catch (Throwable) {
                            continue;
                        }
                    }
                } catch (Throwable) {
                    continue;
                }
            }

            usort($largeFiles, static fn (array $a, array $b): int => $b['size'] <=> $a['size']);

            return $largeFiles;
        });
    }

    public function cleanTempFiles(): int
    {
        $path = storage_path('app/livewire-tmp');
        if (! File::exists($path)) {
            return 0;
        }

        $files = File::files($path);
        $count = 0;
        foreach ($files as $file) {
            File::delete($file->getPathname());
            $count++;
        }

        $this->invalidateStorageCaches();

        return $count;
    }

    public function deleteFileByHash(string $hash, string $category): bool
    {
        $files = match ($category) {
            'log', 'logs' => $this->getLogFiles(),
            'temp' => $this->getTempFiles(),
            'large' => $this->getLargeFiles(),
            default => [],
        };

        foreach ($files as $file) {
            if ($file['id'] === $hash && File::exists($file['path'])) {
                $deleted = File::delete($file['path']);
                if ($deleted) {
                    $this->invalidateStorageCaches();
                }

                return $deleted;
            }
        }

        return false;
    }

    public function getFilePathByHash(string $hash, string $category): ?string
    {
        $files = match ($category) {
            'log', 'logs' => $this->getLogFiles(),
            'temp' => $this->getTempFiles(),
            'large' => $this->getLargeFiles(),
            default => [],
        };

        foreach ($files as $file) {
            if ($file['id'] === $hash && File::exists($file['path'])) {
                return $file['path'];
            }
        }

        return null;
    }

    public function clearAllLogs(): int
    {
        $path = storage_path('logs');
        if (! File::exists($path)) {
            return 0;
        }

        $files = File::files($path);
        $count = 0;
        foreach ($files as $file) {
            if ($file->getExtension() === 'log') {
                File::put($file->getPathname(), '');
                $count++;
            }
        }

        $this->invalidateStorageCaches();

        return $count;
    }

    public function formatBytes(int|float $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = $bytes > 0 ? floor(log($bytes) / log(1024)) : 0;
        $pow = (int) min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, $precision).' '.$units[$pow];
    }

    /**
     * Scan for unused web template assets across public and storage folders, respecting RegisteredFileManifestRegistry.
     *
     * @return array<string, mixed>
     */
    public function scanUnusedTemplateAssets(): array
    {
        $startTime = microtime(true);

        $targetDirs = [
            'public/assets' => base_path('public/assets/images'),
            'public/images' => base_path('public/images'),
            'storage/app/public' => storage_path('app/public'),
        ];

        $extensions = ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif', 'ico', 'bmp'];
        $whitelists = $this->getActiveWhitelists();
        $registeredLookup = $this->buildRegisteredLookup($this->getRegisteredDatabaseFiles());

        $candidateImages = [];
        foreach ($targetDirs as $group => $dirPath) {
            if (! is_dir($dirPath)) {
                continue;
            }
            try {
                foreach (File::allFiles($dirPath) as $file) {
                    $ext = strtolower($file->getExtension());
                    if (! in_array($ext, $extensions, true)) {
                        continue;
                    }

                    $relPath = str_replace(base_path().'/', '', str_replace('\\', '/', (string) $file->getRealPath()));
                    $filename = $file->getFilename();

                    if ($this->isFileWhitelisted($relPath, $filename, $ext, $whitelists)) {
                        continue;
                    }

                    $strippedStorage = preg_replace('#^storage/app/public/#', '', $relPath);
                    if ($this->isPathInRegisteredRegistry((string) $strippedStorage, 'public', $registeredLookup)) {
                        continue;
                    }

                    $candidateImages[] = [
                        'filename' => $filename,
                        'relative_path' => $relPath,
                        'full_path' => $file->getRealPath(),
                        'directory_group' => $group,
                        'extension' => $ext,
                        'size_bytes' => $file->getSize(),
                        'mime_type' => @mime_content_type((string) $file->getRealPath()) ?: 'image/'.$ext,
                    ];
                }
            } catch (Throwable $e) {
                Log::warning('StorageService::scanUnusedTemplateAssets directory scan error: '.$e->getMessage());
            }
        }

        $corpus = '';
        $codePaths = [
            base_path('resources/views'),
            base_path('app'),
            base_path('config'),
            base_path('routes'),
            base_path('database/seeders'),
            base_path('public/assets/css'),
            base_path('resources/css'),
            base_path('resources/js'),
        ];
        foreach ($codePaths as $p) {
            if (! is_dir($p)) {
                continue;
            }
            foreach (File::allFiles($p) as $f) {
                $fExt = strtolower($f->getExtension());
                if (in_array($fExt, ['php', 'json', 'yaml', 'yml', 'css', 'js'], true)) {
                    $corpus .= ' '.@file_get_contents((string) $f->getRealPath());
                }
            }
        }

        foreach (['users', 'web_settings'] as $table) {
            if (Schema::hasTable($table)) {
                try {
                    $rows = DB::table($table)->get();
                    foreach ($rows as $row) {
                        $corpus .= ' '.json_encode($row);
                    }
                } catch (Throwable) {
                }
            }
        }

        $unusedAssets = [];
        $totalUnusedBytes = 0;
        $byDirectory = [
            'public/assets' => 0,
            'public/images' => 0,
            'storage/app/public' => 0,
        ];

        $now = now();
        $detectedRelPaths = [];
        $hasUnusedTable = Schema::hasTable('storage_unused_assets');

        foreach ($candidateImages as $img) {
            $filename = $img['filename'];
            $relPath = $img['relative_path'];
            $strippedRel = (string) preg_replace('#^(public/|storage/app/public/)#', '', $relPath);

            if (str_contains($corpus, $filename) || ($strippedRel !== '' && str_contains($corpus, $strippedRel))) {
                continue;
            }

            $unusedAssets[] = $img;
            $detectedRelPaths[] = $relPath;
            $totalUnusedBytes += $img['size_bytes'];
            $byDirectory[$img['directory_group']] = ($byDirectory[$img['directory_group']] ?? 0) + 1;

            if ($hasUnusedTable) {
                StorageUnusedAsset::updateOrCreate(
                    ['relative_path' => $relPath],
                    [
                        'filename' => $filename,
                        'full_path' => $img['full_path'],
                        'directory_group' => $img['directory_group'],
                        'extension' => $img['extension'],
                        'size_bytes' => $img['size_bytes'],
                        'mime_type' => $img['mime_type'],
                        'status' => 'detected',
                        'last_scanned_at' => $now,
                    ]
                );
            }
        }

        if ($hasUnusedTable) {
            StorageUnusedAsset::where('status', 'detected')
                ->whereNotIn('relative_path', $detectedRelPaths)
                ->delete();
        }

        return [
            'total_scanned' => count($candidateImages),
            'unused_count' => count($unusedAssets),
            'unused_bytes' => $totalUnusedBytes,
            'formatted_bytes' => $this->formatBytes($totalUnusedBytes),
            'by_directory' => $byDirectory,
            'duration' => round(microtime(true) - $startTime, 2),
        ];
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function quarantineUnusedAssets(array $ids): int
    {
        if (! Schema::hasTable('storage_unused_assets')) {
            return 0;
        }

        $assets = StorageUnusedAsset::whereIn('id', $ids)->where('status', 'detected')->get();
        $count = 0;
        $quarantineBase = storage_path('app/quarantine/assets/'.date('Y-m-d'));

        if (! is_dir($quarantineBase)) {
            File::makeDirectory($quarantineBase, 0755, true);
        }

        $retentionDays = (int) $this->getRetentionRule('retention_days', 14);

        foreach ($assets as $asset) {
            if (File::exists($asset->full_path)) {
                $targetPath = $quarantineBase.'/'.uniqid('asset_').'_'.$asset->filename;
                if (File::move($asset->full_path, $targetPath)) {
                    $asset->update(['status' => 'quarantined', 'quarantined_path' => $targetPath]);

                    if (Schema::hasTable('storage_quarantined_files')) {
                        StorageQuarantinedFile::create([
                            'original_path' => $asset->full_path,
                            'quarantine_path' => str_replace(storage_path('app/'), '', $targetPath),
                            'file_name' => $asset->filename,
                            'file_size' => $asset->size_bytes,
                            'file_hash_sha256' => $asset->file_hash,
                            'quarantined_by' => auth()->id(),
                            'expires_at' => now()->addDays($retentionDays),
                            'status' => 'active',
                        ]);
                    }
                    $count++;
                }
            }
        }

        return $count;
    }

    public function restoreUnusedAsset(int $id): bool
    {
        if (! Schema::hasTable('storage_unused_assets')) {
            return false;
        }

        $asset = StorageUnusedAsset::find($id);
        if (! $asset || $asset->status !== 'quarantined' || ! $asset->quarantined_path) {
            return false;
        }

        if (File::exists($asset->quarantined_path)) {
            $destDir = dirname($asset->full_path);
            if (! is_dir($destDir)) {
                File::makeDirectory($destDir, 0755, true);
            }

            if (File::move($asset->quarantined_path, $asset->full_path)) {
                $asset->update(['status' => 'detected', 'quarantined_path' => null]);

                if (Schema::hasTable('storage_quarantined_files')) {
                    $relQuarantinePath = str_replace(storage_path('app/'), '', $asset->quarantined_path);
                    StorageQuarantinedFile::whereIn('quarantine_path', [$asset->quarantined_path, $relQuarantinePath])
                        ->update(['status' => 'restored', 'restored_at' => now()]);
                }

                $this->invalidateStorageCaches();

                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function deleteUnusedAssetsPermanently(array $ids): int
    {
        if (! Schema::hasTable('storage_unused_assets')) {
            return 0;
        }

        $assets = StorageUnusedAsset::whereIn('id', $ids)->get();
        $count = 0;

        foreach ($assets as $asset) {
            $pathToDelete = $asset->status === 'quarantined' ? $asset->quarantined_path : $asset->full_path;
            if ($pathToDelete && File::exists($pathToDelete)) {
                File::delete($pathToDelete);
            }

            if ($asset->quarantined_path && Schema::hasTable('storage_quarantined_files')) {
                $relQuarantinePath = str_replace(storage_path('app/'), '', $asset->quarantined_path);
                StorageQuarantinedFile::whereIn('quarantine_path', [$asset->quarantined_path, $relQuarantinePath])
                    ->update(['status' => 'purged', 'purged_at' => now()]);
            }

            $asset->delete();
            $count++;
        }

        return $count;
    }

    public function whitelistUnusedAsset(int $id, string $reason = 'Aset Template Aktif'): bool
    {
        if (! Schema::hasTable('storage_unused_assets')) {
            return false;
        }

        $asset = StorageUnusedAsset::find($id);
        if (! $asset) {
            return false;
        }

        if (Schema::hasTable('storage_whitelists')) {
            StorageWhitelist::create([
                'pattern_type' => 'path',
                'pattern_value' => $asset->filename,
                'description' => $reason.' ('.$asset->relative_path.')',
                'created_by' => auth()->id() ?? 1,
            ]);
        }

        $asset->update(['status' => 'whitelisted']);

        return true;
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function generateBackupZip(array $ids): ?string
    {
        if (empty($ids) || ! class_exists('ZipArchive') || ! Schema::hasTable('storage_unused_assets')) {
            return null;
        }

        $assets = StorageUnusedAsset::whereIn('id', $ids)->get();
        if ($assets->isEmpty()) {
            return null;
        }

        $tempDir = storage_path('app/temp');
        if (! is_dir($tempDir)) {
            File::makeDirectory($tempDir, 0755, true);
        }

        $zipFullPath = $tempDir.'/unused_assets_backup_'.date('Ymd_His').'.zip';
        $zip = new ZipArchive;
        if ($zip->open($zipFullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            foreach ($assets as $asset) {
                $filePath = $asset->status === 'quarantined' ? $asset->quarantined_path : $asset->full_path;
                if ($filePath && File::exists($filePath)) {
                    $zip->addFile($filePath, $asset->relative_path);
                }
            }
            $zip->close();

            return $zipFullPath;
        }

        return null;
    }

    public function getRetentionRule(string $key, mixed $default = null): mixed
    {
        if (! Schema::hasTable('storage_retention_rules')) {
            return $default;
        }

        return StorageRetentionRule::get($key, $default);
    }

    protected function invalidateStorageCaches(): void
    {
        Cache::forget('storage_health_score');
        Cache::forget('storage_breakdown_v5');
        Cache::forget('storage_disk_usage_v2');
        Cache::forget('storage_large_files_v3');
        Cache::forget('storage_duplicate_files_v1');
    }

    /**
     * @return array<string, string>
     */
    protected function getScanRoots(): array
    {
        return [
            'public' => storage_path('app/public'),
            'private' => storage_path('app/private'),
        ];
    }

    protected function shouldSkipSystemPath(string $diskLabel, string $relativePath): bool
    {
        $normalized = $this->normalizeRelativePath($relativePath);
        if ($normalized === '') {
            return true;
        }

        $firstSegment = explode('/', $normalized)[0] ?? '';

        if ($diskLabel === 'private' && in_array($firstSegment, ['backups', 'backup-temp', 'quarantine', 'livewire-tmp'], true)) {
            return true;
        }

        return false;
    }

    /**
     * @param  array<int, array{table: string, column: string, record_id: string|int, path: string}>  $registeredFiles
     * @return array<string, true>
     */
    private function buildRegisteredLookup(array $registeredFiles): array
    {
        $lookup = [];
        foreach ($registeredFiles as $reg) {
            $normalized = $this->normalizeRelativePath((string) ($reg['path'] ?? ''));
            if ($normalized !== '') {
                $lookup[$normalized] = true;
            }
        }

        return $lookup;
    }

    /**
     * @param  array<string, true>  $registeredLookup
     */
    private function isPathInRegisteredRegistry(string $relativePath, string $diskLabel, array $registeredLookup): bool
    {
        $normalizedRel = $this->normalizeRelativePath($relativePath);
        if ($normalizedRel === '') {
            return false;
        }

        $candidates = [
            $normalizedRel,
            $diskLabel.'/'.$normalizedRel,
            ($diskLabel === 'public' ? 'storage/'.$normalizedRel : 'private/'.$normalizedRel),
        ];

        foreach ($candidates as $candidate) {
            if (isset($registeredLookup[$candidate])) {
                return true;
            }
        }

        return false;
    }

    private function normalizeRelativePath(string $path): string
    {
        $clean = str_replace('\\', '/', trim($path));
        $clean = ltrim($clean, '/');

        if (str_starts_with($clean, 'storage/app/public/')) {
            $clean = substr($clean, strlen('storage/app/public/'));
        } elseif (str_starts_with($clean, 'storage/app/private/')) {
            $clean = substr($clean, strlen('storage/app/private/'));
        } elseif (str_starts_with($clean, 'public/')) {
            $clean = substr($clean, strlen('public/'));
        } elseif (str_starts_with($clean, 'storage/')) {
            $clean = substr($clean, strlen('storage/'));
        } elseif (str_starts_with($clean, 'private/')) {
            $clean = substr($clean, strlen('private/'));
        }

        return ltrim($clean, '/');
    }

    /**
     * @return Collection<int, object>
     */
    private function getActiveWhitelists(): Collection
    {
        $rules = collect();

        if (Schema::hasTable('storage_whitelists')) {
            $rules = StorageWhitelist::where('is_active', true)->get();
        }

        foreach ($this->getStoredWhitelistPatterns() as $pattern) {
            $rules->push((object) [
                'pattern_type' => 'path',
                'pattern_value' => $pattern,
            ]);
        }

        return $rules;
    }

    /**
     * @return array<int, string>
     */
    private function getStoredWhitelistPatterns(): array
    {
        $raw = $this->getRetentionRule(self::WHITELIST_RULE_KEY);
        if (! is_string($raw) || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : [];
    }

    /**
     * @param  array<int, string>  $patterns
     */
    private function saveStoredWhitelistPatterns(array $patterns, ?int $userId = null): void
    {
        if (! Schema::hasTable('storage_retention_rules')) {
            return;
        }

        StorageRetentionRule::updateOrCreate(
            ['key' => self::WHITELIST_RULE_KEY],
            [
                'value' => json_encode(array_values(array_unique($patterns))),
                'description' => 'Daftar path whitelist Storage Center',
                'is_active' => true,
                'updated_by' => $userId,
            ]
        );
    }

    /**
     * @param  Collection<int, object>  $whitelists
     */
    private function isFileWhitelisted(string $relativePath, string $filename, string $extension, Collection $whitelists): bool
    {
        if (in_array($filename, ['.gitignore', '.gitkeep', '.DS_Store', 'Thumbs.db'], true)) {
            return true;
        }

        foreach ($whitelists as $rule) {
            $type = (string) ($rule->pattern_type ?? '');
            $val = (string) ($rule->pattern_value ?? '');
            if ($type === 'extension' && strtolower($val) === $extension) {
                return true;
            }
            if ($type === 'path' && ($relativePath === $val || str_contains($relativePath, $val) || $filename === $val)) {
                return true;
            }
            if ($type === 'regex' && @preg_match($val, $relativePath)) {
                return true;
            }
        }

        return false;
    }

    private function resolveDiskFilePath(string $diskLabel, string $relativePath): ?string
    {
        try {
            $safe = PathJail::assertSafeRelativePath($relativePath);
        } catch (Throwable) {
            return null;
        }

        if ($safe === '') {
            return null;
        }

        return $diskLabel === 'private'
            ? storage_path('app/private/'.$safe)
            : storage_path('app/public/'.$safe);
    }

    private function moveFileSafely(string $source, string $target): bool
    {
        if (@rename($source, $target)) {
            return true;
        }

        if (File::copy($source, $target)) {
            File::delete($source);

            return true;
        }

        return false;
    }

    private function getDirectorySize(string $directory): int
    {
        if (! File::exists($directory)) {
            return 0;
        }

        $size = 0;
        try {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY,
                \RecursiveIteratorIterator::CATCH_GET_CHILD
            );
            foreach ($iterator as $file) {
                try {
                    if ($file->isFile()) {
                        $size += (int) $file->getSize();
                    }
                } catch (Throwable) {
                    continue;
                }
            }
        } catch (Throwable) {
        }

        return $size;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getFilesInDirectory(string $directory, ?string $extensionFilter = null): array
    {
        $result = [];
        if (File::exists($directory)) {
            foreach (File::files($directory) as $file) {
                if ($extensionFilter && $file->getExtension() !== $extensionFilter) {
                    continue;
                }
                $result[] = [
                    'id' => md5($file->getPathname()),
                    'filename' => $file->getFilename(),
                    'path' => $file->getPathname(),
                    'size' => $file->getSize(),
                    'size_human' => $this->formatBytes($file->getSize()),
                    'date' => date('Y-m-d H:i:s', (int) $file->getMTime()),
                    'type' => $extensionFilter ?: 'file',
                ];
            }
        }

        usort($result, static fn (array $a, array $b): int => strtotime($b['date']) <=> strtotime($a['date']));

        return $result;
    }
}
