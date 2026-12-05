<?php

declare(strict_types=1);

namespace App\Platform\Notification\Mail;

use App\Models\Notification;
use App\Models\WebSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PlatformNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $mailSubject,
        public string $mailBody,
        public string $actionUrl = '#',
        public ?string $recipientName = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->mailSubject,
        );
    }

    public function content(): Content
    {
        $appName = (string) WebSettings::get('app_name', config('platform.name', config('app.name', 'ProjectStarter')));
        $safeUrl = Notification::resolveSafeRedirectUrl($this->actionUrl, '#');
        $fullActionUrl = $safeUrl !== '#' ? url($safeUrl) : null;

        $escapedApp = e($appName);
        $escapedTitle = e($this->mailSubject);
        $escapedGreeting = $this->recipientName ? '<p style="margin:0 0 12px;color:#0f172a;font-size:15px;">Halo <strong>'.e($this->recipientName).'</strong>,</p>' : '';
        $escapedBody = nl2br(e($this->mailBody));

        $buttonHtml = '';
        if ($fullActionUrl !== null) {
            $buttonHtml = '<p style="margin:24px 0 0;"><a href="'.e($fullActionUrl).'" style="display:inline-block;padding:10px 20px;background:#4f46e5;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:600;font-size:14px;">Buka di Aplikasi</a></p>';
        }

        $html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>{$escapedTitle}</title></head>
<body style="margin:0;padding:24px;background:#f8fafc;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#1e293b;">
  <div style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
    <div style="padding:20px 24px;background:#4f46e5;color:#ffffff;">
      <div style="font-size:12px;opacity:0.85;text-transform:uppercase;letter-spacing:0.5px;">{$escapedApp}</div>
      <h2 style="margin:6px 0 0;font-size:18px;font-weight:700;">{$escapedTitle}</h2>
    </div>
    <div style="padding:24px;line-height:1.6;font-size:14px;color:#334155;">
      {$escapedGreeting}
      <div>{$escapedBody}</div>
      {$buttonHtml}
    </div>
    <div style="padding:16px 24px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;">
      Pesan ini dikirim secara otomatis oleh {$escapedApp}.
    </div>
  </div>
</body>
</html>
HTML;

        return new Content(
            htmlString: $html,
        );
    }
}
