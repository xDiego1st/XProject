<?php

namespace App\Console\Commands;

use App\Services\System\StorageService;
use Illuminate\Console\Command;

class PurgeQuarantineCommand extends Command
{
    protected $signature = 'storage:purge-quarantine {--dry-run : Only show files that would be purged without actually deleting them}';

    protected $description = 'Purge expired files from the storage quarantine vault';

    public function handle(StorageService $storageService): int
    {
        $this->info('Starting quarantine vault purge inspection...');

        $dryRun = $this->option('dry-run');

        $purgedCount = $storageService->purgeExpiredQuarantine($dryRun);

        if ($dryRun) {
            $this->warn("[DRY RUN] {$purgedCount} expired quarantined file(s) would be permanently purged.");
        } else {
            $this->info("Successfully purged {$purgedCount} expired quarantined file(s).");
        }

        return Command::SUCCESS;
    }
}
