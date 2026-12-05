<?php

declare(strict_types=1);

namespace App\Platform\Audit;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

class SystemAuditLog extends Model
{
    public const STREAM_AUTH = 'AUTH';

    public const STREAM_IAM = 'IAM';

    public const STREAM_SECURITY = 'SECURITY';

    public const STREAM_DATA_DIFF = 'DATA_DIFF';

    public const STREAM_SENSITIVE_ACCESS = 'SENSITIVE_ACCESS';

    public const STREAM_USER_ACTIVITY = 'USER_ACTIVITY';

    public const STREAM_SYSTEM = 'SYSTEM';

    public const STREAM_WORKFLOW = 'WORKFLOW';

    /**
     * @var array<int, string>
     */
    public const STREAMS = [
        self::STREAM_AUTH,
        self::STREAM_IAM,
        self::STREAM_SECURITY,
        self::STREAM_DATA_DIFF,
        self::STREAM_SENSITIVE_ACCESS,
        self::STREAM_USER_ACTIVITY,
        self::STREAM_SYSTEM,
        self::STREAM_WORKFLOW,
    ];

    public $timestamps = false;

    protected $table = 'system_audit_logs';

    protected static bool $allowArchivePrune = false;

    protected $fillable = [
        'correlation_id',
        'session_id',
        'stream',
        'module',
        'action',
        'status',
        'severity',
        'actor_id',
        'actor_type',
        'actor_name',
        'actor_role',
        'actor_scope_type',
        'actor_scope_id',
        'subject_type',
        'subject_id',
        'subject_label',
        'old_values',
        'new_values',
        'metadata',
        'ip_address',
        'http_method',
        'request_path',
        'user_agent',
        'duration_ms',
        'partition_key',
        'chain_seq',
        'prev_hmac',
        'row_hmac',
        'occurred_at',
    ];

