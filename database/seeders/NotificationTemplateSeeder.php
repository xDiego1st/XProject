<?php

namespace Database\Seeders;

use App\Models\NotificationTemplate;
use Illuminate\Database\Seeder;

class NotificationTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'key' => 'auth.otp_reset',
                'name' => 'OTP Reset Kata Sandi',
                'category' => 'security',
                'trigger_event' => 'auth.password_reset_otp_requested',
                'channels' => ['email', 'whatsapp'],
                'in_app_title' => null,
                'in_app_body' => null,
                'in_app_url' => null,
                'email_subject' => 'Kode Verifikasi Keamanan Akun — {{app_name}}',
                'email_body' => "Halo {{user_name}},\n\nKode OTP verifikasi Anda adalah: {{otp_code}}.\nKode ini berlaku selama {{ttl_minutes}} menit. Jangan bagikan kode ini kepada siapa pun.",
                'wa_body' => "*{{app_name}} — Verifikasi Keamanan*\nHalo {{user_name}}, kode OTP Anda: *{{otp_code}}* (berlaku {{ttl_minutes}} menit). Jangan bagikan kode ini kepada pihak lain.",
                'available_placeholders' => ['app_name', 'user_name', 'otp_code', 'ttl_minutes'],
                'is_system' => true,
                'is_active' => true,
            ],
            [
                'key' => 'auth.welcome_account',
                'name' => 'Selamat Datang Pengguna Baru',
                'category' => 'account',
                'trigger_event' => 'user.registered',
                'channels' => ['in_app', 'email'],
                'in_app_title' => 'Selamat Datang di {{app_name}}',
                'in_app_body' => 'Akun Anda telah aktif. Lengkapi profil Anda untuk mengakses seluruh fitur.',
                'in_app_url' => '/dashboard',
                'email_subject' => 'Selamat Datang di {{app_name}}',
                'email_body' => "Halo {{user_name}},\n\nAkun Anda di {{app_name}} telah berhasil dibuat. Silakan login menggunakan email atau username Anda.",
                'wa_body' => 'Halo {{user_name}}, akun Anda di *{{app_name}}* telah aktif. Silakan masuk melalui portal resmi aplikasi.',
                'available_placeholders' => ['app_name', 'user_name', 'username'],
                'is_system' => true,
                'is_active' => true,
            ],
            [
                'key' => 'iam.access_request_status',
                'name' => 'Pembaruan Status Permintaan Akses',
                'category' => 'iam',
                'trigger_event' => 'iam.access_request_reviewed',
                'channels' => ['in_app', 'email'],
                'in_app_title' => 'Status Permintaan Akses: {{status}}',
                'in_app_body' => 'Permintaan akses Anda untuk {{target_name}} telah diproses dengan status {{status}}.',
                'in_app_url' => '/dashboard',
                'email_subject' => 'Pembaruan Permintaan Akses — {{app_name}}',
                'email_body' => "Halo {{user_name}},\n\nPermintaan akses Anda untuk {{target_name}} berstatus: {{status}}.\nCatatan: {{reviewer_notes}}",
                'wa_body' => 'Halo {{user_name}}, permintaan akses *{{target_name}}* kini berstatus *{{status}}*.',
                'available_placeholders' => ['app_name', 'user_name', 'target_name', 'status', 'reviewer_notes'],
                'is_system' => true,
                'is_active' => true,
            ],
            [
                'key' => 'workflow.transition_notified',
                'name' => 'Perubahan Status Alur Kerja',
                'category' => 'workflow',
                'trigger_event' => 'workflow.transition_executed',
                'channels' => ['in_app', 'email', 'whatsapp'],
                'in_app_title' => 'Status Berkas Diperbarui: {{to_status}}',
                'in_app_body' => 'Referensi {{reference_number}} berpindah dari {{from_status}} ke {{to_status}}.',
                'in_app_url' => '/dashboard',
                'email_subject' => 'Pembaruan Status {{reference_number}} — {{to_status}}',
                'email_body' => "Halo {{user_name}},\n\nDokumen/pengajuan {{reference_number}} telah diperbarui ke status {{to_status}}.\nCatatan: {{note}}",
                'wa_body' => "*{{app_name}}*\nReferensi *{{reference_number}}* kini berstatus *{{to_status}}*.\nCatatan: {{note}}",
                'available_placeholders' => ['app_name', 'user_name', 'reference_number', 'from_status', 'to_status', 'note'],
                'is_system' => true,
                'is_active' => true,
            ],
            [
                'key' => 'system.security_alert',
                'name' => 'Peringatan Keamanan Sistem',
                'category' => 'security_alert',
                'trigger_event' => 'security.anomaly_detected',
                'channels' => ['in_app', 'email'],
                'in_app_title' => 'Peringatan Keamanan: {{alert_title}}',
                'in_app_body' => '{{alert_message}}',
                'in_app_url' => '/system/security-center',
                'email_subject' => '[ALERT] {{alert_title}} — {{app_name}}',
                'email_body' => "Peringatan Keamanan:\n{{alert_title}}\n\nDetail: {{alert_message}}",
                'wa_body' => "*[SECURITY ALERT - {{app_name}}]*\n{{alert_title}}\n{{alert_message}}",
                'available_placeholders' => ['app_name', 'alert_title', 'alert_message'],
                'is_system' => true,
                'is_active' => true,
            ],
        ];

        foreach ($templates as $template) {
            NotificationTemplate::updateOrCreate(
                ['key' => $template['key']],
                $template
            );
        }
    }
}
