<?php

namespace App\Models\DinamisForm;

use App\Services\StatusRegistry;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FormStatus extends Model
{
    use HasFactory;

    protected $table = 'form_statuses';

    protected $fillable = [
        'form_id',
        'key',
        'category',
        'label',
        'desc',
        'color',
        'icon',
        'order',
    ];

    protected static function booted(): void
    {
        $flushCache = function () {
            app(StatusRegistry::class)->flush();
        };

        static::created($flushCache);
        static::updated($flushCache);
        static::deleted($flushCache);
    }

    public function form()
    {
        return $this->belongsTo(Form::class);
    }
}
