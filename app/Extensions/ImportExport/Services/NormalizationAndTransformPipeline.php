<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Services;

use App\Extensions\ImportExport\DTO\FieldSchema;
use App\Extensions\ImportExport\DTO\FieldSchemaRegistry;
use App\Extensions\ImportExport\Enums\FieldDataType;
use App\Extensions\ImportExport\Export\FormulaInjectionSanitizer;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

class NormalizationAndTransformPipeline
{
    /**
     * @var array<string, int>
     */
    private const MONTH_ALIASES = [
        'januari' => 1, 'jan' => 1, 'january' => 1,
        'februari' => 2, 'feb' => 2, 'pebruari' => 2, 'february' => 2,
        'maret' => 3, 'mar' => 3, 'march' => 3,
        'april' => 4, 'apr' => 4,
        'mei' => 5, 'may' => 5,
        'juni' => 6, 'jun' => 6, 'june' => 6,
        'juli' => 7, 'jul' => 7, 'july' => 7,
        'agustus' => 8, 'agu' => 8, 'agt' => 8, 'august' => 8, 'aug' => 8,
        'september' => 9, 'sep' => 9, 'sept' => 9,
        'oktober' => 10, 'okt' => 10, 'october' => 10, 'oct' => 10,
        'november' => 11, 'nov' => 11, 'nopember' => 11, 'nop' => 11,
        'desember' => 12, 'des' => 12, 'december' => 12, 'dec' => 12,
    ];

    public function __construct(
        private readonly FormulaInjectionSanitizer $sanitizer,
    ) {}

    /**
     * @param  array<string, mixed>  $rawFieldValues
     * @return array{normalized: array<string, mixed>, errors: array<string, array<int, array<string, mixed>>>}
     */
    public function normalizeRow(array $rawFieldValues, FieldSchemaRegistry $schema): array
    {
        $normalized = [];
        $errors = [];

        foreach ($rawFieldValues as $fieldKey => $rawVal) {
            $field = $schema->get($fieldKey);
            if ($field === null) {
                continue;
            }

            if ($this->sanitizer->isFormulaError($rawVal)) {
                $normalized[$fieldKey] = '';
                $errors[$fieldKey][] = [
                    'severity' => 'error',
                    'code' => 'FORMULA_ERROR',
                    'message' => "Sel pada kolom {$field->label} berisi error formula Excel ({$rawVal}).",
                    'received' => (string) $rawVal,
                    'expected' => 'Nilai valid tanpa error formula',
                    'suggestion' => 'Perbaiki rumus Excel atau isi nilainya secara langsung.',
                ];

                continue;
            }

            $clean = $this->sanitizer->sanitizeInputCell($rawVal, true);
            if (is_string($clean)) {
                $clean = preg_replace('/\s+/u', ' ', $clean) ?? $clean;
                $clean = trim($clean);
            }

            $result = $this->normalizeFieldValue($clean, $field);
            $normalized[$fieldKey] = $result['value'];

            if ($result['error'] !== null) {
                $errors[$fieldKey][] = $result['error'];
            }
        }

        return [
            'normalized' => $normalized,
            'errors' => $errors,
        ];
    }

    /**
     * @return array{value: mixed, error: ?array<string, mixed>}
     */
    public function normalizeFieldValue(mixed $value, FieldSchema $field): array
    {
        $str = is_scalar($value) ? trim((string) $value) : '';

        if ($str === '') {
            return [
                'value' => in_array($field->type, [FieldDataType::Integer, FieldDataType::Decimal, FieldDataType::Boolean], true) ? null : '',
                'error' => null,
            ];
        }

        foreach ($field->normalizers as $norm) {
            if ($norm === 'normalize_phone_e164') {
                return $this->normalizePhoneE164($str, $field);
            }
        }

        return match ($field->type) {
            FieldDataType::Phone => $this->normalizePhoneE164($str, $field),
            FieldDataType::Email => ['value' => strtolower($str), 'error' => null],
            FieldDataType::Integer => $this->normalizeInteger($str, $field),
            FieldDataType::Decimal => $this->normalizeDecimal($str, $field),
            FieldDataType::Boolean => $this->normalizeBoolean($str, $field),
            FieldDataType::Date => $this->normalizeDate($str, $field),
            FieldDataType::Enum => $this->normalizeEnum($str, $field),
            FieldDataType::Identifier => ['value' => ltrim($str, "'"), 'error' => null],
            FieldDataType::Secret => ['value' => $str, 'error' => null],
            default => ['value' => $str, 'error' => null],
        };
    }

