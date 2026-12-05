<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Platform\Storage\Support\PathJail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    /**
     * Raster image MIME types safe for inline rendering.
     * Non-raster types (SVG, HTML, PDF, Office, unknown) are forced to Content-Disposition: attachment.
     *
     * @var array<int, string>
     */
    private const SAFE_INLINE_RASTER_MIMES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
    ];

    /**
     * Generate a temporary signed URL for a private media file.
     */
    public static function signedUrl(Media $media, ?int $ttlMinutes = null, string $action = 'show'): string
    {
        $minutes = $ttlMinutes ?? max(1, (int) config('platform.storage.signed_url_ttl_minutes', 15));

        return URL::temporarySignedRoute('media.signed', now()->addMinutes($minutes), [
            'media' => $media->getKey(),
            'action' => $action === 'download' ? 'download' : 'show',
        ]);
    }

    /**
     * Preview / inline file serving (enforces Policy and forces attachment for non-raster types).
     */
    public function show(Request $request, Media $media): StreamedResponse
    {
        $this->validateCollectionFilter($request, $media);
        $this->authorize('view', $media);

        return $this->streamMediaResponse($media, forceAttachment: false);
    }

    /**
     * Download file (enforces Policy and forces attachment + nosniff).
     */
    public function download(Request $request, Media $media): StreamedResponse
    {
        $this->validateCollectionFilter($request, $media);
        $this->authorize('download', $media);

        return $this->streamMediaResponse($media, forceAttachment: true);
    }

    /**
     * Serve media via temporary signed URL (rejects invalid/expired signatures with HTTP 403).
     */
    public function signed(Request $request, Media $media): StreamedResponse
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'URL media tidak valid atau telah kedaluwarsa.');
        }

        $this->validateCollectionFilter($request, $media);

        $forceAttachment = $request->query('action', 'show') === 'download';

        return $this->streamMediaResponse($media, forceAttachment: $forceAttachment);
    }

    protected function validateCollectionFilter(Request $request, Media $media): void
    {
        $collection = $request->query('collection');
        if (is_string($collection) && $collection !== '' && $media->collection_name !== $collection) {
            abort(404);
        }
    }

    protected function streamMediaResponse(Media $media, bool $forceAttachment): StreamedResponse
    {
        $diskName = (string) ($media->disk ?: config('media-library.disk_name', 'private'));
        $relativePath = PathJail::assertSafeRelativePath((string) $media->getPathRelativeToRoot());

        if ($relativePath === '') {
            abort(404);
        }

        $disk = Storage::disk($diskName);
        if (! $disk->exists($relativePath)) {
            abort(404);
        }

        $mime = $this->resolveSafeMimeType($diskName, $relativePath, $media->mime_type);
        $isSafeRaster = in_array(strtolower($mime), self::SAFE_INLINE_RASTER_MIMES, true);
        $dispositionType = ($forceAttachment || ! $isSafeRaster) ? 'attachment' : 'inline';

        $safeFileName = $this->sanitizeHeaderFilename((string) ($media->file_name ?: basename($relativePath)));

        $stream = $disk->readStream($relativePath);
        if (! is_resource($stream)) {
            abort(404);
        }

        return response()->stream(static function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => $dispositionType.'; filename="'.$safeFileName.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    protected function resolveSafeMimeType(string $diskName, string $relativePath, ?string $recordedMime): string
    {
        try {
            $disk = Storage::disk($diskName);
            if (method_exists($disk, 'path')) {
                $localPath = $disk->path($relativePath);
                if (is_string($localPath) && is_file($localPath)) {
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    if ($finfo !== false) {
                        $detected = finfo_file($finfo, $localPath);
                        unset($finfo);
                        if (is_string($detected) && $detected !== '') {
                            return $detected;
                        }
                    }
                }
            }
        } catch (\Throwable) {
        }

        return $recordedMime ?: 'application/octet-stream';
    }

    private function sanitizeHeaderFilename(string $filename): string
    {
        $clean = str_replace(['"', '\\', '/', "\r", "\n", "\0"], '_', $filename);

        return $clean !== '' ? $clean : 'file.bin';
    }
}
