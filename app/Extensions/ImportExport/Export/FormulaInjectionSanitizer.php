<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Export;

class FormulaInjectionSanitizer
{
    /**
     * @var array<int, string>
     */
    private const FORMULA_ERRORS = [
        '#REF!',
        '#NAME?',
        '#VALUE!',
        '#N/A',
        '#DIV/0!',
        '#NUM!',
        '#NULL!',
        '#ERROR!',
    ];

    /**
     * @var array<int, string>
     */
    private const FORMULA_TRIGGERS = ['=', '+', '-', '@', "\t", "\r"];

    public function sanitizeInputCell(mixed $value, bool $stripLeadingEqualsAsBlank = true): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        // Remove UTF-8 BOM, zero-width spaces, NBSP
        $cleaned = preg_replace('/[\x{FEFF}\x{200B}-\x{200D}]/u', '', $value) ?? $value;
        $cleaned = str_replace("\u{00A0}", ' ', $cleaned);
        $trimmed = trim($cleaned);

        if ($stripLeadingEqualsAsBlank && str_starts_with($trimmed, '=')) {
            return '';
        }

        return $trimmed;
    }

    public function isFormulaError(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        return in_array(strtoupper(trim($value)), self::FORMULA_ERRORS, true);
    }

    public function escapeForSpreadsheetExport(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        $str = (string) $value;
        if ($str === '') {
            return '';
        }

        // Strip illegal ASCII/XML 1.0 control characters (preserving \t, \n, \r) before formula prefix detection
        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $str) === 1) {
            $str = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $str) ?? '';
            if ($str === '') {
                return '';
            }
        }

        $firstChar = $str[0];
        if (in_array($firstChar, self::FORMULA_TRIGGERS, true)) {
            return "'".$str;
        }

        if (preg_match('/^[ \x{00A0}\n]+[=+\-@\t\r]/u', $str) === 1) {
            return "'".$str;
        }

        return $str;
    }
}
