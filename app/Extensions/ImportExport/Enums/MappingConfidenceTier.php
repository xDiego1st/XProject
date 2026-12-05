<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Enums;

enum MappingConfidenceTier: string
{
    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';
    case Unmapped = 'unmapped';

    public static function fromScore(int $score, bool $mapped = true): self
    {
        if (! $mapped || $score <= 0) {
            return self::Unmapped;
        }

        if ($score >= 90) {
            return self::High;
        }

        if ($score >= 70) {
            return self::Medium;
        }

        return self::Low;
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::High => 'emerald',
            self::Medium => 'amber',
            self::Low => 'rose',
            self::Unmapped => 'soft',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::High => 'Keyakinan Tinggi',
            self::Medium => 'Perlu Konfirmasi',
            self::Low => 'Rekomendasi Lemah',
            self::Unmapped => 'Belum Dipetakan',
        };
    }
}
