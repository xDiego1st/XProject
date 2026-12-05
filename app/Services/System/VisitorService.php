<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Extensions\VisitorAndShortUrl\Models\WebAnalyticsVisit;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VisitorService
{
    public function getAnalyticsPackage(int $days = 30, bool $forceRefresh = false): array
    {
        if ($days <= 0) {
            $days = 30;
        }

        $cacheKey = "visitor_analytics_package_{$days}";

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        $ttl = ($days === 1) ? 120 : 600;

        return Cache::remember($cacheKey, $ttl, function () use ($days): array {
            return [
                'summary' => $this->getSummaryStats($days),
                'trend' => $this->getTrendData($days),
                'topPages' => $this->getTopPages(5, $days),
                'browsers' => $this->getBrowserStats(5, $days),
                'platforms' => $this->getOsStats(5, $days),
                'devices' => $this->getDeviceStats($days),
                'period_label' => $this->getPeriodLabel($days),
                'generated_at' => now()->format('d M Y, H:i:s'),
            ];
        });
    }

    /**
     * Get cached Visitor & Device Center KPI summary.
     *
     * @return array{total_visits: int, unique_visitors: int, today_visits: int, active_sessions: int, updated_at: string}
     */
    public function getCenterSummary(bool $forceRefresh = false): array
    {
        if ($forceRefresh) {
            Cache::forget('visitor_center_summary');
            Cache::forget('visitor_total_count_est');
        }

        return Cache::remember('visitor_center_summary', 86400, function (): array {
            $totalVisits = 0;
            $uniqueVisitors = 0;
            $todayVisits = 0;

            if (Schema::hasTable('web_analytics_visits')) {
                $todayStart = now()->startOfDay();
                $agg = WebAnalyticsVisit::query()
                    ->selectRaw('COUNT(*) as total_visits')
                    ->selectRaw('COUNT(DISTINCT ip_address) as unique_visitors')
                    ->selectRaw('SUM(CASE WHEN visited_at >= ? THEN 1 ELSE 0 END) as today_visits', [$todayStart])
                    ->first();

                $totalVisits = (int) ($agg->total_visits ?? 0);
                $uniqueVisitors = (int) ($agg->unique_visitors ?? 0);
                $todayVisits = (int) ($agg->today_visits ?? 0);
            }

            return [
                'total_visits' => $totalVisits,
                'unique_visitors' => $uniqueVisitors,
                'today_visits' => $todayVisits,
                'active_sessions' => $this->countActiveSessions(),
                'updated_at' => now()->translatedFormat('d M Y, H:i'),
            ];
        });
    }

    public function flushCache(): void
    {
        Cache::forget('visitor_center_summary');
        Cache::forget('visitor_total_count_est');

        foreach ([1, 7, 30, 90] as $d) {
            Cache::forget("visitor_analytics_package_{$d}");
        }
    }

    public function getSummaryStats(int $days = 30): array
    {
        if ($days <= 0) {
            $days = 30;
        }

        $totalVisits = 0;
        $uniqueVisitors = 0;
        $prevVisits = 0;
        $prevUnique = 0;
        $todayVisits = 0;

        if (Schema::hasTable('web_analytics_visits')) {
            $startDate = ($days === 1) ? now()->startOfDay() : now()->subDays($days);
            $prevStartDate = ($days === 1) ? now()->subDay()->startOfDay() : now()->subDays($days * 2);
            $prevEndDate = ($days === 1) ? now()->subDay()->endOfDay() : $startDate;
            $todayStart = now()->startOfDay();

            $agg = WebAnalyticsVisit::query()
                ->where('visited_at', '>=', $prevStartDate)
                ->selectRaw('SUM(CASE WHEN visited_at >= ? THEN 1 ELSE 0 END) as total_visits', [$startDate])
                ->selectRaw('COUNT(DISTINCT CASE WHEN visited_at >= ? THEN ip_address ELSE NULL END) as unique_visitors', [$startDate])
                ->selectRaw('SUM(CASE WHEN visited_at >= ? AND visited_at <= ? THEN 1 ELSE 0 END) as prev_visits', [$prevStartDate, $prevEndDate])
                ->selectRaw('COUNT(DISTINCT CASE WHEN visited_at >= ? AND visited_at <= ? THEN ip_address ELSE NULL END) as prev_unique', [$prevStartDate, $prevEndDate])
                ->selectRaw('SUM(CASE WHEN visited_at >= ? THEN 1 ELSE 0 END) as today_visits', [$todayStart])
                ->first();

            $totalVisits = (int) ($agg->total_visits ?? 0);
            $uniqueVisitors = (int) ($agg->unique_visitors ?? 0);
            $prevVisits = (int) ($agg->prev_visits ?? 0);
            $prevUnique = (int) ($agg->prev_unique ?? 0);
            $todayVisits = (int) ($agg->today_visits ?? 0);
        }

        $visitsGrowth = ($prevVisits > 0)
            ? round((($totalVisits - $prevVisits) / $prevVisits) * 100, 1)
            : ($totalVisits > 0 ? 100.0 : 0.0);

        $uniqueGrowth = ($prevUnique > 0)
            ? round((($uniqueVisitors - $prevUnique) / $prevUnique) * 100, 1)
            : ($uniqueVisitors > 0 ? 100.0 : 0.0);

        return [
            'total_visits' => $totalVisits,
            'unique_visitors' => $uniqueVisitors,
            'visits_growth' => $visitsGrowth,
            'unique_growth' => $uniqueGrowth,
            'active_sessions' => $this->countActiveSessions(),
            'today_visits' => $todayVisits,
        ];
    }

    public function getTrendData(int $days = 30): array
    {
        if ($days <= 0) {
            $days = 30;
        }

        $categories = [];
        $visitsData = [];
        $uniqueData = [];
        $hasTable = Schema::hasTable('web_analytics_visits');

        if ($days === 1) {
            $hourlyRows = collect();

            if ($hasTable) {
                $startOfDay = now()->startOfDay();
                $driver = DB::connection()->getDriverName();
                $hourExpr = match ($driver) {
                    'pgsql' => 'EXTRACT(HOUR FROM visited_at)::int',
                    'sqlite' => "CAST(strftime('%H', visited_at) AS INTEGER)",
                    default => 'HOUR(visited_at)',
                };

                $hourlyRows = WebAnalyticsVisit::query()
                    ->selectRaw("{$hourExpr} as hour, COUNT(*) as total, COUNT(DISTINCT ip_address) as uniques")
                    ->where('visited_at', '>=', $startOfDay)
                    ->groupByRaw($hourExpr)
                    ->get()
                    ->keyBy(static fn ($row): int => (int) $row->hour);
            }

            for ($h = 0; $h <= 23; $h++) {
                $row = $hourlyRows->get($h);
                $categories[] = sprintf('%02d:00', $h);
                $visitsData[] = (int) ($row->total ?? 0);
                $uniqueData[] = (int) ($row->uniques ?? 0);
            }
        } else {
            $startDate = now()->subDays($days - 1)->startOfDay();
            $dailyRows = collect();

            if ($hasTable) {
                $dailyRows = WebAnalyticsVisit::query()
                    ->selectRaw('DATE(visited_at) as visit_date, COUNT(*) as total, COUNT(DISTINCT ip_address) as uniques')
                    ->where('visited_at', '>=', $startDate)
                    ->groupByRaw('DATE(visited_at)')
                    ->get()
                    ->keyBy('visit_date');
            }

            $period = CarbonPeriod::create($startDate, '1 day', now());

            foreach ($period as $date) {
                $dateKey = $date->format('Y-m-d');
                $row = $dailyRows->get($dateKey);
                $categories[] = $date->translatedFormat('d M');
                $visitsData[] = (int) ($row->total ?? 0);
                $uniqueData[] = (int) ($row->uniques ?? 0);
            }
        }

        return [
            'categories' => $categories,
            'series' => [
                [
                    'name' => 'Total Hits',
                    'data' => $visitsData,
                ],
                [
                    'name' => 'Unique Visitors',
                    'data' => $uniqueData,
                ],
            ],
        ];
    }

    public function getTopPages(int $limit = 5, int $days = 30): array
    {
        if (! Schema::hasTable('web_analytics_visits')) {
            return [];
        }

        $startDate = ($days === 1) ? now()->startOfDay() : now()->subDays($days);

        $results = WebAnalyticsVisit::query()
            ->select('url', DB::raw('COUNT(*) as total'))
            ->where('visited_at', '>=', $startDate)
            ->whereNotNull('url')
            ->where('url', '!=', '')
            ->groupBy('url')
            ->orderByDesc('total')
            ->limit($limit)
            ->get();

        $maxHits = (int) ($results->max('total') ?: 1);

        return $results->map(static function ($item) use ($maxHits): array {
            $total = (int) $item->total;
            $percentage = (int) round(($total / $maxHits) * 100);

            return [
                'url' => (string) $item->url,
                'total' => $total,
                'percentage' => max(5, min(100, $percentage)),
            ];
        })->all();
    }

    public function getBrowserStats(int $limit = 5, int $days = 30): array
    {
        if (! Schema::hasTable('web_analytics_visits')) {
            return [
                'labels' => ['Belum ada data'],
                'series' => [0],
            ];
        }

        $startDate = ($days === 1) ? now()->startOfDay() : now()->subDays($days);

        $results = WebAnalyticsVisit::query()
            ->select('browser', DB::raw('COUNT(*) as total'))
            ->where('visited_at', '>=', $startDate)
            ->whereNotNull('browser')
            ->where('browser', '!=', '')
            ->groupBy('browser')
            ->orderByDesc('total')
            ->limit($limit)
            ->get();

        $labels = [];
        $series = [];

        foreach ($results as $row) {
            $labels[] = (string) $row->browser;
            $series[] = (int) $row->total;
        }

        if ($series === []) {
            $labels = ['Belum ada data'];
            $series = [0];
        }

        return [
            'labels' => $labels,
            'series' => $series,
        ];
    }

    public function getOsStats(int $limit = 5, int $days = 30): array
    {
        if (! Schema::hasTable('web_analytics_visits')) {
            return [
                'labels' => ['Belum ada data'],
                'series' => [0],
            ];
        }

        $startDate = ($days === 1) ? now()->startOfDay() : now()->subDays($days);

        $results = WebAnalyticsVisit::query()
            ->select('platform', DB::raw('COUNT(*) as total'))
            ->where('visited_at', '>=', $startDate)
            ->whereNotNull('platform')
            ->where('platform', '!=', '')
            ->groupBy('platform')
            ->orderByDesc('total')
            ->limit($limit)
            ->get();

        $labels = [];
        $series = [];

        foreach ($results as $row) {
            $labels[] = (string) $row->platform;
            $series[] = (int) $row->total;
        }

        if ($series === []) {
            $labels = ['Belum ada data'];
            $series = [0];
        }

        return [
            'labels' => $labels,
            'series' => $series,
        ];
    }

    public function getDeviceStats(int $days = 30): array
    {
        if (! Schema::hasTable('web_analytics_visits')) {
            return [
                'labels' => ['Desktop', 'Mobile'],
                'series' => [0, 0],
            ];
        }

        $startDate = ($days === 1) ? now()->startOfDay() : now()->subDays($days);

        $results = WebAnalyticsVisit::query()
            ->select('device', DB::raw('COUNT(*) as total'))
            ->where('visited_at', '>=', $startDate)
            ->whereNotNull('device')
            ->where('device', '!=', '')
            ->groupBy('device')
            ->orderByDesc('total')
            ->limit(4)
            ->get();

        $labels = [];
        $series = [];

        foreach ($results as $row) {
            $labels[] = ucfirst((string) ($row->device ?: 'Desktop'));
            $series[] = (int) $row->total;
        }

        if ($series === []) {
            $labels = ['Desktop', 'Mobile'];
            $series = [0, 0];
        }

        return [
            'labels' => $labels,
            'series' => $series,
        ];
    }

    private function countActiveSessions(): int
    {
        try {
            if (! Schema::hasTable('sessions')) {
                return 0;
            }

            return DB::table('sessions')
                ->where('last_activity', '>=', now()->subMinutes(120)->timestamp)
                ->whereNotNull('user_id')
                ->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    private function getPeriodLabel(int $days): string
    {
        return match ($days) {
            1 => 'Hari Ini (Today)',
            7 => '7 Hari Terakhir',
            90 => '90 Hari Terakhir',
            default => '30 Hari Terakhir',
        };
    }
}
