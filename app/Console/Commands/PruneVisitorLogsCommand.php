<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Extensions\VisitorAndShortUrl\Models\WebAnalyticsVisit;
use App\Services\System\VisitorService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class PruneVisitorLogsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'visitors:prune
                            {--days=90 : Jumlah hari retensi log yang dipertahankan}
                            {--dry-run : Pratinjau jumlah log pengunjung yang akan dihapus tanpa mengubah database}
                            {--force : Lewati konfirmasi interaktif}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Bersihkan riwayat log pengunjung (web_analytics_visits) yang lebih tua dari batas hari yang ditentukan.';

    /**
     * Execute the console command.
     */
    public function handle(VisitorService $service): int
    {
        if (! Schema::hasTable('web_analytics_visits')) {
            $this->info('Tabel web_analytics_visits belum tersedia. Tidak ada log yang dibersihkan.');

            return self::SUCCESS;
        }

        $days = (int) $this->option('days');
        if ($days <= 0) {
            $days = 90;
        }

        $isDryRun = (bool) $this->option('dry-run');
        $isForce = (bool) $this->option('force');
        $cutoffDate = now()->subDays($days);

        if ($isDryRun) {
            $count = WebAnalyticsVisit::query()->where('visited_at', '<', $cutoffDate)->count();
            $this->warn("[DRY-RUN] Akan menghapus {$count} baris log visitor sebelum {$cutoffDate->toDateTimeString()} (>{$days} hari).");

            return self::SUCCESS;
        }

        if (! $isForce && ! app()->runningUnitTests() && $this->input->isInteractive()) {
            $confirmed = $this->confirm(
                "Hapus log visitor yang lebih tua dari {$days} hari (sebelum {$cutoffDate->toDateTimeString()})?",
                false
            );
            if (! $confirmed) {
                $this->warn('Pembersihan log visitor dibatalkan oleh operator.');

                return self::INVALID;
            }
        }

        $this->info("Menghapus log visitor yang lebih tua dari {$days} hari (sebelum {$cutoffDate->toDateTimeString()})...");

        $deletedCount = WebAnalyticsVisit::query()
            ->where('visited_at', '<', $cutoffDate)
            ->delete();

        $service->flushCache();

        $this->info("Selesai. Berhasil membersihkan {$deletedCount} baris log visitor.");

        return self::SUCCESS;
    }
}