    /**
     * Normalizes local/international phone numbers to E.164 (+<country><number>).
     *
     * @return array{value: string, error: ?array<string, mixed>}
     */
    public function normalizePhoneE164(string $phone, ?FieldSchema $field = null): array
    {
        $clean = trim(ltrim($phone, "'"));
        $hadPlus = str_starts_with($clean, '+');
        $digits = preg_replace('/[^0-9]/', '', $clean) ?? '';

        if ($digits === '') {
            return ['value' => '', 'error' => null];
        }

        if ($hadPlus) {
            $normalized = '+'.$digits;
        } elseif (str_starts_with($digits, '0')) {
            $normalized = '+62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '62')) {
            $normalized = '+'.$digits;
        } else {
            $normalized = '+62'.$digits;
        }

        $digitCount = strlen(substr($normalized, 1));
        if ($digitCount < 8 || $digitCount > 15) {
            return [
                'value' => $normalized,
                'error' => [
                    'severity' => 'error',
                    'code' => 'PHONE_INVALID_E164',
                    'message' => ($field?->label ?? 'Telepon (E.164)')." '{$phone}' tidak valid (harus 8–15 digit E.164).",
                    'received' => $phone,
                    'expected' => 'Format E.164 (mis. +6281234567890 atau 081234567890)',
                    'suggestion' => 'Periksa panjang dan kode negara nomor telepon.',
                ],
            ];
        }

        return ['value' => $normalized, 'error' => null];
    }

    /**
     * @return array{value: ?int, error: ?array<string, mixed>}
     */
    private function normalizeInteger(string $raw, FieldSchema $field): array
    {
        $clean = str_replace(' ', '', trim($raw));
        if (preg_match('/^-?\d{1,3}(?:\.\d{3})+$/', $clean)) {
            $clean = str_replace('.', '', $clean);
        } elseif (preg_match('/^-?\d{1,3}(?:,\d{3})+$/', $clean)) {
            $clean = str_replace(',', '', $clean);
        }

        if (! preg_match('/^-?\d+$/', $clean)) {
            return [
                'value' => null,
                'error' => [
                    'severity' => 'error',
                    'code' => 'INVALID_INTEGER',
                    'message' => "{$field->label} harus berupa bilangan bulat yang valid.",
                    'received' => $raw,
                    'expected' => 'Bilangan bulat (mis. 50)',
                    'suggestion' => 'Hapus huruf atau simbol non-angka.',
                ],
            ];
        }

        return ['value' => (int) $clean, 'error' => null];
    }

    /**
     * @return array{value: ?float, error: ?array<string, mixed>}
     */
    private function normalizeDecimal(string $raw, FieldSchema $field): array
    {
        $clean = str_replace(' ', '', trim($raw));

        if (str_contains($clean, ',') && str_contains($clean, '.')) {
            if (strrpos($clean, ',') > strrpos($clean, '.')) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } elseif (str_contains($clean, ',')) {
            $clean = str_replace(',', '.', $clean);
        }

        if (! is_numeric($clean)) {
            return [
                'value' => null,
                'error' => [
                    'severity' => 'error',
                    'code' => 'INVALID_DECIMAL',
                    'message' => "{$field->label} harus berupa angka desimal yang valid.",
                    'received' => $raw,
                    'expected' => 'Angka numerik',
                    'suggestion' => 'Gunakan angka tanpa teks tambahan.',
                ],
            ];
        }

        return ['value' => (float) $clean, 'error' => null];
    }

