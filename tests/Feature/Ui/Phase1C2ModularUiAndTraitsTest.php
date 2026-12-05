<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Livewire\Page\Login\WebSettings as WebSettingsComponent;
use App\Models\User;
use App\Models\WebSettings;
use App\Platform\UI\Traits\HasShimmerPlaceholder;
use App\Platform\UI\Traits\WithCustomPagination;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Platform\UI\Traits\WithTableFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Phase1C2ModularUiAndTraitsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_modular_ui_components_render_with_expected_contracts(): void
    {
        $headerHtml = Blade::render('
            <x-custom.table.executive-header
                title="Manajemen Data"
                badge="Active"
                icon="ni-users"
                description="Kelola entitas platform."
            >
                <x-slot:actions>
                    <x-custom.table.header-action-button
                        icon="ni-plus"
                        label="Tambah"
                        variant="primary"
                        wireClick="openCreate"
                        loadingLabel="Membuka..."
                    />
                </x-slot:actions>
                <x-slot:moreActions>
                    <x-custom.table.header-more-item
                        icon="ni-download"
                        label="Export"
                        wireClick="exportData"
                        loadingLabel="Mengekspor..."
                    />
                </x-slot:moreActions>
            </x-custom.table.executive-header>
        ');

        $this->assertStringContainsString('exec-header-wrap', $headerHtml);
        $this->assertStringContainsString('exec-more-dropdown', $headerHtml);
        $this->assertStringContainsString('wire:target="openCreate"', $headerHtml);
        $this->assertStringContainsString('wire:target="exportData"', $headerHtml);
        $this->assertStringContainsString('style="display: none;"', $headerHtml);

        $metricHtml = Blade::render('<x-custom.cards.metric-card title="Total Users" :value="1250" subtitle="Aktif" theme="indigo" icon="ni-users" />');
        $this->assertStringContainsString('stat-indigo', $metricHtml);
        $this->assertStringContainsString('bg-grad-indigo', $metricHtml);
        $this->assertStringContainsString('1.250', $metricHtml);

        $shimmerHtml = Blade::render('
            <x-custom.shimmer.metric-cards :count="4" />
            <x-custom.shimmer.cards-grid :count="3" />
            <x-custom.shimmer.chart type="bar" :with-card="true" />
            <x-custom.shimmer.table :rows="3" :cols="4" :has-checkbox="true" :has-avatar="true" />
        ');
        $this->assertStringContainsString('admin-shimmer-metric-card', $shimmerHtml);
        $this->assertStringContainsString('admin-shimmer-grid-card', $shimmerHtml);
        $this->assertStringContainsString('dash-chart-shimmer-wrap', $shimmerHtml);
        $this->assertStringContainsString('admin-shimmer-surface', $shimmerHtml);

        $badgeHtml = Blade::render('<x-custom.badge.live-status status="success" theme="light" label="Berhasil" />');
        $this->assertStringContainsString('badge badge-live-status badge-soft-emerald', $badgeHtml);
        $this->assertStringContainsString('badge-dot-wrap', $badgeHtml);
        $this->assertStringContainsString('Berhasil', $badgeHtml);

        $tabsHtml = Blade::render('
            <x-custom.tabs.scrollable-nav>
                <x-custom.tabs.tab-pill title="Semua" :active="true" :count="12" wire:click="setTab(\'all\')" />
                <x-custom.tabs.tab-pill title="Aktif" :active="false" chip="Live" wireTarget="setTab(\'active\')" />
            </x-custom.tabs.scrollable-nav>
        ');
        $this->assertStringContainsString('app-tabs-card', $tabsHtml);
        $this->assertStringContainsString('scrollable-tab-nav-wrapper', $tabsHtml);
        $this->assertStringContainsString('flex-nowrap', $tabsHtml);
        $this->assertStringContainsString('wire:target="setTab(\'active\')"', html_entity_decode($tabsHtml, ENT_QUOTES));

        $paginator = new LengthAwarePaginator(
            collect([['id' => 1], ['id' => 2]]),
            50,
            10,
            2,
            ['path' => '/test']
        );
        $paginationHtml = Blade::render('<x-custom.table.pagination :paginator="$paginator" />', ['paginator' => $paginator]);
        $this->assertStringContainsString('custom-table-pagination-wrapper', $paginationHtml);
        $this->assertStringContainsString('custom-pag-btn-mobile', $paginationHtml);
        $this->assertStringContainsString('250 data', $paginationHtml);
        $this->assertStringNotContainsString('<svg', $paginationHtml);

        $logoHtml = Blade::render('<x-app-logo />');
        $this->assertStringContainsString('logo-default.svg', $logoHtml);
        $this->assertFileExists(public_path('assets/images/logo-default.svg'));
    }

    public function test_gmail_exclusion_cross_page_selection_and_php85_filter_traits(): void
    {
        for ($i = 1; $i <= 15; $i++) {
            User::factory()->create([
                'name' => 'Trait User '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'status_account' => true,
            ]);
        }

        $test = Livewire::test(DummyPlatformTableComponent::class)
            ->assertSet('readyToLoad', false)
            ->call('loadDataInit')
            ->assertSet('readyToLoad', true);

        // Verify PHP 8.5 explicit dynamicFilterValues container instead of dynamic property
        $instance = $test->instance();
        $this->assertArrayHasKey('f_status', $instance->dynamicFilterValues);
        $this->assertFalse(property_exists($instance, 'f_status'));

        // Select all matching across pages (O(perPage) RAM)
        $test->call('selectAllMatchingRecords')
            ->assertSet('selectAllMatching', true)
            ->assertSet('excludedIds', []);

        $selectedOnPage1 = $test->get('selected');
        $this->assertCount(10, $selectedOnPage1);

        // Navigate to page 2 — selection persists and page 2 IDs populate
        $test->call('gotoPage', 2, 'page')
            ->assertSet('selectAllMatching', true);

        $selectedOnPage2 = $test->get('selected');
        $this->assertGreaterThanOrEqual(5, count($selectedOnPage2));
        $this->assertEmpty(array_intersect($selectedOnPage1, $selectedOnPage2));

        // Uncheck one item on page 2 -> Gmail Exclusion Model records it in excludedIds
        $excludedTarget = (string) $selectedOnPage2[0];
        $remainingPage2 = array_values(array_diff($selectedOnPage2, [$excludedTarget]));
        $test->set('selected', $remainingPage2)
            ->assertSet('selectAllMatching', true)
            ->assertSet('excludedIds', [$excludedTarget]);

        $total = $test->get('totalData');
        $this->assertSame($total - 1, $test->instance()->effectiveSelectedCount($total));
        $this->assertTrue($test->instance()->hasBulkSelection($total));

        // Filter reset clears selection before resetting page
        $test->call('resetFilter')
            ->assertSet('selectAllMatching', false)
            ->assertSet('excludedIds', [])
            ->assertSet('selected', []);
    }

    public function test_web_settings_persists_theme_skin_variant(): void
    {
        Gate::before(fn () => true);

        $role = Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web']);
        $admin = User::factory()->create(['status_account' => true]);
        $admin->assignRole($role);

        $this->actingAs($admin);

        Livewire::test(WebSettingsComponent::class)
            ->set('theme_skin', 'emerald')
            ->call('updateSettings')
            ->assertDispatched('app-skin-updated', skin: 'emerald');

        $this->assertSame('emerald', WebSettings::get('theme_skin'));

        // Invalid skin safely falls back to 'blue'
        Livewire::test(WebSettingsComponent::class)
            ->set('theme_skin', 'invalid-skin')
            ->call('updateSettings')
            ->assertSet('theme_skin', 'blue');

        $this->assertSame('blue', WebSettings::get('theme_skin'));
    }
}

class DummyPlatformTableComponent extends Component
{
    use HasShimmerPlaceholder;
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;
    use WithTableFilter;

    public function mount(): void
    {
        $this->forceDeferInTests = true;
        $this->mountWithProgressiveDeferredLoad();
        $this->mountTableFilter();
    }

    public function search(): Builder
    {
        $query = User::query()->where('name', 'like', 'Trait User %')->orderBy('id');

        return $this->applyFilters($query);
    }

    protected function filterDefinitions(): array
    {
        return [
            'f_status' => ['field' => 'status_account', 'operator' => 'boolean'],
        ];
    }

    public function filterFields(): array
    {
        return [
            ['key' => 'f_status', 'label' => 'Status', 'type' => 'boolean'],
        ];
    }

    public function render()
    {
        $rows = $this->search()->paginate($this->perPage);
        $this->totalData = $rows->total();

        return view('components.custom.shimmer.livewire-placeholder');
    }
}
