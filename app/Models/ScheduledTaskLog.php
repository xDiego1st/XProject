<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class ScheduledTaskLog extends Model
{
    use MassPrunable;

    protected $fillable = [
        'command_name',
        'status',
        'duration_ms',
        'exit_code',
        'output_excerpt',
        'started_at',
        'finished_at',
        // Legacy compatibility
        'command',
        'duration',
        'output',
    ];

    protected $casts = [
        'duration_ms' => 'integer',
        'exit_code' => 'integer',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    /**
     * FR-SYS-006 / NFR-SCAL-001: Prune scheduled_task_logs rows older than 30 days.
     */
    public function prunable(): Builder
    {
        return static::where('created_at', '<=', now()->subDays(30));
    }

    protected static function hasLegacyColumns(): bool
    {
        static $cached = null;
        if ($cached === null) {
            $cached = Schema::hasTable('scheduled_task_logs') && Schema::hasColumn('scheduled_task_logs', 'command');
        }

        return $cached;
    }

    public function getCommandAttribute(): ?string
    {
        return $this->attributes['command_name'] ?? $this->attributes['command'] ?? null;
    }

    public function setCommandAttribute(?string $value): void
    {
        $this->attributes['command_name'] = $value;
        if (static::hasLegacyColumns()) {
            $this->attributes['command'] = $value;
        }
    }

    public function getDurationAttribute(): ?float
    {
        if (isset($this->attributes['duration_ms'])) {
            return round(((int) $this->attributes['duration_ms']) / 1000, 3);
        }

        return isset($this->attributes['duration']) ? (float) $this->attributes['duration'] : null;
    }

    public function setDurationAttribute(mixed $value): void
    {
        $this->attributes['duration_ms'] = $value !== null ? (int) round(((float) $value) * 1000) : null;
        if (static::hasLegacyColumns()) {
            $this->attributes['duration'] = $value;
        }
    }

    public function getOutputAttribute(): ?string
    {
        return $this->attributes['output_excerpt'] ?? $this->attributes['output'] ?? null;
    }

    public function setOutputAttribute(?string $value): void
    {
        $this->attributes['output_excerpt'] = $value !== null ? mb_substr($value, 0, 2000) : null;
        if (static::hasLegacyColumns()) {
            $this->attributes['output'] = $value;
        }
    }
}
