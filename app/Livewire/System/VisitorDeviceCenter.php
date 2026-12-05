<?php

declare(strict_types=1);

namespace App\Livewire\System;

use App\Extensions\VisitorAndShortUrl\Models\WebAnalyticsVisit;
use App\Models\User;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Services\System\VisitorService;
use App\Traits\WithSweetAlert;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

class VisitorDeviceCenter extends Component
{
    use WithProgressiveDeferredLoad;
    use WithSweetAlert;

    #[Url(history: true)]
    public string $activeTab = 'traffic';

    public function mount(): void
    {
        abort_unless($this->canViewVisitors(), 403, 'Unauthorized.');

        $this->mountWithProgressiveDeferredLoad();

        if (! in_array($this->activeTab, ['traffic', 'devices'], true)) {
            $this->activeTab = 'traffic';
        }
    }

    public function canViewVisitors(): bool
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return false;
        }

        if (! $this->isVisitorModuleEnabled($user)) {
            return false;
        }

        return $user->hasRole('SUPER-ADMIN')
            || $user->can('visitor.view')
            || $user->can('visitor.manage');
    }

    public function canManageVisitors(): bool
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return false;
        }

        if (! $this->isVisitorModuleEnabled($user)) {
            return false;
        }

        return $user->hasRole('SUPER-ADMIN')
            || $user->can('visitor.manage');
    }

    protected function isVisitorModuleEnabled(User $user): bool
    {
        if (! (bool) config('platform.extensions.visitor_analytics.enabled', true)) {
            return false;
        }

        return app(FeatureFlagService::class)->isEnabled('module.visitor_analytics', $user);
    }

    public function changeTab(string $tab): void
    {
        if (in_array($tab, ['traffic', 'devices'], true)) {
            $this->activeTab = $tab;
        }
    }

    /**
     * @return array{total_visits: int, unique_visitors: int, today_visits: int, active_sessions: int, updated_at: string}
     */
    public function getSummaryStats(bool $forceRefresh = false): array
    {
        return app(VisitorService::class)->getCenterSummary($forceRefresh);
    }

    public function refreshSummaryStats(): void
    {
        abort_unless($this->canViewVisitors(), 403, 'Unauthorized.');

        $this->getSummaryStats(forceRefresh: true);
        $this->alertMessage('success', 'Statistik Diperbarui', 'Ringkasan data analitik berhasil dihitung ulang.');
        $this->dispatch('reloadTable');
    }

    #[On('reloadSummary')]
    public function reloadSummary(): void
    {
        if (! $this->canViewVisitors()) {
            return;
        }

        $this->getSummaryStats(forceRefresh: true);
    }

    public function triggerClearLogs(): void
    {
        abort_unless($this->canManageVisitors(), 403, 'Unauthorized.');

        $this->confirm('executeClearLogs', [], [
            'title' => 'Bersihkan Log Traffic Lama?',
            'text' => 'Riwayat analitik traffic pengunjung yang tersimpan di web_analytics_visits akan dibersihkan. Lanjutkan?',
            'icon' => 'warning',
            'confirmButtonText' => 'Ya, Bersihkan Log',
        ]);
    }

    #[On('executeClearLogs')]
    public function executeClearLogs(): void
    {
        abort_unless($this->canManageVisitors(), 403, 'Unauthorized.');

        try {
            if (Schema::hasTable('web_analytics_visits')) {
                WebAnalyticsVisit::query()->delete();
            }

            app(VisitorService::class)->flushCache();
            $this->alertMessage('success', 'Berhasil', 'Semua log visitor berhasil dibersihkan.');
            $this->dispatch('reloadTable');
        } catch (\Throwable $e) {
            report($e);
            $this->alertMessage('error', 'Gagal', 'Terjadi kesalahan saat membersihkan log visitor.');
        }
    }

    public function render()
    {
        $summary = $this->readyToLoad
            ? $this->getSummaryStats()
            : [
                'total_visits' => 0,
                'unique_visitors' => 0,
                'today_visits' => 0,
                'active_sessions' => 0,
                'updated_at' => '-',
            ];

        return view('livewire.system.visitor-device-center', [
            'summary' => $summary,
            'canManageVisitors' => $this->canManageVisitors(),
        ])->layout('layouts.base')->layoutData(['title' => 'Visitor & Device Center']);
    }
}
