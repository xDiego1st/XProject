<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class NotificationTemplate extends Model
{
    protected $fillable = [
        'key',
        'name',
        'category',
        'trigger_event',
        'channels',
        'in_app_title',
        'in_app_body',
        'in_app_url',
        'email_subject',
        'email_body',
        'wa_body',
        'available_placeholders',
        'is_system',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'channels' => 'array',
        'available_placeholders' => 'array',
        'is_system' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (NotificationTemplate $template): void {
            if (empty($template->key) && ! empty($template->name)) {
                $template->key = Str::slug($template->name, '.');
            }
        });

        static::saved(function (NotificationTemplate $template): void {
            $template->clearTemplateCache();
        });

        static::deleted(function (NotificationTemplate $template): void {
            $template->clearTemplateCache();
        });
    }

    public function clearTemplateCache(): void
    {
        if (! empty($this->key)) {
            Cache::forget("notif_tpl_{$this->key}");
            if (! empty($this->category)) {
                Cache::forget("notif_tpl_{$this->category}_{$this->key}");
            }
        }
        if (! empty($this->trigger_event)) {
            Cache::forget("notif_tpl_{$this->trigger_event}");
            if (! empty($this->category)) {
                Cache::forget("notif_tpl_{$this->category}_{$this->trigger_event}");
            }
        }
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getEventKeyAttribute(): string
    {
        return (string) ($this->attributes['key'] ?? $this->attributes['trigger_event'] ?? '');
    }

    public function getMessageAttribute(): string
    {
        return (string) ($this->attributes['wa_body'] ?? '');
    }

    public function getDescriptionAttribute(): string
    {
        return (string) ($this->attributes['in_app_body'] ?? '');
    }

    public function getIsEnabledAttribute(): bool
    {
        return (bool) ($this->attributes['is_active'] ?? true);
    }

    public function getUseGlobalHeaderAttribute(): bool
    {
        $channels = $this->channels ?? [];

        return ! in_array('no_wa_header', is_array($channels) ? $channels : [], true);
    }

    public function getUseGlobalFooterAttribute(): bool
    {
        $channels = $this->channels ?? [];

        return ! in_array('no_wa_footer', is_array($channels) ? $channels : [], true);
    }

    /**
     * Normalized active channels supported by this template (excluding internal WA flags).
     *
     * @return array<int, string>
     */
    public function resolvedChannels(): array
    {
        $raw = is_array($this->channels) ? $this->channels : [];
        $normalized = [];

        foreach ($raw as $channel) {
            if (! is_string($channel)) {
                continue;
            }
            if (in_array($channel, ['no_wa_header', 'no_wa_footer'], true)) {
                continue;
            }
            $mapped = match (strtolower(trim($channel))) {
                'wa' => 'whatsapp',
                'mail' => 'email',
                default => strtolower(trim($channel)),
            };
            if ($mapped !== '' && ! in_array($mapped, $normalized, true)) {
                $normalized[] = $mapped;
            }
        }

        return $normalized;
    }

    public static function findActiveByEvent(string $eventKey, ?string $category = null): ?self
    {
        $query = static::query()
            ->where('is_active', true)
            ->where(function ($q) use ($eventKey): void {
                $q->where('key', $eventKey)->orWhere('trigger_event', $eventKey);
            });

        if ($category !== null && $category !== '') {
            $query->where('category', $category);
        }

        return $query->first();
    }
}
