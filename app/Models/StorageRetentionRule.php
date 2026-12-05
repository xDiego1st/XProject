<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StorageRetentionRule extends Model
{
    protected $table = 'storage_retention_rules';

    protected $fillable = [
        'key',
        'value',
        'description',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static function get(string $key, $default = null)
    {
        $policy = static::where('key', $key)->first();

        return $policy ? $policy->value : $default;
    }

    public static function set(string $key, $value, ?string $description = null)
    {
        return static::updateOrCreate(
            ['key' => $key],
            ['value' => (string) $value, 'description' => $description]
        );
    }
}
