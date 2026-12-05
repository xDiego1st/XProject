<?php

declare(strict_types=1);

namespace App\Platform\System\Database;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

class DbMonitorSnapshot extends Model
{
    use MassPrunable;

    protected $table = 'db_monitor_snapshots';

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        $days = max(1, (int) config('platform.pruning.db_monitor_snapshots_days', 30));

        return static::where('captured_at', '<=', now()->subDays($days));
    }

    protected $fillable = [
        'connection_name',
        'active_connections',
        'max_connections',
        'cache_hit_ratio',
        'deadlocks_count',
        'database_size_bytes',
        'metrics',
        'captured_at',
    ];

    protected $casts = [
        'active_connections' => 'integer',
        'max_connections' => 'integer',
        'cache_hit_ratio' => 'float',
        'deadlocks_count' => 'integer',
        'database_size_bytes' => 'integer',
        'metrics' => 'array',
        'captured_at' => 'datetime',
    ];
}
