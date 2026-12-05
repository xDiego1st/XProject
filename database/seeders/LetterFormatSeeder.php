<?php

namespace Database\Seeders;

use App\Models\LetterFormat;
use Illuminate\Database\Seeder;

class LetterFormatSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaults = [
            [
                'name' => 'Surat Keputusan (SK)',
                'code' => 'SK',
                'pattern' => '{SEQ:3}/SK/{PREFIX}/{ROMAN_MONTH}/{TAHUN}',
                'default_prefix' => 'SETDA',
                'padding_length' => 3,
                'reset_frequency' => 'yearly',
                'current_sequence' => 0,
                'last_reset_at' => now()->startOfYear(),
                'is_active' => true,
            ],
            [
                'name' => 'Surat Perintah Tugas (SPT)',
                'code' => 'SPT',
                'pattern' => '{SEQ:3}/SPT/{PREFIX}/{ROMAN_MONTH}/{TAHUN}',
                'default_prefix' => 'SETDA',
                'padding_length' => 3,
                'reset_frequency' => 'yearly',
                'current_sequence' => 0,
                'last_reset_at' => now()->startOfYear(),
                'is_active' => true,
            ],
            [
                'name' => 'Surat Keluar (SKL)',
                'code' => 'SKL',
                'pattern' => '{SEQ:3}/SKL/{PREFIX}/{ROMAN_MONTH}/{TAHUN}',
                'default_prefix' => 'SETDA',
                'padding_length' => 3,
                'reset_frequency' => 'yearly',
                'current_sequence' => 0,
                'last_reset_at' => now()->startOfYear(),
                'is_active' => true,
            ],
            [
                'name' => 'Berita Acara (BA)',
                'code' => 'BA',
                'pattern' => '{SEQ:3}/BA/{PREFIX}/{ROMAN_MONTH}/{TAHUN}',
                'default_prefix' => 'SETDA',
                'padding_length' => 3,
                'reset_frequency' => 'yearly',
                'current_sequence' => 0,
                'last_reset_at' => now()->startOfYear(),
                'is_active' => true,
            ],
        ];

        foreach ($defaults as $item) {
            // Preserve current_sequence & last_reset_at on existing records (never reset live numbering!)
            LetterFormat::firstOrCreate(['code' => $item['code']], $item);
        }
    }
}
