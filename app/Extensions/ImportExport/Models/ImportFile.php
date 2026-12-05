<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class ImportFile extends Model
{
    protected $table = 'import_files';

    protected $fillable = [
        'import_job_id',
        'disk',
        'file_path',
        'original_name',
        'sheet_name',
        'header_row',
        'detected_headers',
        'row_count',
    ];

    protected $casts = [
        'header_row' => 'integer',
        'detected_headers' => 'array',
        'row_count' => 'integer',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(ImportJob::class, 'import_job_id');
    }

    public function stagingRows(): HasMany
    {
        return $this->hasMany(ImportStagingRow::class, 'import_file_id');
    }

    public function absolutePath(): string
    {
        $disk = $this->disk ?: 'private';
        if ($disk === 'public') {
            $disk = 'private';
        }

        return Storage::disk($disk)->path($this->file_path);
    }

    public function getMeta(string $key, mixed $default = null): mixed
    {
        $headers = (array) ($this->detected_headers ?? []);

        return array_key_exists($key, $headers) ? $headers[$key] : $default;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function mergeMeta(array $values): self
    {
        $headers = (array) ($this->detected_headers ?? []);
        $this->detected_headers = array_merge($headers, $values);

        return $this;
    }

    public function getExtensionAttribute(): string
    {
        $ext = $this->getMeta('extension');
        if (is_string($ext) && $ext !== '') {
            return strtolower($ext);
        }

        return strtolower((string) pathinfo((string) $this->original_name, PATHINFO_EXTENSION));
    }

    public function getSizeBytesAttribute(): int
    {
        return (int) $this->getMeta('size_bytes', 0);
    }

    public function getFileSha256Attribute(): string
    {
        return (string) $this->getMeta('file_sha256', '');
    }

    public function getHeaderConfidenceAttribute(): int
    {
        return (int) $this->getMeta('header_confidence', 0);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getSheetsMetadataAttribute(): array
    {
        $sheets = $this->getMeta('sheets_metadata', []);

        return is_array($sheets) ? $sheets : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function getColumnProfilesAttribute(): array
    {
        $profiles = $this->getMeta('column_profiles', []);

        return is_array($profiles) ? $profiles : [];
    }
}
