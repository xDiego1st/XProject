<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Enums;

enum ImportJobStatus: string
{
    case Draft = 'draft';
    case Uploaded = 'uploaded';
    case Configured = 'configured';
    case Mapped = 'mapped';
    case Reconciling = 'reconciling';
    case Validating = 'validating';
    case Ready = 'ready';
    case Queued = 'queued';
    case Executing = 'executing';
    case PausedSlice = 'paused_slice';
    case Completed = 'completed';
    case CompletedWithErrors = 'completed_with_errors';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Uploaded => 'Berkas Diunggah',
            self::Configured => 'Struktur Terdeteksi',
            self::Mapped => 'Kolom Dipetakan',
            self::Reconciling => 'Rekonsiliasi Referensi',
            self::Validating => 'Memvalidasi Data',
            self::Ready => 'Siap Dieksekusi',
            self::Queued => 'Dalam Antrean',
            self::Executing => 'Sedang Diproses',
            self::PausedSlice => 'Melanjutkan Tahap',
            self::Completed => 'Selesai',
            self::CompletedWithErrors => 'Selesai dengan Catatan',
            self::Failed => 'Gagal',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [
            self::Completed,
            self::CompletedWithErrors,
            self::Failed,
            self::Cancelled,
        ], true);
    }

    public function isDraft(): bool
    {
        return in_array($this, [
            self::Draft,
            self::Uploaded,
            self::Configured,
            self::Mapped,
            self::Reconciling,
            self::Validating,
            self::Ready,
        ], true);
    }
}
