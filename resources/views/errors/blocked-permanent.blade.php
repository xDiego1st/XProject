<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Akses Diblokir Permanen (Permanent Ban) | {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #050508;
            --card-bg: rgba(17, 24, 39, 0.85);
            --border-color: rgba(239, 68, 68, 0.35);
            --primary-red: #ef4444;
            --red-glow: rgba(239, 68, 68, 0.4);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background: radial-gradient(circle at 50% 15%, #450a0a 0%, #050508 75%);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            overflow-x: hidden;
        }

        .container {
            max-width: 640px;
            width: 100%;
        }

        .security-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            padding: 44px 32px;
            box-shadow: 0 25px 60px -10px rgba(0, 0, 0, 0.8), 0 0 45px var(--red-glow);
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .security-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #b91c1c, #ef4444, #7f1d1d);
        }

        .shield-icon-wrapper {
            width: 96px;
            height: 96px;
            margin: 0 auto 24px;
            border-radius: 50%;
            background: rgba(239, 68, 68, 0.12);
            border: 2px solid rgba(239, 68, 68, 0.45);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 35px rgba(239, 68, 68, 0.35);
        }

        .shield-icon {
            width: 48px;
            height: 48px;
            color: var(--primary-red);
        }

        .badge-danger-custom {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 16px;
            border-radius: 9999px;
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.5);
            color: #fca5a5;
            font-size: 0.8rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-bottom: 18px;
        }

        .title {
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            margin-bottom: 12px;
            color: #ffffff;
            text-shadow: 0 0 20px rgba(239, 68, 68, 0.4);
        }

        .description {
            color: #cbd5e1;
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 28px;
        }

        .ban-highlight-box {
            background: rgba(239, 68, 68, 0.08);
            border: 1px dashed rgba(239, 68, 68, 0.4);
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 24px;
            font-size: 0.85rem;
            color: #fca5a5;
            text-align: left;
            line-height: 1.5;
        }

        /* Meta Information Grid */
        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 28px;
            text-align: left;
        }

        @media (max-width: 500px) {
            .meta-grid {
                grid-template-columns: 1fr;
            }
        }

        .meta-item {
            background: rgba(15, 23, 42, 0.7);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 10px;
            padding: 12px 14px;
        }

        .meta-key {
            font-size: 0.75rem;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 4px;
        }

        .meta-value {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.9rem;
            font-weight: 700;
            color: #f1f5f9;
            word-break: break-all;
        }

        .footer-note {
            font-size: 0.82rem;
            color: #94a3b8;
            line-height: 1.6;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            padding-top: 24px;
        }

        .btn-support {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 16px;
            padding: 12px 24px;
            border-radius: 10px;
            background: rgba(239, 68, 68, 0.18);
            border: 1px solid rgba(239, 68, 68, 0.5);
            color: #fee2e2;
            font-weight: 700;
            font-size: 0.9rem;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-support:hover {
            background: rgba(239, 68, 68, 0.3);
            border-color: #ef4444;
            transform: translateY(-2px);
            color: #ffffff;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="security-card">
            <!-- Shield Lock Icon -->
            <div class="shield-icon-wrapper">
                <svg class="shield-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                        d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                </svg>
            </div>

            <!-- Danger Badge -->
            <div>
                <span class="badge-danger-custom">
                    <svg style="width:14px; height:14px;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m0 0v3m0-3h3m-3 0H9m12-7a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    403 Forbidden &bull; Permanent IP Ban
                </span>
            </div>

            <h1 class="title">Akses Diblokir Permanen</h1>
            <p class="description">
                Alamat IP Anda telah diblokir secara permanen dari seluruh sistem dan API aplikasi SURVEYOR. Sistem mendeteksi <strong>3 kali pelanggaran keamanan berulang</strong> (Auto-Ban Escalation).
            </p>

            <div class="ban-highlight-box">
                <strong>Alasan Pemblokiran Permanen:</strong><br>
                {{ $reason ?? 'Pelanggaran berulang terdeteksi 3x auto-block (Pola serangan siber / DDoS flood / akses tidak sah).' }}
            </div>

            <!-- Incident Meta Grid -->
            <div class="meta-grid">
                <div class="meta-item">
                    <div class="meta-key">IP Address Terblokir</div>
                    <div class="meta-value">{{ $ip ?? request()->ip() }}</div>
                </div>
                <div class="meta-item">
                    <div class="meta-key">Incident Security ID</div>
                    <div class="meta-value">{{ $incident_id ?? 'INC-SEC-' . strtoupper(substr(md5(request()->ip()), 0, 8)) }}</div>
                </div>
                <div class="meta-item">
                    <div class="meta-key">Status Pemblokiran</div>
                    <div class="meta-value" style="color: #ef4444;">PERMANEN (3/3 STRIKES)</div>
                </div>
                <div class="meta-item">
                    <div class="meta-key">Waktu Tindakan</div>
                    <div class="meta-value" style="font-size:0.85rem;">{{ now()->translatedFormat('d M Y, H:i') }} WIB</div>
                </div>
            </div>

            <div class="footer-note">
                <p>
                    Apabila Anda meyakini ini adalah kesalahan deteksi sistem (<em>false positive</em>), silakan hubungi tim Administrator Keamanan Sistem dengan melampirkan <strong>Incident Security ID</strong> di atas.
                </p>
                <a href="mailto:security@domain.example?subject=Banding%20Pemblokiran%20IP%20{{ $incident_id ?? '' }}&body=IP:%20{{ $ip ?? request()->ip() }}%0AIncident:%20{{ $incident_id ?? '' }}" class="btn-support">
                    <svg style="width:18px; height:18px;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                    Ajukan Banding / Kontak Admin
                </a>
            </div>
        </div>
    </div>
</body>
</html>
