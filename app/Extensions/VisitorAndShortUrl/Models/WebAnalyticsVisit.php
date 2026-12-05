<?php

declare(strict_types=1);

namespace App\Extensions\VisitorAndShortUrl\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebAnalyticsVisit extends Model
{
    use MassPrunable;

    protected $table = 'web_analytics_visits';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'method',
        'path',
        'url',
        'referer',
        'device',
        'platform',
        'browser',
        'ip_address',
        'user_id',
        'visited_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'visited_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the prunable model query (default 90 days retention).
     */
    public function prunable(): Builder
    {
        $days = max(1, (int) config('platform.extensions.visitor_analytics.retention_days', 90));

        return static::query()->where('visited_at', '<', now()->subDays($days));
    }

    public function scopeWithinPeriod(Builder $query, CarbonInterface $start, ?CarbonInterface $end = null): Builder
    {
        if ($end !== null) {
            return $query->whereBetween('visited_at', [$start, $end]);
        }

        return $query->where('visited_at', '>=', $start);
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query->where('visited_at', '>=', now()->startOfDay());
    }
}