    /**
     * @return array{value: ?bool, error: ?array<string, mixed>}
     */
    private function normalizeBoolean(string $raw, FieldSchema $field): array
    {
        $lower = strtolower(trim($raw));
        if (in_array($lower, ['ya', 'y', 'yes', 'true', '1', 'aktif', 'active', 'sudah', 'on'], true)) {
            return ['value' => true, 'error' => null];
        }
        if (in_array($lower, ['tidak', 'tdk', 't', 'no', 'n', 'false', '0', 'nonaktif', 'non-aktif', 'inactive', 'belum', 'off'], true)) {
            return ['value' => false, 'error' => null];
        }

        return [
            'value' => null,
            'error' => [
                'severity' => 'error',
                'code' => 'INVALID_BOOLEAN',
                'message' => "Nilai status {$field->label} '{$raw}' tidak dikenali.",
                'received' => $raw,
                'expected' => 'Aktif / Nonaktif / Ya / Tidak / 1 / 0',
                'suggestion' => 'Gunakan Ya/Aktif atau Tidak/Nonaktif.',
            ],
        ];
    }

    /**
     * @return array{value: ?string, error: ?array<string, mixed>}
     */
    public function normalizeDate(string $raw, ?FieldSchema $field = null): array
    {
        $str = trim($raw);

        if (is_numeric($str) && (float) $str > 20000 && (float) $str < 80000) {
            try {
                return ['value' => ExcelDate::excelToDateTimeObject((float) $str)->format('Y-m-d'), 'error' => null];
            } catch (Throwable) {
                // fall through
            }
        }

        if (preg_match('/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/', $str, $m)) {
            $y = (int) $m[1];
            $mo = (int) $m[2];
            $d = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return ['value' => sprintf('%04d-%02d-%02d', $y, $mo, $d), 'error' => null];
            }

            return $this->invalidDateError($raw, $field);
        }

        if (preg_match('/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{4})$/', $str, $m)) {
            $d = (int) $m[1];
            $mo = (int) $m[2];
            $y = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return ['value' => sprintf('%04d-%02d-%02d', $y, $mo, $d), 'error' => null];
            }

            return $this->invalidDateError($raw, $field);
        }

        if (preg_match('/^(\d{1,2})\s+([a-zA-Z]+)\s+(\d{4})$/u', $str, $m)) {
            $d = (int) $m[1];
            $monthKey = strtolower($m[2]);
            $y = (int) $m[3];
            $mo = self::MONTH_ALIASES[$monthKey] ?? null;
            if ($mo !== null && checkdate($mo, $d, $y)) {
                return ['value' => sprintf('%04d-%02d-%02d', $y, $mo, $d), 'error' => null];
            }

            return $this->invalidDateError($raw, $field);
        }

        try {
            $dt = Carbon::parse($str);

            return ['value' => $dt->format('Y-m-d'), 'error' => null];
        } catch (Throwable) {
            return $this->invalidDateError($raw, $field);
        }
    }

    /**
     * @return array{value: ?string, error: array<string, mixed>}
     */
    private function invalidDateError(string $raw, ?FieldSchema $field): array
    {
        return [
            'value' => null,
            'error' => [
                'severity' => 'error',
                'code' => 'INVALID_DATE',
                'message' => 'Format tanggal pada '.($field?->label ?? 'Tanggal')." ('{$raw}') tidak valid.",
                'received' => $raw,
                'expected' => 'DD/MM/YYYY, YYYY-MM-DD, atau "17 Agustus 2025"',
                'suggestion' => 'Periksa tanggal kalender yang valid.',
            ],
        ];
    }

    /**
     * @return array{value: string, error: ?array<string, mixed>}
     */
    private function normalizeEnum(string $raw, FieldSchema $field): array
    {
        $key = strtolower(trim($raw));
        if ($field->enumMap === []) {
            return ['value' => $raw, 'error' => null];
        }

        if (isset($field->enumMap[$key])) {
            return ['value' => $field->enumMap[$key], 'error' => null];
        }

        foreach ($field->enumMap as $k => $v) {
            if (strtolower($k) === $key || strtolower($v) === $key) {
                return ['value' => $v, 'error' => null];
            }
        }

        return [
            'value' => $raw,
            'error' => [
                'severity' => 'error',
                'code' => 'INVALID_ENUM',
                'message' => "Nilai '{$raw}' tidak termasuk pilihan valid untuk {$field->label}.",
                'received' => $raw,
                'expected' => implode(', ', array_unique(array_values($field->enumMap))),
                'suggestion' => 'Pilih salah satu nilai yang diperbolehkan.',
            ],
        ];
    }
}
