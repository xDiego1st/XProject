<?php

declare(strict_types=1);

namespace App\Services\Signature;

use App\Models\Iam\IamSetting;
use App\Models\User;
use App\Platform\Iam\FeatureFlagService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SignatureService
{
    /**
     * Private filesystem disk used to store electronic signatures (NEVER 'public').
     */
    public const DISK = 'private';

    /**
     * Subdirectory on the private disk.
     */
    public const DIRECTORY = 'signatures';

    /**
     * Maximum signature payload size in bytes (1 MB).
     */
    protected const MAX_SIZE_BYTES = 1048576;

    /**
     * Allowed raster MIME types (strictly no SVG or active scripts).
     *
     * @var array<int, string>
     */
    protected const ALLOWED_MIMES = ['image/png', 'image/webp'];

    /**
     * Allowed file extensions.
     *
     * @var array<int, string>
     */
    protected const ALLOWED_EXTENSIONS = ['png', 'webp'];

    /**
     * Dapatkan daftar role yang berhak menggunakan fitur TTD dari IAM Settings.
     *
     * @return array<int, string>
     */
    public function getAllowedRoles(): array
    {
        $raw = IamSetting::get('ttd.allowed_roles', ['SUPER-ADMIN', 'ADMIN']);

        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $roles = is_array($decoded) ? $decoded : ['SUPER-ADMIN', 'ADMIN'];
        } else {
            $roles = is_array($raw) ? $raw : ['SUPER-ADMIN', 'ADMIN'];
        }

        return array_values(array_unique(array_map(
            static fn (mixed $r): string => strtoupper((string) $r) === 'ADMINISTRATOR' ? 'ADMIN' : (string) $r,
            $roles
        )));
    }

    /**
     * Simpan konfigurasi role TTD baru ke IAM Settings (khusus SUPER-ADMIN).
     *
     * @param  array<int, string>  $roles
     */
    public function setAllowedRoles(array $roles): void
    {
        // Enforce USER tidak pernah boleh masuk ke allowed roles TTD
        $cleaned = array_values(array_filter(
            array_map(static fn (mixed $r): string => trim((string) $r), $roles),
            static fn (string $r): bool => $r !== '' && strtoupper($r) !== 'USER'
        ));

        if (! in_array('SUPER-ADMIN', $cleaned, true)) {
            $cleaned[] = 'SUPER-ADMIN';
        }

        IamSetting::set('ttd.allowed_roles', array_values(array_unique($cleaned)), 'json', 'signature');
    }

    /**
     * Periksa apakah pengguna memiliki hak akses terhadap fitur TTD.
     */
    public function isUserAllowed(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if (! (bool) config('platform.extensions.digital_signature.enabled', true)) {
            return false;
        }

        if (! app(FeatureFlagService::class)->isEnabled('module.digital_signature', $user)) {
            return false;
        }

        // USER tidak pernah diperbolehkan mengakses atau menggunakan fitur TTD
        if ($user->hasRole('USER')) {
            return false;
        }

        if ($user->hasRole('SUPER-ADMIN') || $user->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100)) {
            return true;
        }

        $allowed = $this->getAllowedRoles();

        return $user->hasAnyRole($allowed);
    }

    /**
     * Unggah dan simpan berkas tanda tangan raster (PNG/WEBP) secara aman di disk privat.
     *
     * @throws ValidationException
     */
    public function storeSignature(User $user, UploadedFile $file): string
    {
        $originalName = (string) $file->getClientOriginalName();
        $clientExtension = strtolower((string) $file->getClientOriginalExtension());
        $clientMime = strtolower((string) $file->getClientMimeType());

        if (
            in_array($clientExtension, ['svg', 'svgz', 'php', 'phtml', 'phar', 'html', 'htm', 'js', 'xml'], true)
            || str_contains($clientMime, 'svg')
            || preg_match('/\.(php[0-9]*|phtml|phar|svg|html|htm|js)\.[a-z0-9]+$/i', $originalName)
        ) {
            throw ValidationException::withMessages([
                'signatureFile' => 'Format berkas vektor SVG atau skrip ditolak. Hanya gambar raster PNG atau WEBP yang diizinkan.',
            ]);
        }

        if (! in_array($clientExtension, self::ALLOWED_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                'signatureFile' => 'Ekstensi berkas tanda tangan harus berupa .png atau .webp.',
            ]);
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath) || ! is_readable($realPath)) {
            throw ValidationException::withMessages([
                'signatureFile' => 'Berkas tanda tangan tidak valid atau tidak dapat dibaca.',
            ]);
        }

        $rawBytes = (string) file_get_contents($realPath);
        $clean = $this->validateAndReencodeRaster($rawBytes, 'signatureFile');

        $previousPath = $user->signature_path;
        $filename = 'sig_'.$user->id.'_'.Str::random(20).'.'.$clean['extension'];
        $path = self::DIRECTORY.'/'.$filename;

        Storage::disk(self::DISK)->put($path, $clean['bytes']);

        $user->forceFill([
            'signature_path' => $path,
            'signature_updated_at' => now(),
        ])->save();

        if ($previousPath && $previousPath !== $path) {
            $this->deletePathSafely($previousPath);
        }

        return $path;
    }

    /**
     * Simpan tanda tangan dari base64 data URL (hasil canvas ttd langsung) secara aman di disk privat.
     *
     * @throws ValidationException
     */
    public function storeSignatureFromBase64(User $user, string $base64Data): string
    {
        $trimmed = trim($base64Data);
        if (! preg_match('/^data:(image\/[a-zA-Z0-9.+-]+);base64,(.+)$/s', $trimmed, $matches)) {
            throw ValidationException::withMessages([
                'canvasData' => 'Format data gambar tanda tangan tidak valid.',
            ]);
        }

        $declaredMime = strtolower($matches[1]);
        if (! in_array($declaredMime, self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                'canvasData' => 'Tipe media tanda tangan ditolak. Hanya PNG atau WEBP yang diizinkan.',
            ]);
        }

        $decoded = base64_decode($matches[2], true);
        if ($decoded === false || $decoded === '') {
            throw ValidationException::withMessages([
                'canvasData' => 'Payload base64 tanda tangan rusak atau tidak valid.',
            ]);
        }

        $clean = $this->validateAndReencodeRaster($decoded, 'canvasData');

        $previousPath = $user->signature_path;
        $filename = 'sig_'.$user->id.'_'.Str::random(20).'.'.$clean['extension'];
        $path = self::DIRECTORY.'/'.$filename;

        Storage::disk(self::DISK)->put($path, $clean['bytes']);

        $user->forceFill([
            'signature_path' => $path,
            'signature_updated_at' => now(),
        ])->save();

        if ($previousPath && $previousPath !== $path) {
            $this->deletePathSafely($previousPath);
        }

        return $path;
    }

    /**
     * Hapus berkas tanda tangan pengguna.
     */
    public function deleteSignature(User $user): bool
    {
        $this->deleteOldFile($user);

        $user->forceFill([
            'signature_path' => null,
            'signature_updated_at' => null,
        ])->save();

        return true;
    }

    /**
     * Sajikan file tanda tangan privat dengan otorisasi ketat & X-Content-Type-Options: nosniff.
     */
    public function serveSignature(User $actor, User $target): BinaryFileResponse
    {
        if (! (bool) config('platform.extensions.digital_signature.enabled', true)
            || ! app(FeatureFlagService::class)->isEnabled('module.digital_signature', $actor)) {
            abort(403, 'Modul tanda tangan digital sedang dinonaktifkan.');
        }

        $canAccess = ($actor->id === $target->id)
            || $actor->hasRole('SUPER-ADMIN')
            || $actor->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100)
            || $actor->can('signature.view');

        if (! $canAccess) {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang melihat tanda tangan ini.');
        }

        $path = (string) ($target->signature_path ?? '');
        if ($path === '' || str_contains($path, '..')) {
            abort(404, 'Berkas tanda tangan tidak ditemukan.');
        }

        [$disk, $resolvedPath] = $this->resolveStoredDiskAndPath($path);
        if (! $disk || ! Storage::disk($disk)->exists($resolvedPath)) {
            abort(404, 'Berkas tanda tangan tidak ditemukan.');
        }

        $fullPath = Storage::disk($disk)->path($resolvedPath);
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo ? (string) finfo_file($finfo, $fullPath) : 'image/png';
        $contentType = in_array($detectedMime, self::ALLOWED_MIMES, true) ? $detectedMime : 'image/png';

        return response()->file($fullPath, [
            'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
            'Content-Type' => $contentType,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Fail-closed binary MIME (finfo), magic bytes, polyglot inspection, and GD imagecreatefromstring re-encoding.
     *
     * @return array{bytes: string, extension: string, mime: string}
     *
     * @throws ValidationException
     */
    protected function validateAndReencodeRaster(string $bytes, string $errorField): array
    {
        $size = strlen($bytes);
        if ($size === 0 || $size > self::MAX_SIZE_BYTES) {
            throw ValidationException::withMessages([
                $errorField => 'Ukuran berkas tanda tangan harus antara 1 byte hingga 1 MB (1.024 KB).',
            ]);
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo ? (string) finfo_buffer($finfo, $bytes) : '';

        if (! in_array($detectedMime, self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                $errorField => "Tipe berkas '{$detectedMime}' ditolak. Hanya berkas gambar raster PNG atau WEBP yang diizinkan.",
            ]);
        }

        $hasValidMagic = ($detectedMime === 'image/png' && str_starts_with($bytes, "\x89PNG\r\n\x1a\n"))
            || ($detectedMime === 'image/webp' && str_starts_with($bytes, 'RIFF') && str_contains(substr($bytes, 8, 8), 'WEBP'));

        if (! $hasValidMagic) {
            throw ValidationException::withMessages([
                $errorField => 'Header biner berkas tidak valid untuk format PNG atau WEBP.',
            ]);
        }

        $dangerousPatterns = [
            '/<\?php/i',
            '/<\?=/i',
            '/<\s*script\b/i',
            '/<\s*svg\b/i',
            '/<\s*html\b/i',
            '/<\s*iframe\b/i',
            '/<!ENTITY/i',
            '/<!DOCTYPE/i',
            '/javascript\s*:/i',
            '/__halt_compiler\s*\(/i',
            '/eval\s*\(/i',
            '/shell_exec\s*\(/i',
            '/system\s*\(/i',
            '/passthru\s*\(/i',
        ];

        foreach ($dangerousPatterns as $pattern) {
            if (preg_match($pattern, $bytes)) {
                throw ValidationException::withMessages([
                    $errorField => 'Berkas ditolak karena terdeteksi mengandung payload skrip atau SVG berbahaya.',
                ]);
            }
        }

        $gdImage = @imagecreatefromstring($bytes);
        if ($gdImage === false) {
            throw ValidationException::withMessages([
                $errorField => 'Berkas gambar gagal didekode oleh mesin GD. Pastikan berkas gambar PNG/WEBP valid.',
            ]);
        }

        ob_start();
        $encodedOk = false;
        $extension = 'png';
        $outMime = 'image/png';

        try {
            if ($detectedMime === 'image/webp' && function_exists('imagewebp')) {
                imagepalettetotruecolor($gdImage);
                imagealphablending($gdImage, false);
                imagesavealpha($gdImage, true);
                $encodedOk = @imagewebp($gdImage, null, 92);
                $extension = 'webp';
                $outMime = 'image/webp';
            } else {
                imagealphablending($gdImage, false);
                imagesavealpha($gdImage, true);
                $encodedOk = @imagepng($gdImage, null, 8);
                $extension = 'png';
                $outMime = 'image/png';
            }

            $reencodedBytes = (string) ob_get_clean();
        } catch (\Throwable) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            $encodedOk = false;
            $reencodedBytes = '';
        }

        unset($gdImage);

        if (! $encodedOk || $reencodedBytes === '') {
            throw ValidationException::withMessages([
                $errorField => 'Re-encoding gambar tanda tangan gagal. Unggahan ditolak.',
            ]);
        }

        return [
            'bytes' => $reencodedBytes,
            'extension' => $extension,
            'mime' => $outMime,
        ];
    }

    /**
     * Hapus file lama di disk privat.
     */
    protected function deleteOldFile(User $user): void
    {
        if ($user->signature_path) {
            $this->deletePathSafely((string) $user->signature_path);
        }
    }

    protected function deletePathSafely(string $path): void
    {
        [$disk, $resolvedPath] = $this->resolveStoredDiskAndPath($path);
        if ($disk && Storage::disk($disk)->exists($resolvedPath)) {
            Storage::disk($disk)->delete($resolvedPath);
        }
    }

    /**
     * Resolve private storage disk and normalized path without ever touching 'public'.
     *
     * @return array{0: string|null, 1: string}
     */
    protected function resolveStoredDiskAndPath(string $path): array
    {
        $clean = ltrim(str_replace('\\', '/', trim($path)), '/');
        if ($clean === '' || str_contains($clean, '..')) {
            return [null, ''];
        }

        if (str_starts_with($clean, 'private/')) {
            $stripped = substr($clean, strlen('private/'));
            if ($stripped !== '' && Storage::disk(self::DISK)->exists($stripped)) {
                return [self::DISK, $stripped];
            }
            if (Storage::disk('local')->exists($clean)) {
                return ['local', $clean];
            }
        }

        if (Storage::disk(self::DISK)->exists($clean)) {
            return [self::DISK, $clean];
        }

        if (Storage::disk('local')->exists('private/'.$clean)) {
            return ['local', 'private/'.$clean];
        }

        return [null, $clean];
    }
}
