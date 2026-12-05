<?php

declare(strict_types=1);

namespace App\Services\LetterFormat;

use App\Models\LetterFormat;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class LetterNumberService
{
    /**
     * Generate an official letter number with atomic lockForUpdate() sequence increment,
     * or compile a non-mutating preview when $increment is false.
     */
    public function generate(
        string $code,
        ?DateTimeInterface $date = null,
        bool $increment = true
    ): string {
        $cDate = $date ? Carbon::parse($date) : Carbon::now();
        $normalizedCode = strtoupper(trim($code));

        if (! $increment) {
            return $this->generateNonMutatingPreview($normalizedCode, $cDate);
        }

        return DB::transaction(function () use ($normalizedCode, $cDate): string {
            $format = LetterFormat::query()
                ->where('code', $normalizedCode)
                ->lockForUpdate()
                ->first();

            if (! $format) {
                $format = $this->initializeFormatSafely($normalizedCode, $cDate);
            }

            if (! $format->is_active) {
                throw new RuntimeException("Format penomoran surat '{$normalizedCode}' sedang tidak aktif.");
            }

            $this->checkAndResetSequence($format, $cDate);

            $seq = (int) $format->current_sequence + 1;
            $format->current_sequence = $seq;
            $format->save();

            return $this->compilePattern($format, $seq, $cDate);
        });
    }

    /**
     * Preview compiled pattern without mutating database state.
     */
    public function preview(
        string $pattern,
        string $prefix = 'INSTANSI',
        int $sequence = 1,
        ?DateTimeInterface $date = null,
        string $code = 'DOC',
        int $paddingLength = 3
    ): string {
        $dummy = new LetterFormat([
            'code' => strtoupper(trim($code)) ?: 'DOC',
            'pattern' => $pattern,
            'default_prefix' => $prefix,
            'padding_length' => max(1, min(8, $paddingLength)),
        ]);

        return $this->compilePattern($dummy, max(1, $sequence), $date);
    }

    /**
     * Compile pattern with tokens.
     */
    public function compilePattern(
        LetterFormat $format,
        int $seq,
        ?DateTimeInterface $date = null
    ): string {
        $cDate = $date ? Carbon::parse($date) : Carbon::now();
        $pattern = (string) $format->pattern;
        $docCode = strtoupper((string) ($format->code ?: 'DOC'));
        $prefix = (string) ($format->default_prefix ?: 'INSTANSI');

        if (! str_contains($pattern, '{')) {
            $pattern = (string) preg_replace('/^1\//', '{SEQ}/', $pattern);
            $pattern = str_ireplace('/BULAN/', '/{BULAN}/', $pattern);
            $pattern = (string) preg_replace('/\/TAHUN$/i', '/{TAHUN}', $pattern);
        }

        $pattern = (string) preg_replace_callback('/\{(?:SEQ|NOMOR(?:_URUT)?|NO)(?::(\d+))?\}/i', function (array $matches) use ($seq, $format): string {
            if (isset($matches[1]) && is_numeric($matches[1])) {
                return str_pad((string) $seq, (int) $matches[1], '0', STR_PAD_LEFT);
            }

            $padLen = (int) ($format->padding_length ?? 3);

            return $padLen > 1 ? str_pad((string) $seq, $padLen, '0', STR_PAD_LEFT) : (string) $seq;
        }, $pattern);

        $pattern = (string) preg_replace_callback('/\{RANDOM(?::(\d+))?\}/i', function (array $matches): string {
            $len = isset($matches[1]) && is_numeric($matches[1]) ? max(1, min(16, (int) $matches[1])) : 4;

            return strtoupper(Str::random($len));
        }, $pattern);

        $romanMonth = self::toRomanMonth($cDate->month);

        $replacements = [
            '{PREFIX}' => $prefix,
            '{DOC}' => $docCode,
            '{JENIS_DOKUMEN}' => $docCode,
            '{ROMAN_MONTH}' => $romanMonth,
            '{BULAN}' => $romanMonth,
            '{BULAN_ROMAWI}' => $romanMonth,
            '{MONTH}' => $cDate->format('m'),
            '{BULAN_ANGKA}' => $cDate->format('m'),
            '{MM}' => $cDate->format('m'),
            '{YEAR}' => $cDate->format('Y'),
            '{TAHUN}' => $cDate->format('Y'),
            '{YYYY}' => $cDate->format('Y'),
            '{YY}' => $cDate->format('y'),
            '{DAY}' => $cDate->format('d'),
            '{HARI}' => $cDate->format('d'),
            '{DD}' => $cDate->format('d'),
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $pattern);
    }

    /**
     * Convert integer month (1-12) to Roman numeral.
     */
    public static function toRomanMonth(int $month): string
    {
        $map = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];

        return $map[$month] ?? 'I';
    }

    /**
     * Generate a read-only preview for a given format code without any DB writes.
     */
    protected function generateNonMutatingPreview(string $normalizedCode, Carbon $cDate): string
    {
        $format = LetterFormat::query()
            ->where('code', $normalizedCode)
            ->first();

        if (! $format) {
            $format = $this->makeDefaultFormat($normalizedCode, $cDate);

            return $this->compilePattern($format, 1, $cDate);
        }

        if (! $format->is_active) {
            throw new RuntimeException("Format penomoran surat '{$normalizedCode}' sedang tidak aktif.");
        }

        $baseSequence = $this->shouldResetSequence($format, $cDate)
            ? 0
            : (int) $format->current_sequence;

        return $this->compilePattern($format, $baseSequence + 1, $cDate);
    }

    /**
     * Initialize a missing LetterFormat inside a savepoint and recover safely from concurrent unique constraint races.
     */
    protected function initializeFormatSafely(string $normalizedCode, Carbon $cDate): LetterFormat
    {
        try {
            return DB::transaction(function () use ($normalizedCode, $cDate): LetterFormat {
                return LetterFormat::create([
                    'name' => "Format {$normalizedCode}",
                    'code' => $normalizedCode,
                    'pattern' => "{SEQ:3}/{$normalizedCode}/{PREFIX}/{ROMAN_MONTH}/{TAHUN}",
                    'default_prefix' => 'INSTANSI',
                    'padding_length' => 3,
                    'reset_frequency' => 'yearly',
                    'current_sequence' => 0,
                    'last_reset_at' => $cDate->toDateString(),
                    'is_active' => true,
                ]);
            });
        } catch (QueryException $e) {
            $existing = LetterFormat::query()
                ->where('code', $normalizedCode)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $existing;
            }

            throw $e;
        }
    }

    protected function makeDefaultFormat(string $normalizedCode, Carbon $cDate): LetterFormat
    {
        return new LetterFormat([
            'name' => "Format {$normalizedCode}",
            'code' => $normalizedCode,
            'pattern' => "{SEQ:3}/{$normalizedCode}/{PREFIX}/{ROMAN_MONTH}/{TAHUN}",
            'default_prefix' => 'INSTANSI',
            'padding_length' => 3,
            'reset_frequency' => 'yearly',
            'current_sequence' => 0,
            'last_reset_at' => $cDate->toDateString(),
            'is_active' => true,
        ]);
    }

    /**
     * Determine whether the sequence should reset for the target date.
     */
    protected function shouldResetSequence(LetterFormat $format, Carbon $currentDate): bool
    {
        $freq = strtolower((string) ($format->reset_frequency ?? 'yearly'));
        if ($freq === 'never' || ! $format->last_reset_at) {
            return false;
        }

        $lastReset = Carbon::parse($format->last_reset_at);

        return match ($freq) {
            'daily' => $currentDate->toDateString() !== $lastReset->toDateString(),
            'monthly' => ($currentDate->year !== $lastReset->year) || ($currentDate->month !== $lastReset->month),
            'yearly' => $currentDate->year !== $lastReset->year,
            default => false,
        };
    }

    /**
     * Check if sequence reset is required by reset_frequency and persist within active lock.
     */
    protected function checkAndResetSequence(LetterFormat $format, Carbon $currentDate): void
    {
        $freq = strtolower((string) ($format->reset_frequency ?? 'yearly'));
        if ($freq === 'never' || ! $format->last_reset_at) {
            if (! $format->last_reset_at) {
                $format->last_reset_at = $currentDate->toDateString();
                $format->save();
            }

            return;
        }

        if ($this->shouldResetSequence($format, $currentDate)) {
            $format->current_sequence = 0;
            $format->last_reset_at = $currentDate->toDateString();
            $format->save();
        }
    }
}
