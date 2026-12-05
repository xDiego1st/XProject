<?php

namespace App\Jobs\Tracked;

use App\Exports\UserExport;
use App\Platform\TaskQueue\JobProgress;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ExportUserJob extends TrackedJob
{
    public int $tries = 1;

    public int $timeout = 1800;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public array $filters,
        string $token,
        array $meta = []
    ) {
        parent::__construct($token, $meta);
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Generate Export Class yang sudah kita buat
        $export = new UserExport($this->filters);

        // Hitung total data yang akan diekspor (diambil dari query milik UserExport)
        $total = $export->query()->count();

        $this->progressInit($this->token, $total, [
            'title' => $this->meta['title'] ?? 'Export Data Pengguna',
            'message' => 'Membuat file Excel...',
        ]);

        if ($total === 0) {
            Log::warning('ExportUserJob: Tidak ada data untuk di-export.');
            $this->progressDone($this->token, 'Tidak ada data pengguna yang ditemukan.');

            return;
        }

        // Simpan file Excel pada private disk agar lolos realpath jail SchedulerTaskDownloadController
        $privateDisk = (string) config('platform.storage.private_disk', 'local');
        $fileName = 'users_export_'.now()->format('Ymd_His').'_'.substr($this->token, 0, 8).'.xlsx';
        $filePath = 'exports/'.$fileName;

        Excel::store($export, $filePath, $privateDisk);

        // Progress bar langsung lompat ke 100% setelah library selesai men-generate file
        $this->progressTick($this->token, $total);

        // Kirim sinyal DOWNLOAD dengan absolute path pada private disk
        $absolutePath = Storage::disk($privateDisk)->path($filePath);
        JobProgress::registerTempStoragePath($this->token, $absolutePath);
        $finalMsg = "DOWNLOAD:{$absolutePath}";

        Log::info('ExportUserJob: Berhasil membuat file '.$fileName);
        $this->progressDone($this->token, $finalMsg);
    }
}
