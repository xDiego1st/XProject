<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditEnsurePartitionsCommand extends Command
{
    protected $signature = 'audit:ensure-partitions {--months-ahead=3 : Number of future monthly partitions to pre-create on PostgreSQL}';

    protected $description = 'Ensure monthly PostgreSQL range partitions exist for system_audit_logs to prevent partition rot.';

    public function handle(): int
    {
        if (! Schema::hasTable('system_audit_logs')) {
            $this->warn('Tabel system_audit_logs belum tersedia.');

            return self::SUCCESS;
        }

        $connection = DB::connection();
        $driver = $connection->getDriverName();

        if ($driver !== 'pgsql') {
            $this->info("Driver [{$driver}] menggunakan tabel datar untuk system_audit_logs; partisi bulanan PostgreSQL dilewati.");

            return self::SUCCESS;
        }

        $isPartitioned = (bool) $connection->selectOne(
            "SELECT EXISTS (
                SELECT 1
                FROM pg_partitioned_table pt
                JOIN pg_class c ON c.oid = pt.partrelid
                WHERE c.relname = 'system_audit_logs'
            ) AS partitioned"
        )?->partitioned;

        if (! $isPartitioned) {
            $this->warn('Tabel system_audit_logs pada PostgreSQL bukan partitioned table; tidak ada partisi yang dibuat.');

            return self::SUCCESS;
        }

        $monthsAhead = max(1, min(12, (int) $this->option('months-ahead')));
        $startOfCurrentMonth = CarbonImmutable::now()->startOfMonth();
        $created = 0;

        for ($offset = 0; $offset <= $monthsAhead; $offset++) {
            $monthStart = $startOfCurrentMonth->addMonths($offset);
            $monthEnd = $monthStart->addMonth();
            $partitionSuffix = $monthStart->format('Y_m');
            $partitionTable = "system_audit_logs_{$partitionSuffix}";

            // Strict identifier validation before DDL interpolation
            if (! preg_match('/^system_audit_logs_\d{4}_\d{2}$/', $partitionTable)) {
                continue;
            }

            $fromBound = $monthStart->format('Y-m-01 00:00:00');
            $toBound = $monthEnd->format('Y-m-01 00:00:00');

            $connection->statement(
                "CREATE TABLE IF NOT EXISTS {$partitionTable} PARTITION OF system_audit_logs FOR VALUES FROM ('{$fromBound}') TO ('{$toBound}')"
            );
            $created++;
        }

        $this->info("Berhasil memastikan {$created} partisi bulanan system_audit_logs (bulan ini + {$monthsAhead} bulan ke depan).");

        return self::SUCCESS;
    }
}
