<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

class PlatformInitCommand extends Command
{
    /**
     * Canonical list of the 16 configurable platform extensions (14 default + 2 opt-in: DEC-05, DEC-12, DEC-13, DEC-14, DEC-16).
     *
     * @var array<int, string>
     */
    private const CANONICAL_EXTENSIONS = [
        'dynamic_forms',
        'service_catalog',
        'import_export',
        'campaigns',
        'organization_scope',
        'document_numbering',
        'digital_signature',
        'api_access_keys',
        'visitor_analytics',
        'short_urls',
        'workflow',
        'webhooks',
        'document_generation',
        'reporting',
        'sso_oidc',
        'ai_assistant',
    ];

    protected $signature = 'platform:init
                            {--name= : Application display name (APP_NAME)}
                            {--slug= : Application slug identifier (PLATFORM_APP_SLUG)}
                            {--tagline= : Application tagline (APP_TAGLINE)}
                            {--url= : Application base URL (APP_URL)}
                            {--extensions= : Comma-separated extension keys, "all", or "none"}
                            {--env-path= : Target .env file path (defaults to base_path(\'.env\'))}
                            {--dry-run : Preview planned identity and extension settings without writing any files}
                            {--force : Apply changes non-interactively without confirmation prompts}';

    protected $description = 'Initialize application identity, .env variables, and 16 extension toggles (DEC-16)';

    public function handle(): int
    {
        $envPath = $this->resolveEnvPath();
        $isDryRun = (bool) $this->option('dry-run');
        $isForce = (bool) $this->option('force');
        $isInteractive = $this->input->isInteractive() && ! $isForce && ! $this->hasNonInteractiveIdentityFlags();

        $existingEnvContent = $this->readSourceEnvContent($envPath);
        $existingVars = $this->parseEnvVariables($existingEnvContent);

        $availableExtensions = $this->availableExtensionKeys();

        $defaultName = $this->cleanEnvValue($existingVars['APP_NAME'] ?? (string) config('platform.name', 'ProjectStarter'));
        $defaultTagline = $this->cleanEnvValue($existingVars['APP_TAGLINE'] ?? (string) config('platform.tagline', 'Enterprise Application Platform Foundation'));
        $defaultUrl = $this->cleanEnvValue($existingVars['APP_URL'] ?? (string) config('app.url', 'http://localhost:8000'));
        $defaultSlug = $this->cleanEnvValue($existingVars['PLATFORM_APP_SLUG'] ?? '') ?: Str::slug($defaultName);

        if ($isInteractive) {
            $name = trim((string) ($this->option('name') ?? $this->ask('Application Name (APP_NAME)', $defaultName)));
            $suggestedSlug = Str::slug($name) ?: $defaultSlug;
            $slug = trim((string) ($this->option('slug') ?? $this->ask('Application Slug (PLATFORM_APP_SLUG)', $suggestedSlug)));
            $tagline = trim((string) ($this->option('tagline') ?? $this->ask('Application Tagline (APP_TAGLINE)', $defaultTagline)));
            $url = trim((string) ($this->option('url') ?? $this->ask('Application URL (APP_URL)', $defaultUrl)));

            $extensionsInput = $this->option('extensions');
            if ($extensionsInput === null) {
                $this->line('Available extensions: <info>'.implode(', ', $availableExtensions).'</info>');
                $extensionsInput = (string) $this->ask('Active Extensions (comma-separated, "all", or "none")', 'all');
            }
        } else {
            $name = trim((string) ($this->option('name') ?? $defaultName));
            $slugOption = $this->option('slug');
            $slug = $slugOption !== null
                ? trim((string) $slugOption)
                : (Str::slug($name) ?: $defaultSlug);
            $tagline = trim((string) ($this->option('tagline') ?? $defaultTagline));
            $url = trim((string) ($this->option('url') ?? $defaultUrl));
            $extensionsInput = $this->option('extensions');
        }

        if ($name === '') {
            $this->error('Application name cannot be empty.');

            return self::FAILURE;
        }

        $normalizedSlug = strtolower($slug);
        if ($normalizedSlug === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $normalizedSlug) !== 1) {
            $this->error("Invalid slug [{$slug}]. Use lowercase alphanumeric characters and single hyphens (e.g. acme-portal).");

            return self::FAILURE;
        }

        if ($url !== '' && filter_var($url, FILTER_VALIDATE_URL) === false) {
            $this->error("Invalid URL [{$url}]. Provide a valid URL (e.g. https://acme.test).");

            return self::FAILURE;
        }

        $extensionStates = $this->resolveExtensionStates($extensionsInput, $availableExtensions, $existingVars);
        if ($extensionStates === null) {
            return self::FAILURE;
        }

        $this->displayPreviewTables($envPath, $name, $normalizedSlug, $tagline, $url, $extensionStates);

        if ($isDryRun) {
            $this->info('Dry-run complete: zero files were written or modified.');

            return self::SUCCESS;
        }

        if ($isInteractive && ! $this->confirm("Apply these settings to [{$envPath}]?", true)) {
            $this->warn('Operation cancelled. No files were modified.');

            return self::INVALID;
        }

        $updates = [
            'APP_NAME' => $this->formatQuotedEnvValue($name),
            'APP_TAGLINE' => $this->formatQuotedEnvValue($tagline),
            'PLATFORM_APP_SLUG' => $normalizedSlug,
            'APP_URL' => $url,
        ];

        foreach ($extensionStates as $key => $enabled) {
            $updates[$this->extensionEnvKey($key)] = $enabled ? 'true' : 'false';
        }

        $updatedContent = $this->applyEnvUpdates($existingEnvContent, $updates);

        $directory = dirname($envPath);
        if (! is_dir($directory) && ! @mkdir($directory, 0755, true)) {
            $this->error("Unable to create parent directory [{$directory}].");

            return self::FAILURE;
        }

        if (file_put_contents($envPath, $updatedContent) === false) {
            $this->error("Failed to write target environment file [{$envPath}].");

            return self::FAILURE;
        }

        $this->info("Platform initialization complete. Updated [{$envPath}] safely without touching database credentials or migrations.");

        return self::SUCCESS;
    }

    protected function resolveEnvPath(): string
    {
        $customPath = $this->option('env-path');
        if (is_string($customPath) && trim($customPath) !== '') {
            return trim($customPath);
        }

        return base_path('.env');
    }

    protected function hasNonInteractiveIdentityFlags(): bool
    {
        return $this->option('name') !== null
            || $this->option('slug') !== null
            || $this->option('tagline') !== null
            || $this->option('url') !== null
            || $this->option('extensions') !== null
            || (bool) $this->option('dry-run');
    }

    /**
     * @return array<int, string>
     */
    protected function availableExtensionKeys(): array
    {
        $configured = array_keys((array) config('platform.extensions', []));
        if ($configured !== []) {
            return array_values(array_unique(array_merge(self::CANONICAL_EXTENSIONS, $configured)));
        }

        return self::CANONICAL_EXTENSIONS;
    }

    protected function extensionEnvKey(string $extensionKey): string
    {
        return 'EXT_'.strtoupper($extensionKey).'_ENABLED';
    }

    protected function readSourceEnvContent(string $envPath): string
    {
        if (is_file($envPath) && is_readable($envPath)) {
            return (string) file_get_contents($envPath);
        }

        $examplePath = base_path('.env.example');
        if (is_file($examplePath) && is_readable($examplePath)) {
            return (string) file_get_contents($examplePath);
        }

        return '';
    }

    /**
     * @return array<string, string>
     */
    protected function parseEnvVariables(string $content): array
    {
        $vars = [];
        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || ! str_contains($line, '=')) {
                continue;
            }

            [$key, $val] = explode('=', $line, 2);
            $key = trim($key);
            if ($key !== '') {
                $vars[$key] = trim($val);
            }
        }

        return $vars;
    }

