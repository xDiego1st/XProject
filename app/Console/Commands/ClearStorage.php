<?php

namespace App\Console\Commands;

use App\Services\DinamisForm\DynamicFormDummyMediaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Symfony\Component\Console\Output\BufferedOutput;

class ClearStorage extends Command
{
    protected $signature = 'storage:clear';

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
        $storagePath = storage_path('app/public');
        $publicLinkPath = public_path('storage');

        $deletedRootFilesCount = 0;
        $deletedDirs = [];
        $ensuredDirs = [];

        $this->section('STORAGE CLEANER • Kaiser Edition');

        // 1. HAPUS FILE / FOLDER TIDAK WAJIB
        $this->comment("Menghapus konten lama di: {$storagePath}");

        if (File::isDirectory($storagePath)) {
            $files = File::files($storagePath);
            $directories = File::directories($storagePath);

            $deletedRootFilesCount = count($files);
            File::delete($files);

            foreach ($directories as $directory) {
                $dirName = basename($directory);

                if (! in_array($dirName, $this->requiredPublicDirs, true)) {
                    if (File::deleteDirectory($directory)) {
                        $this->line("• Menghapus direktori tidak wajib: {$dirName}");
                        $deletedDirs[] = $dirName;
                    }
                }
            }

            sort($deletedDirs, SORT_NATURAL);

        } else {
            $this->warn('Folder storage/app/public belum ada, membuat baru...');
            File::makeDirectory($storagePath, 0775, true, true);
        }

        // 2. PASTIKAN DIREKTORI WAJIB
        $this->section('MEMASTIKAN DIREKTORI WAJIB');

        foreach ($this->requiredPublicDirs as $subDir) {
            $dirPath = storage_path("app/public/{$subDir}");

            if (! File::isDirectory($dirPath)) {
                $this->line("• Membuat direktori wajib: {$subDir}");
                File::makeDirectory($dirPath, 0775, true, true);
            } else {
                $this->line("• Direktori wajib sudah ada: {$subDir}");
            }

            @chmod($dirPath, 0775);
            $ensuredDirs[] = $subDir;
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
