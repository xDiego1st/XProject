<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ActionVerificationOtpMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public User $user,
        public string $otpCode,
        public int $ttlMinutes = 10,
        public string $actionLabel = 'Verifikasi Tindakan Sensitif'
    ) {}

    public function envelope(): Envelope
    {
        $appName = (string) config('platform.name', config('app.name', 'ProjectStarter'));

        return new Envelope(
            subject: "[{$appName}] Kode OTP {$this->actionLabel}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.action-verification-otp',
        );
    }
}
