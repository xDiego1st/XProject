# Frontend Technical Specifications

> **Modul**: Unified Audit & User Activity Management  
> **Komponen Target**: `App\Livewire\System\Audit\UserActivityLogPage`  
> **Stack**: Livewire 3/4 + Alpine.js + Blade Component System  

---

## 1. Komponen Livewire: `UserActivityLogPage`

```php
namespace App\Livewire\System\Audit;

use App\Models\System\UserActivityLog;
use App\Traits\WithCustomPagination;
use App\Traits\WithSweetAlert;
use App\Traits\WithTableFilter;
use Livewire\Attributes\Url;
use Livewire\Component;

class UserActivityLogPage extends Component
{
    use WithCustomPagination, WithSweetAlert, WithTableFilter;

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $filter_category = '';

    #[Url(history: true)]
    public string $filter_module = '';

    #[Url(history: true)]
    public string $filter_risk = '';

    #[Url(history: true)]
    public string $filter_status = '';

    public bool $showFilters = false;
    public bool $showDetailModal = false;
    public ?UserActivityLog $selectedLog = null;

    protected $listeners = ['reloadTable' => '$refresh'];

    public function mount(): void
    {
        $this->authorize('viewAny', UserActivityLog::class);
        $this->bulkModel = UserActivityLog::class;
        $this->sortColumn = 'created_at';
        $this->sortDirection = 'desc';
    }

    public function filterDefinitions(): array
    {
        return [
            'filter_category' => ['field' => 'event_category', 'operator' => 'exact'],
            'filter_module'   => ['field' => 'module', 'operator' => 'exact'],
            'filter_risk'     => ['field' => 'risk_level', 'operator' => 'exact'],
            'filter_status'   => ['field' => 'status', 'operator' => 'exact'],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_category',
                'label' => 'Kategori Event',
                'type' => 'select',
                'options' => 'categoryOptions',
                'placeholder' => 'Semua Kategori',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_module',
                'label' => 'Modul Aplikasi',
                'type' => 'select',
                'options' => 'moduleOptions',
                'placeholder' => 'Semua Modul',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_risk',
                'label' => 'Tingkat Risiko',
                'type' => 'select',
                'options' => 'riskOptions',
                'placeholder' => 'Semua Risiko',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_status',
                'label' => 'Status Eksekusi',
                'type' => 'select',
                'options' => 'statusOptions',
                'placeholder' => 'Semua Status',
                'col' => 'col-md-3 col-sm-6',
            ],
        ];
    }

    public function search()
    {
        $query = UserActivityLog::query();

        if (! empty($this->search)) {
            $term = trim($this->search);
            $query->where(function ($q) use ($term) {
                $q->where('actor_name', 'ilike', "%{$term}%")
                  ->orWhere('actor_role', 'ilike', "%{$term}%")
                  ->orWhere('action', 'ilike', "%{$term}%")
                  ->orWhere('description', 'ilike', "%{$term}%")
                  ->orWhere('target_name', 'ilike', "%{$term}%")
                  ->orWhere('ip_address', 'like', "%{$term}%");
            });
        }

        $query = $this->applyFilters($query);

        // Row-Level Scoping untuk Camat & Lurah
        $user = auth()->user();
        if ($user && ! $user->hasRole('SUPER-ADMIN') && $user->highestRoleLevel() < 5) {
            if (! empty($user->kecamatan_id)) {
                $query->where('actor_unit_id', $user->kecamatan_id);
            }
        }

        return $query->orderBy($this->sortColumn, $this->sortDirection);
    }

    public function viewDetail(int $id): void
    {
        $this->selectedLog = UserActivityLog::find($id);
        if ($this->selectedLog) {
            $this->showDetailModal = true;
        }
    }

    public function closeDetailModal(): void
    {
        $this->showDetailModal = false;
        $this->selectedLog = null;
    }

    public function render()
    {
        return view('livewire.system.audit.user-activity-log-page', [
            'data' => $this->search()->paginate($this->perPage),
            'totalActivities' => UserActivityLog::count(),
            'todayActivities' => UserActivityLog::whereDate('created_at', today())->count(),
            'activeUsersToday'=> UserActivityLog::whereDate('created_at', today())->distinct('user_id')->count('user_id'),
            'highRiskCount'   => UserActivityLog::whereIn('risk_level', ['HIGH', 'CRITICAL'])->count(),
        ])
        ->layout('layouts.base')
        ->layoutData(['title' => 'Log Aktivitas Pengguna — PATEN e-Surat']);
    }
}
```

---

## 2. Struktur Blade Template (`user-activity-log-page.blade.php`)

```html
<div class="nk-content-body">
    @include('livewire.system.iam.partials.iam-styles')

    <div class="sec-main-content-wrap">
        <!-- 1. Top Hero Banner -->
        <div class="sec-hero-banner p-3 p-md-4 mb-4 text-white position-relative">
            <!-- Glow & Header Elements -->
        </div>

        <!-- 2. Quick Navigation Tabs -->
        @include('livewire.system.audit.partials.audit-navigation', ['active' => 'user-activity'])

        <!-- 3. Top Metric Cards (4 Cards) -->
        <div class="row g-3 mb-4">
            <!-- Card 1: Total, Card 2: Today, Card 3: Active Users, Card 4: High Risk -->
        </div>

        <!-- 4. Main Section Card -->
        <div class="sec-section-card mb-4" x-data="{ showFilters: @entangle('showFilters') }">
            <!-- Header with Search & Filter Toggle Button -->
            <!-- Expandable Filter Panel -->
            <!-- Table with Avatars, Badges, & Action Buttons -->
            <!-- Pagination Footer -->
        </div>

        <!-- 5. Detail Activity Modal with Backdrop Blur -->
        @if ($showDetailModal && $selectedLog)
            <!-- Modal Body with Meta Grid & JSON Inspector -->
        @endif
    </div>
</div>
```
