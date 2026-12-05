<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Platform\Auth\Support\HtmlNoticeSanitizer;
use App\Platform\Settings\RasterImageUploadService;
use App\Platform\Settings\WebSettings;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class SystemSettingService
{
    /**
     * Store or update a setting with security validation.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveSetting(array $data): bool
    {
        Gate::authorize('settings.manage');

        $key = trim((string) ($data['name'] ?? $data['key'] ?? ''));
        $type = (string) ($data['type'] ?? $data['value_type'] ?? 'value');
        $rawValue = $data['data'] ?? $data['value'] ?? '';
        $value = is_string($rawValue) ? $rawValue : (string) $rawValue;

        if (in_array($key, RasterImageUploadService::LOGO_SETTING_KEYS, true)) {
            app(RasterImageUploadService::class)->assertSafeLogoSettingValue($value, 'data');
        }

        if (in_array($key, ['login_notice_message', 'terms_and_condition', 'privacy_policy'], true)) {
            $value = HtmlNoticeSanitizer::sanitize($value);
        }

        $group = (string) ($data['group'] ?? 'system');
        $isPublicSafe = (bool) ($data['is_public_safe'] ?? false);

        WebSettings::set($key, $value, $type, $group, $isPublicSafe);

        return true;
    }

    /**
     * Delete multiple settings.
     *
     * @param  array<int, int|string>  $ids
     */
    public function deleteMultiple(array $ids): bool
    {
        Gate::authorize('settings.manage');

        $settings = WebSettings::whereIn('id', $ids)->get();
        foreach ($settings as $setting) {
            $key = $setting->key ?? $setting->name;
            $setting->delete();
            WebSettings::flushSettingCache($key);
        }

        return true;
    }

    /**
     * Test Email
     */
    public function testEmail(string $email): bool
    {
        Gate::authorize('settings.manage');

        try {
            Log::info("Test email triggered for {$email} using current SMTP config.");

            return true;
        } catch (\Throwable $e) {
            Log::error('Test email failed: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Test WA Gateway
     */
    public function testWA(string $phone): bool
    {
        Gate::authorize('settings.manage');

        try {
            Log::info("Test WA triggered for {$phone} using current WA Gateway config.");

            return true;
        } catch (\Throwable $e) {
            Log::error('Test WA failed: '.$e->getMessage());

            return false;
        }
    }
}
