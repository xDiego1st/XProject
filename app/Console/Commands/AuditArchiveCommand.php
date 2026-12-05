<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Platform\Audit\AuditArchiveService;
use Illuminate\Console\Command;
use Throwable;

class AuditArchiveCommand extends Command
{
    protected $signature = 'audit:archive {--days= : Retention days before archiving old audit logs}';

    protected $description = 'Export aged audit logs to encrypted .jsonl.gz + .sha256 manifest on private disk and prune archived rows';

    public function handle(AuditArchiveService $archiveService): int
    {
        $daysOption = $this->option('days');
        $days = ($daysOption !== null && $daysOption !== '')
            ? max(1, (int) $daysOption)
            : null;

        try {
            $result = $archiveService->archive($days);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($result['archived_count'] === 0) {
            $this->info("No audit logs older than {$result['retention_days']} days outside the active partition.");

            return self::SUCCESS;
        }

        $this->info("Archived {$result['archived_count']} audit log(s) to [{$result['disk']}:{$result['archive_path']}] (sha256={$result['sha256']}).");

        return self::SUCCESS;
    }
}
