<?php

declare(strict_types=1);

namespace App\Livewire\System\VisitorManagement;

use App\Extensions\VisitorAndShortUrl\Models\WebAnalyticsVisit;
use App\Models\User;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\UI\Traits\WithCustomPagination;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Platform\UI\Traits\WithTableFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class VisitorList extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;
    use WithTableFilter;

    public string $filter_method = '';

    public string $filter_platform = '';

    public string $filter_browser = '';

    public string $filter_device = '';

    public string $filter_ip = '';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $inspectData = null;

    /**
     * @var array<int, array{value: string, label: string}>
     */
    public array $methodOptions = [];

    /**
     * @var array<int, array{value: string, label: string}>
     */
    public array $deviceOptions = [];

    protected $listeners = [
        'reloadTable' => '$refresh',
    ];

    public function mount(): void
    {
        abort_unless($this->canViewVisitors(), 403, 'Unauthorized.');

        $this->mountWithProgressiveDeferredLoad();
        $this->mountTableFilter();

        $this->bulkModel = WebAnalyticsVisit::class;
        $this->sortColumn = 'visited_at';
        $this->sortDirection = 'desc';

        $this->methodOptions = [
            ['value' => '', 'label' => 'Semua Method'],
            ['value' => 'GET', 'label' => 'GET'],
            ['value' => 'HEAD', 'label' => 'HEAD'],
            ['value' => 'POST', 'label' => 'POST'],
            ['value' => 'PUT', 'label' => 'PUT'],
            ['value' => 'DELETE', 'label' => 'DELETE'],
        ];

        $this->deviceOptions = [
            ['value' => '', 'label' => 'Semua Perangkat'],
            ['value' => 'Desktop', 'label' => 'Desktop'],
            ['value' => 'Mobile', 'label' => 'Mobile'],
            ['value' => 'Tablet', 'label' => 'Tablet'],
        ];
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

    /**
     * @return array<string, mixed>
     */
    protected function filterDefinitions(): array
    {
        return [
            'filter_method' => ['field' => 'method', 'operator' => 'exact'],
            'filter_platform' => ['field' => 'platform', 'operator' => 'like'],
            'filter_browser' => ['field' => 'browser', 'operator' => 'like'],
            'filter_device' => ['field' => 'device', 'operator' => 'like'],
            'filter_ip' => ['field' => 'ip_address', 'operator' => 'like'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_method',
                'label' => 'HTTP Method',
                'type' => 'select2',
                'options' => 'methodOptions',
                'optionValue' => 'value',
                'optionLabel' => 'label',
                'placeholder' => 'Semua Method',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_platform',
                'label' => 'OS / Platform',
                'type' => 'text',
                'placeholder' => 'Windows, Linux, macOS...',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_browser',
                'label' => 'Browser',
                'type' => 'text',
                'placeholder' => 'Chrome, Safari, Firefox...',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_device',
                'label' => 'Device Type',
                'type' => 'select2',
                'options' => 'deviceOptions',
                'optionValue' => 'value',
                'optionLabel' => 'label',
                'placeholder' => 'Semua Perangkat',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_ip',
                'label' => 'IP Address',
                'type' => 'text',
                'placeholder' => '192.168.x.x...',
                'col' => 'col-md-3 col-sm-6',
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function filterableProperties(): array
    {
        return [
            'filter_method',
            'filter_platform',
            'filter_browser',
            'filter_device',
            'filter_ip',
            'textSearch',
        ];
    }

    public function updated(string $propertyName): void
    {
        $this->updatedWithTableFilter($propertyName);
    }

    public function hasActiveFilters(): bool
    {
        return $this->filter_method !== ''
            || $this->filter_platform !== ''
            || $this->filter_browser !== ''
            || $this->filter_device !== ''
            || $this->filter_ip !== '';
    }

    /**
     * @return array<string, string>
     */
    public function bulkActionLabels(): array
    {
        return [
            'delete' => 'Hapus Log Terpilih',
        ];
    }

    public function authorizeBulkAction(string $action, mixed $target): bool
    {
        return $this->canManageVisitors();
    }

    public function inspectRecord(int $id): void
    {
        abort_unless($this->canViewVisitors(), 403, 'Unauthorized.');

        $record = WebAnalyticsVisit::query()
            ->with('user:id,name,email')
            ->find($id);

        if ($record) {
            $visitedAt = $record->visited_at ?? $record->created_at;

            $this->inspectData = [
                'id' => $record->id,
                'ip_address' => $record->ip_address ?: '-',
                'method' => $record->method ?: 'GET',
                'path' => $record->path ?: '-',
                'url' => $record->url ?: '-',
                'referer' => $record->referer,
                'browser' => $record->browser,
                'platform' => $record->platform,
                'device' => $record->device,
                'user_name' => $record->user?->name ?? 'Guest',
                'visited_at' => $visitedAt ? $visitedAt->format('d M Y, H:i:s') : '-',
            ];
        }
    }

    public function search(): Builder
    {
        $query = WebAnalyticsVisit::query()
            ->with('user:id,name,email')
            ->select([
                'id',
                'ip_address',
                'method',
                'path',
                'url',
                'referer',
                'browser',
                'platform',
                'device',
                'user_id',
                'visited_at',
                'created_at',
            ]);

        if (! empty($this->textSearch)) {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $search = '%'.$this->textSearch.'%';
            $query->where(function (Builder $q) use ($likeOp, $search): void {
                $q
                    ->where('url', $likeOp, $search)
                    ->orWhere('path', $likeOp, $search)
                    ->orWhere('ip_address', $likeOp, $search);
            });
        }

        $this->applyFilters($query);

        $direction = $this->order === 'asc' ? 'asc' : 'desc';
        $sortCol = $this->sortColumn ?: 'visited_at';

        return $query->orderBy($sortCol, $direction)->orderBy('id', $direction);
    }

    public function render()
    {
        if (! $this->readyToLoad || ! Schema::hasTable('web_analytics_visits')) {
            return view('livewire.system.visitor-management.visitor-list', [
                'data' => new LengthAwarePaginator([], 0, (int) ($this->perPage ?: 10)),
                'canManageVisitors' => $this->canManageVisitors(),
            ]);
        }

        $data = $this->search()->paginate((int) ($this->perPage ?: 10), ['*'], 'page');
        $this->totalAllData = $data->total();
        $this->totalData = $data->total();

        return view('livewire.system.visitor-management.visitor-list', [
            'data' => $data,
            'canManageVisitors' => $this->canManageVisitors(),
        ]);
    }
}
