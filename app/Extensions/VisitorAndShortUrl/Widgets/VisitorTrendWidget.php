<?php

declare(strict_types=1);

namespace App\Extensions\VisitorAndShortUrl\Widgets;

use App\Extensions\VisitorAndShortUrl\VisitorAnalyticsExtension;
use App\Models\User;
use App\Platform\UI\Widgets\AbstractDashboardWidget;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class VisitorTrendWidget extends AbstractDashboardWidget
{
    public function key(): string
    {
        return 'ext.visitor_trend';
    }

    public function title(): string
    {
        return 'Analitik Trafik & Tautan';
    }

    public function order(): int
    {
        return 60;
    }

    /**
     * @return array<int, string>
     */
    public function requiredPermissions(): array
    {
        return ['visitor.view', 'visitor.manage'];
    }

    public function canView(?Authenticatable $user = null): bool
    {
        if (! app(VisitorAnalyticsExtension::class)->isEnabled($user instanceof User ? $user : null)) {
            return false;
        }

        return parent::canView($user);
    }

    /**
     * @return array<string, mixed>
     */
    public function data(?Authenticatable $user = null): array
    {
        $todayVisits = 0;
        $weekVisits = 0;
        $activeShortUrls = 0;

        $selects = [];
        $bindings = [];
        if (self::tableExists('web_analytics_visits')) {
            $selects[] = '(SELECT COUNT(*) FROM web_analytics_visits WHERE visited_at >= ?) as week_cnt';
            $bindings[] = now()->subDays(7)->startOfDay()->toDateTimeString();
            $selects[] = '(SELECT COUNT(*) FROM web_analytics_visits WHERE visited_at >= ?) as today_cnt';
            $bindings[] = now()->startOfDay()->toDateTimeString();
        }
        if (self::tableExists('short_urls')) {
            $selects[] = '(SELECT COUNT(*) FROM short_urls WHERE expires_at IS NULL OR expires_at > ?) as short_cnt';
            $bindings[] = now()->toDateTimeString();
        }

        if ($selects !== []) {
            $row = DB::selectOne('SELECT '.implode(', ', $selects), $bindings);
            $weekVisits = (int) ($row->week_cnt ?? 0);
            $todayVisits = (int) ($row->today_cnt ?? 0);
            $activeShortUrls = (int) ($row->short_cnt ?? 0);
        }

        return [
            'icon' => 'ni-growth',
            'accent' => 'purple',
            'subtitle' => 'Trafik kunjungan web 7 hari dan tautan pendek aktif',
            'action_url' => Route::has('admin.system.visitor-device.index') ? route('admin.system.visitor-device.index') : null,
            'action_label' => 'Visitor Analytics',
            'metrics' => [
                ['label' => 'Kunjungan Hari Ini', 'value' => number_format($todayVisits), 'tone' => 'indigo'],
                ['label' => '7 Hari Terakhir', 'value' => number_format($weekVisits), 'tone' => 'emerald'],
                ['label' => 'Short URL Aktif', 'value' => number_format($activeShortUrls), 'tone' => 'cyan'],
            ],
        ];
    }
}
