<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Finder\Finder;

class CspAuditAndRefactorCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'csp:refactor
                            {--dry-run : Scan and report violations without modifying files}
                            {--path=resources/views : Target directory to scan}
                            {--only= : Filter scan by issue category (scripts, alpine-js, js-protocol)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scan Blade templates for CSP non-compliant patterns and automatically refactor them.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $targetPath = base_path($this->option('path'));
        $dryRun = (bool) $this->option('dry-run');
        $only = $this->option('only');

        if (! is_dir($targetPath)) {
            $this->error("Target path does not exist: {$targetPath}");

            return 1;
        }

        $modeLabel = $dryRun ? '<comment>[DRY RUN]</comment>' : '<info>[ACTIVE REFACTOR]</info>';
        $this->line("{$modeLabel} Scanning directory: {$targetPath}");

        $finder = new Finder;
        $finder->files()->in($targetPath)->name('*.blade.php');

        $tableRows = [];

        foreach ($finder as $file) {
            $filePath = $file->getRealPath();
            $relativePath = str_replace(base_path().'/', '', $filePath);
            $content = file_get_contents($filePath);
            $fileChanged = false;

            // 1. Audit & refactor @js() directives inside Alpine/Blade expressions
            if (! $only || $only === 'alpine-js') {
                $refactoredJs = $this->refactorJsDirectives($content, $relativePath, $tableRows, $dryRun);
                if ($refactoredJs !== $content) {
                    $content = $refactoredJs;
                    $fileChanged = true;
                }
            }

            // 2. Audit & refactor <script> tags missing nonce
            if (! $only || $only === 'scripts') {
                $refactoredScripts = $this->refactorScriptTags($content, $relativePath, $tableRows, $dryRun);
                if ($refactoredScripts !== $content) {
                    $content = $refactoredScripts;
                    $fileChanged = true;
                }
            }

            // 3. Audit javascript: pseudo-protocol in hrefs
            if (! $only || $only === 'js-protocol') {
                $refactoredHref = $this->refactorJavascriptHrefs($content, $relativePath, $tableRows, $dryRun);
                if ($refactoredHref !== $content) {
                    $content = $refactoredHref;
                    $fileChanged = true;
                }
            }

            if ($fileChanged && ! $dryRun) {
                file_put_contents($filePath, $content);
            }
        }

        if (empty($tableRows)) {
            $this->info('No CSP violations or un-nonced scripts detected! All templates compliant.');

            return 0;
        }

        $headers = ['File', 'Line', 'Category', 'Snippet', 'Action / Status'];
        // Show summary table (limit to first 100 rows if very large to prevent memory overflow)
        $displayRows = array_slice($tableRows, 0, 100);
        $this->table($headers, $displayRows);

        if (count($tableRows) > 100) {
            $remaining = count($tableRows) - 100;
            $this->line("<comment>... and {$remaining} more occurrences across templates.</comment>");
        }

        $totalIssues = count($tableRows);
        $totalFixed = $dryRun ? 0 : count(array_filter($tableRows, fn ($r) => str_contains($r[4], 'Fixed')));

        $this->newLine();
        $this->line('<options=bold>Audit Summary:</options=bold>');
        $this->line("Total issues detected : <comment>{$totalIssues}</comment>");
        if ($dryRun) {
            $this->line('Status                : <comment>Dry run only. Re-run without --dry-run to apply automatic fixes.</comment>');
        } else {
            $this->line("Total issues resolved : <info>{$totalFixed}</info>");
        }

        return 0;
    }

    /**
     * Refactor @js() inside attributes to {{ json_encode() }}
     */
    protected function refactorJsDirectives(string $content, string $relativePath, array &$tableRows, bool $dryRun): string
    {
        $pattern = '/@js\((.*?)\)/s';

        return preg_replace_callback($pattern, function ($matches) use ($content, $relativePath, &$tableRows, $dryRun) {
            $offset = strpos($content, $matches[0]);
            $lineNumber = $offset !== false ? substr_count(substr($content, 0, $offset), "\n") + 1 : 1;
            $innerExpr = trim($matches[1]);
            $replacement = "{{ json_encode({$innerExpr}) }}";

            $tableRows[] = [
                $relativePath,
                $lineNumber,
                'eval / @js() in template',
                mb_strimwidth($matches[0], 0, 45, '...'),
                $dryRun ? '<comment>Needs {{ json_encode(...) }}</comment>' : '<info>Fixed -> json_encode</info>',
            ];

            return $dryRun ? $matches[0] : $replacement;
        }, $content);
    }

    /**
     * Refactor <script> tags without @nonce or nonce=
     */
    protected function refactorScriptTags(string $content, string $relativePath, array &$tableRows, bool $dryRun): string
    {
        $pattern = '/<script(\s+[^>]*?)?>/is';

        return preg_replace_callback($pattern, function ($matches) use ($content, $relativePath, &$tableRows, $dryRun) {
            $fullTag = $matches[0];
            $attrs = $matches[1] ?? '';

            // Ignore non-executable or json scripts or already nonced
            if (
                preg_match('/\btype=["\'](?:application\/(?:ld\+)?json|text\/(?:html|template))["\']/i', $attrs) ||
                preg_match('/(@nonce|@cspNonce|\bnonce=)/i', $attrs)
            ) {
                return $fullTag;
            }

            $offset = strpos($content, $fullTag);
            $lineNumber = $offset !== false ? substr_count(substr($content, 0, $offset), "\n") + 1 : 1;

            if (empty(trim($attrs))) {
                $replacement = '<script @nonce>';
            } else {
                $replacement = '<script @nonce '.ltrim($attrs).'>';
            }

            $tableRows[] = [
                $relativePath,
                $lineNumber,
                'script without nonce',
                mb_strimwidth($fullTag, 0, 45, '...'),
                $dryRun ? '<comment>Missing @nonce</comment>' : '<info>Fixed -> added @nonce</info>',
            ];

            return $dryRun ? $fullTag : $replacement;
        }, $content);
    }

    /**
     * Refactor href="javascript:..."
     */
    protected function refactorJavascriptHrefs(string $content, string $relativePath, array &$tableRows, bool $dryRun): string
    {
        $pattern = '/href=["\']javascript:(?:void\(0\);?|;|)?["\']/i';

        return preg_replace_callback($pattern, function ($matches) use ($content, $relativePath, &$tableRows, $dryRun) {
            $offset = strpos($content, $matches[0]);
            $lineNumber = $offset !== false ? substr_count(substr($content, 0, $offset), "\n") + 1 : 1;
            $replacement = 'href="#"';

            $tableRows[] = [
                $relativePath,
                $lineNumber,
                'javascript: pseudo-protocol',
                mb_strimwidth($matches[0], 0, 45, '...'),
                $dryRun ? '<comment>Needs href="#" or @click.prevent</comment>' : '<info>Fixed -> href="#"</info>',
            ];

            return $dryRun ? $matches[0] : $replacement;
        }, $content);
    }
}
