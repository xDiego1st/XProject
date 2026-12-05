<?php

declare(strict_types=1);

namespace App\Platform\System\Database;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

class DbSlowQueryLog extends Model
{
    use MassPrunable;

    protected $table = 'db_slow_query_logs';

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        $days = max(1, (int) config('platform.pruning.db_slow_query_logs_days', 30));

        return static::where('created_at', '<=', now()->subDays($days));
    }

    protected $fillable = [
        'connection_name',
        'query_hash',
        'sql_fingerprint',
        'duration_ms',
        'calls_count',
        'mean_time_ms',
        'last_seen_at',
    ];

    protected $casts = [
        'duration_ms' => 'float',
        'calls_count' => 'integer',
        'mean_time_ms' => 'float',
        'last_seen_at' => 'datetime',
    ];
}
