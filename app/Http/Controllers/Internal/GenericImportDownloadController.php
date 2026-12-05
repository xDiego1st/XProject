<?php

declare(strict_types=1);

namespace App\Http\Controllers\Internal;

use App\Extensions\ImportExport\Export\StreamingXlsxWriter;
use App\Extensions\ImportExport\Models\ImportJob;
use App\Extensions\ImportExport\Services\ImportAdapterRegistry;
use App\Extensions\ImportExport\Services\ImportReportExportService;
use App\Http\Controllers\Controller;
use App\Policies\ImportJobPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GenericImportDownloadController extends Controller
{
    public function __construct(
        private readonly ImportAdapterRegistry $adapterRegistry,
        private readonly ImportReportExportService $reportExporter,
    ) {
        if (Gate::getPolicyFor(ImportJob::class) === null) {
            Gate::policy(ImportJob::class, ImportJobPolicy::class);
        }
    }

    public function download(Request $request, string $jobUuid, string $type): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        if ($type === 'template') {
            $adapterKey = str_starts_with($jobUuid, 'template-')
                ? substr($jobUuid, strlen('template-'))
                : $jobUuid;

            abort_unless($this->adapterRegistry->has($adapterKey), 404);
            $adapter = $this->adapterRegistry->resolve($adapterKey);
            $auth = $adapter->authorizeAccess($user);
            abort_unless($auth->allowed(), 403, $auth->message() ?: 'Akses ditolak.');

            $filePath = $this->reportExporter->generateDynamicTemplate($adapterKey);

            return response()
                ->download($filePath, "contoh_format_import_{$adapterKey}.xlsx", [
                    'X-Content-Type-Options' => 'nosniff',
                ])
                ->deleteFileAfterSend(true);
        }

        if ($type === 'error-report') {
            $job = ImportJob::where('job_uuid', $jobUuid)->firstOrFail();
            Gate::forUser($user)->authorize('downloadReport', $job);

            $disk = StreamingXlsxWriter::resolvePrivateDisk('private');
            $reportPath = $job->error_report_path;

            if (! is_string($reportPath) || $reportPath === '' || ! Storage::disk($disk)->exists($reportPath)) {
                $reportPath = $this->reportExporter->generateErrorReport($job);
                $job->mergeMeta(['error_report_path' => $reportPath])->save();
            }

            abort_if(
                str_contains($reportPath, "\0") || str_contains($reportPath, '..'),
                404,
                'Path laporan tidak valid.'
            );

            $absolutePath = Storage::disk($disk)->path($reportPath);
            $realFile = realpath($absolutePath);
            $diskRoot = realpath(Storage::disk($disk)->path(''));
            $publicRoot = realpath(storage_path('app/public'));

            $insidePrivate = $realFile !== false
                && is_file($realFile)
                && $diskRoot !== false
                && str_starts_with($realFile, $diskRoot.DIRECTORY_SEPARATOR)
                && ($publicRoot === false || ! str_starts_with($realFile, $publicRoot.DIRECTORY_SEPARATOR));

            abort_unless($insidePrivate, 404, 'Berkas laporan error tidak ditemukan di direktori privat.');

            $downloadName = "laporan_error_{$job->adapter_key}_".now()->format('Ymd_His').'.xlsx';

            return response()->download($realFile, $downloadName, [
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        abort(404);
    }
}
