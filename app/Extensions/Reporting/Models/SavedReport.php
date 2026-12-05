<?php

declare(strict_types=1);

namespace App\Extensions\Reporting\Models;

use App\Models\User;
use App\Platform\Audit\AuditableModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SavedReport extends Model
{
    use AuditableModel;
    use SoftDeletes;

    protected $table = 'saved_reports';

    protected $fillable = [
        'name',
        'source_key',
        'selected_columns',
        'filters',
        'format',
        'last_run_at',
        'last_row_count',
        'last_output_path',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'selected_columns' => 'array',
            'filters' => 'array',
            'last_run_at' => 'datetime',
            'last_row_count' => 'integer',
            'created_by' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
