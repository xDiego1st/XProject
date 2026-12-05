<?php

namespace App\Console\Commands;

use App\Services\DinamisForm\DynamicFormDummyMediaService;
use Illuminate\Console\Command;

class GenerateDynamicFormDummyMediaCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dinamis-form:generate-dummy-media {--force : Hapus dan generate ulang seluruh berkas dummy skema}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Memindai seluruh skema form di database dan men-generate berkas dummy media (file & camera) ke dalam folder yang ditentukan';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Memindai seluruh skema formulir aktif di database...');

        if ($this->option('force')) {
            $dir = DynamicFormDummyMediaService::getDataPath();
            $existing = glob($dir.DIRECTORY_SEPARATOR.'dummy_*.*');
            foreach ($existing as $f) {
                if (file_exists($f)) {
                    @unlink($f);
                }
            }
            $this->warn('Berkas dummy lama telah dibersihkan.');
        }

        $results = DynamicFormDummyMediaService::generateForAllDatabaseSchemas();

        $rows = [];
        foreach ($results as $filename => $fullPath) {
            $size = file_exists($fullPath) ? number_format(filesize($fullPath) / 1024, 1).' KB' : 'Missing';
            $mime = file_exists($fullPath) ? mime_content_type($fullPath) : 'Unknown';
            $rows[] = [$filename, $mime, $size, $fullPath];
        }

        $this->table(['Nama File Dummy', 'MIME Type', 'Ukuran', 'Lokasi File'], $rows);
        $this->info('✔ Berhasil men-generate '.count($results).' berkas dummy media dinamis!');

        return Command::SUCCESS;
    }
}
