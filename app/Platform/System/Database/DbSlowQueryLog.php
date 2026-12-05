<?php

declare(strict_types=1);

namespace App\Platform\System\Database;

use Illuminate\Database\Eloquent\Model;

class DbSlowQueryLog extends Model
{
    protected $table = 'db_slow_query_logs';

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
