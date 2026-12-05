<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportStagingRow extends Model
{
    use MassPrunable;

    protected $table = 'import_staging_rows';

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        $days = max(1, (int) config('platform.pruning.import_staging_rows_days', 30));

        return static::where('created_at', '<=', now()->subDays($days));
    }

    protected $fillable = [
        'import_job_id',
        'import_file_id',
        'row_number',
        'raw_data',
        'normalized_data',
        'validation_status',
        'has_lookup_issue',
        'errors',
    ];

    protected $casts = [
        'row_number' => 'integer',
        'raw_data' => 'array',
        'normalized_data' => 'array',
        'has_lookup_issue' => 'boolean',
        'errors' => 'array',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(ImportJob::class, 'import_job_id');
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(ImportFile::class, 'import_file_id');
    }

    /**
     * Return normalized domain fields without internal `_meta` wrapper.
     *
     * @return array<string, mixed>
     */
    public function getNormalizedFields(): array
    {
        $data = (array) ($this->normalized_data ?? []);
        unset($data['_meta']);

        return $data;
    }

    public function getMeta(string $key, mixed $default = null): mixed
    {
        $data = (array) ($this->normalized_data ?? []);
        $meta = (array) ($data['_meta'] ?? []);

        return array_key_exists($key, $meta) ? $meta[$key] : $default;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function mergeMeta(array $values): self
    {
        $data = (array) ($this->normalized_data ?? []);
        $meta = (array) ($data['_meta'] ?? []);
        $data['_meta'] = array_merge($meta, $values);
        $this->normalized_data = $data;

        return $this;
    }

    public function getSourceRowNumberAttribute(): int
    {
        return (int) $this->row_number;
    }

    public function getSheetNameAttribute(): string
    {
        return (string) $this->getMeta('sheet_name', '-');
    }

    public function getRowActionAttribute(): string
    {
        return (string) $this->getMeta('row_action', 'insert');
    }

    public function getIsSkippedAttribute(): bool
    {
        return (bool) $this->getMeta('is_skipped', false);
    }

    public function getExistingRecordIdAttribute(): ?int
    {
        $val = $this->getMeta('existing_record_id');

        return is_numeric($val) ? (int) $val : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function getResolvedRelationsAttribute(): array
    {
        $val = $this->getMeta('resolved_relations', []);

        return is_array($val) ? $val : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function getManualEditsAttribute(): array
    {
        $val = $this->getMeta('manual_edits', []);

        return is_array($val) ? $val : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function getDiffPayloadAttribute(): array
    {
        $val = $this->getMeta('diff_payload', []);

        return is_array($val) ? $val : [];
    }

    public function getExecutionStatusAttribute(): string
    {
        return (string) $this->getMeta('execution_status', 'pending');
    }

    public function getExecutionErrorAttribute(): ?string
    {
        $val = $this->getMeta('execution_error');

        return is_string($val) && $val !== '' ? $val : null;
    }

    public function getLookupPairKeyAttribute(): ?string
    {
        $val = $this->getMeta('lookup_pair_key');

        return is_string($val) && $val !== '' ? $val : null;
    }
}
