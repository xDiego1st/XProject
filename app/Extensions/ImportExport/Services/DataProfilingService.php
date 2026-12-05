<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Services;

use App\Extensions\ImportExport\DTO\ColumnProfile;
use App\Extensions\ImportExport\Export\FormulaInjectionSanitizer;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class DataProfilingService
{
    public function __construct(
        private readonly HeaderDetectionEngine $headerEngine,
        private readonly FormulaInjectionSanitizer $sanitizer,
    ) {}

    /**
     * @param  array<string, string>  $headers
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, string>  $hiddenColumns
     * @param  array<string, bool>  $formulaColumns
     * @param  array<string, bool>  $formulaErrorColumns
     * @return array<string, ColumnProfile>
     */
    public function profileColumns(
        array $headers,
        array $rows,
        int $headerRow,
        array $hiddenColumns = [],
        array $formulaColumns = [],
        array $formulaErrorColumns = []
    ): array {
        $maxSample = 200;
        $dataRows = [];
        foreach ($rows as $rowNum => $cells) {
            if ($rowNum <= $headerRow) {
                continue;
            }
            $dataRows[] = $cells;
            if (count($dataRows) >= $maxSample) {
                break;
            }
        }

        $totalSampled = count($dataRows);
        $profiles = [];

        foreach ($headers as $colLetter => $rawHeader) {
            $colIndex = Coordinate::columnIndexFromString($colLetter);
            $values = [];
            $distinctMap = [];
            $hasLeadingZero = false;
            $hasSciNotation = false;
            $hasFormulaErr = ! empty($formulaErrorColumns[$colLetter]);

            foreach ($dataRows as $rCells) {
                $raw = $rCells[$colLetter] ?? '';
                $str = trim((string) $raw);
                if ($str === '') {
                    continue;
                }

                if ($this->sanitizer->isFormulaError($str)) {
                    $hasFormulaErr = true;
                }

                if (preg_match('/^0\d+$/', $str)) {
                    $hasLeadingZero = true;
                }

                if (preg_match('/^\d+[.,]\d+[eE]\+\d+$/', $str)) {
                    $hasSciNotation = true;
                }

                $values[] = $str;
                $distinctMap[$str] = true;
            }

            $nonNullCount = count($values);
            $emptyRate = $totalSampled > 0 ? round(($totalSampled - $nonNullCount) / $totalSampled, 3) : 1.0;
            $uniqueRate = $nonNullCount > 0 ? round(count($distinctMap) / $nonNullCount, 3) : 0.0;
            $isSequential = $this->detectSequentialNumbering($values);
            $inferredType = $this->inferColumnType($values);

            $sampleValues = array_slice(array_keys($distinctMap), 0, 5);
            $normHeader = $this->headerEngine->normalizeHeaderText($rawHeader);

            if (str_contains($normHeader, 'password') || str_contains($normHeader, 'sandi') || str_contains($normHeader, 'secret') || str_contains($normHeader, 'token')) {
                $sampleValues = array_map(static fn (): string => '••••••••', $sampleValues);
            }

            $profiles[$colLetter] = new ColumnProfile(
                columnIndex: $colIndex,
                columnLetter: $colLetter,
                rawHeader: $rawHeader,
                normalizedHeader: $normHeader,
                nonNullCount: $nonNullCount,
                totalSampled: $totalSampled,
                emptyRate: $emptyRate,
                uniqueRate: $uniqueRate,
                inferredType: $inferredType,
                hasLeadingZero: $hasLeadingZero,
                hasScientificNotationWarning: $hasSciNotation,
                hasFormulaCells: ! empty($formulaColumns[$colLetter]),
                hasFormulaErrors: $hasFormulaErr,
                isHiddenColumn: in_array($colLetter, $hiddenColumns, true),
                isSequentialNumber: $isSequential,
                sampleValues: $sampleValues,
            );
        }

        return $profiles;
    }

    /**
     * @param  array<int, string>  $values
     */
    private function inferColumnType(array $values): string
    {
        $n = count($values);
        if ($n === 0) {
            return 'text';
        }

        $counts = [
            'email' => 0,
            'phone_e164' => 0,
            'boolean' => 0,
            'date' => 0,
            'integer' => 0,
            'decimal' => 0,
        ];

        foreach ($values as $v) {
            $clean = trim($v);
            $digits = preg_replace('/[^0-9]/', '', $clean) ?? '';

            if (filter_var($clean, FILTER_VALIDATE_EMAIL) !== false) {
                $counts['email']++;

                continue;
            }

            if (preg_match('/^\+?[1-9]\d{7,14}$/', $digits !== '' && str_starts_with($clean, '+') ? '+'.$digits : '')
                || preg_match('/^(?:\+?62|0)8\d{7,12}$/', $digits)) {
                $counts['phone_e164']++;

                continue;
            }

            if (in_array(strtolower($clean), ['ya', 'tidak', 'yes', 'no', 'true', 'false', 'aktif', 'nonaktif', 'active', 'inactive'], true)) {
                $counts['boolean']++;

                continue;
            }

            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $clean)
                || preg_match('/^\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4}$/', $clean)
                || preg_match('/^\d{1,2}\s+(jan|feb|mar|apr|mei|may|jun|jul|agu|agt|aug|sep|okt|oct|nov|des|dec)/i', $clean)) {
                $counts['date']++;

                continue;
            }

            if (preg_match('/^-?\d+$/', $clean)) {
                $counts['integer']++;

                continue;
            }

            if (preg_match('/^-?\d+[.,]\d+$/', $clean)) {
                $counts['decimal']++;
            }
        }

        $threshold = max(1, (int) ceil($n * 0.70));

        if ($counts['email'] >= $threshold) {
            return 'email';
        }
        if ($counts['phone_e164'] >= $threshold) {
            return 'phone_e164';
        }
        if ($counts['date'] >= $threshold) {
            return 'date';
        }
        if ($counts['boolean'] >= $threshold) {
            return 'boolean';
        }
        if ($counts['integer'] >= $threshold) {
            return 'integer';
        }
        if ($counts['decimal'] >= $threshold) {
            return 'decimal';
        }

        return 'text';
    }

    /**
     * @param  array<int, string>  $values
     */
    private function detectSequentialNumbering(array $values): bool
    {
        if (count($values) < 2) {
            return false;
        }

        $sample = array_slice($values, 0, 10);
        $expected = 1;
        foreach ($sample as $v) {
            if (! preg_match('/^\d+$/', $v)) {
                return false;
            }
            if ((int) $v !== $expected) {
                return false;
            }
            $expected++;
        }

        return true;
    }
}
