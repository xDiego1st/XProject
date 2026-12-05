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
    protected $signature = 'notifications:clean {--days=60 : Number of days to keep}';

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
        $days = (int) $this->option('days');
        $cutoff = Carbon::now()->subDays($days);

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
