<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kode OTP Verifikasi Tindakan Keamanan</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background-color: #f8fafc; color: #0f172a; margin: 0; padding: 24px;">
    <div style="max-width: 520px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 28px;">
        <h2 style="margin: 0 0 12px; font-size: 18px; color: #0f172a;">
            {{ config('platform.name', config('app.name', 'ProjectStarter')) }}
        </h2>
        <p style="margin: 0 0 16px; font-size: 14px; line-height: 1.6; color: #475569;">
            Halo {{ $user->name ?? 'Administrator' }}, berikut adalah kode verifikasi satu kali (OTP) untuk mengonfirmasi tindakan: <strong>{{ $actionLabel }}</strong>.
        </p>
        <div style="text-align: center; margin: 20px 0; padding: 16px; background-color: #f1f5f9; border-radius: 10px; border: 1px dashed #cbd5e1;">
            <span style="display: block; font-size: 11px; text-transform: uppercase; letter-spacing: 0.08em; color: #64748b; margin-bottom: 6px;">Kode OTP Verifikasi</span>
            <strong style="font-size: 28px; letter-spacing: 0.28em; color: #0f172a; font-family: ui-monospace, SFMono-Regular, Menlo, monospace;">{{ $otpCode }}</strong>
        </div>
        <p style="margin: 0 0 12px; font-size: 13px; line-height: 1.6; color: #64748b;">
            Kode ini berlaku selama <strong>{{ $ttlMinutes }} menit</strong> dengan batas maksimal 5 kali percobaan. Jangan bagikan kode ini kepada siapa pun.
        </p>
        <p style="margin: 0; font-size: 12px; color: #94a3b8;">
            Jika Anda tidak merasa mengajukan tindakan administratif ini, segera ubah kata sandi Anda dan hubungi administrator keamanan.
        </p>
    </div>
</body>
</html>
