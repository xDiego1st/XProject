<?php

declare(strict_types=1);

namespace App\Platform\Settings;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class RasterImageUploadService
{
    public const MAX_BYTES = 2097152; // 2 MB

    public const MIN_BYTES = 32;

    /**
     * @var array<int, string>
     */
    public const ALLOWED_MIMES = ['image/png', 'image/jpeg', 'image/webp'];

    /**
     * @var array<int, string>
     */
    public const ALLOWED_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp'];

    /**
     * Logo / branding image setting keys.
     *
     * @var array<int, string>
     */
    public const LOGO_SETTING_KEYS = [
        'app_logo',
        'app_logo_light',
        'app_logo_dark',
        'app_icon',
        'public_logo',
        'login_banner_image',
        'preloader_bg',
    ];

    /**
     * Validate and GD-reencode a base64 data URI raster image (fail-closed).
     *
     * @return array{binary: string, extension: string, mime: string}
     */
    public function processBase64(string $base64String, string $attribute = 'logo'): array
    {
        $trimmed = trim($base64String);

        if (! preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,(.+)$/is', $trimmed, $matches)) {
            throw ValidationException::withMessages([
                $attribute => 'Format gambar tidak diizinkan. Hanya PNG, JPG, JPEG, dan WEBP yang diperbolehkan (SVG ditolak).',
            ]);
        }

        $rawPayload = preg_replace('/\s+/', '', $matches[2]) ?? '';
        $binary = base64_decode($rawPayload, true);

        if ($binary === false || $binary === '') {
            throw ValidationException::withMessages([
                $attribute => 'Payload gambar base64 tidak valid atau rusak.',
            ]);
        }

        return $this->validateAndReencodeBinary($binary, $attribute);
    }

