<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class M7M8UiUxAndCdnSriInvariantsTest extends TestCase
{
    public function test_zero_wire_confirm_and_zero_reinit_select2_dispatches_across_app_and_resources(): void
    {
        $bladeFiles = File::allFiles(resource_path('views'));
        foreach ($bladeFiles as $file) {
            $contents = File::get($file->getPathname());
            $this->assertStringNotContainsString(
                'wire:confirm',
                $contents,
                "Forbidden wire:confirm found in [{$file->getRelativePathname()}]."
            );
        }

        $phpFiles = array_merge(
            File::allFiles(app_path()),
            File::allFiles(resource_path('views'))
        );

        foreach ($phpFiles as $file) {
            $contents = File::get($file->getPathname());
            $this->assertDoesNotMatchRegularExpression(
                "/dispatch\(\s*['\"]reinitSelect2['\"]/i",
                $contents,
                "Forbidden reinitSelect2 dispatch found in [{$file->getPathname()}]."
            );
        }
    }

    public function test_zero_dead_sweet_alert_toast_or_alert_dispatches_in_app_livewire(): void
    {
        $livewireFiles = File::allFiles(app_path('Livewire'));

        foreach ($livewireFiles as $file) {
            $contents = File::get($file->getPathname());
            $this->assertDoesNotMatchRegularExpression(
                "/->dispatch\(\s*['\"](?:sweet-alert|alert|toast)['\"]/",
                $contents,
                "Dead Livewire dispatch found in [{$file->getRelativePathname()}]."
            );
        }
    }

    public function test_active_external_cdn_tags_enforce_sri_integrity_and_crossorigin_anonymous(): void
    {
        $expectedCdnIntegrity = [
            resource_path('views/layouts/base.blade.php') => [
                'flatpickr@4.6.13/dist/flatpickr.min.css',
                'integrity="sha384-RkASv+6KfBMW9eknReJIJ6b3UnjKOKC5bOUaNgIY778NFbQ8MtWq9Lr/khUgqtTt"',
                'crossorigin="anonymous"',
            ],
            resource_path('views/partials/scripts.blade.php') => [
                'flatpickr@4.6.13/dist/flatpickr.min.js',
                'integrity="sha384-5JqMv4L/Xa0hfvtF06qboNdhvuYXUku9ZrhZh3bSk8VXF0A/RuSLHpLsSV9Zqhl6"',
                'crossorigin="anonymous"',
            ],
            resource_path('views/components/custom/table/filter-panel.blade.php') => [
                'flatpickr@4.6.13/dist/flatpickr.min.css',
                'integrity="sha384-RkASv+6KfBMW9eknReJIJ6b3UnjKOKC5bOUaNgIY778NFbQ8MtWq9Lr/khUgqtTt"',
                'flatpickr@4.6.13/dist/flatpickr.min.js',
                'integrity="sha384-5JqMv4L/Xa0hfvtF06qboNdhvuYXUku9ZrhZh3bSk8VXF0A/RuSLHpLsSV9Zqhl6"',
            ],
            resource_path('views/components/custom/signature-pad.blade.php') => [
                'signature_pad@4.0.0/dist/signature_pad.umd.min.js',
                'integrity="sha384-WlgD02h8MN9icrgEOX8hj4xb9fs/MgaMecdLh5G2cdgDLPn1DNJSm6o2/MMVPt7m"',
                'crossorigin="anonymous"',
            ],
            resource_path('views/components/custom/etc/signature-pad.blade.php') => [
                'signature_pad@4.0.0/dist/signature_pad.umd.min.js',
                'integrity="sha384-WlgD02h8MN9icrgEOX8hj4xb9fs/MgaMecdLh5G2cdgDLPn1DNJSm6o2/MMVPt7m"',
                'crossorigin="anonymous"',
            ],
            resource_path('views/livewire/page/login/web-manages.blade.php') => [
                'cropperjs/1.5.13/cropper.min.css',
                'integrity="sha384-oMy41mb/qJnpJlpXOF57hSu2KGi47l/UV9+tPNrBOs7/ap5Vubj/3phrCtjutHMQ"',
                'cropperjs/1.5.13/cropper.min.js',
                'integrity="sha384-r+ljwOAhwY4/kdyzMnuBg7MEVoWpTMp5EYUDntB/E9qzNwL9dAEcNrb2XaV+mJc2"',
            ],
        ];

        foreach ($expectedCdnIntegrity as $path => $needles) {
            $this->assertFileExists($path);
            $contents = File::get($path);
            foreach ($needles as $needle) {
                $this->assertStringContainsString(
                    $needle,
                    $contents,
                    "Expected SRI/CDN token [{$needle}] missing from [{$path}]."
                );
            }
        }
    }

    public function test_m8_deleted_dead_assets_and_quill_sanitizer_invariants_hold(): void
    {
        $this->assertFileDoesNotExist(config_path('styles.php'));
        $this->assertFileDoesNotExist(resource_path('views/partials/styles.blade.php'));
        $this->assertFileDoesNotExist(resource_path('views/components/shared/modals/confirmation.blade.php'));

        $quillJs = File::get(resource_path('js/components/quill-editor.js'));
        $this->assertStringContainsString('sanitizeQuillHtml', $quillJs);
        $this->assertStringContainsString('DOMParser', $quillJs);
    }

    public function test_quill_fallback_uri_sanitizer_and_toastmagic_quad_ancestor_dark_mode_rules(): void
    {
        $quillJs = File::get(resource_path('js/components/quill-editor.js'));

        // Extract the non-DOMParser fallback branch and verify unsafe URI scheme stripping
        $fallbackStart = strpos($quillJs, "typeof DOMParser === 'undefined'");
        $domParserStart = strpos($quillJs, 'const parser = new DOMParser()');
        $this->assertNotFalse($fallbackStart);
        $this->assertNotFalse($domParserStart);
        $this->assertGreaterThan($fallbackStart, $domParserStart);

        $fallbackBranch = substr($quillJs, $fallbackStart, $domParserStart - $fallbackStart);
        $this->assertStringContainsString("normalized.startsWith('javascript:')", $fallbackBranch);
        $this->assertStringContainsString("normalized.startsWith('vbscript:')", $fallbackBranch);
        $this->assertStringContainsString("normalized.startsWith('data:text/html')", $fallbackBranch);
        $this->assertStringContainsString('(href|src|xlink:href|action|formaction|poster)', $fallbackBranch);

        // Verify ToastMagic v2.6.0 5 Quad-Ancestor Dark Mode overrides in resources/css/custom.css
        $customCss = File::get(resource_path('css/custom.css'));
        $quadAncestors = [
            'html.dark-mode',
            'body.dark-mode',
            '.dark-mode',
            '[data-theme="dark"]',
            '[data-bs-theme="dark"]',
        ];

        foreach ($quadAncestors as $ancestor) {
            $bodyPrefix = $ancestor === 'body.dark-mode' ? 'body.dark-mode' : "{$ancestor} body";

            $this->assertStringContainsString(
                "{$bodyPrefix} .toast-container .toast-item.toast-danger",
                $customCss,
                "Missing dark-mode override for toast-danger under [{$ancestor}]."
            );
            $this->assertStringContainsString(
                "{$bodyPrefix} .toast-container .toast-item .toast-body-title",
                $customCss,
                "Missing dark-mode override for toast-body-title under [{$ancestor}]."
            );
            $this->assertStringContainsString(
                "{$bodyPrefix} .toast-container .toast-item .toast-body-description",
                $customCss,
                "Missing dark-mode override for toast-body-description under [{$ancestor}]."
            );
        }
    }

    public function test_tooltip_supervisor_proxies_conflicting_bootstrap_toggle_hosts(): void
    {
        $scriptsPartial = File::get(resource_path('views/partials/scripts.blade.php'));

        $this->assertStringContainsString('TOOLTIP_CONFLICT_TOGGLES', $scriptsPartial);
        $this->assertStringContainsString('resolveTooltipHost', $scriptsPartial);
        $this->assertStringContainsString('data-tooltip-proxy', $scriptsPartial);
        $this->assertStringContainsString('show.bs.dropdown', $scriptsPartial);
    }
}
