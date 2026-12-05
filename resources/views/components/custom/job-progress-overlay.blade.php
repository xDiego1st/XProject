@if (property_exists($this, 'jobProgress') && $this->jobProgress)
    <div wire:key="job-progress-widget-{{ $this->jobToken ?? ($this->jobProgress['status'] ?? 'done') }}"
        x-data="jobProgressOverlayFallback($wire)"
        data-token="{{ (string) ($this->jobToken ?? '') }}"
        data-status="{{ (string) ($this->jobProgress['status'] ?? 'running') }}"
        data-title="{{ (string) ($this->jobProgress['title'] ?? 'Memproses...') }}"
        data-message="{{ (string) ($this->jobProgress['display_message'] ?? ($this->jobProgress['message'] ?? 'Menunggu respon server')) }}"
        data-percent="{{ (int) ($this->jobProgress['percent'] ?? 0) }}"
        data-done="{{ (int) ($this->jobProgress['done'] ?? 0) }}"
        data-total="{{ (int) ($this->jobProgress['total'] ?? 0) }}"
        x-show="shouldShowFallback"
        x-cloak
        x-on:scheduler-task-finished.window="handleGlobalFinished($event)"
        x-on:scheduler-task-dismissed.window="handleGlobalDismissed($event)"
        x-on:livewire:navigating.window="destroy()"
        :class="containerSizeClass"
        class="bottom-0 m-4 position-fixed end-0 master-container" style="z-index: 9999; display: none;">

        <div class="neon-flow-line"></div>

        <div class="glass-master-card">
            <div class="header-section d-flex align-items-center justify-content-between">
                <div class="gap-2 d-flex align-items-center">
                    <span class="live-indicator">
                        <span class="dot"></span>
                        <span class="pulse"></span>
                    </span>
                    <span class="system-text">Scheduler Task V.1.0</span>
                </div>
                <button type="button" @click="toggleMinimize" class="control-btn">
                    <i class="ni" :class="minimizeIconClass"></i>
                </button>
            </div>

            <div x-show="isExpanded" x-collapse>
                <div class="p-4">
                    <div class="mb-4">
                        <h4 class="mb-1 title-glowing" x-text="title"></h4>
                        <p class="subtitle-text" x-text="message"></p>
                    </div>

                    <div class="mb-4">
                        <div class="mb-2 d-flex justify-content-between align-items-end">
                            <span class="label-tech">KEMAJUAN SISTEM</span>
                            <span class="number-glowing" x-text="percentText"></span>
                        </div>
                        <div class="progress-track-premium">
                            <div class="progress-fill-neon" :style="progressWidthStyle">
                                <div class="scanning-light"></div>
                            </div>
                        </div>
                        <div class="mt-3 row gx-0 status-grid">
                            <div class="col-6 border-end border-light-2">
                                <span class="grid-label">BERHASIL</span>
                                <span class="grid-value" x-text="doneFormatted"></span>
                            </div>
                            <div class="col-6 ps-3">
                                <span class="grid-label text-end">TARGET</span>
                                <span class="grid-value text-end" x-text="totalFormatted"></span>
                            </div>
                        </div>
                    </div>

                    @php
                        $overlayStatus = $this->jobProgress['status'] ?? 'running';
                        $isOverlayActive = in_array($overlayStatus, ['running', 'retrying'], true);
                    @endphp

                    @if ($overlayStatus === 'done')
                        <div x-data="jobProgressCountdown($wire, 5)">
                            <button type="button"
                                wire:click="clearJobProgress"
                                wire:loading.attr="disabled"
                                wire:target="clearJobProgress"
                                class="btn-neon-blue-premium">
                                <span wire:loading.remove wire:target="clearJobProgress">
                                    <span>KONFIRMASI SELESAI (Tutup otomatis <span x-text="countdown"></span>d)</span>
                                    <i class="ni ni-check-circle ms-2"></i>
                                </span>
                                <span wire:loading wire:target="clearJobProgress" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                    <span>Menutup...</span>
                                </span>
                            </button>
                        </div>
                    @elseif (!$isOverlayActive)
                        <div class="d-grid gap-2">
                            @if (!empty($this->jobProgress['can_retry']))
                                <button type="button"
                                    wire:click="retryJobProgress"
                                    wire:loading.attr="disabled"
                                    wire:target="retryJobProgress"
                                    class="btn-neon-blue-premium">
                                    <span wire:loading.remove wire:target="retryJobProgress">
                                        <i class="ni ni-reload me-1"></i>
                                        <span>COBA ULANG TUGAS</span>
                                    </span>
                                    <span wire:loading wire:target="retryJobProgress" style="display: none;">
                                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                        <span>Menjadwalkan ulang...</span>
                                    </span>
                                </button>
                            @endif

                            <button type="button"
                                wire:click="clearJobProgress"
                                wire:loading.attr="disabled"
                                wire:target="clearJobProgress"
                                class="btn btn-sm btn-outline-secondary rounded-3 w-100">
                                <span wire:loading.remove wire:target="clearJobProgress">
                                    <span>TUTUP</span>
                                </span>
                                <span wire:loading wire:target="clearJobProgress" style="display: none;">
                                    <span>Menutup...</span>
                                </span>
                            </button>
                        </div>
                    @else
                        <div class="d-grid gap-2">
                            <div class="safety-box">
                                <div class="shimmer-gold">DIPROSES DI SERVER &bull; AMAN PINDAH HALAMAN / TUTUP BROWSER</div>
                            </div>
                            <button type="button"
                                wire:click="cancelJobProgress"
                                wire:loading.attr="disabled"
                                wire:target="cancelJobProgress"
                                class="btn btn-sm btn-outline-danger rounded-3 w-100">
                                <span wire:loading.remove wire:target="cancelJobProgress">
                                    <i class="ni ni-cross-circle me-1"></i>
                                    <span>Batalkan Tugas</span>
                                </span>
                                <span wire:loading wire:target="cancelJobProgress" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                    <span>Membatalkan...</span>
                                </span>
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            <div x-show="minimized" @click="expand" class="smart-capsule-mode" style="display: none;">
                <div class="circular-progress-box">
                    <svg viewBox="0 0 36 36" class="circle-svg">
                        <path class="circle-bg"
                            d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                        <path class="circle-active"
                            :stroke-dasharray="capsuleDasharray"
                            d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                    </svg>
                    <span class="circle-percent" x-text="percentText"></span>
                </div>
                <div class="mini-meta">
                    <span class="mini-title text-truncate" x-text="title"></span>
                    <span class="mini-badge">AKTIF</span>
                </div>
            </div>
        </div>
    </div>
