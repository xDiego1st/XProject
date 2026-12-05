<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class CardHeaderAndTooltipStandardTest extends TestCase
{
    use DatabaseTransactions;

    public function test_executive_header_renders_colored_hero_card_for_all_nine_module_themes(): void
    {
        $themes = [
            'indigo',
            'blue',
            'teal',
            'purple',
            'emerald',
            'cyan',
            'rose',
            'sky',
            'amber',
        ];

        foreach ($themes as $theme) {
            $html = Blade::render(
                '<x-custom.table.executive-header
                    title="Modul Uji"
                    :theme="$theme"
                    statusLabel="Sistem Aktif"
                    badge="Enterprise"
                    icon="ni-shield-check"
                    description="Deskripsi halaman untuk pengguna awam."
                    tooltip="Penjelasan singkat fungsi halaman ini."
                >
                    <x-slot:actions>
                        <x-custom.table.header-action-button
                            icon="ni-plus"
                            label="Tambah Data"
                            tooltip="Klik untuk menambahkan data baru"
                            variant="primary"
                            wireClick="openCreateModal"
                            loadingLabel="Membuka..."
                        />
                    </x-slot:actions>
                    <x-slot:moreActions>
                        <x-custom.table.header-more-item
                            icon="ni-download"
                            label="Unduh Laporan"
                            tooltip="Unduh seluruh data dalam format Excel"
                            wireClick="exportExcel"
                            loadingLabel="Menyiapkan..."
                        />
                    </x-slot:moreActions>
                </x-custom.table.executive-header>',
                ['theme' => $theme]
            );

            $this->assertStringContainsString('exec-hero-card', $html);
            $this->assertStringContainsString("theme-{$theme}", $html);
            $this->assertStringContainsString('exec-hero-glow', $html);
            $this->assertStringContainsString('exec-hero-icon-box', $html);
            $this->assertStringContainsString('Sistem Aktif', $html);
            $this->assertStringContainsString('Enterprise', $html);
            $this->assertStringContainsString('Penjelasan singkat fungsi halaman ini.', $html);
            $this->assertStringContainsString('Klik untuk menambahkan data baru', $html);
            $this->assertStringContainsString('Unduh seluruh data dalam format Excel', $html);
            $this->assertStringContainsString('wire:target="openCreateModal"', $html);
            $this->assertStringContainsString('wire:target="exportExcel"', $html);
        }
    }

    public function test_executive_header_falls_back_to_indigo_when_unknown_theme_given(): void
    {
        $html = Blade::render('<x-custom.table.executive-header title="Fallback Header" theme="unknown-color" />');

        $this->assertStringContainsString('exec-hero-card', $html);
        $this->assertStringContainsString('theme-indigo', $html);
    }

    public function test_tooltip_hint_component_renders_accessible_layman_tooltip_trigger(): void
    {
        $defaultHtml = Blade::render('<x-custom.tooltip-hint text="Penjelasan istilah teknis dengan bahasa sederhana." />');
        $this->assertStringContainsString('app-tooltip-hint', $defaultHtml);
        $this->assertStringNotContainsString('is-on-dark', $defaultHtml);
        $this->assertStringContainsString('data-bs-toggle="tooltip"', $defaultHtml);
        $this->assertStringContainsString('data-bs-title="Penjelasan istilah teknis dengan bahasa sederhana."', $defaultHtml);

        $lightHtml = Blade::render('<x-custom.tooltip-hint text="Info pada kartu gelap" :light="true" placement="bottom" />');
        $this->assertStringContainsString('app-tooltip-hint is-on-dark', $lightHtml);
        $this->assertStringContainsString('data-bs-placement="bottom"', $lightHtml);

        $emptyHtml = Blade::render('<x-custom.tooltip-hint text="" />');
        $this->assertSame('', trim($emptyHtml));
    }

    public function test_base_layout_contains_global_livewire_aware_tooltip_supervisor(): void
    {
        $baseLayout = file_get_contents(resource_path('views/layouts/base.blade.php'));
        $scriptsPartial = file_get_contents(resource_path('views/partials/scripts.blade.php'));

        $this->assertIsString($baseLayout);
        $this->assertIsString($scriptsPartial);
        $this->assertStringContainsString("@include('partials.scripts')", $baseLayout);
        $this->assertStringContainsString('.app-tooltip-hint', $baseLayout);
        $this->assertStringContainsString('window.syncAppTooltips', $scriptsPartial);
        $this->assertStringContainsString('disposeOrphanedTooltips', $scriptsPartial);
        $this->assertStringContainsString('livewire:navigating', $scriptsPartial);
        $this->assertStringContainsString('livewire:navigated', $scriptsPartial);
    }

    public function test_toolbar_and_pagination_render_csp_safe_alpine_and_layman_tooltips(): void
    {
        $toolbarHtml = Blade::render('<x-custom.table.toolbar :show-search="true" :show-filter="true" :show-display="true" :per-page="25" />');
        $this->assertStringContainsString('tableToolbarSearch', $toolbarHtml);
        $this->assertStringContainsString('data-bs-toggle="tooltip"', $toolbarHtml);

        $paginator = new LengthAwarePaginator(
            collect([['id' => 1], ['id' => 2]]),
            45,
            10,
            2,
            ['path' => '/users']
        );

        $paginationHtml = Blade::render('<x-custom.table.pagination :paginator="$paginator" />', ['paginator' => $paginator]);
        $this->assertStringContainsString('Lompat langsung ke halaman pertama', $paginationHtml);
        $this->assertStringContainsString('Buka halaman data sebelumnya', $paginationHtml);
        $this->assertStringContainsString('Buka halaman data berikutnya', $paginationHtml);
        $this->assertStringContainsString('Lompat langsung ke halaman paling akhir', $paginationHtml);
        $this->assertStringContainsString('Atur jumlah baris data yang ditampilkan dalam satu halaman tabel', $paginationHtml);
    }

    public function test_all_card_header_families_adapt_to_light_mode_and_five_quad_ancestor_dark_mode_selectors(): void
    {
        $quadSelectors = [
            '.dark-mode',
            '[data-theme="dark"]',
            '[data-bs-theme="dark"]',
            'html.dark-mode',
            'body.dark-mode',
        ];

        $targets = [
            'executive-header' => [
                'path' => resource_path('css/components/executive-header-actions.css'),
                'light' => 'background: linear-gradient(135deg, #ffffff 0%, var(--eh-light-mid)',
                'class' => '.exec-hero-card',
            ],
            'dashboard-hero' => [
                'path' => resource_path('views/livewire/page/login/dashboard.blade.php'),
                'light' => 'background: linear-gradient(135deg, #ffffff 0%, #f5f7ff 48%, #eef2ff 100%)',
                'class' => '.dash-hero-surface',
            ],
            'iam-sec-hero' => [
                'path' => resource_path('views/livewire/system/iam/partials/iam-styles.blade.php'),
                'light' => 'background: linear-gradient(135deg, #ffffff 0%, #ecfdf5 48%, #d1fae5 100%)',
                'class' => '.sec-hero-banner',
            ],
            'profile-hero' => [
                'path' => resource_path('views/livewire/page/login/profile-settings.blade.php'),
                'light' => 'background: linear-gradient(135deg, #ffffff 0%, #fffbeb 48%, #fef3c7 100%)',
                'class' => '.profile-hero',
            ],
        ];

        foreach ($targets as $label => $config) {
            $contents = file_get_contents($config['path']);
            $this->assertIsString($contents, "Failed reading {$label}");
            $this->assertStringContainsString($config['light'], $contents, "{$label} must use a Light Mode default surface");

            foreach ($quadSelectors as $selector) {
                $this->assertStringContainsString(
                    $selector,
                    $contents,
                    "{$label} must include Quad-Ancestor Dark Mode selector {$selector}"
                );
            }
        }

        $execHeaderBlade = file_get_contents(resource_path('views/components/custom/table/executive-header.blade.php'));
        $this->assertIsString($execHeaderBlade);
        $this->assertStringContainsString('exec-hero-card', $execHeaderBlade);

        $iamViews = [
            'iam-access-manager.blade.php',
            'iam-user-override-manager.blade.php',
            'iam-permission-list.blade.php',
            'iam-simulator.blade.php',
            'iam-feature-flag-list.blade.php',
            'iam-feature-flag-detail.blade.php',
            'iam-security-setting.blade.php',
        ];

        foreach ($iamViews as $view) {
            $html = file_get_contents(resource_path("views/livewire/system/iam/{$view}"));
            $this->assertIsString($html);
            $this->assertStringNotContainsString(
                'background: linear-gradient(135deg, #0f172a',
                $html,
                "IAM view {$view} must not hardcode dark inline background on sec-hero-banner"
            );
        }
    }

    public function test_no_bootstrap_dropdown_trigger_is_wrapped_inside_tooltip_span(): void
    {
        $scriptsPartial = file_get_contents(resource_path('views/partials/scripts.blade.php'));
        $this->assertIsString($scriptsPartial);
        $this->assertStringContainsString('hasExplicitDataTooltip', $scriptsPartial);
        $this->assertStringContainsString("'[data-tooltip]'", $scriptsPartial);

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'))
        );

        $violations = [];

        foreach ($iterator as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getPathname(), '.blade.php')) {
                continue;
            }

            $path = $file->getPathname();
            $lines = file($path);
            if ($lines === false) {
                continue;
            }

            foreach ($lines as $index => $line) {
                $isDropdownTrigger = str_contains($line, 'data-bs-toggle="dropdown"')
                    || str_contains($line, "data-bs-toggle='dropdown'")
                    || preg_match('/<x-custom\.button[^>]*\bdropdown\b/', $line) === 1;

                if (! $isDropdownTrigger) {
                    continue;
                }

                $before = implode('', array_slice($lines, max(0, $index - 8), min(8, $index)));
                $after = implode('', array_slice($lines, $index, 12));

                $wrappedBefore = preg_match('/<span[^>]*data-bs-toggle=["\']tooltip["\'][^>]*>(?:(?!<\/span>).)*$/s', $before.$line) === 1;
                $closingSpanBeforeMenu = preg_match('/<\/span>\s*(?:<!--[^>]*-->\s*)*<(?:ul|div)[^>]*dropdown-menu/s', $after) === 1;

                if ($wrappedBefore || $closingSpanBeforeMenu) {
                    $violations[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $path).':'.($index + 1);
                }
            }
        }

        $this->assertSame(
            [],
            $violations,
            'Bootstrap 5 Dropdown triggers must be direct children of .dropdown (never wrapped in <span data-bs-toggle="tooltip">): '.implode(', ', $violations)
        );
    }
}
