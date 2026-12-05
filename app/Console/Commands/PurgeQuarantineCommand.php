<?php

namespace App\Console\Commands;

use App\Services\System\StorageService;
use Illuminate\Console\Command;

class PurgeQuarantineCommand extends Command
{
    protected $signature = 'storage:purge-quarantine
                            {--dry-run : Only show files that would be purged without actually deleting them}
                            {--force : Skip interactive confirmation prompt}';

    protected $description = 'Purge expired files from the storage quarantine vault';

    public function handle(StorageService $storageService): int
    {
        $this->info('Starting quarantine vault purge inspection...');

        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');

        if (! $dryRun && ! $force && ! app()->runningUnitTests() && $this->input->isInteractive()) {
            $confirmed = $this->confirm('PERINGATAN: Berkas karantina yang melewati masa retensi akan dihapus permanen. Lanjutkan?', false);
            if (! $confirmed) {
                $this->warn('Purge quarantine cancelled by operator.');

                return Command::INVALID;
            }
        }

        $purgedCount = $storageService->purgeExpiredQuarantine($dryRun);

        if ($dryRun) {
            $this->warn("[DRY RUN] {$purgedCount} expired quarantined file(s) would be permanently purged.");
        } else {
            $this->info("Successfully purged {$purgedCount} expired quarantined file(s).");
        }

        return Command::SUCCESS;
    }
}
