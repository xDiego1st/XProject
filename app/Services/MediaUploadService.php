<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\Image\Image;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaUploadService
{
    /**
     * Supported image extensions for automatic compression.
     */
    protected static array $imageExtensions = ['jpg', 'jpeg', 'png', 'webp'];

    /**
     * Compress an image file in-place if it is an image.
     */
    public static function compressImageFile(string $filePath): bool
    {
        if (! file_exists($filePath)) {
            return false;
        }

        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if (! in_array($extension, self::$imageExtensions)) {
            // Check mime type as fallback
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $filePath);
            finfo_close($finfo);

            if (! str_starts_with((string) $mime, 'image/')) {
                return false;
            }
        }

        try {
            $image = Image::load($filePath);
            $width = $image->getWidth();
            $height = $image->getHeight();

            // Resize down if oversized while maintaining aspect ratio
            $maxDim = 1600;
            if ($width > $maxDim || $height > $maxDim) {
                if ($width >= $height) {
                    $image->width($maxDim);
                } else {
                    $image->height($maxDim);
                }
            }

            // Apply 80% quality compression
            $image->quality(80)->save();

            return true;
        } catch (\Throwable $e) {
            Log::warning('MediaUploadService: Image compression failed for '.$filePath.': '.$e->getMessage());

            return false;
        }
    }

    /**
     * Generate a sanitized, unique filename that hides original file names.
     * Format: {input_name}_{unique_hash}_{timestamp}.{ext}
     */
    public static function generateSanitizedFileName(string $inputName, string $extension): string
    {
        $cleanInput = Str::slug($inputName, '_');
        if (empty($cleanInput)) {
            $cleanInput = 'lampiran';
        }

        $cleanExt = strtolower(ltrim($extension, '.'));
        if (empty($cleanExt)) {
            $cleanExt = 'bin';
        }

        $unique = Str::lower(Str::random(8)).'_'.time();

        return "{$cleanInput}_{$unique}.{$cleanExt}";
    }

    /**
     * Add and compress a file into Spatie Media Library without saving original filename.
     */
    public static function addCompressedMedia(
        HasMedia $model,
        UploadedFile|TemporaryUploadedFile $file,
        string $collectionName,
        ?string $inputName = null
    ): Media {
        $input = $inputName ?: $collectionName;
        $realPath = $file->getRealPath();

        // 1. Auto-compress if image
        self::compressImageFile($realPath);

        // 2. Generate sanitized filename
        $ext = $file->getClientOriginalExtension() ?: pathinfo($realPath, PATHINFO_EXTENSION);
        $filename = self::generateSanitizedFileName($input, $ext);
        $displayName = ucwords(str_replace('_', ' ', Str::slug($input, ' ')));

        // 3. Add to Spatie Media Library
        return $model
            ->addMedia($realPath)
            ->usingFileName($filename)
            ->usingName($displayName)
            ->withCustomProperties([
                'field_key' => $input,
                'compressed' => true,
            ])
            ->toMediaCollection($collectionName);
    }

    /**
     * Store and compress a file to storage disk using sanitized filename.
     */
    public static function storeCompressedFile(
        UploadedFile|TemporaryUploadedFile $file,
        string $folder,
        string $inputName,
        string $disk = 'public'
    ): string {
        $realPath = $file->getRealPath();

        // 1. Auto-compress if image
        self::compressImageFile($realPath);

        // 2. Generate sanitized filename
        $ext = $file->getClientOriginalExtension() ?: pathinfo($realPath, PATHINFO_EXTENSION);
        $filename = self::generateSanitizedFileName($inputName, $ext);

        return $file->storeAs($folder, $filename, $disk);
    }
}
