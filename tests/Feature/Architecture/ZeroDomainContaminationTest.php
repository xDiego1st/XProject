<?php

declare(strict_types=1);

namespace Tests\Feature\Architecture;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\TestCase;

class ZeroDomainContaminationTest extends TestCase
{
    public function test_source_directories_contain_zero_forbidden_domain_strings(): void
    {
        $directories = [
            base_path('app'),
            base_path('config'),
            base_path('database'),
            base_path('resources'),
            base_path('routes'),
        ];

        $pattern = '/SIDAK|SELARAS|UPT PAL|LLTT|lltt_|PDAM|SIMBG|PATEN|sso-auth-pku|Pekanbaru|WALIKOTA|ADMIN-OPD|ADMIN-KECAMATAN|ADMIN-KELURAHAN/i';
        $matches = [];

        foreach ($directories as $directory) {
            if (! is_dir($directory)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS)
            );

            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                if (! $file->isFile()) {
                    continue;
                }

                $contents = @file_get_contents($file->getPathname());
                if ($contents === false) {
                    continue;
                }

                if (preg_match($pattern, $contents, $found)) {
                    $relative = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
                    $matches[] = "{$relative} (matched: {$found[0]})";
                }
            }
        }

        $this->assertSame([], $matches, 'Forbidden legacy domain references detected: '.implode(', ', $matches));
    }

    public function test_platform_layer_has_zero_upward_imports_to_extensions_or_modules(): void
    {
        $platformDir = app_path('Platform');
        if (! is_dir($platformDir)) {
            $this->addToAssertionCount(1);

            return;
        }

        $violations = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($platformDir, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $contents = file_get_contents($file->getPathname());
            if ($contents !== false && preg_match('/^\s*use\s+App\\\\(Extensions|Modules)\\\\/m', $contents, $found)) {
                $relative = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
                $violations[] = "{$relative} ({$found[0]})";
            }
        }

        $this->assertSame([], $violations, 'Platform layer must not import App\\Extensions or App\\Modules: '.implode(', ', $violations));
    }
}
