<?php

declare(strict_types=1);

namespace App\Http\Controllers\Extensions;

use App\Extensions\DocumentGeneration\Models\GeneratedDocument;
use App\Extensions\DocumentGeneration\Services\DocumentGenerationService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentDownloadController extends Controller
{
    public function download(GeneratedDocument $document): StreamedResponse
    {
        if (Gate::denies('view', $document)) {
            abort(403, 'Anda tidak berwenang mengunduh dokumen ini.');
        }

        $disk = Storage::disk($document->storage_disk ?: 'private');
        if (! $disk->exists((string) $document->storage_path)) {
            abort(404, 'Berkas dokumen tidak ditemukan di penyimpanan privat.');
        }

        $safeFilename = Str::slug($document->document_number ?: $document->uuid).'.html';

        return $disk->download((string) $document->storage_path, $safeFilename, [
            'Content-Type' => $document->mime_type ?: 'text/html; charset=utf-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function verify(string $hash, DocumentGenerationService $service): JsonResponse
    {
        if (! $service->isEnabled()) {
            abort(404);
        }

        $result = $service->verifyByHash($hash);
        if ($result === null) {
            return response()->json([
                'valid' => false,
                'message' => 'Hash verifikasi dokumen tidak ditemukan atau tidak valid.',
            ], 404);
        }

        return response()->json($result);
    }
}
