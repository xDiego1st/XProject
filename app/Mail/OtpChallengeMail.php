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

class OtpChallengeMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public User $user,
        public string $otpCode,
        public int $ttlMinutes = 10
    ) {}

    public function envelope(): Envelope
    {
        $appName = (string) config('platform.name', config('app.name', 'ProjectStarter'));

        return new Envelope(
            subject: "[{$appName}] Kode OTP Pemulihan Kata Sandi",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.otp-challenge',
        );
    }
}
