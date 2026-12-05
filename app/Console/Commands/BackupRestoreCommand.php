<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\System\Backup\Backup;
use App\Platform\System\Backup\BackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class BackupRestoreCommand extends Command
{
    /**
     * DEC-11 / NFR-REL-004: CLI-only verified backup restore command.
     */
    protected $signature = 'platform:backup-restore
                            {backup_id : ID rekaman backup yang akan dipulihkan}
                            {--connection= : Nama koneksi database target pemulihan (default: database.default)}
                            {--force : Lewati konfirmasi interaktif}
                            {--dry-run : Verifikasi integritas arsip & checksum SHA-256 tanpa mengeksekusi pemulihan}
                            {--skip-safety-snapshot : Lewati pembuatan safety snapshot database target sebelum restore}';

    protected $description = 'Restore database dari arsip backup terverifikasi (CLI-only, dengan verifikasi SHA-256)';

    public function handle(BackupService $backupService): int
    {
        $backupId = $this->argument('backup_id');
        $backup = Backup::find($backupId);

        if (! $backup) {
            $this->error("Backup #{$backupId} tidak ditemukan.");

            return self::FAILURE;
        }

        if ($backup->status !== 'completed') {
            $this->error("Backup #{$backup->id} berstatus '{$backup->status}', hanya backup berstatus 'completed' yang dapat dipulihkan.");

            return self::FAILURE;
        }

        $this->info("Memverifikasi integritas arsip backup #{$backup->id} ({$backup->filename})...");
        $verification = $backupService->verifyBackupIntegrity($backup);

        if (! $verification['valid']) {
            $this->error('Verifikasi integritas gagal: '.$verification['message']);

            return self::FAILURE;
        }

        $this->line("  <info>✓</info> Ukuran arsip : {$verification['size_bytes']} bytes");
        $this->line("  <info>✓</info> SHA-256      : {$verification['actual']}");

        $diskName = $backupService->resolveBackupDisk($backup->disk);
        $archivePath = Storage::disk($diskName)->path($backup->path);

        if (! is_file($archivePath) || ! is_readable($archivePath)) {
            $this->error("Arsip lokal tidak dapat dibaca di [{$archivePath}].");

            return self::FAILURE;
        }

        $tempDir = storage_path('app/backup-temp/restore-'.Str::uuid());
        if (! is_dir($tempDir) && ! @mkdir($tempDir, 0750, true)) {
            $this->error("Gagal membuat direktori sementara [{$tempDir}].");

            return self::FAILURE;
        }

        try {
            $zip = new ZipArchive;
            $openResult = $zip->open($archivePath, ZipArchive::RDONLY);
            if ($openResult !== true) {
                $this->error("Gagal membuka arsip ZIP [{$archivePath}] (kode: {$openResult}).");

                return self::FAILURE;
            }

            if ($backup->is_encrypted) {
                $password = (string) (config('platform.backup.archive_password') ?? config('backup.backup.password') ?? '');
                if ($password === '') {
                    $zip->close();
                    $this->error('Arsip backup terenkripsi namun BACKUP_ARCHIVE_PASSWORD belum dikonfigurasi.');

                    return self::FAILURE;
                }
                $zip->setPassword($password);
            }

            if ($zip->numFiles <= 0) {
                $zip->close();
                $this->error('Arsip ZIP kosong (0 entri).');

                return self::FAILURE;
            }

            if (! $zip->extractTo($tempDir)) {
                $zip->close();
                $this->error('Gagal mengekstrak arsip ZIP (periksa BACKUP_ARCHIVE_PASSWORD jika arsip terenkripsi).');

                return self::FAILURE;
            }
            $zip->close();

            $sqlFile = $this->findDumpFile($tempDir);
            if ($sqlFile === null) {
                $this->error('File dump SQL (.sql / .sql.gz) tidak ditemukan di dalam arsip backup.');

                return self::FAILURE;
            }

            $this->line('  <info>✓</info> Dump ditemukan: '.basename($sqlFile));

            if ($this->option('dry-run')) {
                $this->info('Dry-run selesai: arsip valid, terbaca, dan siap dipulihkan.');

                return self::SUCCESS;
            }

            $targetConnection = (string) ($this->option('connection') ?: config('database.default', 'pgsql'));

            if (! $this->option('force')) {
                if (app()->isProduction() && ! $this->input->isInteractive()) {
                    $this->error('Pemulihan backup di lingkungan production pada mode non-interaktif wajib menyertakan flag --force.');

                    return self::FAILURE;
                }

                $confirmed = $this->confirm(
                    "PERINGATAN: Pemulihan akan menimpa data pada koneksi database target [{$targetConnection}]. Lanjutkan?"
                );

                if (! $confirmed) {
                    $this->warn('Pemulihan dibatalkan oleh operator.');

                    return self::INVALID;
                }
            }

            $safetySnapshotPath = null;
            $safetySnapshotSkipped = (bool) $this->option('skip-safety-snapshot');

            if (! $safetySnapshotSkipped) {
                $this->info("Membuat safety snapshot database target [{$targetConnection}] sebelum restore...");
                $safetySnapshotPath = $this->createPreRestoreSafetySnapshot($targetConnection);

                if ($safetySnapshotPath !== null) {
                    $this->line("  <info>✓</info> Safety snapshot: {$safetySnapshotPath}");
                    Log::info("BackupRestoreCommand created pre-restore safety snapshot [{$safetySnapshotPath}] for connection [{$targetConnection}].");
                } else {
                    $this->line('  <info>✓</info> Safety snapshot: dilewati (database in-memory :memory:).');
                }
            } else {
                $this->warn('Safety snapshot sebelum restore dilewati (--skip-safety-snapshot).');
            }

            $decompressedSql = $this->ensurePlainSqlFile($sqlFile, $tempDir);
            $this->executeDatabaseRestore($decompressedSql, $targetConnection);

            try {
                UnifiedAuditLogger::recordSync(
                    stream: SystemAuditLog::STREAM_SYSTEM,
                    action: 'backup.cli_restored',
                    subject: $backup,
                    metadata: [
                        'backup_id' => $backup->id,
                        'filename' => $backup->filename,
                        'sha256_checksum' => $verification['actual'],
                        'connection' => $targetConnection,
                        'safety_snapshot_path' => $safetySnapshotPath,
                        'safety_snapshot_skipped' => $safetySnapshotSkipped,
                    ],
                    module: 'backup_center',
                    status: 'success',
                    severity: 'warning',
                );
            } catch (\Throwable) {
            }

            $this->info("Pemulihan database dari backup #{$backup->id} selesai dengan sukses.");

            return self::SUCCESS;
        } finally {
            $this->cleanupDirectory($tempDir);
        }
    }

    protected function findDumpFile(string $directory): ?string
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (! $file instanceof \SplFileInfo || ! $file->isFile()) {
                continue;
            }

            $name = strtolower($file->getFilename());
            if (str_ends_with($name, '.sql') || str_ends_with($name, '.sql.gz')) {
                return $file->getPathname();
            }
        }

        return null;
    }

    protected function ensurePlainSqlFile(string $dumpFile, string $tempDir): string
    {
        if (! str_ends_with(strtolower($dumpFile), '.gz')) {
            return $dumpFile;
        }

        $plainPath = $tempDir.'/restored_dump.sql';
        $gz = gzopen($dumpFile, 'rb');
        if ($gz === false) {
            throw new \RuntimeException("Gagal membuka file gzip [{$dumpFile}].");
        }

        $out = fopen($plainPath, 'wb');
        if ($out === false) {
            gzclose($gz);
            throw new \RuntimeException("Gagal membuat file output SQL [{$plainPath}].");
        }

        try {
            while (! gzeof($gz)) {
                $chunk = gzread($gz, 65536);
                if ($chunk === false) {
                    throw new \RuntimeException('Gagal membaca stream gzip.');
                }
                fwrite($out, $chunk);
            }
        } finally {
            gzclose($gz);
            fclose($out);
        }

        return $plainPath;
    }

    protected function createPreRestoreSafetySnapshot(string $targetConnection): ?string
    {
        $cfg = config("database.connections.{$targetConnection}", []);
        $driver = (string) ($cfg['driver'] ?? DB::connection($targetConnection)->getDriverName());

        $backupDir = storage_path('app/backups');
        if (! is_dir($backupDir) && ! @mkdir($backupDir, 0750, true)) {
            throw new \RuntimeException("Gagal membuat direktori safety snapshot [{$backupDir}].");
        }

        $safeConn = preg_replace('/[^a-zA-Z0-9_-]/', '_', $targetConnection) ?: 'default';
        $stamp = date('Ymd_His').'_'.Str::lower(Str::random(6));

        if ($driver === 'sqlite') {
            $dbPath = (string) ($cfg['database'] ?? ':memory:');
            if ($dbPath === ':memory:' || $dbPath === '') {
                return null;
            }

            $snapshotPath = "{$backupDir}/pre-restore-{$safeConn}-{$stamp}.sqlite";
            if (is_file($dbPath)) {
                if (! @copy($dbPath, $snapshotPath)) {
                    throw new \RuntimeException("Gagal menyalin database SQLite [{$dbPath}] ke safety snapshot [{$snapshotPath}].");
                }
            } else {
                file_put_contents($snapshotPath, '');
            }

            return $snapshotPath;
        }

        $snapshotPath = "{$backupDir}/pre-restore-{$safeConn}-{$stamp}.sql";

        if ($driver === 'pgsql') {
            $process = Process::env([
                'PGPASSWORD' => (string) ($cfg['password'] ?? ''),
            ])->timeout(1800)->run([
                'pg_dump',
                '-h', (string) ($cfg['host'] ?? '127.0.0.1'),
                '-p', (string) ($cfg['port'] ?? '5432'),
                '-U', (string) ($cfg['username'] ?? 'postgres'),
                '-d', (string) ($cfg['database'] ?? 'postgres'),
                '-f', $snapshotPath,
            ]);

            if (! $process->successful()) {
                throw new \RuntimeException('Pre-restore safety snapshot (pg_dump) gagal: '.$process->errorOutput());
            }

            return $snapshotPath;
        }

        if ($driver === 'mysql' || $driver === 'mariadb') {
            $process = Process::env([
                'MYSQL_PWD' => (string) ($cfg['password'] ?? ''),
            ])->timeout(1800)->run([
                'mysqldump',
                '-h', (string) ($cfg['host'] ?? '127.0.0.1'),
                '-P', (string) ($cfg['port'] ?? '3306'),
                '-u', (string) ($cfg['username'] ?? 'root'),
                '--single-transaction',
                (string) ($cfg['database'] ?? 'mysql'),
            ]);

            if (! $process->successful()) {
                throw new \RuntimeException('Pre-restore safety snapshot (mysqldump) gagal: '.$process->errorOutput());
            }

            if (file_put_contents($snapshotPath, $process->output()) === false) {
                throw new \RuntimeException("Gagal menulis safety snapshot MySQL ke [{$snapshotPath}].");
            }

            return $snapshotPath;
        }

        throw new \RuntimeException("Driver database [{$driver}] belum didukung untuk pre-restore safety snapshot.");
    }

    protected function executeDatabaseRestore(string $sqlFile, ?string $targetConnection = null): void
    {
        $connectionName = $targetConnection ?: (string) config('database.default', 'pgsql');
        $cfg = config("database.connections.{$connectionName}", []);
        $driver = (string) ($cfg['driver'] ?? DB::connection($connectionName)->getDriverName());

        if ($driver === 'pgsql') {
            $process = Process::env([
                'PGPASSWORD' => (string) ($cfg['password'] ?? ''),
            ])->timeout(3600)->run([
                'psql',
                '-h', (string) ($cfg['host'] ?? '127.0.0.1'),
                '-p', (string) ($cfg['port'] ?? '5432'),
                '-U', (string) ($cfg['username'] ?? 'postgres'),
                '-d', (string) ($cfg['database'] ?? 'postgres'),
                '-v', 'ON_ERROR_STOP=1',
                '-f', $sqlFile,
            ]);

            if (! $process->successful()) {
                throw new \RuntimeException('psql restore failed: '.$process->errorOutput());
            }

            return;
        }

        if ($driver === 'mysql' || $driver === 'mariadb') {
            $sqlStream = fopen($sqlFile, 'rb');
            if ($sqlStream === false) {
                throw new \RuntimeException("Gagal membaca dump SQL [{$sqlFile}].");
            }

            try {
                $process = Process::env([
                    'MYSQL_PWD' => (string) ($cfg['password'] ?? ''),
                ])->input($sqlStream)->timeout(3600)->run([
                    'mysql',
                    '-h', (string) ($cfg['host'] ?? '127.0.0.1'),
                    '-P', (string) ($cfg['port'] ?? '3306'),
                    '-u', (string) ($cfg['username'] ?? 'root'),
                    (string) ($cfg['database'] ?? 'mysql'),
                ]);

                if (! $process->successful()) {
                    throw new \RuntimeException('mysql restore failed: '.$process->errorOutput());
                }
            } finally {
                fclose($sqlStream);
            }

            return;
        }

        if ($driver === 'sqlite') {
            $dbPath = (string) ($cfg['database'] ?? ':memory:');
            $sqlContent = (string) file_get_contents($sqlFile);
            if ($dbPath === ':memory:') {
                DB::connection($connectionName)->unprepared($sqlContent);

                return;
            }

            $process = Process::input($sqlContent)->timeout(1800)->run([
                'sqlite3',
                $dbPath,
            ]);

            if (! $process->successful()) {
                throw new \RuntimeException('sqlite3 restore failed: '.$process->errorOutput());
            }

            return;
        }

        throw new \RuntimeException("Driver database [{$driver}] belum didukung untuk pemulihan CLI.");
    }

    protected function cleanupDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }

        @rmdir($dir);
    }
}
