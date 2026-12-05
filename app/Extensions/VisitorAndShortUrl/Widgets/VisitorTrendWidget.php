<?php

declare(strict_types=1);

namespace App\Extensions\VisitorAndShortUrl\Widgets;

use App\Extensions\VisitorAndShortUrl\Models\WebAnalyticsVisit;
use App\Extensions\VisitorAndShortUrl\VisitorAnalyticsExtension;
use App\Models\ShortUrl;
use App\Models\User;
use App\Platform\UI\Widgets\AbstractDashboardWidget;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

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

        if (Schema::hasTable('web_analytics_visits')) {
            $today = now()->startOfDay()->toDateTimeString();
            $weekAgo = now()->subDays(7)->startOfDay()->toDateTimeString();
            $row = WebAnalyticsVisit::query()
                ->where('visited_at', '>=', $weekAgo)
                ->selectRaw('COUNT(*) as week_cnt, SUM(CASE WHEN visited_at >= ? THEN 1 ELSE 0 END) as today_cnt', [$today])
                ->first();
            $weekVisits = (int) ($row->week_cnt ?? 0);
            $todayVisits = (int) ($row->today_cnt ?? 0);
        }

        if (Schema::hasTable('short_urls')) {
            $activeShortUrls = (int) ShortUrl::query()->active()->count();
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
