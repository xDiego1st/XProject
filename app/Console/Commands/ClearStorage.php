<?php

namespace App\Console\Commands;

use App\Services\DinamisForm\DynamicFormDummyMediaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Symfony\Component\Console\Output\BufferedOutput;

class ClearStorage extends Command
{
    protected $signature = 'storage:clear
                            {--force : Izinkan eksekusi di lingkungan production dan lewati konfirmasi interaktif}
                            {--dry-run : Pratinjau file dan direktori yang akan dibersihkan tanpa mengubah storage}';

    protected $description = 'Bersihkan storage/app/public, pastikan direktori wajib & symlink public/storage, lalu clear cache.';

    protected array $requiredPublicDirs = [
        'profile-photos',
        'uploads',
        'signatures',
        'file-excel',
    ];

    protected function section(string $title): void
    {
        $this->newLine();
        $this->line(str_repeat('═', 60));
        $this->info('  '.$title);
        $this->line(str_repeat('═', 60));
    }

    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $isForce = (bool) $this->option('force');
        $storagePath = storage_path('app/public');
        $publicLinkPath = public_path('storage');

        if (! $isDryRun && app()->isProduction() && ! $isForce) {
            $this->error('Perintah storage:clear diblokir di lingkungan production tanpa flag --force (gunakan --dry-run untuk simulasi).');

            return self::FAILURE;
        }

        if (! $isDryRun && ! $isForce && ! app()->runningUnitTests() && $this->input->isInteractive()) {
            $confirmed = $this->confirm(
                "PERINGATAN: Perintah ini akan menghapus seluruh berkas root dan direktori non-wajib di [{$storagePath}]. Lanjutkan?",
                false
            );

            if (! $confirmed) {
                $this->warn('Operasi storage:clear dibatalkan oleh operator.');

                return self::INVALID;
            }
        }

        $deletedRootFilesCount = 0;
        $deletedDirs = [];
        $ensuredDirs = [];

        $this->section($isDryRun ? 'STORAGE CLEANER [DRY-RUN] • Kaiser Edition' : 'STORAGE CLEANER • Kaiser Edition');

        // 1. HAPUS FILE / FOLDER TIDAK WAJIB
        $this->comment($isDryRun ? "[DRY-RUN] Memindai konten di: {$storagePath}" : "Menghapus konten lama di: {$storagePath}");

        if (File::isDirectory($storagePath)) {
            $files = File::files($storagePath);
            $directories = File::directories($storagePath);

            $deletedRootFilesCount = count($files);
            if (! $isDryRun) {
                File::delete($files);
            }

            foreach ($directories as $directory) {
                $dirName = basename($directory);

                if (! in_array($dirName, $this->requiredPublicDirs, true)) {
                    if ($isDryRun) {
                        $this->line("• [DRY-RUN] Akan menghapus direktori tidak wajib: {$dirName}");
                        $deletedDirs[] = $dirName;
                    } elseif (File::deleteDirectory($directory)) {
                        $this->line("• Menghapus direktori tidak wajib: {$dirName}");
                        $deletedDirs[] = $dirName;
                    }
                }
            }

            sort($deletedDirs, SORT_NATURAL);

        } else {
            if ($isDryRun) {
                $this->warn('[DRY-RUN] Folder storage/app/public belum ada dan akan dibuat baru.');
            } else {
                $this->warn('Folder storage/app/public belum ada, membuat baru...');
                File::makeDirectory($storagePath, 0775, true, true);
            }
        }

        // 2. PASTIKAN DIREKTORI WAJIB
        $this->section('MEMASTIKAN DIREKTORI WAJIB');

        foreach ($this->requiredPublicDirs as $subDir) {
            $dirPath = storage_path("app/public/{$subDir}");

            if (! File::isDirectory($dirPath)) {
                if ($isDryRun) {
                    $this->line("• [DRY-RUN] Akan membuat direktori wajib: {$subDir}");
                } else {
                    $this->line("• Membuat direktori wajib: {$subDir}");
                    File::makeDirectory($dirPath, 0775, true, true);
                }
            } else {
                $this->line("• Direktori wajib sudah ada: {$subDir}");
            }

            if (! $isDryRun) {
                @chmod($dirPath, 0775);
            }
            $ensuredDirs[] = $subDir;
        }

        if ($isDryRun) {
            $this->section('RINGKASAN [DRY-RUN]');
            $this->info('✔ Dry-run selesai: tidak ada file, direktori, symlink, atau cache yang diubah.');
            $this->line('');
            $this->line('📌 File root yang akan dihapus: '.$deletedRootFilesCount);
            $this->line('📌 Direktori tidak wajib yang akan dihapus: '.($deletedDirs ? implode(', ', $deletedDirs) : '-'));
            $this->line('📌 Direktori wajib yang dipastikan: '.($ensuredDirs ? implode(', ', $ensuredDirs) : '-'));

            return self::SUCCESS;
        }

        // 3. PERBAIKI SYMLINK
        $this->section('PERBAIKAN SYMLINK public/storage');

        if (is_link($publicLinkPath)) {
            $this->warn('Menghapus symlink public/storage lama...');
            unlink($publicLinkPath);
        } elseif (File::isDirectory($publicLinkPath)) {
            $this->warn('Menghapus folder public/storage lama...');
            File::deleteDirectory($publicLinkPath);
        }

        if (! File::exists($publicLinkPath) && ! is_link($publicLinkPath)) {
            $this->info('Membuat symlink public/storage → storage/app/public ...');
            Artisan::call('storage:link', [], new BufferedOutput);
        }

        // Pastikan symlink public/database/data untuk berkas dummy form dinamis
        DynamicFormDummyMediaService::ensurePublicSymlink();

        // 4. CLEAR CACHE
        $this->section('CLEAR CACHE LARAVEL');

        $this->comment('Membersihkan cache Laravel (config, route, view, dll)...');
        Artisan::call('optimize:clear', [], new BufferedOutput);

        // 5. RINGKASAN
        $this->section('RINGKASAN');

        $this->info('✔ Storage directories cleaned, required directories ensured, and cache cleared.');

        $this->line('');
        $this->line('📌 File root dihapus: '.$deletedRootFilesCount);
        $this->line('📌 Direktori tidak wajib dihapus: '.($deletedDirs ? implode(', ', $deletedDirs) : '-'));
        $this->line('📌 Direktori wajib dipastikan ada: '.($ensuredDirs ? implode(', ', $ensuredDirs) : '-'));
        $this->line('📌 Symlink public/storage: '.(is_link($publicLinkPath) ? 'OK (symlink terdeteksi)' : 'Perlu dicek manual'));

        $this->newLine();
        $this->info('✅ Selesai menjalankan storage:clear');

        return self::SUCCESS;
    }
}
