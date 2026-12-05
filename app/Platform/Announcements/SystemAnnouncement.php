<?php

declare(strict_types=1);

namespace App\Platform\Announcements;

use App\Models\User;
use App\Platform\Audit\AuditableModel;
use App\Platform\Auth\Support\HtmlNoticeSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SystemAnnouncement extends Model
{
    use AuditableModel;
    use HasFactory;
    use SoftDeletes;

    public const SEVERITIES = ['info', 'success', 'warning', 'danger'];

    protected $table = 'system_announcements';

    protected $fillable = [
        'title',
        'body',
        'severity',
        'target_roles',
        'starts_at',
        'ends_at',
        'is_dismissible',
        'is_active',
        'action_label',
        'action_url',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'target_roles' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_dismissible' => 'boolean',
            'is_active' => 'boolean',
            'created_by' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(static function (self $model): void {
            $model->body = HtmlNoticeSanitizer::sanitize((string) $model->body);
            if (! in_array($model->severity, self::SEVERITIES, true)) {
                $model->severity = 'info';
            }
        });

        $flush = static function (): void {
            if (app()->bound(AnnouncementService::class)) {
                app(AnnouncementService::class)->invalidateCache();
            } else {
                (new AnnouncementService)->invalidateCache();
            }
        };

        static::saved($flush);
        static::deleted($flush);
        static::restored($flush);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeCurrentlyActive(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('is_active', true)
            ->where(static function (Builder $q) use ($now): void {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(static function (Builder $q) use ($now): void {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    public function isCurrentlyScheduled(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = now();
        if ($this->starts_at !== null && $this->starts_at->isAfter($now)) {
            return false;
        }
        if ($this->ends_at !== null && $this->ends_at->isBefore($now)) {
            return false;
        }

        return true;
    }
}
