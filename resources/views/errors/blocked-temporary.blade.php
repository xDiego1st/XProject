<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Akses Ditangguhkan Sementara (10 Menit) | {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #0b1120;
            --card-bg: rgba(30, 41, 59, 0.7);
            --border-color: rgba(245, 158, 11, 0.25);
            --primary-amber: #f59e0b;
            --amber-glow: rgba(245, 158, 11, 0.35);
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
            background: radial-gradient(circle at 50% 20%, #1e1b4b 0%, #0b1120 70%);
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
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            padding: 40px 32px;
            box-shadow: 0 20px 50px -10px rgba(0, 0, 0, 0.6), 0 0 35px var(--amber-glow);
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
            height: 4px;
            background: linear-gradient(90deg, #f59e0b, #ef4444, #f59e0b);
            animation: pulse-line 3s infinite linear;
        }

        @keyframes pulse-line {
            0% { filter: hue-rotate(0deg); }
            100% { filter: hue-rotate(360deg); }
        }

        .shield-icon-wrapper {
            width: 88px;
            height: 88px;
            margin: 0 auto 24px;
            border-radius: 50%;
            background: rgba(245, 158, 11, 0.12);
            border: 2px solid rgba(245, 158, 11, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 25px rgba(245, 158, 11, 0.25);
            animation: float-icon 4s ease-in-out infinite;
        }

        @keyframes float-icon {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-6px); }
        }

        .shield-icon {
            width: 44px;
            height: 44px;
            color: var(--primary-amber);
        }

        .badge-warning-custom {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 9999px;
            background: rgba(245, 158, 11, 0.15);
            border: 1px solid rgba(245, 158, 11, 0.35);
            color: #fbbf24;
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            margin-bottom: 16px;
        }

        .title {
            font-size: 1.85rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            margin-bottom: 12px;
            background: linear-gradient(135deg, #ffffff 0%, #cbd5e1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .description {
            color: var(--text-muted);
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 28px;
        }

        /* Countdown Timer Box */
        .countdown-container {
            background: rgba(15, 23, 42, 0.85);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 14px;
            padding: 20px;
            margin-bottom: 28px;
        }

        .countdown-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--text-muted);
            margin-bottom: 8px;
            font-weight: 600;
        }

        .countdown-digits {
            font-family: 'JetBrains Mono', monospace;
            font-size: 3rem;
            font-weight: 800;
            color: var(--primary-amber);
            letter-spacing: 2px;
            line-height: 1;
            text-shadow: 0 0 20px rgba(245, 158, 11, 0.5);
        }

        .countdown-sub {
            font-size: 0.8rem;
            color: #64748b;
            margin-top: 8px;
        }

        /* Meta Information Grid */
        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 24px;
            text-align: left;
        }

        @media (max-width: 500px) {
            .meta-grid {
                grid-template-columns: 1fr;
            }
        }

        .meta-item {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 10px;
            padding: 12px 14px;
        }

        .meta-key {
            font-size: 0.75rem;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 4px;
        }

        .meta-value {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.9rem;
            font-weight: 600;
            color: #e2e8f0;
            word-break: break-all;
        }

        .strike-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 8px;
            border-radius: 4px;
            background: rgba(239, 68, 68, 0.2);
            color: #f87171;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .footer-note {
            font-size: 0.8rem;
            color: #64748b;
            line-height: 1.5;
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            padding-top: 20px;
        }

        .btn-refresh {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 16px;
            padding: 10px 20px;
            border-radius: 10px;
            background: rgba(245, 158, 11, 0.15);
            border: 1px solid rgba(245, 158, 11, 0.4);
            color: #fbbf24;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-refresh:hover {
            background: rgba(245, 158, 11, 0.25);
            transform: translateY(-1px);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="security-card">
            <!-- Shield Icon -->
            <div class="shield-icon-wrapper">
                <svg class="shield-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>

            <!-- Warning Badge -->
            <div>
                <span class="badge-warning-custom">
                    <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#f59e0b; animation: pulse-dot 1.5s infinite;"></span>
                    Akses Ditangguhkan Sementara
                </span>
            </div>

            <h1 class="title">Security Firewall Intercept</h1>
            <p class="description">
                Sistem mendeteksi aktivitas mencurigakan atau request melebihi ambang batas wajar (3x pelanggaran route/API). Untuk mencegah potensi serangan DDoS, akses IP Anda ditangguhkan sementara selama <strong>10 menit</strong>.
            </p>

            <!-- Countdown Timer Box -->
            <div class="countdown-container">
                <div class="countdown-label">Akses Akan Pulih Otomatis Dalam</div>
                <div class="countdown-digits" id="timer">--:--</div>
                <div class="countdown-sub">Halaman akan reload secara otomatis saat timer mencapai 00:00</div>
            </div>

            <!-- Incident Meta Grid -->
            <div class="meta-grid">
                <div class="meta-item">
                    <div class="meta-key">IP Address Klien</div>
                    <div class="meta-value">{{ $ip ?? request()->ip() }}</div>
                </div>
                <div class="meta-item">
                    <div class="meta-key">Incident Reference</div>
                    <div class="meta-value">{{ $incident_id ?? 'INC-SEC-' . strtoupper(substr(md5(request()->ip()), 0, 8)) }}</div>
                </div>
                <div class="meta-item">
                    <div class="meta-key">Tingkat Peringatan</div>
                    <div class="meta-value">
                        <span class="strike-pill">Strike {{ $strike_count ?? 1 }} dari 3</span>
                    </div>
                </div>
                <div class="meta-item">
                    <div class="meta-key">Waktu Blokir</div>
                    <div class="meta-value" style="font-size:0.85rem;">{{ now()->translatedFormat('d M Y, H:i') }} WIB</div>
                </div>
            </div>

            <div class="footer-note">
                <p>
                    <strong style="color: #f87171;">PERINGATAN SISTEM:</strong> Jika alamat IP ini terblokir hingga <strong>3 kali</strong>, sistem Anti-DDoS akan secara otomatis menaikkan status menjadi <strong>BLOKIR PERMANEN</strong>.
                </p>
                <button type="button" id="btnRefreshBlockStatus" class="btn-refresh">
                    <svg style="width:16px; height:16px;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    Cek Status Akses Sekarang
                </button>
            </div>
        </div>
    </div>

    <script @nonce>
        // Set remaining seconds from backend, fallback to 600 (10 minutes)
        let totalSeconds = parseInt("{{ $remaining_seconds ?? 600 }}", 10);
        if (isNaN(totalSeconds) || totalSeconds <= 0) {
            totalSeconds = 600;
        }

        const timerEl = document.getElementById('timer');

        function updateCountdown() {
            if (totalSeconds <= 0) {
                timerEl.textContent = "00:00";
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
                return;
            }

            const minutes = Math.floor(totalSeconds / 60);
            const seconds = totalSeconds % 60;

            timerEl.textContent = 
                String(minutes).padStart(2, '0') + ':' + 
                String(seconds).padStart(2, '0');

            totalSeconds--;
        }

        updateCountdown();
        const intervalId = setInterval(updateCountdown, 1000);

        const refreshBtn = document.getElementById('btnRefreshBlockStatus');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => window.location.reload());
        }
    </script>
</body>
</html>
