<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\SendWhatsAppNotification;
use App\Models\NotificationTemplate;
use App\Models\User;
use App\Models\WebSettings;
use App\Platform\Notification\Channels\WhatsAppChannel;
use App\Platform\Notification\TemplateRenderer;
use Carbon\Carbon;
use Spatie\Permission\Models\Role;

class WaNotificationService
{
    public function isGloballyEnabled(): bool
    {
        $setting = WebSettings::get('wa.is_globally_enabled', config('wa-notifications.enabled', true));

        return filter_var($setting, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function sendNotification(string $eventKey, string $phone, array $data = []): void
    {
        $this->sendDirect($eventKey, $phone, $data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function sendDirect(string $eventKey, string $phone, array $data = []): void
    {
        if (! $this->isGloballyEnabled()) {
            return;
        }

        $templateModel = NotificationTemplate::findActiveByEvent($eventKey);

        $enabled = true;
        $template = '';
        $useHeader = true;
        $useFooter = true;

        if ($templateModel) {
            $enabled = (bool) $templateModel->is_active;
            $template = (string) $templateModel->wa_body;
            $useHeader = $templateModel->use_global_header;
            $useFooter = $templateModel->use_global_footer;
        } else {
            $config = config("wa-notifications.user.{$eventKey}")
                ?: (config("wa-notifications.admin.{$eventKey}")
                ?: (config("wa-notifications.customer.{$eventKey}")
                ?: config("wa-notifications.internal.{$eventKey}")));

            if (! $config) {
                return;
            }
            $enabled = (bool) ($config['enabled'] ?? true);
            $template = (string) ($config['message'] ?? '');
        }

        if (! $enabled || $template === '') {
            return;
        }

        $fullMessage = $this->getCompiledPreview($template, $data, $useHeader, $useFooter);

        SendWhatsAppNotification::dispatch(
            $phone,
            $fullMessage,
            "direct.{$eventKey}",
            $data['nomor_referensi'] ?? ($data['reference'] ?? null)
        )->afterCommit();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function sendToUser(User $user, string $eventKey, array $data = []): void
    {
        $phone = $user->phone_e164 ?? ($user->phone ?? null);
        if (! $phone) {
            return;
        }

        $mergedData = array_merge([
            'nama' => $user->name,
            'user_name' => $user->name,
            'email' => $user->email,
        ], $data);

        $this->sendDirect($eventKey, (string) $phone, $mergedData);
    }

    /**
     * @param  string|array<int, string>  $roles
     * @param  array<string, mixed>  $data
     */
    public function sendToRole(string|array $roles, string $eventKey, array $data = []): void
    {
        $roleNames = is_array($roles) ? $roles : [$roles];
        $validRoles = Role::whereIn('name', $roleNames)->pluck('name')->toArray();

        if ($validRoles === []) {
            return;
        }

        $users = User::role($validRoles)
            ->whereNotNull('phone_e164')
            ->where('phone_e164', '!=', '')
            ->get(['id', 'name', 'phone_e164', 'email']);

        foreach ($users as $user) {
            $this->sendToUser($user, $eventKey, $data);
        }
    }

    /**
     * @param  array<string, mixed>  $sampleData
     */
    public function getCompiledPreview(string $templateText, array $sampleData = [], bool $useHeader = true, bool $useFooter = true): string
    {
        $appName = (string) WebSettings::get('wa.app_name', config('wa-notifications.settings.app_name', config('app.name', 'ProjectStarter')));
        $contactPhone = (string) WebSettings::get('wa.contact_phone', config('wa-notifications.settings.contact_phone', '6281234567890'));
        $appUrl = rtrim((string) WebSettings::get('wa.app_url', config('wa-notifications.settings.app_url', config('app.url', url('/')))), '/');

        $vars = [
            'nama' => (string) ($sampleData['nama'] ?? ($sampleData['name'] ?? ($sampleData['user_name'] ?? 'Pengguna'))),
            'user_name' => (string) ($sampleData['user_name'] ?? ($sampleData['nama'] ?? ($sampleData['name'] ?? 'Pengguna'))),
            'nomor_referensi' => (string) ($sampleData['nomor_referensi'] ?? ($sampleData['reference_number'] ?? ($sampleData['ticket_number'] ?? 'REF-'.date('Ymd').'-001'))),
            'tanggal' => (string) ($sampleData['tanggal'] ?? ($sampleData['date'] ?? Carbon::now()->translatedFormat('d F Y'))),
            'app_name' => $appName,
            'nama_instansi' => $appName,
            'contact_phone' => $contactPhone,
            'app_url' => $appUrl,
            'waktu' => Carbon::now()->format('H:i').' WIB',
        ];

        $vars['ticket_number'] = $vars['nomor_referensi'];
        $vars['date'] = $vars['tanggal'];

        foreach ($sampleData as $k => $v) {
            if (is_scalar($v)) {
                $clean = trim((string) $k, '{} ');
                if ($clean !== '') {
                    $vars[$clean] = (string) $v;
                }
            }
        }

        $renderer = app(TemplateRenderer::class);
        $body = $renderer->replacePlaceholders($templateText, $vars);

        $header = '';
        if ($useHeader) {
            $rawHeader = (string) WebSettings::get('wa.header', config('wa-notifications.header', "🏛️ *{app_name}*\n━━━━━━━━━━━━━━━━━━━\n"));
            $header = $renderer->replacePlaceholders($rawHeader, $vars);
        }

        $footer = '';
        if ($useFooter) {
            $rawFooter = (string) WebSettings::get('wa.footer', config('wa-notifications.footer', "\n━━━━━━━━━━━━━━━━━━━\n📞 Bantuan: {contact_phone}"));
            $footer = $renderer->replacePlaceholders($rawFooter, $vars);
        }

        $parts = array_filter([$header, $body, $footer], static fn (string $part): bool => trim($part) !== '');

        return trim(implode("\n", $parts));
    }

    public function sendTestMessage(string $phone, string $message, ?string $actorName = null): void
    {
        $prefix = "🧪 *[SIMULASI UJI COBA PESAN WA]*\n";
        $prefix .= 'Pengirim Uji Coba: '.($actorName ?: (auth()->user()?->name ?: 'Administrator'))."\n";
        $prefix .= "━━━━━━━━━━━━━━━━━━━\n\n";

        $suffix = "\n\n━━━━━━━━━━━━━━━━━━━\n";
        $suffix .= 'ℹ️ _Ini adalah pesan simulasi pengujian format WhatsApp._';

        $fullMessage = $prefix.$message.$suffix;

        SendWhatsAppNotification::dispatch($phone, $fullMessage, 'test_send', 'TEST-'.time())
            ->afterCommit();
    }

    public function resetToDefault(NotificationTemplate $template): bool
    {
        $categoryKey = match ($template->category) {
            'customer', 'user' => 'user',
            'internal', 'admin' => 'admin',
            default => $template->category,
        };
        $eventKey = $template->key ?: $template->trigger_event;
        $config = config("wa-notifications.{$categoryKey}.{$eventKey}")
            ?: config("wa-notifications.{$template->category}.{$eventKey}");

        if (! $config) {
            return false;
        }

        $template->wa_body = $config['message'] ?? $template->wa_body;
        $template->is_active = (bool) ($config['enabled'] ?? true);
        $template->channels = ['whatsapp'];
        $template->updated_by = auth()->id();
        $template->save();

        return true;
    }

    public function isGatewayConfigured(): bool
    {
        return trim((string) config('waku.api_key', '')) !== ''
            && trim((string) config('waku.app_id', '')) !== '';
    }

    public static function maskPhone(?string $phone): ?string
    {
        return WhatsAppChannel::maskPhone($phone);
    }
}