    protected function cleanEnvValue(string $raw): string
    {
        $trimmed = trim($raw);
        if (strlen($trimmed) >= 2 && str_starts_with($trimmed, '"') && str_ends_with($trimmed, '"')) {
            $inner = substr($trimmed, 1, -1);

            return strtr($inner, [
                '\\\\' => '\\',
                '\\"' => '"',
            ]);
        }

        if (strlen($trimmed) >= 2 && str_starts_with($trimmed, "'") && str_ends_with($trimmed, "'")) {
            return substr($trimmed, 1, -1);
        }

        return $trimmed;
    }

    protected function formatQuotedEnvValue(string $value): string
    {
        $escaped = str_replace(['\\', '"'], ['\\\\', '\\"'], $value);

        return '"'.$escaped.'"';
    }

    /**
     * @param  array<int, string>  $availableExtensions
     * @param  array<string, string>  $existingVars
     * @return array<string, bool>|null
     */
    protected function resolveExtensionStates(mixed $extensionsOption, array $availableExtensions, array $existingVars): ?array
    {
        $states = [];

        if ($extensionsOption === null) {
            foreach ($availableExtensions as $key) {
                $envKey = $this->extensionEnvKey($key);
                if (array_key_exists($envKey, $existingVars)) {
                    $states[$key] = filter_var($this->cleanEnvValue($existingVars[$envKey]), FILTER_VALIDATE_BOOLEAN);
                } else {
                    $states[$key] = (bool) config("platform.extensions.{$key}.enabled", true);
                }
            }

            return $states;
        }

        $raw = strtolower(trim((string) $extensionsOption));

        if ($raw === 'all') {
            foreach ($availableExtensions as $key) {
                $states[$key] = true;
            }

            return $states;
        }

        if ($raw === 'none' || $raw === '') {
            foreach ($availableExtensions as $key) {
                $states[$key] = false;
            }

            return $states;
        }

        $requested = array_values(array_filter(array_map(
            static fn (string $item): string => strtolower(trim($item)),
            explode(',', $raw)
        ), static fn (string $item): bool => $item !== ''));

        $unknown = array_values(array_diff($requested, $availableExtensions));
        if ($unknown !== []) {
            $this->error('Unknown extension key(s): '.implode(', ', $unknown).'. Valid keys: '.implode(', ', $availableExtensions));

            return null;
        }

        foreach ($availableExtensions as $key) {
            $states[$key] = in_array($key, $requested, true);
        }

        return $states;
    }

