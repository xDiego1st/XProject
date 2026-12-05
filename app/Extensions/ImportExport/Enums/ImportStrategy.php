<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Enums;

enum ImportStrategy: string
{
    case InsertOnly = 'insert_only';
    case UpdateOnly = 'update_only';
    case Upsert = 'upsert';
    case SkipDuplicate = 'skip_duplicate';
    case RejectDuplicate = 'reject_duplicate';
    case SelectiveMerge = 'selective_merge';

    public function label(): string
    {
        return match ($this) {
            self::Upsert => 'Tambah Baru & Perbarui (Upsert)',
            self::InsertOnly => 'Hanya Tambah Baru (Insert Only)',
            self::UpdateOnly => 'Hanya Perbarui Data Eksisting (Update Only)',
            self::SkipDuplicate => 'Lewati Data Duplikat (Skip Duplicate)',
            self::RejectDuplicate => 'Tolak Data Duplikat (Reject Duplicate)',
            self::SelectiveMerge => 'Gabung Parsial Kolom Kosong (Selective Merge)',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Upsert => 'Tambahkan data baru dan perbarui kolom yang dipetakan pada data yang sudah ada secara aman (tanpa menimpa kolom tidak dipetakan atau password).',
            self::InsertOnly => 'Hanya memasukkan data baru. Baris yang sudah terdaftar di database akan dilewati.',
            self::UpdateOnly => 'Hanya memperbarui data yang sudah ada di database. Baris baru akan dilewati.',
            self::SkipDuplicate => 'Tambahkan data baru dan lewati otomatis semua baris yang terdeteksi duplikat di file maupun database.',
            self::RejectDuplicate => 'Tandai seluruh baris yang duplikat dengan database sebagai error sehingga harus ditinjau ulang.',
            self::SelectiveMerge => 'Tambahkan data baru; untuk data eksisting, hanya isi kolom yang saat ini masih kosong di database.',
        };
    }
}
