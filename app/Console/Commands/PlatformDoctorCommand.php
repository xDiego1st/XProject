<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

class PlatformDoctorCommand extends Command
{
    protected $signature = 'platform:doctor
        {--json : Output diagnostic results as machine-readable JSON}
        {--strict : Fail with non-zero exit code if any warning is present}';

    protected $description = 'Menjalankan pemeriksaan kesiapan produksi, keamanan konfigurasi, partisi audit, batas arsitektur, dan integritas platform (tanpa membocorkan nilai rahasia).';

    public function handle(): int
    {
        $checks = [
            $this->checkAppKey(),
            $this->checkAppDebug(),
            $this->checkCspAndLivewire(),
            $this->checkAuditHmacSecret(),
            $this->checkCorsAndReverbOrigins(),
            $this->checkTrustedProxies(),
            $this->checkPrivateStorageIsolation(),
            $this->checkDatabaseConnectivity(),
            $this->checkAuditPartitions(),
            $this->checkPlatformBoundary(),
            $this->checkZeroDirectEnvOutsideConfig(),
        ];

        $failed = count(array_filter($checks, static fn (array $c): bool => $c['status'] === 'fail'));
        $warned = count(array_filter($checks, static fn (array $c): bool => $c['status'] === 'warn'));
        $passed = count(array_filter($checks, static fn (array $c): bool => $c['status'] === 'pass'));

        $overallOk = $failed === 0 && (! (bool) $this->option('strict') || $warned === 0);

        if ((bool) $this->option('json')) {
            $this->line((string) json_encode([
                'ok' => $overallOk,
                'environment' => (string) config('app.env', 'unknown'),
                'summary' => [
                    'pass' => $passed,
                    'warn' => $warned,
                    'fail' => $failed,
                    'total' => count($checks),
                ],
                'checks' => $checks,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return $overallOk ? self::SUCCESS : self::FAILURE;
        }

        $this->newLine();
        $this->info('ProjectStarter Platform Doctor — Environment: '.(string) config('app.env', 'unknown'));
        $this->table(
            ['Check', 'Status', 'Detail'],
            array_map(static fn (array $c): array => [
                $c['name'],
                strtoupper($c['status']),
                $c['message'],
            ], $checks)
        );
        $this->line("Summary: {$passed} pass, {$warned} warn, {$failed} fail.");

        return $overallOk ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return array{name: string, status: string, message: string}
     */
    private function checkAppKey(): array
    {
        $key = (string) config('app.key', '');
        $valid = $key !== '' && strlen($key) >= 32;

        return [
            'name' => 'app_key',
            'status' => $valid ? 'pass' : 'fail',
            'message' => $valid ? 'APP_KEY configured with valid length.' : 'APP_KEY is missing or too short.',
        ];
    }

    /**
     * @return array{name: string, status: string, message: string}
     */
    private function checkAppDebug(): array
    {
        $isProd = app()->isProduction();
        $debug = (bool) config('app.debug', false);

        if ($isProd && $debug) {
            return [
                'name' => 'app_debug',
                'status' => 'fail',
                'message' => 'APP_DEBUG must be false in production.',
            ];
        }

        if ($debug) {
            return [
                'name' => 'app_debug',
                'status' => 'warn',
                'message' => 'APP_DEBUG is enabled (acceptable in local/testing, disable in production).',
            ];
        }

        return [
            'name' => 'app_debug',
            'status' => 'pass',
            'message' => 'APP_DEBUG is disabled.',
        ];
    }

    /**
     * @return array{name: string, status: string, message: string}
     */
    private function checkCspAndLivewire(): array
    {
        $cspEnabled = (bool) config('security.csp.enabled', true);
        $lwCspSafe = (bool) config('livewire.csp_safe', false);

        if (! $cspEnabled || ! $lwCspSafe) {
            return [
                'name' => 'csp_and_livewire',
                'status' => app()->isProduction() ? 'fail' : 'warn',
                'message' => sprintf('CSP enabled=%s, livewire.csp_safe=%s (both should be true).', $cspEnabled ? 'true' : 'false', $lwCspSafe ? 'true' : 'false'),
            ];
        }

        return [
            'name' => 'csp_and_livewire',
            'status' => 'pass',
            'message' => 'Strict CSP and Livewire csp_safe are both enabled.',
        ];
    }

    /**
     * @return array{name: string, status: string, message: string}
     */
    private function checkAuditHmacSecret(): array
    {
        $hmac = (string) config('platform.audit.hmac_secret', '');
        $appKey = (string) config('app.key', '');

        if ($hmac === '') {
            return [
                'name' => 'audit_hmac_secret',
                'status' => 'fail',
                'message' => 'AUDIT_HMAC_SECRET is empty.',
            ];
        }

        if (app()->isProduction() && $hmac === $appKey) {
            return [
                'name' => 'audit_hmac_secret',
                'status' => 'warn',
                'message' => 'AUDIT_HMAC_SECRET falls back to APP_KEY; configure a dedicated secret in production.',
            ];
        }

        return [
            'name' => 'audit_hmac_secret',
            'status' => 'pass',
            'message' => 'Audit HMAC secret is configured.',
        ];
    }

    /**
     * @return array{name: string, status: string, message: string}
     */
    private function checkCorsAndReverbOrigins(): array
    {
        $corsOrigins = (array) config('cors.allowed_origins', []);
        $reverbOrigins = (array) config('reverb.apps.apps.0.allowed_origins', []);

        $hasWildcardCors = in_array('*', $corsOrigins, true);
        $hasWildcardReverb = in_array('*', $reverbOrigins, true);

        if (app()->isProduction() && ($hasWildcardCors || $hasWildcardReverb)) {
            return [
                'name' => 'cors_reverb_origins',
                'status' => 'fail',
                'message' => 'Wildcard (*) origin detected in CORS or Reverb configuration in production.',
            ];
        }

        if ($hasWildcardCors || $hasWildcardReverb) {
            return [
                'name' => 'cors_reverb_origins',
                'status' => 'warn',
                'message' => 'Wildcard (*) origin present; restrict CORS_ALLOWED_ORIGINS & REVERB_ALLOWED_ORIGINS before production.',
            ];
        }

        return [
            'name' => 'cors_reverb_origins',
            'status' => 'pass',
            'message' => 'Explicit origin allowlists configured for CORS and Reverb.',
        ];
    }

    /**
     * @return array{name: string, status: string, message: string}
     */
    private function checkTrustedProxies(): array
    {
        $proxies = config('security.trusted_proxies');
        if (app()->isProduction() && ($proxies === '*' || $proxies === ['*'])) {
            return [
                'name' => 'trusted_proxies',
                'status' => 'warn',
                'message' => 'TRUSTED_PROXIES is wildcard (*); specify exact load-balancer CIDR/IPs in production.',
            ];
        }

        return [
            'name' => 'trusted_proxies',
            'status' => 'pass',
            'message' => 'Trusted proxies configuration is safe.',
        ];
    }

    /**
     * @return array{name: string, status: string, message: string}
     */
    private function checkPrivateStorageIsolation(): array
    {
        $privateRoot = (string) config('filesystems.disks.private.root', '');
        $publicPath = public_path();
        $isIsolated = $privateRoot !== '' && ! str_starts_with(str_replace('\\', '/', $privateRoot), str_replace('\\', '/', $publicPath));

        return [
            'name' => 'private_storage_isolation',
            'status' => $isIsolated ? 'pass' : 'fail',
            'message' => $isIsolated ? 'Private storage disk is isolated outside public/.' : 'Private storage disk points inside public/ directory!',
        ];
    }

    /**
     * @return array{name: string, status: string, message: string}
     */
    private function checkDatabaseConnectivity(): array
    {
        try {
            DB::select('SELECT 1');
            $driver = DB::connection()->getDriverName();

            return [
                'name' => 'database_connectivity',
                'status' => 'pass',
                'message' => "Database reachable (driver: {$driver}).",
            ];
        } catch (\Throwable $e) {
            return [
                'name' => 'database_connectivity',
                'status' => 'fail',
                'message' => 'Database connection failed: '.$e->getMessage(),
            ];
        }
    }

    /**
     * @return array{name: string, status: string, message: string}
     */
    private function checkAuditPartitions(): array
    {
        try {
            if (DB::connection()->getDriverName() !== 'pgsql') {
                return [
                    'name' => 'pg_audit_partitions',
                    'status' => 'pass',
                    'message' => 'Non-PostgreSQL driver (monthly PG partition check skipped).',
                ];
            }

            if (! Schema::hasTable('system_audit_logs')) {
                return [
                    'name' => 'pg_audit_partitions',
                    'status' => 'warn',
                    'message' => 'system_audit_logs table not found.',
                ];
            }

            $currentPart = 'system_audit_logs_'.now()->format('Y_m');
            $nextPart = 'system_audit_logs_'.now()->addMonth()->format('Y_m');

            $existing = DB::select(
                'SELECT c.relname FROM pg_inherits i JOIN pg_class c ON c.oid = i.inhrelid JOIN pg_class p ON p.oid = i.inhparent WHERE p.relname = ?',
                ['system_audit_logs']
            );
            $names = array_map(static fn (object $row): string => (string) $row->relname, $existing);

            if ($names === []) {
                return [
                    'name' => 'pg_audit_partitions',
                    'status' => 'pass',
                    'message' => 'system_audit_logs table active (non-partitioned mode).',
                ];
            }

            $hasBoth = in_array($currentPart, $names, true) && in_array($nextPart, $names, true);

            return [
                'name' => 'pg_audit_partitions',
                'status' => $hasBoth ? 'pass' : 'warn',
                'message' => $hasBoth
                    ? 'Current & next month PostgreSQL audit partitions ready.'
                    : "Run `php artisan audit:ensure-partitions` (missing {$currentPart} or {$nextPart}).",
            ];
        } catch (\Throwable $e) {
            return [
                'name' => 'pg_audit_partitions',
                'status' => 'warn',
                'message' => 'Could not inspect audit partitions: '.$e->getMessage(),
            ];
        }
    }

    /**
     * @return array{name: string, status: string, message: string}
     */
    private function checkPlatformBoundary(): array
    {
        $platformDir = app_path('Platform');
        if (! is_dir($platformDir)) {
            return ['name' => 'platform_boundary', 'status' => 'fail', 'message' => 'app/Platform directory missing.'];
        }

        $patterns = [
            '/^use\s+App\\\\Extensions\\\\/m',
            '/^use\s+App\\\\Modules\\\\/m',
            '/^use\s+App\\\\Models\\\\DinamisForm\\\\/m',
            '/^use\s+App\\\\Services\\\\CloudStorage\\\\/m',
            '/^use\s+App\\\\Services\\\\Iam\\\\/m',
            '/\bMockery\b/',
        ];

        $violations = 0;
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($platformDir, \FilesystemIterator::SKIP_DOTS));

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $contents = file_get_contents($file->getPathname()) ?: '';
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $contents) === 1) {
                    $violations++;
                }
            }
        }

