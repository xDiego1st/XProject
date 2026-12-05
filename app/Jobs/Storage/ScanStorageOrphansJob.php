<?php

declare(strict_types=1);

namespace App\Jobs\Storage;

use App\Platform\TaskQueue\TrackedJob;
use App\Services\System\StorageService;
use Throwable;

class ScanStorageOrphansJob extends TrackedJob
{
    public int $tries = 1;

    public int $timeout = 1800;

    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public bool $deep = true,
        public ?int $initiatedBy = null,
        string $token = '',
        array $meta = [],
    ) {
        parent::__construct($token, $meta);
    }

    public function handle(StorageService $storageService): void
    {
        if ($this->token !== '') {
            $this->progressInit($this->token, 100);
            $this->progressTick($this->token, 5, 'Mengumpulkan manifest berkas terdaftar...');
        }

        $this->checkCancelled();

        try {
            $processed = 0;

            $scan = $storageService->runBiDirectionalScan(
                deep: $this->deep,
                userId: $this->initiatedBy,
                onProgress: function (int $current, int $estimatedTotal, string $message) use (&$processed): void {
                    $this->checkCancelled();

                    if ($this->token !== '' && ($current - $processed >= 20 || $current <= 5)) {
                        $processed = $current;
                        $percent = $estimatedTotal > 0 ? min(95, max(10, (int) floor(($current / $estimatedTotal) * 90))) : 50;
                        $this->progressSet($this->token, $percent, 100, $message);
                    }
                }
            );

            if ($this->token !== '') {
                $this->progressDone(
                    $this->token,
                    "Pemindaian selesai: {$scan->total_files_scanned} berkas dipindai, {$scan->orphaned_files_count} berkas hantu terdeteksi."
                );
            }
        } catch (Throwable $e) {
            throw $e;
        }
    }
}
