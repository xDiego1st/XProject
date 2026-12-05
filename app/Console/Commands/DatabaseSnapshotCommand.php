<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Platform\System\Database\DatabaseMonitorService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class DatabaseSnapshotCommand extends Command
{
    protected $signature = 'db:monitor-snapshot {--connection= : Nama koneksi database target (default: database.default)}';

    protected $description = 'Ambil snapshot metrik pemantau database dan evaluasi anomali SUPER-ADMIN (NFR-OBS-003).';

    public function handle(DatabaseMonitorService $monitorService): int
    {
        if (! Schema::hasTable('db_monitor_snapshots')) {
            $this->warn('Tabel db_monitor_snapshots belum tersedia.');

            return self::SUCCESS;
        }

        $connectionOption = $this->option('connection');
        $connection = is_string($connectionOption) && $connectionOption !== '' ? $connectionOption : null;

        $snapshot = $monitorService->captureSnapshot($connection);

        $this->info(sprintf(
            'Snapshot database [%s] tercatat: %d/%d koneksi aktif, cache hit %.2f%%, deadlocks %d.',
            $snapshot->connection_name,
            $snapshot->active_connections,
            $snapshot->max_connections,
            (float) $snapshot->cache_hit_ratio,
            $snapshot->deadlocks_count,
        ));

        return self::SUCCESS;
    }
}