    /**
     * @param  array<string, bool>  $extensionStates
     */
    protected function displayPreviewTables(
        string $envPath,
        string $name,
        string $slug,
        string $tagline,
        string $url,
        array $extensionStates
    ): void {
        $this->newLine();
        $this->line('<comment>Planned Platform Identity:</comment>');
        $this->table(
            ['Setting', 'Value'],
            [
                ['Target .env', $envPath],
                ['APP_NAME', $name],
                ['PLATFORM_APP_SLUG', $slug],
                ['APP_TAGLINE', $tagline],
                ['APP_URL', $url],
            ]
        );

        $rows = [];
        foreach ($extensionStates as $key => $enabled) {
            $rows[] = [
                $key,
                $this->extensionEnvKey($key),
                $enabled ? 'true (enabled)' : 'false (disabled)',
            ];
        }

        $this->line('<comment>Planned Extension Toggles (config/platform.php):</comment>');
        $this->table(['Extension Key', 'Env Variable', 'State'], $rows);
    }

    /**
     * @param  array<string, string>  $updates
     */
    protected function applyEnvUpdates(string $content, array $updates): string
    {
        $lines = $content === '' ? [] : (preg_split('/\r\n|\r|\n/', $content) ?: []);
        $handled = [];
        $result = [];

        foreach ($lines as $line) {
            $trimmed = ltrim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || ! str_contains($line, '=')) {
                $result[] = $line;

                continue;
            }

            [$rawKey] = explode('=', $line, 2);
            $key = trim($rawKey);

            if (array_key_exists($key, $updates)) {
                $result[] = "{$key}={$updates[$key]}";
                $handled[$key] = true;
            } else {
                $result[] = $line;
            }
        }

        $missing = array_diff_key($updates, $handled);
        if ($missing !== []) {
            if ($result !== [] && end($result) !== '') {
                $result[] = '';
            }
            foreach ($missing as $key => $val) {
                $result[] = "{$key}={$val}";
            }
        }

        return implode("\n", $result)."\n";
    }
}
