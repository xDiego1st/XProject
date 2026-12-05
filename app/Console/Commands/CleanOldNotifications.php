<?php

namespace App\Console\Commands;

use App\Models\Notification;
use App\Models\NotificationUserRead;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CleanOldNotifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notifications:clean
                            {--days=60 : Number of days to keep (minimum 1)}
                            {--dry-run : Preview number of notifications that would be deleted without deleting}
                            {--force : Skip interactive confirmation prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up read and expired notifications older than specified days';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $isDryRun = (bool) $this->option('dry-run');
        $isForce = (bool) $this->option('force');
        $cutoff = Carbon::now()->subDays($days);

        if ($isDryRun) {
            $readsCount = NotificationUserRead::where('read_at', '<', $cutoff)->count();
            $notifsCount = Notification::where('created_at', '<', $cutoff)->count();
            $this->warn("[DRY-RUN] Akan menghapus {$notifsCount} notifikasi dan {$readsCount} riwayat tanda baca sebelum {$cutoff->toDateString()} (>{$days} hari).");

            return Command::SUCCESS;
        }

        if (! $isForce && ! app()->runningUnitTests() && $this->input->isInteractive()) {
            $confirmed = $this->confirm(
                "Hapus notifikasi dan riwayat baca yang lebih lama dari {$days} hari (sebelum {$cutoff->toDateString()})?",
                false
            );
            if (! $confirmed) {
                $this->warn('Pembersihan notifikasi dibatalkan oleh operator.');

                return Command::INVALID;
            }
        }

        $this->info("Membersihkan notifikasi yang lebih lama dari {$days} hari (sebelum {$cutoff->toDateString()})...");

        // 1. Delete old user read receipts
        $deletedReads = NotificationUserRead::where('read_at', '<', $cutoff)->delete();

        // 2. Delete old notifications
        $deletedNotifs = Notification::where('created_at', '<', $cutoff)->delete();

        $this->info('Pembersihan selesai:');
        $this->line("  - {$deletedNotifs} notifikasi lama dihapus.");
        $this->line("  - {$deletedReads} riwayat tanda baca dihapus.");

        return Command::SUCCESS;
    }
}
