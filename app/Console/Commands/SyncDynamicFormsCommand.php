<?php

namespace App\Console\Commands;

use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormField;
use App\Models\ServiceCatalog;
use App\Services\DinamisForm\DynamicFormDummyMediaService;
use App\Services\DinamisForm\DynamicFormSyncTracker;
use App\Services\StatusRegistry;
use Database\Seeders\FormSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SyncDynamicFormsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'forms:update
                            {--form= : Slug formulir spesifik yang terdaftar}
                            {--clean : Hapus field & section usang yang tidak ada di seeder (default: aktif)}
                            {--no-clean : Lewati pembersihan field usang}
                            {--force : Lewati konfirmasi di lingkungan production}';

    /**
     * Command aliases.
     *
     * @var array<string>
     */
    protected $aliases = [
        'forms:sync',
        'forms:refresh',
        'dinamis-form:update',
        'dinamis-form:sync',
    ];

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronisasi skema formulir dinamis (sections & fields) dari seeder tanpa perlu migrate:fresh';

    /**
     * Resolve registry formulir dinamis secara dinamis dari konfigurasi & database.
     *
     * @return array<string, array{name: string, seeder: class-string}>
     */
    protected function resolveFormRegistry(): array
    {
        $registry = [];

        $configured = config('dinamis-form.sync_registry', []);
        if (is_array($configured)) {
            foreach ($configured as $slug => $meta) {
                if (is_string($slug) && $slug !== '' && is_array($meta) && ! empty($meta['seeder'])) {
                    $registry[$slug] = [
                        'name' => (string) ($meta['name'] ?? $slug),
                        'seeder' => (string) $meta['seeder'],
                    ];
                }
            }
        }

        if (Schema::hasTable('forms')) {
            $forms = Form::query()
                ->orderBy('id')
                ->get(['id', 'slug', 'name']);

            foreach ($forms as $form) {
                $slug = (string) $form->slug;
                if ($slug !== '' && ! isset($registry[$slug])) {
                    $registry[$slug] = [
                        'name' => (string) ($form->name ?: $slug),
                        'seeder' => FormSeeder::class,
                    ];
                }
            }
        }

        if ($registry === []) {
            $registry['default'] = [
                'name' => 'Formulir Dinamis Default',
                'seeder' => FormSeeder::class,
            ];
        }

        return $registry;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (app()->isProduction() && ! $this->option('force')) {
            if ($this->input->isInteractive()) {
                $confirmed = $this->confirm(
                    'PERINGATAN: Anda berada di lingkungan production. Sinkronisasi skema formulir (termasuk pruning field usang) dapat mengubah struktur form aktif. Lanjutkan?',
                    false
                );
                if (! $confirmed) {
                    $this->warn('Sinkronisasi formulir dibatalkan oleh operator.');

                    return self::INVALID;
                }
            } else {
                $this->error('Perintah forms:update diblokir di lingkungan production tanpa flag --force.');

                return self::FAILURE;
            }
        }

        $startTime = microtime(true);

        $this->newLine();
        $this->line(' <fg=white;bg=blue;options=bold> PROJECT STARTER </> <fg=cyan;options=bold>Dynamic Forms Schema Synchronizer</>');
        $this->line(' <fg=gray>Memperbarui struktur formulir dinamis langsung dari seeder tanpa menghapus data pemohon.</>');
        $this->newLine();

        $selectedSlug = $this->option('form');
        $shouldClean = ! $this->option('no-clean');
        $formRegistry = $this->resolveFormRegistry();

        // Validasi jika user menentukan form tertentu
        if ($selectedSlug) {
            if (! array_key_exists($selectedSlug, $formRegistry)) {
                $this->error("Formulir dengan slug '{$selectedSlug}' tidak ditemukan dalam registry!");
                $this->line('Daftar slug yang tersedia:');
                foreach (array_keys($formRegistry) as $slug) {
                    $this->line(" - <fg=yellow>{$slug}</> ({$formRegistry[$slug]['name']})");
                }

                return Command::FAILURE;
            }

            $targets = [$selectedSlug => $formRegistry[$selectedSlug]];
            $this->info("Target sinkronisasi: <fg=yellow>{$selectedSlug}</> ({$formRegistry[$selectedSlug]['name']})");
        } else {
            $targets = $formRegistry;
            $this->info('Target sinkronisasi: <fg=green>Seluruh formulir dinamis ('.count($targets).' formulir)</>');
        }

        if ($shouldClean) {
            $this->comment('Mode pembersihan: <fg=green>Aktif</> (Field atau section usang yang dihapus di seeder akan otomatis dibersihkan)');
        } else {
            $this->comment('Mode pembersihan: <fg=yellow>Non-aktif</> (Hanya menambah atau memperbarui field, tidak menghapus)');
        }
        $this->newLine();

        // Konfigurasi flag pruning pada tracker
        DynamicFormSyncTracker::$shouldPrune = $shouldClean;

        $summaryRows = [];
        $allPrunedFields = [];
        $allPrunedSections = [];

        foreach ($targets as $slug => $meta) {
            $seederClass = $meta['seeder'];
            $this->output->write(" Memproses <fg=yellow>{$slug}</> ... ");

            // Cari form ID awal jika sudah ada di DB
            $form = Form::where('slug', $slug)->first();
            if ($form) {
                DynamicFormSyncTracker::reset($form->id);
            }

            try {
                // Eksekusi seeder
                $seederInstance = app($seederClass);
                if (method_exists($seederInstance, 'setCommand')) {
                    $seederInstance->setCommand($this);
                }
                $seederInstance->run();

                // Ambil data form setelah update
                $form = Form::where('slug', $slug)->first();
                $sectionsCount = $form ? $form->sections()->count() : 0;
                $sectionIds = $form ? $form->sections()->pluck('id')->toArray() : [];

                $fieldsCount = 0;
                if (! empty($sectionIds)) {
                    $fieldsCount = FormField::whereIn('form_section_id', $sectionIds)->count();
                }

                $linkedServicesCount = $form ? ServiceCatalog::where('form_id', $form->id)->count() : 0;

                $prunedFields = $form ? (DynamicFormSyncTracker::$lastPrunedFields[$form->id] ?? []) : [];
                $prunedSections = $form ? (DynamicFormSyncTracker::$lastPrunedSections[$form->id] ?? []) : [];

                if (! empty($prunedFields)) {
                    $allPrunedFields[$slug] = $prunedFields;
                }
                if (! empty($prunedSections)) {
                    $allPrunedSections[$slug] = $prunedSections;
                }

                $prunedSummary = count($prunedFields) > 0 ? '<fg=red>-'.count($prunedFields).' field</>' : '<fg=gray>0</>';
                if (count($prunedSections) > 0) {
                    $prunedSummary .= ' (<fg=red>-'.count($prunedSections).' sec</>)';
                }

                $summaryRows[] = [
                    $slug,
                    $form?->name ?? $meta['name'],
                    $sectionsCount,
                    $fieldsCount,
                    $prunedSummary,
                    $linkedServicesCount,
                    '<fg=green>✔ Terupdate</>',
                ];

                $this->line('<fg=green>Selesai</>');
            } catch (\Throwable $e) {
                $this->line('<fg=red>Gagal</>');
                $this->error("Terjadi kesalahan saat memproses {$slug}: ".$e->getMessage());

                $summaryRows[] = [
                    $slug,
                    $meta['name'],
                    '-',
                    '-',
                    '-',
                    '-',
                    '<fg=red>✘ Error: '.$e->getMessage().'</>',
                ];
            }
        }

        $this->newLine();
        $this->table(
            ['Slug Form', 'Nama Formulir', 'Sections', 'Fields', 'Pruned Usang', 'Services', 'Status'],
            $summaryRows
        );

        // Jika ada field usang yang dibersihkan, tampilkan rinciannya
        if (! empty($allPrunedFields)) {
            $this->warn('Rincian Field Usang yang Dibersihkan dari Database:');
            foreach ($allPrunedFields as $slug => $fields) {
                $this->line(" <fg=yellow>[{$slug}]</>");
                foreach ($fields as $field) {
                    $this->line("   - <fg=red>{$field['field_key']}</> ({$field['input_name']})");
                }
            }
            $this->newLine();
        }

        // Pindai dan sinkronkan berkas dummy media dinamis
        $this->info('Memindai skema seluruh formulir dan men-generate berkas dummy media...');
        try {
            $mediaResults = DynamicFormDummyMediaService::generateForAllDatabaseSchemas();
            $this->line(' <fg=green>✔</> Berhasil men-generate <fg=cyan>'.count($mediaResults).'</> berkas dummy media formulir.');
        } catch (\Throwable $e) {
            $this->warn(' Gagal men-generate dummy media: '.$e->getMessage());
        }

        // Bersihkan cache skema formulir secara tertarget
        $this->clearTargetedFormCaches();
        $this->line(' <fg=green>✔</> Cache skema dan ringkasan formulir telah dibersihkan secara tertarget.');

        $elapsed = round(microtime(true) - $startTime, 2);
        $this->newLine();
        $this->info("✨ Sinkronisasi formulir dinamis selesai dalam {$elapsed} detik!");
        $this->newLine();

        return Command::SUCCESS;
    }

    protected function clearTargetedFormCaches(): void
    {
        Cache::forget('sidebar_dynamic_forms');
        app(StatusRegistry::class)->flush();

        if (! Schema::hasTable('forms')) {
            return;
        }

        foreach (Form::query()->pluck('id') as $formId) {
            Cache::forget("form_schema:{$formId}");
            Cache::forget("summary:{$formId}");
            Cache::forget("summary:v2:{$formId}::");
        }
    }
}