    /**
     * Validate and GD-reencode an UploadedFile raster image (fail-closed).
     *
     * @return array{binary: string, extension: string, mime: string}
     */
    public function processUploadedFile(UploadedFile $file, string $attribute = 'file'): array
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                $attribute => 'Unggahan berkas gambar gagal atau terputus.',
            ]);
        }

        $clientExt = strtolower((string) $file->getClientOriginalExtension());
        $originalName = (string) $file->getClientOriginalName();

        if (preg_match('/\.(php[0-9]*|phtml|phar|sh|exe|bat|js|html|htm|svg|pdf)\.[a-z0-9]+$/i', $originalName)) {
            throw ValidationException::withMessages([
                $attribute => 'Nama berkas terdeteksi memiliki ekstensi ganda yang tidak diizinkan.',
            ]);
        }

        if (! in_array($clientExt, self::ALLOWED_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                $attribute => 'Ekstensi berkas harus berupa PNG, JPG, JPEG, atau WEBP (SVG tidak diperbolehkan).',
            ]);
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath) || ! is_readable($realPath)) {
            throw ValidationException::withMessages([
                $attribute => 'Berkas sementara gambar tidak dapat dibaca.',
            ]);
        }

        $size = (int) filesize($realPath);
        if ($size > self::MAX_BYTES || $size < self::MIN_BYTES) {
            throw ValidationException::withMessages([
                $attribute => 'Ukuran gambar harus antara 32 byte hingga 2 MB.',
            ]);
        }

        $binary = file_get_contents($realPath);
        if ($binary === false || $binary === '') {
            throw ValidationException::withMessages([
                $attribute => 'Gagal membaca konten berkas gambar.',
            ]);
        }

        return $this->validateAndReencodeBinary($binary, $attribute);
    }

    /**
     * Validate a setting string assigned to a logo/branding key (prevents .svg / XSS URI injection).
     */
    public function assertSafeLogoSettingValue(?string $value, string $attribute = 'data'): void
    {
        if ($value === null || trim($value) === '' || trim($value) === '-') {
            return;
        }

        $trimmed = trim($value);
        $lower = strtolower($trimmed);

        if (str_starts_with($lower, 'data:')) {
            $this->processBase64($trimmed, $attribute);

            return;
        }

        if (preg_match('/^(javascript|vbscript|file):/i', $trimmed) === 1
            || str_contains($lower, '<svg')
            || str_contains($lower, '<script')
            || str_contains($trimmed, '..')
            || str_contains($trimmed, "\0")
        ) {
            throw ValidationException::withMessages([
                $attribute => 'Nilai asset logo mengandung skema atau karakter berbahaya.',
            ]);
        }

        $pathWithoutQuery = (string) strtok($lower, '?#');
        $ext = pathinfo($pathWithoutQuery, PATHINFO_EXTENSION);

        if (! in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                $attribute => 'Asset logo hanya boleh bertipe raster PNG, JPG, JPEG, atau WEBP (.svg tidak diizinkan).',
            ]);
        }
    }

    /**
     * @return array{binary: string, extension: string, mime: string}
     */
    protected function validateAndReencodeBinary(string $binary, string $attribute): array
    {
        $length = strlen($binary);
        if ($length < self::MIN_BYTES || $length > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                $attribute => 'Ukuran gambar harus antara 32 byte hingga 2 MB.',
            ]);
        }

        $dangerousPatterns = [
            '/<\?php/i',
            '/<\?=/i',
            '/<\s*script\b/i',
            '/<\s*svg\b/i',
            '/<!DOCTYPE/i',
            '/<!ENTITY/i',
            '/<\s*html\b/i',
            '/<\s*iframe\b/i',
            '/javascript\s*:/i',
            '/vbscript\s*:/i',
            '/__halt_compiler\s*\(/i',
        ];

        foreach ($dangerousPatterns as $pattern) {
            if (preg_match($pattern, $binary) === 1) {
                throw ValidationException::withMessages([
                    $attribute => 'Berkas gambar ditolak karena mengandung pola skrip/vektor berbahaya.',
                ]);
            }
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo ? (string) finfo_buffer($finfo, $binary) : '';
        unset($finfo);

        if (! in_array($detectedMime, self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                $attribute => "Tipe MIME '{$detectedMime}' ditolak. Hanya gambar raster PNG, JPEG, atau WEBP yang diizinkan.",
            ]);
        }

        $imageInfo = @getimagesizefromstring($binary);
        if (! is_array($imageInfo) || ! in_array($imageInfo['mime'] ?? '', self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                $attribute => 'Struktur citra gambar raster tidak valid atau korup.',
            ]);
        }

        $width = (int) ($imageInfo[0] ?? 0);
        $height = (int) ($imageInfo[1] ?? 0);
        if ($width < 8 || $height < 8 || $width > 4096 || $height > 4096) {
            throw ValidationException::withMessages([
                $attribute => 'Dimensi gambar tidak valid (minimal 8x8 px, maksimal 4096x4096 px).',
            ]);
        }

        if (! function_exists('imagecreatefromstring')) {
            throw ValidationException::withMessages([
                $attribute => 'Ekstensi GD tidak tersedia untuk verifikasi citra fail-closed.',
            ]);
        }

        $gdResource = @imagecreatefromstring($binary);
        if ($gdResource === false) {
            throw ValidationException::withMessages([
                $attribute => 'Gambar gagal didekode oleh GD. Unggahan dibatalkan demi keamanan.',
            ]);
        }

        ob_start();
        $reencodedOk = false;
        $extension = 'png';

        try {
            if ($detectedMime === 'image/jpeg') {
                $reencodedOk = @imagejpeg($gdResource, null, 90);
                $extension = 'jpg';
            } elseif ($detectedMime === 'image/webp' && function_exists('imagewebp')) {
                imagealphablending($gdResource, false);
                imagesavealpha($gdResource, true);
                $reencodedOk = @imagewebp($gdResource, null, 90);
                $extension = 'webp';
            } else {
                imagealphablending($gdResource, false);
                imagesavealpha($gdResource, true);
                $reencodedOk = @imagepng($gdResource, null, 6);
                $extension = 'png';
                $detectedMime = 'image/png';
            }

            $reencodedBinary = (string) ob_get_clean();
        } catch (\Throwable) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            $reencodedOk = false;
            $reencodedBinary = '';
        } finally {
            unset($gdResource);
        }

        if (! $reencodedOk || $reencodedBinary === '') {
            throw ValidationException::withMessages([
                $attribute => 'Gagal melakukan re-encode gambar raster secara aman.',
            ]);
        }

        return [
            'binary' => $reencodedBinary,
            'extension' => $extension,
            'mime' => $detectedMime,
        ];
    }
}
