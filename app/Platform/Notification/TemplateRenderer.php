<?php

declare(strict_types=1);

namespace App\Platform\Notification;

use App\Models\Notification;
use App\Models\NotificationTemplate;
use App\Models\User;
use App\Models\WebSettings;
use Carbon\Carbon;

class TemplateRenderer
{
    /**
     * Render notification content for all requested channels from a NotificationTemplate
     * or fallback payload overrides.
     *
     * @param  array<string, mixed>  $data
     * @return array{
     *     title: string,
     *     body: string,
     *     action_url: string,
     *     email_subject: string,
     *     email_body: string,
     *     wa_body: string
     * }
     */
    public function render(?NotificationTemplate $template, ?User $user, array $data = []): array
    {
        $variables = $this->buildVariables($user, $data);

        $rawTitle = (string) ($data['title'] ?? $template?->in_app_title ?? $template?->name ?? 'Notifikasi');
        $rawBody = (string) ($data['body'] ?? $data['message'] ?? $template?->in_app_body ?? '');
        $rawUrl = (string) ($data['action_url'] ?? $data['url'] ?? $template?->in_app_url ?? '#');

        $rawEmailSubject = (string) ($data['email_subject'] ?? $template?->email_subject ?? $rawTitle);
        $rawEmailBody = (string) ($data['email_body'] ?? $template?->email_body ?? $rawBody);
        $rawWaBody = (string) ($data['wa_body'] ?? $template?->wa_body ?? $rawBody);

        $waBody = $this->replacePlaceholders($rawWaBody, $variables);
        if ($template !== null && $waBody !== '') {
            $waBody = $this->wrapWhatsAppHeaderFooter(
                $waBody,
                $variables,
                $template->use_global_header,
                $template->use_global_footer
            );
        }

        return [
            'title' => $this->replacePlaceholders($rawTitle, $variables),
            'body' => $this->replacePlaceholders($rawBody, $variables),
            'action_url' => Notification::resolveSafeRedirectUrl($this->replacePlaceholders($rawUrl, $variables), '#'),
            'email_subject' => $this->replacePlaceholders($rawEmailSubject, $variables),
            'email_body' => $this->replacePlaceholders($rawEmailBody, $variables),
            'wa_body' => $waBody,
        ];
    }

    /**
     * Replace both {{key}} and {key} placeholders safely.
     *
     * @param  array<string, string>  $variables
     */
    public function replacePlaceholders(string $text, array $variables): string
    {
        if ($text === '') {
            return '';
        }

        $replacements = [];
        foreach ($variables as $key => $value) {
            $cleanKey = trim((string) $key, '{} ');
            if ($cleanKey === '') {
                continue;
            }
            $replacements['{{'.$cleanKey.'}}'] = $value;
            $replacements['{'.$cleanKey.'}'] = $value;
        }

        return strtr($text, $replacements);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    protected function buildVariables(?User $user, array $data): array
    {
        $appName = (string) WebSettings::get('app_name', config('platform.name', config('app.name', 'ProjectStarter')));
        $waAppName = (string) WebSettings::get('wa.app_name', $appName);
        $contactPhone = (string) WebSettings::get('wa.contact_phone', config('wa-notifications.settings.contact_phone', ''));
        $appUrl = rtrim((string) WebSettings::get('wa.app_url', config('app.url', url('/'))), '/');

        $vars = [
            'app_name' => $waAppName !== '' ? $waAppName : $appName,
            'app_url' => $appUrl,
            'contact_phone' => $contactPhone,
            'user_name' => (string) ($user?->name ?? $data['user_name'] ?? $data['nama'] ?? 'Pengguna'),
            'nama' => (string) ($data['nama'] ?? $user?->name ?? 'Pengguna'),
            'username' => (string) ($user?->username ?? $data['username'] ?? ''),
            'email' => (string) ($user?->email ?? $data['email'] ?? ''),
            'tanggal' => (string) ($data['tanggal'] ?? Carbon::now()->translatedFormat('d F Y')),
            'waktu' => (string) ($data['waktu'] ?? Carbon::now()->format('H:i').' WIB'),
            'nomor_referensi' => (string) ($data['nomor_referensi'] ?? $data['reference_number'] ?? ''),
        ];

        foreach ($data as $key => $value) {
            if (is_scalar($value)) {
                $cleanKey = trim((string) $key, '{} ');
                if ($cleanKey !== '') {
                    $vars[$cleanKey] = (string) $value;
                }
            }
        }

        return $vars;
    }

    /**
     * @param  array<string, string>  $variables
     */
    protected function wrapWhatsAppHeaderFooter(
        string $body,
        array $variables,
        bool $useHeader,
        bool $useFooter
    ): string {
        $header = '';
        if ($useHeader) {
            $rawHeader = (string) WebSettings::get('wa.header', config('wa-notifications.header', ''));
            $header = $this->replacePlaceholders($rawHeader, $variables);
        }

        $footer = '';
        if ($useFooter) {
            $rawFooter = (string) WebSettings::get('wa.footer', config('wa-notifications.footer', ''));
            $footer = $this->replacePlaceholders($rawFooter, $variables);
        }

        $parts = array_filter([$header, $body, $footer], static fn (string $part): bool => trim($part) !== '');

        return trim(implode("\n", $parts));
    }
}
