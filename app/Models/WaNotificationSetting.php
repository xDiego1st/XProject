<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

/**
 * @deprecated Consolidated into App\Models\WebSettings (`wa.*`).
 *             Kept only for backward compatibility during transition.
 */
class WaNotificationSetting extends Model
{
    use Auditable, HasFactory;

    protected $table = 'wa_notification_settings';

    protected $fillable = [
        'key',
        'value',
        'label',
        'description',
        'field_type',
        'last_updated_by',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $model) {
            Cache::forget("wa_setting_{$model->key}");
            Cache::forget('wa_settings_all');
        });

        static::deleted(function (self $model) {
            Cache::forget("wa_setting_{$model->key}");
            Cache::forget('wa_settings_all');
        });
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_updated_by');
    }

    /**
     * Dapatkan nilai konfigurasi dengan fallback dari web_settings.
     */
    public static function get(string $key, $default = null): ?string
    {
        $value = WebSettings::get("wa.{$key}", $default);

        return $value !== null ? (string) $value : null;
    }

    /**
     * Set nilai konfigurasi di web_settings.
     */
    public static function set(string $key, $value, ?int $userId = null): self
    {
        WebSettings::set("wa.{$key}", $value, 'string', 'whatsapp');

        return new self([
            'key' => $key,
            'value' => (string) $value,
            'last_updated_by' => $userId,
        ]);
    }
}
