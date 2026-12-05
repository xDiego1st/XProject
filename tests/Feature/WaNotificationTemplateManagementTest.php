<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppNotification;
use App\Livewire\System\WhatsApp\WaTemplateIndex;
use App\Models\NotificationTemplate;
use App\Models\User;
use App\Models\WebSettings;
use App\Services\WaNotificationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WaNotificationTemplateManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $administrator;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web']);

        $this->superAdmin = User::factory()->create(['status_account' => true]);
        $this->superAdmin->assignRole('SUPER-ADMIN');

        $this->administrator = User::factory()->create(['status_account' => true]);
        $this->administrator->assignRole('ADMIN');

        $this->regularUser = User::factory()->create(['status_account' => true]);
        $this->regularUser->assignRole('USER');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('admin.system.whatsapp-templates.index'));
        $response->assertRedirect('/login');
    }

    public function test_user_role_is_forbidden(): void
    {
        $response = $this->actingAs($this->regularUser)->get(route('admin.system.whatsapp-templates.index'));
        $this->assertTrue(in_array($response->status(), [403, 302]));
    }

    public function test_authorized_roles_can_access(): void
    {
        // SUPER-ADMIN
        $response1 = $this->actingAs($this->superAdmin)->get(route('admin.system.whatsapp-templates.index'));
        $response1->assertStatus(200);

        // ADMIN
        $response2 = $this->actingAs($this->administrator)->get(route('admin.system.whatsapp-templates.index'));
        $response2->assertStatus(200);
    }

    public function test_templates_initially_empty_for_project_starter(): void
    {
        NotificationTemplate::query()->delete();
        $this->assertSame(0, NotificationTemplate::count());

        Livewire::actingAs($this->superAdmin)
            ->test(WaTemplateIndex::class)
            ->assertSee('Belum Ada Format')
            ->assertSee('Tambah Template Baru');
    }

    public function test_livewire_can_create_new_template(): void
    {
        Livewire::actingAs($this->superAdmin)
            ->test(WaTemplateIndex::class)
            ->call('openCreateModal')
            ->assertSet('showEditModal', true)
            ->assertSet('editingTemplateId', null)
            ->set('editName', 'Pemberitahuan Akun Terdaftar')
            ->set('editEventKey', 'user_registered')
            ->set('editCategory', 'customer')
            ->set('editDescription', 'Dikirim saat pengguna baru berhasil mendaftar.')
            ->set('editMessage', 'Halo *{nama}*, selamat datang di {app_name}. Akun Anda telah aktif.')
            ->call('saveTemplate')
            ->assertHasNoErrors()
            ->assertSet('showEditModal', false);

        $this->assertDatabaseHas('notification_templates', [
            'key' => 'user_registered',
            'name' => 'Pemberitahuan Akun Terdaftar',
            'category' => 'customer',
        ]);
    }

    public function test_livewire_can_toggle_template_status(): void
    {
        $template = NotificationTemplate::create([
            'key' => 'status_check',
            'trigger_event' => 'status_check',
            'category' => 'customer',
            'name' => 'Uji Status Template',
            'wa_body' => 'Halo {nama}, status pengujian template.',
            'channels' => ['whatsapp'],
            'is_active' => true,
        ]);

        Livewire::actingAs($this->superAdmin)
            ->test(WaTemplateIndex::class)
            ->call('toggleStatus', $template->id);

        $template->refresh();
        $this->assertFalse($template->is_active);
    }

    public function test_livewire_can_edit_and_save_template(): void
    {
        $template = NotificationTemplate::create([
            'key' => 'submission_notice',
            'trigger_event' => 'submission_notice',
            'category' => 'customer',
            'name' => 'Notifikasi Pengajuan',
            'wa_body' => 'Halo {nama}, pengajuan Anda diterima.',
            'channels' => ['whatsapp'],
            'is_active' => true,
        ]);

        $newContent = '✅ Halo *{nama}*, pengajuan permohonan `{nomor_referensi}` berhasil dimodifikasi!';

        Livewire::actingAs($this->superAdmin)
            ->test(WaTemplateIndex::class)
            ->call('openEditModal', $template->id)
            ->assertSet('editingTemplateId', $template->id)
            ->set('editMessage', $newContent)
            ->call('saveTemplate')
            ->assertHasNoErrors();

        $template->refresh();
        $this->assertEquals($newContent, $template->wa_body);
    }

    public function test_livewire_can_delete_template(): void
    {
        $template = NotificationTemplate::create([
            'key' => 'to_delete',
            'trigger_event' => 'to_delete',
            'category' => 'internal',
            'name' => 'Template Hapus',
            'wa_body' => 'Pesan sementara untuk dihapus.',
            'channels' => ['whatsapp'],
            'is_active' => true,
        ]);

        Livewire::actingAs($this->superAdmin)
            ->test(WaTemplateIndex::class)
            ->call('deleteTemplate', $template->id);

        $this->assertDatabaseMissing('notification_templates', [
            'id' => $template->id,
        ]);
    }

    public function test_livewire_can_send_test_message(): void
    {
        Queue::fake();

        $template = NotificationTemplate::create([
            'key' => 'test_broadcast',
            'trigger_event' => 'test_broadcast',
            'category' => 'customer',
            'name' => 'Uji Coba Pengiriman',
            'wa_body' => 'SIMULASI UJI COBA PESAN WA untuk {nama}',
            'channels' => ['whatsapp'],
            'is_active' => true,
        ]);

        Livewire::actingAs($this->superAdmin)
            ->test(WaTemplateIndex::class)
            ->call('openTestModal', $template->id)
            ->set('testTargetPhone', '6281234567899')
            ->call('sendTestMessage');

        Queue::assertPushed(SendWhatsAppNotification::class, function ($job) {
            return $job->phone === '6281234567899' && str_contains($job->message, 'SIMULASI UJI COBA PESAN WA');
        });
    }

    public function test_service_uses_db_template_and_respects_is_enabled(): void
    {
        config()->set('wa-notifications.enabled', true);
        Queue::fake();

        $this->regularUser->update(['phone_e164' => '+628111222333']);

        $waService = app(WaNotificationService::class);

        // Buat template di DB
        $template = NotificationTemplate::create([
            'key' => 'custom_order',
            'trigger_event' => 'custom_order',
            'category' => 'customer',
            'name' => 'Order Kustom',
            'wa_body' => 'Pesan DB Kustom Tiket {nomor_referensi}',
            'channels' => ['whatsapp'],
            'is_active' => true,
        ]);

        $waService->sendNotification('custom_order', '628111222333', [
            'nama' => 'Budi Santoso',
            'nomor_referensi' => 'REG-999',
        ]);

        Queue::assertPushed(SendWhatsAppNotification::class, function ($job) {
            return $job->phone === '628111222333' && str_contains($job->message, 'REG-999');
        });

        // Nonaktifkan template di DB
        $template->update(['is_active' => false]);
        Queue::fake();

        $waService->sendNotification('custom_order', '628111222333', [
            'nama' => 'Budi Santoso',
            'nomor_referensi' => 'REG-999',
        ]);
        Queue::assertNotPushed(SendWhatsAppNotification::class);
    }

    public function test_livewire_can_save_global_settings(): void
    {
        Livewire::actingAs($this->superAdmin)
            ->test(WaTemplateIndex::class)
            ->set('settingAppName', 'Portal Layanan Publik')
            ->set('settingContactPhone', '628999888777')
            ->set('settingAppUrl', 'http://localhost')
            ->set('settingHeader', "🏛️ *{app_name}* (Resmi)\n━━━━━━━━━━━━━━━━━━━\n")
            ->set('settingFooter', "\n━━━━━━━━━━━━━━━━━━━\n📞 Hubungi: {contact_phone}")
            ->call('saveGlobalSettings');

        $this->assertEquals('Portal Layanan Publik', WebSettings::get('wa.app_name'));
        $this->assertEquals('628999888777', WebSettings::get('wa.contact_phone'));
        $this->assertStringContainsString('(Resmi)', WebSettings::get('wa.header'));
    }

    public function test_livewire_view_mode_toggle(): void
    {
        Livewire::actingAs($this->superAdmin)
            ->test(WaTemplateIndex::class)
            ->assertSet('viewMode', 'list')
            ->call('setViewMode', 'grid')
            ->assertSet('viewMode', 'grid')
            ->call('setViewMode', 'list')
            ->assertSet('viewMode', 'list');
    }

    public function test_editing_wa_template_preserves_in_app_body_and_multi_channel_fields(): void
    {
        $template = NotificationTemplate::create([
            'key' => 'multi.channel_tpl',
            'trigger_event' => 'multi.channel_tpl',
            'category' => 'workflow',
            'name' => 'Multi-Channel Template',
            'channels' => ['in_app', 'email', 'whatsapp'],
            'in_app_title' => 'Judul In-App',
            'in_app_body' => 'Konten In-App asli yang tidak boleh tertimpa.',
            'in_app_url' => '/dashboard',
            'email_subject' => 'Subjek Email Asli',
            'email_body' => 'Isi Email Asli',
            'wa_body' => 'Halo {nama}, pesan WA awal.',
            'available_placeholders' => ['nama', 'app_name'],
            'is_active' => true,
        ]);

        Livewire::actingAs($this->superAdmin)
            ->test(WaTemplateIndex::class)
            ->call('openEditModal', $template->id)
            ->set('editMessage', 'Halo {nama}, pesan WA diperbarui.')
            ->call('saveTemplate')
            ->assertHasNoErrors();

        $template->refresh();
        $this->assertSame('Halo {nama}, pesan WA diperbarui.', $template->wa_body);
        $this->assertSame('Konten In-App asli yang tidak boleh tertimpa.', $template->in_app_body);
        $this->assertSame('Judul In-App', $template->in_app_title);
        $this->assertSame('Subjek Email Asli', $template->email_subject);
        $this->assertSame('Isi Email Asli', $template->email_body);
    }
}
