<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Services;

use App\Extensions\ImportExport\Export\StreamingXlsxWriter;
use App\Extensions\ImportExport\Models\ImportFile;
use App\Extensions\ImportExport\Models\ImportJob;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use ZipArchive;

class ImportFileService
{
    /**
     * @var array<int, string>
     */
    private const ALLOWED_EXTENSIONS = ['xlsx', 'xlsm', 'xls', 'csv'];

    /**
     * @var array<int, string>
     */
    private const ALLOWED_MIMES = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-excel.sheet.macroenabled.12',
        'application/vnd.ms-excel',
        'application/zip',
        'application/x-zip-compressed',
        'application/octet-stream',
        'text/csv',
        'text/plain',
        'application/csv',
        'text/x-csv',
    ];

    public function __construct(
        private readonly StreamingSpreadsheetReader $reader,
    ) {}

    public function storeUploadedFile(ImportJob $job, UploadedFile $file, int $fileOrder = 1): ImportFile
    {
        $originalName = $this->sanitizeFilename((string) $file->getClientOriginalName());
        $extension = strtolower((string) $file->getClientOriginalExtension());

        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new InvalidArgumentException("Ekstensi file '.{$extension}' tidak didukung. Gunakan format: ".implode(', ', self::ALLOWED_EXTENSIONS).'.');
        }

        $maxKb = 51200;
        $maxSizeBytes = $maxKb * 1024;
        $sizeBytes = (int) $file->getSize();
        if ($sizeBytes <= 0) {
            throw new InvalidArgumentException("File '{$originalName}' kosong dan tidak dapat diimpor.");
        }
        if ($sizeBytes > $maxSizeBytes) {
            $maxMb = round($maxSizeBytes / 1048576, 1);
            throw new InvalidArgumentException("Ukuran file '{$originalName}' melebihi batas maksimum {$maxMb} MB.");
        }

        $realPath = $file->getRealPath();
        if (! is_string($realPath) || ! is_file($realPath)) {
            throw new InvalidArgumentException("File sementara untuk '{$originalName}' tidak ditemukan.");
        }

        $mimeType = $this->detectServerMimeType($realPath);
        $this->validateMimeAndStructure($realPath, $extension, $mimeType, $originalName);

        $sha256 = (string) hash_file('sha256', $realPath);
        $disk = StreamingXlsxWriter::resolvePrivateDisk('private');
        $safeStoredName = sprintf('%02d_%s.%s', $fileOrder, Str::uuid()->toString(), $extension);
        $directory = "imports/{$job->adapter_key}/{$job->job_uuid}";

        $storedPath = Storage::disk($disk)->putFileAs($directory, $file, $safeStoredName);
        if (! is_string($storedPath) || $storedPath === '') {
            throw new InvalidArgumentException("Gagal menyimpan berkas '{$originalName}' ke penyimpanan privat.");
        }

        $absolutePath = Storage::disk($disk)->path($storedPath);
        $sheetsMetadata = $this->reader->inspectWorkbook($absolutePath, $extension);
        $activeSheet = $sheetsMetadata[0]['name'] ?? 'Sheet1';
        $estimatedRows = 0;

        foreach ($sheetsMetadata as $sheet) {
            if (! empty($sheet['selected'])) {
                $activeSheet = (string) $sheet['name'];
                $estimatedRows += max(0, (int) ($sheet['total_rows'] ?? 0));
            }
        }

        return ImportFile::create([
            'import_job_id' => $job->id,
            'disk' => $disk,
            'file_path' => $storedPath,
            'original_name' => $originalName,
            'sheet_name' => $activeSheet,
            'header_row' => 1,
            'detected_headers' => [
                'extension' => $extension,
                'mime_type' => $mimeType,
                'file_sha256' => $sha256,
                'size_bytes' => $sizeBytes,
                'file_order' => $fileOrder,
                'header_confidence' => 0,
                'sheets_metadata' => $sheetsMetadata,
                'column_profiles' => [],
            ],
            'row_count' => $estimatedRows,
        ]);
    }

    public function storeLocalPathForTestingOrCli(ImportJob $job, string $sourceAbsolutePath, string $originalName, int $fileOrder = 1): ImportFile
    {
        if (! is_file($sourceAbsolutePath)) {
            throw new InvalidArgumentException("File '{$sourceAbsolutePath}' tidak ditemukan.");
        }

        $uploaded = new UploadedFile(
            $sourceAbsolutePath,
            $originalName,
            $this->detectServerMimeType($sourceAbsolutePath),
            null,
            true
        );

        return $this->storeUploadedFile($job, $uploaded, $fileOrder);
    }

    public function detectServerMimeType(string $absolutePath): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            return 'application/octet-stream';
        }

        $detected = finfo_file($finfo, $absolutePath);

        return is_string($detected) && $detected !== '' ? strtolower($detected) : 'application/octet-stream';
    }

    public function validateMimeAndStructure(string $absolutePath, string $extension, string $mimeType, string $originalName): void
    {
        $disallowedFragments = ['php', 'html', 'javascript', 'x-executable', 'x-dosexec', 'x-mach-binary', 'x-elf', 'x-sh', 'svg'];
        foreach ($disallowedFragments as $bad) {
            if (str_contains($mimeType, $bad)) {
                throw new InvalidArgumentException("File '{$originalName}' ditolak karena tipe konten berbahaya ({$mimeType}).");
            }
        }

        if (! in_array($mimeType, self::ALLOWED_MIMES, true)) {
            throw new InvalidArgumentException("Tipe konten berkas '{$originalName}' ({$mimeType}) tidak sesuai dengan format spreadsheet yang diizinkan.");
        }

        if (in_array($extension, ['xlsx', 'xlsm'], true)) {
            $this->validateZipSpreadsheetSafety($absolutePath, $originalName);

            return;
        }

        if ($extension === 'csv') {
            $head = (string) file_get_contents($absolutePath, false, null, 0, 2048);
            if (str_contains($head, '<?php') || str_contains(strtolower($head), '<html') || str_contains(strtolower($head), '<script')) {
                throw new InvalidArgumentException("File CSV '{$originalName}' mengandung konten kode/HTML yang tidak diizinkan.");
            }
        }
    }

    private function validateZipSpreadsheetSafety(string $absolutePath, string $originalName): void
    {
        $zip = new ZipArchive;
        $opened = $zip->open($absolutePath);
        if ($opened !== true) {
            throw new InvalidArgumentException("File '{$originalName}' bukan arsip Excel (.xlsx/.xlsm) yang valid atau berkas rusak.");
        }

        try {
            $maxUncompressed = 536870912; // 512 MB
            $maxRatio = 100;
            $totalUncompressed = 0;
            $hasContentTypes = false;
            $hasWorkbook = false;

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (! is_array($stat)) {
                    continue;
                }

                $entryName = (string) ($stat['name'] ?? '');
                if (str_contains($entryName, '../') || str_contains($entryName, '..\\') || str_starts_with($entryName, '/') || str_starts_with($entryName, '\\')) {
                    throw new InvalidArgumentException("File '{$originalName}' ditolak karena terindikasi serangan Zip-Slip.");
                }

                $uncompressedSize = (int) ($stat['size'] ?? 0);
                $compressedSize = max(1, (int) ($stat['comp_size'] ?? 1));
                $totalUncompressed += $uncompressedSize;

                if ($totalUncompressed > $maxUncompressed) {
                    throw new InvalidArgumentException("File '{$originalName}' melebihi batas ukuran terdekompresi yang diizinkan (proteksi Zip-Bomb).");
                }

                if ($uncompressedSize > 1048576 && ($uncompressedSize / $compressedSize) > $maxRatio) {
                    throw new InvalidArgumentException("File '{$originalName}' ditolak karena rasio kompresi ekstrem (proteksi Zip-Bomb).");
                }

                $lower = strtolower($entryName);
                if ($lower === '[content_types].xml') {
                    $hasContentTypes = true;
                } elseif ($lower === 'xl/workbook.xml') {
                    $hasWorkbook = true;
                }
            }

            if (! $hasContentTypes || ! $hasWorkbook) {
                throw new InvalidArgumentException("Struktur internal berkas '{$originalName}' tidak valid sebagai workbook Excel.");
            }
        } finally {
            $zip->close();
        }
    }

    private function sanitizeFilename(string $filename): string
    {
        $base = basename(str_replace('\\', '/', $filename));
        $clean = preg_replace('/[^\p{L}\p{N}\s._\-()]/u', '_', $base) ?? 'import.xlsx';

        return Str::limit(trim($clean), 240, '');
    }
}
