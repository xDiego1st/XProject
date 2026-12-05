<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

/**
 * @deprecated Consolidated into App\Models\NotificationTemplate (notification_templates).
 *             Kept only for backward compatibility during transition.
 */
class WaNotificationTemplate extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $table = 'wa_notification_templates';

    protected $fillable = [
        'category',
        'event_key',
        'name',
        'description',
        'message',
        'recipients',
        'is_enabled',
        'use_global_header',
        'use_global_footer',
        'available_placeholders',
        'last_updated_by',
    ];

    protected $casts = [
        'recipients' => 'array',
        'is_enabled' => 'boolean',
        'use_global_header' => 'boolean',
        'use_global_footer' => 'boolean',
        'available_placeholders' => 'array',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $model) {
            $model->clearTemplateCache();
        });

        static::deleted(function (self $model) {
            $model->clearTemplateCache();
        });
    }

    public function clearTemplateCache(): void
    {
        Cache::forget("wa_tpl_{$this->category}_{$this->event_key}");
        Cache::forget("wa_tpl_{$this->event_key}");
        Cache::forget('wa_templates_all');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_updated_by');
    }

    /**
     * Dapatkan template aktif dengan layer cache (TTL 24 jam).
     * Melindungi dari __PHP_Incomplete_Class atau cache corruption.
     */
    public static function findActiveByEvent(string $eventKey, ?string $category = null): ?self
    {
        $cacheKey = $category ? "wa_tpl_{$category}_{$eventKey}" : "wa_tpl_{$eventKey}";

        try {
            $cached = Cache::get($cacheKey);
            if ($cached instanceof self) {
                return $cached;
            }

            // Bersihkan jika cache mengembalikan __PHP_Incomplete_Class, corrupted object, atau tipe tidak valid
            if ($cached !== null) {
                Cache::forget($cacheKey);
            }
        } catch (\Throwable) {
            Cache::forget($cacheKey);
        }

        $query = static::where('event_key', $eventKey);
        if ($category) {
            $query->where('category', $category);
        }

        $template = $query->first();

        if ($template instanceof self) {
            try {
                Cache::put($cacheKey, $template, 86400);
            } catch (\Throwable) {
                // Ignore cache put failure
            }
        }

        return $template;
    }
}
