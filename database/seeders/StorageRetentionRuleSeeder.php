<?php

namespace Database\Seeders;

use App\Models\StorageRetentionRule;
use Illuminate\Database\Seeder;

class StorageRetentionRuleSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            ['key' => 'retention_days', 'value' => '14', 'description' => 'Masa retensi berkas di brankas karantina sebelum dihapus permanen (hari)'],
            ['key' => 'warning_threshold', 'value' => '80', 'description' => 'Ambang batas waspada kapasitas disk server (%)'],
            ['key' => 'critical_threshold', 'value' => '90', 'description' => 'Ambang batas kritis kapasitas disk server (%)'],
            ['key' => 'auto_purge_enabled', 'value' => '1', 'description' => 'Otomatis hapus berkas karantina yang kedaluwarsa'],
            ['key' => 'deduplication_min_size', 'value' => '51200', 'description' => 'Ukuran minimum berkas untuk deteksi duplikasi (bytes, default 50KB)'],
        ];

        foreach ($rules as $rule) {
            StorageRetentionRule::updateOrCreate(['key' => $rule['key']], $rule);
        }
    }
}