@endif

@once
    @push('scripts')
        <script @nonce>
            (function () {
                if (typeof window.jobProgressOverlayFallback !== 'function') {
                    window.jobProgressOverlayFallback = function (wire) {
                        return {
                            hasGlobalDock: true,
                            token: '',
                            minimized: false,
                            status: 'running',
                            title: 'Memproses...',
                            message: 'Menunggu respon server',
                            percent: 0,
                            done: 0,
                            total: 0,
                            pollTimer: null,
                            polling: false,

                            init() {
                                const ds = (this.$el && this.$el.dataset) ? this.$el.dataset : {};
                                this.token = ds.token || '';
                                this.status = ds.status || 'running';
                                this.title = ds.title || 'Memproses...';
                                this.message = ds.message || 'Menunggu respon server';
                                this.percent = parseInt(ds.percent || '0', 10) || 0;
                                this.done = parseInt(ds.done || '0', 10) || 0;
                                this.total = parseInt(ds.total || '0', 10) || 0;
                                this.hasGlobalDock = Boolean(window.__appGlobalSchedulerDockActive || document.getElementById('global-scheduler-task-dock'));

                                if (!this.hasGlobalDock && (this.status === 'running' || this.status === 'retrying')) {
                                    this.pollTimer = setInterval(() => this.tick(), 1500);
                                }
                            },

                            destroy() {
                                if (this.pollTimer) {
                                    clearInterval(this.pollTimer);
                                    this.pollTimer = null;
                                }
                            },

                            get shouldShowFallback() { return !this.hasGlobalDock; },
                            get isExpanded() { return !this.minimized; },
                            get containerSizeClass() { return this.minimized ? 'widget-minimized' : 'widget-expanded'; },
                            get minimizeIconClass() { return this.minimized ? 'ni-chevron-up' : 'ni-chevron-down'; },
                            get percentText() { return this.percent + '%'; },
                            get progressWidthStyle() { return 'width: ' + this.percent + '%'; },
                            get capsuleDasharray() { return this.percent + ', 100'; },
                            get doneFormatted() { return new Intl.NumberFormat('id-ID').format(this.done); },
                            get totalFormatted() { return new Intl.NumberFormat('id-ID').format(this.total); },

                            toggleMinimize() { this.minimized = !this.minimized; },
                            expand() { this.minimized = false; },

                            handleGlobalFinished(ev) {
                                const detail = ev && ev.detail ? ev.detail : ev;
                                const payload = Array.isArray(detail) ? detail[0] : detail;
                                const tokens = payload && Array.isArray(payload.tokens) ? payload.tokens : [];
                                if (this.token && tokens.includes(this.token) && wire && typeof wire.pollJobProgress === 'function') {
                                    wire.pollJobProgress(true);
                                }
                            },

                            handleGlobalDismissed(ev) {
                                const detail = ev && ev.detail ? ev.detail : ev;
                                const payload = Array.isArray(detail) ? detail[0] : detail;
                                const dismissedToken = payload && payload.token ? payload.token : null;
                                if ((!dismissedToken || dismissedToken === this.token) && wire && typeof wire.clearJobProgress === 'function') {
                                    this.status = 'done';
                                    wire.clearJobProgress();
                                }
                            },

                            async tick() {
                                if (this.hasGlobalDock || this.polling || (this.status !== 'running' && this.status !== 'retrying')) return;
                                if (!wire || typeof wire.fetchJobProgressJson !== 'function') return;
                                this.polling = true;
                                try {
                                    const data = await wire.fetchJobProgressJson();
                                    if (data && typeof data === 'object') {
                                        this.title = data.title ?? this.title;
                                        this.percent = parseInt(data.percent ?? this.percent, 10) || 0;
                                        this.done = parseInt(data.done ?? this.done, 10) || 0;
                                        this.total = parseInt(data.total ?? this.total, 10) || 0;
                                        const rawMsg = String(data.display_message ?? data.message ?? this.message);
                                        const isDownload = rawMsg.startsWith('DOWNLOAD:') || Boolean(data.has_download);
                                        this.message = isDownload ? 'File berhasil di-generate. Memulai unduhan...' : rawMsg;
                                        this.status = data.status ?? this.status;

                                        if ((this.status !== 'running' && this.status !== 'retrying') || isDownload) {
                                            this.destroy();
                                            await wire.pollJobProgress();
                                        }
                                    }
                                } catch {
                                    // Transient network failure
                                } finally {
                                    this.polling = false;
                                }
                            },
                        };
                    };
                }
                const register = () => {
                    if (window.Alpine && typeof window.Alpine.data === 'function') {
                        window.Alpine.data('jobProgressOverlayFallback', window.jobProgressOverlayFallback);
                    }
                };
                register();
                document.addEventListener('alpine:init', register);
            })();
        </script>
    @endpush
@endonce
