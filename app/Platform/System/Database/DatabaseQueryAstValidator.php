<?php

declare(strict_types=1);

namespace App\Platform\System\Database;

use Illuminate\Support\Facades\DB;

/**
 * Validates that user-supplied SQL for EXPLAIN is strictly a single read-only SELECT or WITH ... SELECT statement,
 * and provides a rollback-enforced sandboxed EXPLAIN runner.
 */
class DatabaseQueryAstValidator
{
    /**
     * Strictly forbidden DDL/DML/system control keywords inside EXPLAIN sandbox.
     *
     * @var array<int, string>
     */
    private const FORBIDDEN_KEYWORDS = [
        'INSERT', 'UPDATE', 'DELETE', 'MERGE', 'UPSERT',
        'DROP', 'ALTER', 'TRUNCATE', 'CREATE', 'REPLACE',
        'GRANT', 'REVOKE', 'VACUUM', 'ANALYZE', 'REINDEX',
        'CLUSTER', 'REFRESH', 'COPY', 'DO', 'CALL',
        'EXECUTE', 'PREPARE', 'DEALLOCATE', 'SET', 'RESET',
        'LOCK', 'LISTEN', 'NOTIFY', 'UNLISTEN', 'LOAD',
        'CHECKPOINT', 'DISCARD', 'SECURITY', 'IMPORT',
        'BEGIN', 'COMMIT', 'ROLLBACK', 'SAVEPOINT', 'RELEASE',
        'EXPLAIN', 'INTO', 'PRAGMA', 'ATTACH', 'DETACH',
        'PG_TERMINATE_BACKEND', 'PG_CANCEL_BACKEND', 'PG_SLEEP',
        'PG_READ_FILE', 'PG_READ_BINARY_FILE', 'PG_WRITE_FILE',
        'LO_IMPORT', 'LO_EXPORT', 'LO_UNLINK', 'DBLINK', 'DBLINK_EXEC',
        'PG_EXECUTE_SERVER_PROGRAM', 'PG_STAT_RESET',
        'LOAD_FILE', 'OUTFILE', 'DUMPFILE', 'SLEEP', 'BENCHMARK',
    ];

    /**
     * Validate that SQL is strictly a single read-only SELECT or WITH ... SELECT query.
     *
     * @return array{valid: bool, error: ?string, normalized_sql: string}
     */
    public function validate(string $rawSql): array
    {
        $trimmed = trim($rawSql);
        if ($trimmed === '') {
            return [
                'valid' => false,
                'error' => 'Query SQL tidak boleh kosong.',
                'normalized_sql' => '',
            ];
        }

        if (mb_strlen($trimmed) > 20000) {
            return [
                'valid' => false,
                'error' => 'Panjang query melebihi batas aman 20.000 karakter.',
                'normalized_sql' => '',
            ];
        }

        // Remove single optional trailing semicolon
        $withoutTrailingSemi = rtrim($trimmed);
        if (str_ends_with($withoutTrailingSemi, ';')) {
            $withoutTrailingSemi = rtrim(substr($withoutTrailingSemi, 0, -1));
        }

        if ($withoutTrailingSemi === '') {
            return [
                'valid' => false,
                'error' => 'Query SQL tidak valid.',
                'normalized_sql' => '',
            ];
        }

        $strippedComments = $this->stripComments($withoutTrailingSemi);
        $strippedStrings = $this->stripSingleQuotedStrings($strippedComments);

        // Reject any remaining semicolons (blocks stacked multi-statements)
        if (str_contains($strippedStrings, ';')) {
            return [
                'valid' => false,
                'error' => 'Ditolak: multi-statement (tanda ";" di tengah query) tidak diizinkan pada sandbox EXPLAIN.',
                'normalized_sql' => '',
            ];
        }

        // Leading keyword must be SELECT or WITH (allowing optional leading parentheses)
        $cleanLeading = ltrim($strippedComments, " \t\n\r\0\x0B(");
        if (! preg_match('/^(SELECT|WITH)\b/i', $cleanLeading)) {
            return [
                'valid' => false,
                'error' => 'Ditolak: hanya statement tunggal SELECT atau WITH ... SELECT yang diperbolehkan.',
                'normalized_sql' => '',
            ];
        }

        // If WITH CTE is used, ensure a top-level SELECT follows rather than DML inside CTE
        if (preg_match('/^WITH\b/i', $cleanLeading) && ! preg_match('/\bSELECT\b/i', $strippedStrings)) {
            return [
                'valid' => false,
                'error' => 'Ditolak: klausa WITH wajib berujung pada kueri SELECT read-only.',
                'normalized_sql' => '',
            ];
        }

        // Reject dollar-quoted blocks ($$ ... $$)
        if (preg_match('/\$[a-zA-Z0-9_]*\$/', $strippedStrings)) {
            return [
                'valid' => false,
                'error' => 'Ditolak: blok dollar-quoting ($tag$) tidak diizinkan pada sandbox EXPLAIN.',
                'normalized_sql' => '',
            ];
        }

        // Reject forbidden DDL/DML/volatile/system keywords outside quoted identifiers/strings
        $identifierSafeText = preg_replace('/"(?:""|[^"])*"|`(?:``|[^`])*`/', ' "" ', $strippedStrings) ?? $strippedStrings;
        foreach (self::FORBIDDEN_KEYWORDS as $keyword) {
            if (preg_match('/\b'.preg_quote($keyword, '/').'\b/i', $identifierSafeText)) {
                return [
                    'valid' => false,
                    'error' => "Ditolak demi keamanan: kata kunci/fungsi terlarang '{$keyword}' terdeteksi.",
                    'normalized_sql' => '',
                ];
            }
        }

        return [
            'valid' => true,
            'error' => null,
            'normalized_sql' => $withoutTrailingSemi,
        ];
    }

    /**
     * Execute EXPLAIN inside a DB transaction that is ALWAYS rolled back.
     *
     * @param  callable(string): array<int, mixed>  $runner
     * @return array{ok: bool, error: ?string, sql: string, plan: array<int, mixed>}
     */
    public function runInRollbackSandbox(string $rawSql, callable $runner, ?string $connectionName = null): array
    {
        $validation = $this->validate($rawSql);
        if (! $validation['valid']) {
            return [
                'ok' => false,
                'error' => $validation['error'],
                'sql' => '',
                'plan' => [],
            ];
        }

        $connection = DB::connection($connectionName);
        $normalizedSql = $validation['normalized_sql'];

        $connection->beginTransaction();

        try {
            $plan = $runner($normalizedSql);

            return [
                'ok' => true,
                'error' => null,
                'sql' => $normalizedSql,
                'plan' => $plan,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'error' => $e->getMessage(),
                'sql' => $normalizedSql,
                'plan' => [],
            ];
        } finally {
            if ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
        }
    }

    protected function stripComments(string $sql): string
    {
        $noBlock = preg_replace('/\/\*[\s\S]*?\*\//', ' ', $sql) ?? $sql;
        $noLine = preg_replace('/(?:--|#)[^\r\n]*/', ' ', $noBlock) ?? $noBlock;

        return trim($noLine);
    }

    protected function stripSingleQuotedStrings(string $sql): string
    {
        $clean = preg_replace("/E'(?:\\\\.|''|[^'])*'/i", "''", $sql) ?? $sql;

        return preg_replace("/'(?:''|[^'])*'/", "''", $clean) ?? $clean;
    }
}
