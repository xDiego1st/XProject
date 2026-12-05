<?php

namespace Database\Seeders;

use App\Models\WebSettings;
use Illuminate\Database\Seeder;

class WebSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            // Navigation / Social Links
            ['key' => 'Facebook', 'group' => 'navigation', 'value' => '-', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'Twitter', 'group' => 'navigation', 'value' => '-', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'Instagram', 'group' => 'navigation', 'value' => '-', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'LinkedIn', 'group' => 'navigation', 'value' => '-', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'Youtube', 'group' => 'navigation', 'value' => '-', 'value_type' => 'string', 'is_public_safe' => true],

            // System
            ['key' => 'Maintenance', 'group' => 'system', 'value' => '0', 'value_type' => 'boolean', 'is_public_safe' => false],
            ['key' => 'preloader_status', 'group' => 'system', 'value' => '1', 'value_type' => 'boolean', 'is_public_safe' => true],
            ['key' => 'preloader_text', 'group' => 'system', 'value' => config('platform.name', 'ProjectStarter'), 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'preloader_subtext', 'group' => 'system', 'value' => config('platform.tagline', 'Enterprise Application Platform Foundation'), 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'theme_skin', 'group' => 'branding', 'value' => 'blue', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'app_logo', 'group' => 'branding', 'value' => 'assets/images/logo-default.svg', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'app_icon', 'group' => 'branding', 'value' => 'assets/images/logo-default.svg', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'public_logo', 'group' => 'branding', 'value' => 'assets/images/logo-default.svg', 'value_type' => 'string', 'is_public_safe' => true],

            // Contact
            ['key' => 'Email', 'group' => 'contact', 'value' => '-', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'Phone', 'group' => 'contact', 'value' => '6281234567890', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'phone_number', 'group' => 'contact', 'value' => '6281234567890', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'phone_number_name', 'group' => 'contact', 'value' => 'Pusat Bantuan & Layanan', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'telephone', 'group' => 'contact', 'value' => '6281234567890', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'whatsapp', 'group' => 'contact', 'value' => '6281234567890', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'whatsapp_name', 'group' => 'contact', 'value' => 'WhatsApp Layanan Resmi', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'address', 'group' => 'contact', 'value' => 'Jl. Jenderal Sudirman No. 1, Kompleks Perkantoran Pemerintah', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'Address', 'group' => 'contact', 'value' => 'Jl. Jenderal Sudirman No. 1, Kompleks Perkantoran Pemerintah', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'postal_code', 'group' => 'contact', 'value' => '10110', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'city', 'group' => 'contact', 'value' => 'Jakarta Pusat', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'province', 'group' => 'contact', 'value' => 'DKI Jakarta', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'latitude', 'group' => 'contact', 'value' => '-6.2088', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'longitude', 'group' => 'contact', 'value' => '106.8456', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'embed_maps', 'group' => 'contact', 'value' => 'https://www.google.com/maps/embed', 'value_type' => 'string', 'is_public_safe' => true],

            // Branding & Identity
            ['key' => 'Site Copyright', 'group' => 'branding', 'value' => 'Project Starter — Sistem Informasi & Layanan Terpadu', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'Site Name', 'group' => 'branding', 'value' => 'Project Starter', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'app_name_short', 'group' => 'branding', 'value' => config('platform.name', 'ProjectStarter'), 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'app_tagline', 'group' => 'branding', 'value' => config('platform.tagline', 'Enterprise Application Platform Foundation'), 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'Logo', 'group' => 'branding', 'value' => '-', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'app_description', 'group' => 'branding', 'value' => 'Project Starter adalah platform digital modern berbasis Laravel dan Livewire untuk pengelolaan layanan, formulir dinamis, dan administrasi terpadu.', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'dashboard_title', 'group' => 'branding', 'value' => 'Project Starter — Dashboard Administrasi Sistem', 'value_type' => 'string', 'is_public_safe' => false],
            ['key' => 'dashboard_subtitle', 'group' => 'branding', 'value' => 'Pusat Manajemen Layanan & Administrasi Terpadu', 'value_type' => 'string', 'is_public_safe' => false],
            ['key' => 'welcome_message_USER', 'group' => 'system', 'value' => 'Selamat datang di Portal Layanan Terpadu! Akses berbagai layanan dan administrasi Anda dengan mudah dan cepat.', 'value_type' => 'string', 'is_public_safe' => false],
            ['key' => 'welcome_message_ADMIN', 'group' => 'system', 'value' => 'Pantau dan kelola data permohonan layanan serta operasional sistem secara real-time.', 'value_type' => 'string', 'is_public_safe' => false],
            ['key' => 'welcome_message_SUPER-ADMIN', 'group' => 'system', 'value' => 'Pusat kendali penuh arsitektur sistem, konfigurasi IAM, keamanan, dan tata kelola platform.', 'value_type' => 'string', 'is_public_safe' => false],

            // Legal
            ['key' => 'terms_and_condition', 'group' => 'legal', 'value' => '<p>Selamat datang di Aplikasi kami. Dengan menggunakan aplikasi ini, Anda setuju untuk mematuhi syarat dan ketentuan penggunaan yang berlaku.</p><h4>1. Penggunaan Aplikasi</h4><p>Anda setuju untuk menggunakan aplikasi ini secara sah dan bertanggung jawab.</p><h4>2. Privasi Data</h4><p>Data yang Anda berikan akan dikelola sesuai dengan Kebijakan Privasi kami.</p>', 'value_type' => 'string', 'is_public_safe' => true],
            ['key' => 'privacy_policy', 'group' => 'legal', 'value' => '<p>Kebijakan Privasi ini menjelaskan bagaimana kami mengumpulkan, menggunakan, dan melindungi informasi pribadi Anda.</p><h4>1. Pengumpulan Informasi</h4><p>Kami mengumpulkan informasi yang diperlukan untuk layanan dan keamanan sistem.</p><h4>2. Perlindungan Informasi</h4><p>Kami menerapkan kontrol akses dan enkripsi untuk menjaga keamanan data Anda.</p>', 'value_type' => 'string', 'is_public_safe' => true],
        ];

        $hasLegacy = WebSettings::repository()->hasLegacyColumns();

        foreach ($data as $item) {
            $exists = WebSettings::query()
                ->where('key', $item['key'])
                ->when($hasLegacy, static fn ($query) => $query->orWhere('name', $item['key']))
                ->exists();

            if (! $exists) {
                WebSettings::set(
                    $item['key'],
                    $item['value'],
                    $item['value_type'],
                    $item['group'],
                    $item['is_public_safe']
                );
            }
        }
    }
}
