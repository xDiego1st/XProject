<?php

declare(strict_types=1);

namespace App\Http\Controllers\Extensions;

use App\Extensions\Reporting\Models\SavedReport;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SavedReportDownloadController extends Controller
{
    public function download(SavedReport $savedReport): StreamedResponse
    {
        if (Gate::denies('export', $savedReport)) {
            abort(403, 'Anda tidak berwenang mengunduh laporan ini.');
        }

        $disk = Storage::disk((string) config('platform.storage.private_disk', 'private'));
        if (empty($savedReport->last_output_path) || ! $disk->exists((string) $savedReport->last_output_path)) {
            abort(404, 'File ekspor laporan belum tersedia. Jalankan laporan terlebih dahulu.');
        }

        $ext = $savedReport->format === 'csv' ? 'csv' : 'xlsx';
        $filename = Str::slug($savedReport->name).'_'.now()->format('Ymd').'.'.$ext;

        return $disk->download((string) $savedReport->last_output_path, $filename, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
