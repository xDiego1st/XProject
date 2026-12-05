@php
    $hasRealtimeBroadcast = in_array(config('broadcasting.default'), ['reverb', 'pusher', 'ably'], true);
@endphp
<li class="dropdown notification-dropdown" style="padding:0px;" @if(! $hasRealtimeBroadcast) wire:poll.visible.60s="loadNotifications" @endif>
    <style>
        @keyframes bell-shake {
            0% { transform: rotate(0); }
            15% { transform: rotate(14deg); }
            30% { transform: rotate(-14deg); }
            45% { transform: rotate(10deg); }
            60% { transform: rotate(-10deg); }
            75% { transform: rotate(5deg); }
            85% { transform: rotate(-5deg); }
            100% { transform: rotate(0); }
        }
        .bell-animated {
            animation: bell-shake 2.5s infinite ease-in-out;
            transform-origin: top center;
            display: inline-block;
        }
        .notif-dropdown-menu {
            background: #ffffff;
            border: 1px solid #e2e8f0 !important;
            box-shadow: 0 16px 40px -8px rgba(15, 23, 42, 0.12), 0 4px 16px rgba(15, 23, 42, 0.04) !important;
        }
        .notif-dropdown-head {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0 !important;
        }
        .notif-dropdown-foot {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0 !important;
        }
        .nk-notification-item {
            background-color: #ffffff;
            padding: 12px 18px;
            transition: background-color 0.2s ease;
            border-bottom: 1px solid #f1f5f9;
            cursor: pointer;
        }
        .nk-notification-item:hover {
            background-color: #f8fafc !important;
        }
        .nk-notification-item.is-unread {
            background-color: #f0f9ff;
            border-left: 3px solid #0284c7 !important;
            border-bottom: 1px solid #e2e8f0;
        }
        .nk-notification-item.is-unread:hover {
            background-color: #e0f2fe !important;
        }
        .nk-notification-icon {
            flex-shrink: 0;
            margin-right: 12px;
        }
        .notif-title {
            font-size: 13px;
            margin-bottom: 2px;
            display: block;
            line-height: 1.3;
        }
        .notif-title.is-unread-title {
            color: #0f172a;
            font-weight: 700;
        }
        .notif-title.is-read-title {
            color: #334155;
            font-weight: 500;
        }
        .notif-desc {
            font-size: 12px;
            color: #64748b;
            display: -webkit-box;
            line-height: 1.35;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            word-break: break-word;
        }
        .notif-time {
            font-size: 11px;
            color: #94a3b8;
            margin-top: 4px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .notif-empty-icon {
            color: #cbd5e1;
        }
        .notif-empty-text {
            color: #64748b;
        }
        .notif-foot-link {
            color: #64748b;
        }

        /* Mobile Viewport Fix */
        @media (max-width: 767.98px) {
            .notification-dropdown {
                position: static !important;
            }
            .notification-dropdown .dropdown-menu {
                position: fixed !important;
                top: calc(56px + env(safe-area-inset-top, 0px)) !important;
                left: 10px !important;
                right: 10px !important;
                width: auto !important;
                min-width: 0 !important;
                max-width: calc(100vw - 20px) !important;
                transform: none !important;
                margin: 0 !important;
                border-radius: 14px !important;
                z-index: 1060 !important;
                overflow: hidden !important;
            }
            .notification-dropdown .dropdown-menu.dropdown-menu-end {
                left: 10px !important;
                right: 10px !important;
            }
            .notification-dropdown .dropdown-menu .dropdown-body {
                max-height: calc(100vh - 170px) !important;
                overflow-y: auto !important;
                -webkit-overflow-scrolling: touch !important;
            }
            .notification-dropdown .dropdown-menu .nk-notification {
                max-height: none !important;
            }
        }

        /* Quad-Ancestor Dark Mode Overrides for Notification Dropdown */
        .dark-mode .notif-dropdown-menu,
        [data-theme="dark"] .notif-dropdown-menu,
        [data-bs-theme="dark"] .notif-dropdown-menu,
        html.dark-mode .notif-dropdown-menu,
        body.dark-mode .notif-dropdown-menu,
        .dark-mode .notification-dropdown .dropdown-menu,
        [data-theme="dark"] .notification-dropdown .dropdown-menu,
        [data-bs-theme="dark"] .notification-dropdown .dropdown-menu,
        html.dark-mode .notification-dropdown .dropdown-menu,
        body.dark-mode .notification-dropdown .dropdown-menu {
            background-color: #141c26 !important;
            border: 1px solid #203247 !important;
            box-shadow: 0 16px 40px -8px rgba(0, 0, 0, 0.6), 0 4px 16px rgba(0, 0, 0, 0.3) !important;
        }

        .dark-mode .notif-dropdown-head,
        [data-theme="dark"] .notif-dropdown-head,
        [data-bs-theme="dark"] .notif-dropdown-head,
        html.dark-mode .notif-dropdown-head,
        body.dark-mode .notif-dropdown-head,
        .dark-mode .notif-dropdown-foot,
        [data-theme="dark"] .notif-dropdown-foot,
        [data-bs-theme="dark"] .notif-dropdown-foot,
        html.dark-mode .notif-dropdown-foot,
        body.dark-mode .notif-dropdown-foot {
            background-color: #192534 !important;
            border-color: #203247 !important;
        }

        .dark-mode .notif-dropdown-head .nk-dropdown-title,
        [data-theme="dark"] .notif-dropdown-head .nk-dropdown-title,
        [data-bs-theme="dark"] .notif-dropdown-head .nk-dropdown-title,
        html.dark-mode .notif-dropdown-head .nk-dropdown-title,
        body.dark-mode .notif-dropdown-head .nk-dropdown-title {
            color: #f1f5f9 !important;
        }

        .dark-mode .notification-dropdown .nk-notification-item,
        [data-theme="dark"] .notification-dropdown .nk-notification-item,
        [data-bs-theme="dark"] .notification-dropdown .nk-notification-item,
        html.dark-mode .notification-dropdown .nk-notification-item,
        body.dark-mode .notification-dropdown .nk-notification-item {
            background-color: #141c26 !important;
            border-bottom: 1px solid #1c2838 !important;
        }

        .dark-mode .notification-dropdown .nk-notification-item:hover,
        [data-theme="dark"] .notification-dropdown .nk-notification-item:hover,
        [data-bs-theme="dark"] .notification-dropdown .nk-notification-item:hover,
        html.dark-mode .notification-dropdown .nk-notification-item:hover,
        body.dark-mode .notification-dropdown .nk-notification-item:hover {
            background-color: #1e2c3d !important;
        }

        .dark-mode .notification-dropdown .nk-notification-item.is-unread,
        [data-theme="dark"] .notification-dropdown .nk-notification-item.is-unread,
        [data-bs-theme="dark"] .notification-dropdown .nk-notification-item.is-unread,
        html.dark-mode .notification-dropdown .nk-notification-item.is-unread,
        body.dark-mode .notification-dropdown .nk-notification-item.is-unread {
            background-color: #162232 !important;
            border-left: 3px solid #38bdf8 !important;
            border-bottom: 1px solid #1c2838 !important;
        }

        .dark-mode .notification-dropdown .nk-notification-item.is-unread:hover,
        [data-theme="dark"] .notification-dropdown .nk-notification-item.is-unread:hover,
        [data-bs-theme="dark"] .notification-dropdown .nk-notification-item.is-unread:hover,
        html.dark-mode .notification-dropdown .nk-notification-item.is-unread:hover,
        body.dark-mode .notification-dropdown .nk-notification-item.is-unread:hover {
            background-color: #1f3045 !important;
        }

        .dark-mode .notification-dropdown .notif-title,
        [data-theme="dark"] .notification-dropdown .notif-title,
        [data-bs-theme="dark"] .notification-dropdown .notif-title,
        html.dark-mode .notification-dropdown .notif-title,
        body.dark-mode .notification-dropdown .notif-title {
            color: #f1f5f9 !important;
        }

        .dark-mode .notification-dropdown .notif-title.is-read-title,
        [data-theme="dark"] .notification-dropdown .notif-title.is-read-title,
        [data-bs-theme="dark"] .notification-dropdown .notif-title.is-read-title,
        html.dark-mode .notification-dropdown .notif-title.is-read-title,
        body.dark-mode .notification-dropdown .notif-title.is-read-title {
            color: #cbd5e1 !important;
        }

        .dark-mode .notification-dropdown .notif-desc,
        [data-theme="dark"] .notification-dropdown .notif-desc,
        [data-bs-theme="dark"] .notification-dropdown .notif-desc,
        html.dark-mode .notification-dropdown .notif-desc,
        body.dark-mode .notification-dropdown .notif-desc {
            color: #94a3b8 !important;
        }

        .dark-mode .notification-dropdown .notif-time,
        [data-theme="dark"] .notification-dropdown .notif-time,
        [data-bs-theme="dark"] .notification-dropdown .notif-time,
        html.dark-mode .notification-dropdown .notif-time,
        body.dark-mode .notification-dropdown .notif-time {
            color: #64748b !important;
        }

        .dark-mode .notification-dropdown .notif-empty-icon,
        [data-theme="dark"] .notification-dropdown .notif-empty-icon,
        [data-bs-theme="dark"] .notification-dropdown .notif-empty-icon,
        html.dark-mode .notification-dropdown .notif-empty-icon,
        body.dark-mode .notification-dropdown .notif-empty-icon {
            color: #475569 !important;
        }

        .dark-mode .notification-dropdown .notif-empty-text,
        [data-theme="dark"] .notification-dropdown .notif-empty-text,
        [data-bs-theme="dark"] .notification-dropdown .notif-empty-text,
        html.dark-mode .notification-dropdown .notif-empty-text,
        body.dark-mode .notification-dropdown .notif-empty-text,
        .dark-mode .notification-dropdown .notif-foot-link,
        [data-theme="dark"] .notification-dropdown .notif-foot-link,
        [data-bs-theme="dark"] .notification-dropdown .notif-foot-link,
        html.dark-mode .notification-dropdown .notif-foot-link,
        body.dark-mode .notification-dropdown .notif-foot-link {
            color: #94a3b8 !important;
        }

        .dark-mode .notification-dropdown #notifBellDropdown .badge,
        [data-theme="dark"] .notification-dropdown #notifBellDropdown .badge,
        [data-bs-theme="dark"] .notification-dropdown #notifBellDropdown .badge,
        html.dark-mode .notification-dropdown #notifBellDropdown .badge,
        body.dark-mode .notification-dropdown #notifBellDropdown .badge {
            border-color: #101721 !important;
        }
    </style>

    <!-- Bell Trigger Button -->
    <a href="#" class="dropdown-toggle nk-quick-nav-icon position-relative"
        data-bs-toggle="dropdown"
        data-bs-auto-close="true"
        data-tooltip="Lihat daftar pemberitahuan terbaru yang masuk ke akun Anda"
        data-bs-placement="bottom"
        id="notifBellDropdown"
        aria-label="Notifikasi">
        <div class="position-relative d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
            <span class="material-symbols-outlined {{ $unreadCount > 0 ? 'bell-animated text-primary' : 'text-body' }}" style="font-size: 22px;">notifications</span>
            @if ($unreadCount > 0)
                <span class="badge rounded-pill bg-danger position-absolute"
                    style="top: 2px; right: 2px; font-size: 9.5px; min-width: 17px; height: 17px; padding: 0 4px; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; border: 2px solid #fff; box-shadow: 0 2px 4px rgba(225, 29, 72, 0.4);">
                    {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                </span>
            @endif
        </div>
    </a>

    <!-- Dropdown Menu -->
    <div class="dropdown-menu dropdown-menu-xl dropdown-menu-end shadow-lg border-0 rounded-4 overflow-hidden notif-dropdown-menu" style="min-width: min(330px, calc(100vw - 16px)); max-width: min(370px, calc(100vw - 16px));">
        <!-- Header -->
        <div class="dropdown-head border-bottom px-3 py-2 d-flex align-items-center justify-content-between notif-dropdown-head">
            <span class="sub-title nk-dropdown-title d-inline-flex align-items-center gap-2 mb-0 fw-bold fs-6">
                Notifikasi
                @if ($unreadCount > 0)
                    <span class="badge bg-danger rounded-pill px-2 py-1 fw-semibold" style="font-size: 11px;">{{ $unreadCount }} Baru</span>
                @endif
            </span>
            @if ($unreadCount > 0)
                <button type="button" wire:click.prevent="markAllAsRead"
                    wire:loading.attr="disabled" wire:target="markAllAsRead"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Ubah status semua pemberitahuan baru menjadi sudah dibaca"
                    class="btn btn-link p-0 text-primary d-inline-flex align-items-center text-decoration-none fw-semibold" style="font-size: 11.5px;">
                    <span wire:loading.remove wire:target="markAllAsRead">
                        <em class="icon ni ni-check-circle-cut me-1"></em>Tandai Semua Dibaca
                    </span>
                    <span wire:loading wire:target="markAllAsRead" style="display: none;">
                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                    </span>
                </button>
            @endif
        </div>

        <!-- Body -->
        <div class="dropdown-body">
            <div class="nk-notification overflow-auto" style="max-height: 330px;">
                @forelse($notifications as $notification)
                    @php
                        $isUnread = !$notification->is_read;
                        $categoryLower = strtolower((string) ($notification->category ?? ''));
                        $titleLower = strtolower((string) ($notification->title ?? ''));

                        $iconClass = 'ni-bell';
                        $iconBg = 'bg-primary-dim text-primary';

                        if ($categoryLower === 'security_alert' || $categoryLower === 'security' || str_contains($titleLower, 'keamanan')) {
                            $iconClass = 'ni-shield-alert';
                            $iconBg = 'bg-danger-dim text-danger';
                        } elseif ($categoryLower === 'workflow' || str_contains($titleLower, 'pengajuan') || str_contains($titleLower, 'disetujui')) {
                            $iconClass = 'ni-clipboad-check';
                            $iconBg = 'bg-info-dim text-info';
                        } elseif (str_contains($titleLower, 'selesai') || str_contains($titleLower, 'berhasil')) {
                            $iconClass = 'ni-check-circle';
                            $iconBg = 'bg-success-dim text-success';
                        } elseif ($categoryLower === 'system_announcement' || $notification->type === 'system') {
                            $iconClass = 'ni-server';
                            $iconBg = 'bg-warning-dim text-warning';
                        }
                    @endphp

                    <div class="nk-notification-item {{ $isUnread ? 'is-unread' : '' }}"
                        wire:click="openNotification({{ $notification->id }})"
                        wire:key="header-notif-{{ $notification->id }}">
                        <div class="nk-notification-icon">
                            <em class="icon icon-circle {{ $iconBg }} ni {{ $iconClass }}"></em>
                        </div>
                        <div class="nk-notification-content w-100 pe-1">
                            <div class="nk-notification-text">
                                <div class="d-flex align-items-center justify-content-between gap-1">
                                    <span class="notif-title {{ $isUnread ? 'is-unread-title' : 'is-read-title' }}">
                                        {{ $notification->title }}
                                    </span>
                                    @if ($isUnread)
                                        <span class="badge bg-danger rounded-pill flex-shrink-0" style="width: 6px; height: 6px; padding: 0; min-width: 6px;" title="Belum dibaca"></span>
                                    @endif
                                </div>
                                <span class="notif-desc">{{ $notification->body ?? $notification->keterangan }}</span>
                            </div>
                            <div class="notif-time">
                                <span>
                                    <em class="icon ni ni-clock me-1"></em> {{ $notification->created_at ? $notification->created_at->diffForHumans() : 'Baru saja' }}
                                </span>
                                @if ($isUnread)
                                    <button type="button"
                                        wire:click.stop="markAsRead({{ $notification->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="markAsRead({{ $notification->id }})"
                                        class="btn btn-link p-0 text-muted" style="font-size: 11px; text-decoration: none;" title="Tandai dibaca">
                                        <span wire:loading.remove wire:target="markAsRead({{ $notification->id }})">
                                            <em class="icon ni ni-check text-success"></em>
                                        </span>
                                        <span wire:loading wire:target="markAsRead({{ $notification->id }})" style="display: none;">
                                            <span class="spinner-border spinner-border-sm text-success" role="status" aria-hidden="true"></span>
                                        </span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="nk-notification-item text-center py-4">
                        <div class="w-100 text-center">
                            <em class="icon ni ni-bell-off fs-2 notif-empty-icon d-block mb-1"></em>
                            <span class="small notif-empty-text">Tidak ada notifikasi saat ini</span>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Footer -->
        <div class="dropdown-foot border-top d-flex align-items-center justify-content-between px-3 py-2 notif-dropdown-foot">
            <button type="button" class="btn btn-link notif-foot-link p-0 text-decoration-none small d-inline-flex align-items-center gap-1"
                data-csp-call="toggleNotificationChime" id="soundToggleBtn" style="font-size: 11.5px;"
                data-bs-toggle="tooltip"
                data-bs-placement="top"
                data-bs-title="Nyalakan atau bisukan bunyi lonceng saat ada pemberitahuan baru masuk">
                <em class="icon ni ni-volume text-primary" id="soundIcon"></em>
                <span id="soundText">Suara Aktif</span>
            </button>
            <a href="{{ Route::has('admin.notifications.index') ? route('admin.notifications.index') : '#' }}"
                class="text-primary fw-medium small text-decoration-none"
                style="font-size: 12px;"
                data-bs-toggle="tooltip"
                data-bs-placement="top"
                data-bs-title="Buka halaman daftar seluruh pemberitahuan Anda">
                Lihat Semua <em class="icon ni ni-arrow-right ms-1"></em>
            </a>
        </div>
    </div>

    <!-- Web Audio API Synthesizer Chime -->
    <script @nonce>
        function playNotificationChime() {
            if (localStorage.getItem('app_notif_sound') === 'muted') {
                return;
            }

            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();
                const now = ctx.currentTime;

                const osc1 = ctx.createOscillator();
                const gain1 = ctx.createGain();
                osc1.type = 'sine';
                osc1.frequency.setValueAtTime(1318.51, now);
                gain1.gain.setValueAtTime(0.12, now);
                gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.3);
                osc1.connect(gain1);
                gain1.connect(ctx.destination);
                osc1.start(now);
                osc1.stop(now + 0.3);

                const osc2 = ctx.createOscillator();
                const gain2 = ctx.createGain();
                osc2.type = 'sine';
                osc2.frequency.setValueAtTime(1760, now + 0.12);
                gain2.gain.setValueAtTime(0.15, now + 0.12);
                gain2.gain.exponentialRampToValueAtTime(0.001, now + 0.5);
                osc2.connect(gain2);
                gain2.connect(ctx.destination);
                osc2.start(now + 0.12);
                osc2.stop(now + 0.5);
            } catch (e) {
                console.debug('Notification chime silent:', e);
            }
        }

        function toggleNotificationChime(btn) {
            const current = localStorage.getItem('app_notif_sound');
            const icon = document.getElementById('soundIcon');
            const text = document.getElementById('soundText');

            if (current === 'muted') {
                localStorage.setItem('app_notif_sound', 'active');
                if (icon) icon.className = 'icon ni ni-volume text-primary';
                if (text) text.innerText = 'Suara Aktif';
                playNotificationChime();
            } else {
                localStorage.setItem('app_notif_sound', 'muted');
                if (icon) icon.className = 'icon ni ni-volume-off text-muted';
                if (text) text.innerText = 'Suara Senyap';
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const current = localStorage.getItem('app_notif_sound');
            const icon = document.getElementById('soundIcon');
            const text = document.getElementById('soundText');
            if (current === 'muted') {
                if (icon) icon.className = 'icon ni ni-volume-off text-muted';
                if (text) text.innerText = 'Suara Senyap';
            }

            window.addEventListener('play-notification-sound', function () {
                playNotificationChime();
            });
        });
    </script>
</li>
