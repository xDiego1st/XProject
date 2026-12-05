<?php

namespace App\Livewire\Components\Dashboard;

use App\Services\DashboardService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Lazy;
use Livewire\Component;

#[Lazy]
class MetricCards extends Component
{
    public function render()
    {
        $user = Auth::user();

        $dashboardService = app(DashboardService::class);
        $data = $dashboardService->getMetrics($user);
        $labels = $dashboardService->getLabels($user);

        return view('livewire.components.dashboard.metric-cards', [
            'data' => $data,
            'labels' => $labels,
        ]);
    }

    public function placeholder()
    {
        return <<<'HTML'
        <div class="row g-4 mb-4">
            @for ($i = 0; $i < 6; $i++)
            <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                <div class="card h-100 rounded-3 card-hover-modern shadow-sm">
                    <div class="card-inner p-4">
                        <div class="d-flex align-items-center mb-3">
                            <div class="icon-circle-modern bg-light text-muted"></div>
                            <div class="flex-grow-1">
                                <div class="skeleton-box" style="width: 70%; height: 16px;"></div>
                            </div>
                        </div>
                        <div class="data-group mb-1">
                            <div class="skeleton-box" style="width: 50%; height: 28px; margin-top: 5px;"></div>
                        </div>
                        <div class="skeleton-box" style="width: 100%; height: 13px; margin-top: 5px;"></div>
                    </div>
                </div>
            </div>
            @endfor
        </div>
        HTML;
    }
}
