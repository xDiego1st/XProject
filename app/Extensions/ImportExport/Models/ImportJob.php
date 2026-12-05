<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Models;

use App\Extensions\ImportExport\Enums\ImportJobStatus;
use App\Extensions\ImportExport\Enums\ImportStrategy;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class ImportJob extends Model
{
    protected $table = 'import_jobs';

    protected $fillable = [
        'job_uuid',
        'adapter_key',
        'profile_id',
        'status',
        'lookup_overrides',
        'total_rows',
        'valid_rows',
        'error_rows',
        'processed_rows',
        'error_message',
        'created_by',
        'completed_at',
    ];

    protected $casts = [
        'lookup_overrides' => 'array',
        'total_rows' => 'integer',
        'valid_rows' => 'integer',
        'error_rows' => 'integer',
        'processed_rows' => 'integer',
        'completed_at' => 'datetime',
    ];

    public function statusEnum(): ImportJobStatus
    {
        return ImportJobStatus::tryFrom((string) $this->status) ?? ImportJobStatus::Draft;
    }

    public function strategyEnum(): ImportStrategy
    {
        return ImportStrategy::tryFrom((string) $this->strategy) ?? ImportStrategy::Upsert;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(ImportMappingProfile::class, 'profile_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(ImportFile::class, 'import_job_id')->orderBy('id');
    }

    public function mappings(): HasMany
    {
        return $this->hasMany(ImportMapping::class, 'import_job_id')->orderBy('id');
    }

    public function stagingRows(): HasMany
    {
        return $this->hasMany(ImportStagingRow::class, 'import_job_id');
    }

    public function getMeta(string $key, mixed $default = null): mixed
    {
        $raw = (array) ($this->lookup_overrides ?? []);
        $meta = (array) ($raw['_meta'] ?? []);

        return array_key_exists($key, $meta) ? $meta[$key] : $default;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function mergeMeta(array $values): self
    {
        $raw = (array) ($this->lookup_overrides ?? []);
        $meta = (array) ($raw['_meta'] ?? []);
        $raw['_meta'] = array_merge($meta, $values);
        $this->lookup_overrides = $raw;

        return $this;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function getEffectiveLookupOverrides(): array
    {
        $raw = (array) ($this->lookup_overrides ?? []);
        unset($raw['_meta']);

        return $raw;
    }

    public function setLookupOverride(string $pairKey, array $override): self
    {
        $raw = (array) ($this->lookup_overrides ?? []);
        $raw[$pairKey] = $override;
        $this->lookup_overrides = $raw;

        return $this;
    }

    public function getStrategyAttribute(): string
    {
        return (string) $this->getMeta('strategy', ImportStrategy::Upsert->value);
    }

    public function setStrategyAttribute(string $value): void
    {
        $this->mergeMeta(['strategy' => $value]);
    }

    public function getStrictAtomicAttribute(): bool
    {
        return (bool) $this->getMeta('strict_atomic', false);
    }

    public function setStrictAtomicAttribute(bool $value): void
    {
        $this->mergeMeta(['strict_atomic' => $value]);
    }

    public function getIsDryRunAttribute(): bool
    {
        return (bool) $this->getMeta('is_dry_run', false);
    }

    public function setIsDryRunAttribute(bool $value): void
    {
        $this->mergeMeta(['is_dry_run' => $value]);
    }

    public function getSchemaFingerprintAttribute(): string
    {
        return (string) $this->getMeta('schema_fingerprint', '');
    }

    public function getScopeKeyAttribute(): string
    {
        return (string) $this->getMeta('scope_key', 'global');
    }

    public function getQueueTokenAttribute(): ?string
    {
        $val = $this->getMeta('queue_token');

        return is_string($val) && $val !== '' ? $val : null;
    }

    public function getErrorReportPathAttribute(): ?string
    {
        $val = $this->getMeta('error_report_path');

        return is_string($val) && $val !== '' ? $val : null;
    }

    public function getIdempotencyKeyAttribute(): ?string
    {
        $val = $this->getMeta('idempotency_key');

        return is_string($val) && $val !== '' ? $val : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function getSummaryStatsAttribute(): array
    {
        $stats = $this->getMeta('summary_stats', []);

        return is_array($stats) ? $stats : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function getOptionsAttribute(): array
    {
        $options = $this->getMeta('options', []);

        return is_array($options) ? $options : [];
    }

    public function getDurationMsAttribute(): ?int
    {
        $val = $this->getMeta('duration_ms');

        return is_numeric($val) ? (int) $val : null;
    }

    public function getStartedAtAttribute(): ?Carbon
    {
        $val = $this->getMeta('started_at');

        return is_string($val) && $val !== '' ? Carbon::parse($val) : null;
    }
}