    protected $casts = [
        'actor_id' => 'integer',
        'old_values' => 'array',
        'new_values' => 'array',
        'metadata' => 'array',
        'duration_ms' => 'integer',
        'chain_seq' => 'integer',
        'occurred_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $model): void {
            if ($model->occurred_at === null) {
                $model->occurred_at = Carbon::now();
            }
        });

        static::updating(static function (): bool {
            throw new LogicException('SystemAuditLog is append-only and cannot be updated.');
        });

        static::deleting(static function (): bool {
            if (! self::$allowArchivePrune) {
                throw new LogicException('SystemAuditLog is append-only and cannot be deleted outside archival.');
            }

            return true;
        });
    }

    /**
     * Execute an archival prune callback with deletion guard temporarily lifted.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public static function withoutImmutabilityForArchive(callable $callback): mixed
    {
        $previous = self::$allowArchivePrune;
        self::$allowArchivePrune = true;

        try {
            return $callback();
        } finally {
            self::$allowArchivePrune = $previous;
        }
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function scopeStream(Builder $query, ?string $stream): Builder
    {
        $normalized = strtoupper(trim((string) $stream));

        if ($normalized === '' || $normalized === 'ALL') {
            return $query;
        }

        return $query->where('stream', $normalized);
    }

    public function scopeDateRange(Builder $query, mixed $from = null, mixed $to = null): Builder
    {
        if ($from !== null && $from !== '') {
            $start = $from instanceof CarbonInterface
                ? $from->copy()->startOfDay()
                : Carbon::parse((string) $from)->startOfDay();

            $query->where('occurred_at', '>=', $start);
        }

        if ($to !== null && $to !== '') {
            $end = $to instanceof CarbonInterface
                ? $to->copy()->endOfDay()
                : Carbon::parse((string) $to)->endOfDay();

            $query->where('occurred_at', '<=', $end);
        }

        return $query;
    }

    public function scopeForActor(Builder $query, int|string|null $actorId): Builder
    {
        if ($actorId === null || $actorId === '') {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('actor_id', (int) $actorId);
    }

    public static function hmacSecret(): string
    {
        $secret = trim((string) (config('platform.audit.hmac_secret') ?: config('app.key') ?: ''));
        if ($secret !== '') {
            return $secret;
        }

        if (app()->isProduction()) {
            throw new \RuntimeException('AUDIT_HMAC_SECRET or APP_KEY must be configured in production for tamper-evident audit logging.');
        }

        return hash('sha256', base_path().'|local-audit-ephemeral');
    }

    public static function genesisPrevHmac(): string
    {
        return str_repeat('0', 64);
    }

    /**
     * Build the deterministic canonical JSON payload for HMAC chaining.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function canonicalPayloadForHmac(array $attributes, string $prevHmac): string
    {
        $occurredAt = $attributes['occurred_at'] ?? null;
        if ($occurredAt instanceof CarbonInterface) {
            $occurredAtStr = $occurredAt->copy()->utc()->format('Y-m-d H:i:s');
        } elseif (is_string($occurredAt) && trim($occurredAt) !== '') {
            $occurredAtStr = Carbon::parse($occurredAt)->utc()->format('Y-m-d H:i:s');
        } else {
            $occurredAtStr = '';
        }

        $canonical = [
            'prev_hmac' => $prevHmac,
            'partition_key' => (string) ($attributes['partition_key'] ?? ''),
            'chain_seq' => (int) ($attributes['chain_seq'] ?? 0),
            'correlation_id' => $attributes['correlation_id'] !== null ? (string) $attributes['correlation_id'] : null,
            'stream' => (string) ($attributes['stream'] ?? ''),
            'module' => (string) ($attributes['module'] ?? ''),
            'action' => (string) ($attributes['action'] ?? ''),
            'status' => (string) ($attributes['status'] ?? ''),
            'severity' => (string) ($attributes['severity'] ?? ''),
            'actor_id' => isset($attributes['actor_id']) ? (int) $attributes['actor_id'] : null,
            'subject_type' => $attributes['subject_type'] !== null ? (string) $attributes['subject_type'] : null,
            'subject_id' => $attributes['subject_id'] !== null ? (string) $attributes['subject_id'] : null,
            'old_values' => self::normalizeForCanonicalJson($attributes['old_values'] ?? null),
            'new_values' => self::normalizeForCanonicalJson($attributes['new_values'] ?? null),
            'metadata' => self::normalizeForCanonicalJson($attributes['metadata'] ?? null),
            'occurred_at' => $occurredAtStr,
        ];

        return (string) json_encode($canonical, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function computeRowHmac(array $attributes, string $prevHmac): string
    {
        return hash_hmac(
            'sha256',
            self::canonicalPayloadForHmac($attributes, $prevHmac),
            self::hmacSecret()
        );
    }

    /**
     * Sort associative keys recursively so PostgreSQL JSONB key reordering never changes canonical JSON.
     */
    private static function normalizeForCanonicalJson(mixed $value): mixed
    {
        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed !== '' && ($trimmed[0] === '{' || $trimmed[0] === '[')) {
                $decoded = json_decode($trimmed, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $value = $decoded;
                }
            }
        }

        if (! is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map(
                static fn (mixed $item): mixed => self::normalizeForCanonicalJson($item),
                $value
            );
        }

        ksort($value);
        foreach ($value as $k => $v) {
            $value[$k] = self::normalizeForCanonicalJson($v);
        }

        return $value;
    }

    public function getCreatedAtAttribute(): mixed
    {
        return $this->occurred_at;
    }

    public function getEventTypeAttribute(): string
    {
        return (string) ($this->attributes['action'] ?? '');
    }

    public function getAuditableTypeAttribute(): ?string
    {
        return $this->attributes['subject_type'] ?? null;
    }

    public function getAuditableIdAttribute(): ?string
    {
        return isset($this->attributes['subject_id']) ? (string) $this->attributes['subject_id'] : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getOldPayloadAttribute(): ?array
    {
        return $this->old_values;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getNewPayloadAttribute(): ?array
    {
        return $this->new_values;
    }

    public function getRequestUrlAttribute(): ?string
    {
        return $this->attributes['request_path'] ?? null;
    }

    public function getDescriptionAttribute(): string
    {
        $meta = $this->metadata ?? [];
        if (is_array($meta) && isset($meta['description']) && is_string($meta['description']) && $meta['description'] !== '') {
            return $meta['description'];
        }

        if (! empty($this->subject_label)) {
            return "{$this->action}: {$this->subject_label}";
        }

        return (string) ($this->attributes['action'] ?? '');
    }

    public function getTargetTypeAttribute(): ?string
    {
        return isset($this->attributes['subject_type']) ? class_basename((string) $this->attributes['subject_type']) : null;
    }

    public function getTargetIdAttribute(): ?string
    {
        return isset($this->attributes['subject_id']) ? (string) $this->attributes['subject_id'] : null;
    }

    public function getTargetNameAttribute(): ?string
    {
        return $this->attributes['subject_label'] ?? null;
    }

    /**
     * @return array<int, string>
     */
    public function getChangedColumnsAttribute(): array
    {
        $meta = $this->metadata ?? [];
        if (is_array($meta) && isset($meta['changed_columns']) && is_array($meta['changed_columns'])) {
            return array_values(array_map('strval', $meta['changed_columns']));
        }

        return array_values(array_unique(array_merge(
            array_keys($this->old_values ?? []),
            array_keys($this->new_values ?? [])
        )));
    }
}