        return [
            'name' => 'platform_boundary',
            'status' => $violations === 0 ? 'pass' : 'fail',
            'message' => $violations === 0
                ? 'Zero forbidden upward or legacy imports inside app/Platform/.'
                : "{$violations} architectural boundary violation(s) found in app/Platform/.",
        ];
    }

    /**
     * @return array{name: string, status: string, message: string}
     */
    private function checkZeroDirectEnvOutsideConfig(): array
    {
        $violations = 0;

        foreach ([app_path(), base_path('bootstrap'), base_path('routes')] as $dir) {
            if (! is_dir($dir)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                if (! $file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }
                if (str_contains($file->getPathname(), DIRECTORY_SEPARATOR.'cache'.DIRECTORY_SEPARATOR)) {
                    continue;
                }

                $code = file_get_contents($file->getPathname()) ?: '';
                if (! str_contains($code, 'env(')) {
                    continue;
                }

                $tokens = token_get_all($code);
                $count = count($tokens);
                for ($i = 0; $i < $count; $i++) {
                    if (is_array($tokens[$i]) && $tokens[$i][0] === T_STRING && strtolower($tokens[$i][1]) === 'env') {
                        // Look back for ->, ::, function, or new
                        $prev = $i - 1;
                        while ($prev >= 0 && is_array($tokens[$prev]) && $tokens[$prev][0] === T_WHITESPACE) {
                            $prev--;
                        }
                        if ($prev >= 0 && is_array($tokens[$prev]) && in_array($tokens[$prev][0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW], true)) {
                            continue;
                        }
                        // Look ahead for '('
                        $next = $i + 1;
                        while ($next < $count && is_array($tokens[$next]) && $tokens[$next][0] === T_WHITESPACE) {
                            $next++;
                        }
                        if ($next < $count && $tokens[$next] === '(') {
                            $violations++;
                        }
                    }
                }
            }
        }

        return [
            'name' => 'zero_env_outside_config',
            'status' => $violations === 0 ? 'pass' : 'fail',
            'message' => $violations === 0
                ? 'Zero direct env() calls outside config/ (config:cache safe).'
                : "{$violations} direct env() call(s) detected outside config/.",
        ];
    }
}
