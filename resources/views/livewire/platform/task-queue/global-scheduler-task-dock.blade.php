<div>
    <div id="global-scheduler-task-dock"
        x-data="schedulerTaskDock($wire)"
        data-initial-tasks="{{ json_encode($tasks) }}"
        data-initial-active-token="{{ $activeToken ?? '' }}"
        data-start-collapsed="{{ $startCollapsed ? '1' : '0' }}"
        x-show="hasTasks()"
        x-cloak
        x-on:scheduler-task-started.window="handleExternalStart($event)"
        x-on:scheduler-task-dismissed.window="handleExternalSync()"
        x-on:scheduler-task-cancelled.window="handleExternalSync()"
        x-on:livewire:navigated.window="handlePageNavigated()"
        :class="dockSizeClass()"
        class="bottom-0 m-4 position-fixed end-0 master-container">

        <div class="neon-flow-line"></div>

        <div class="glass-master-card">
            <template x-if="hasActiveTask()">
                <div>
                    {{-- Header (tampil penuh saat expanded; pakai template x-if agar tidak bentrok .d-flex !important) --}}
                    <template x-if="isExpanded()">
                        <div class="header-section d-flex align-items-center justify-content-between">
                            <div class="gap-2 d-flex align-items-center flex-wrap">
                                <span class="live-indicator" :class="activeIndicatorClass()">
                                    <span class="dot"></span>
                                    <span class="pulse"></span>
                                </span>
                                <span class="system-text">SCHEDULER TASK V.1.0</span>
                                <template x-if="hasTasks()">
                                    <span class="badge scheduler-count-badge rounded-pill px-2 py-0.5 fw-bold"
                                        x-text="taskCountBadgeText()"></span>
                                </template>
                            </div>
                            <button type="button"
                                @click="toggleMinimize()"
                                class="control-btn"
                                title="Ciutkan ke Mode Mini">
                                <i class="ni ni-chevron-down"></i>
                            </button>
                        </div>
                    </template>

                    {{-- Expanded Body --}}
                    <template x-if="isExpanded()">
                        <div class="p-3 p-sm-4">
                            {{-- Switcher antar tugas bila ada lebih dari 1 tugas --}}
                            <template x-if="hasMultipleTasks()">
                                <div class="scheduler-task-pills mb-3">
                                    <template x-for="taskItem in tasks" :key="taskItem.token">
                                        <button type="button"
                                            @click="selectTaskItem(taskItem)"
                                            class="scheduler-task-pill"
                                            :class="pillItemClass(taskItem)"
                                            :title="taskItem.title">
                                            <span class="scheduler-pill-dot" :class="pillDotClass(taskItem)"></span>
                                            <span class="text-truncate" x-text="taskItem.title"></span>
                                        </button>
                                    </template>
                                </div>
                            </template>

                            <div class="mb-3">
                                <div class="d-flex align-items-start justify-content-between gap-2 mb-1">
                                    <h6 class="mb-0 title-glowing fs-6" x-text="activeTitle()"></h6>
                                    <template x-if="hasAttemptBadge()">
                                        <span class="badge scheduler-attempt-badge rounded-pill px-2 py-0.5 flex-shrink-0"
                                            x-text="activeAttemptBadgeText()"></span>
                                    </template>
                                </div>
                                <p class="subtitle-text" x-text="activeSubtitle()"></p>
                            </div>

                            {{-- Alert saat antrean macet / tertunda --}}
                            <template x-if="isActiveStalled()">
                                <div class="scheduler-warning-box mb-3">
                                    <div class="scheduler-warning-title">
                                        <i class="ni ni-alert-circle me-1"></i>
                                        ANTREAN MENUNGGU TERLALU LAMA
                                    </div>
                                    <div class="scheduler-warning-text" x-text="activeStallReason()"></div>
                                </div>
                            </template>

                            {{-- Alert saat sedang dijadwalkan ulang otomatis --}}
                            <template x-if="isActiveRetrying()">
                                <div class="scheduler-retry-box mb-3">
                                    <div class="scheduler-retry-title">
                                        <i class="ni ni-reload me-1"></i>
                                        UJI COBA ULANG OTOMATIS DIJADWALKAN
                                    </div>
                                    <div class="scheduler-retry-text" x-text="activeRetryReason()"></div>
                                </div>
                            </template>

                            <div class="mb-3">
                                <div class="mb-2 d-flex justify-content-between align-items-end">
                                    <span class="label-tech">KEMAJUAN SERVER</span>
                                    <span class="number-glowing" x-text="activePercentText()"></span>
                                </div>
                                <div class="progress-track-premium">
                                    <div class="progress-fill-neon"
                                        :class="activeProgressFillClass()"
                                        :style="activeProgressWidthStyle()">
                                        <template x-if="isActiveRunningOrRetrying()">
                                            <div class="scanning-light"></div>
                                        </template>
                                    </div>
                                </div>
                                <div class="mt-3 row gx-0 status-grid">
                                    <div class="col-6 border-end border-light-2">
                                        <span class="grid-label">BERHASIL</span>
                                        <span class="grid-value" x-text="activeDoneFormatted()"></span>
                                    </div>
                                    <div class="col-6 ps-3">
                                        <span class="grid-label text-end">TARGET</span>
                                        <span class="grid-value text-end" x-text="activeTotalFormatted()"></span>
                                    </div>
                                </div>
                            </div>

                            {{-- Footer Aksi Saat Running / Retrying --}}
                            <template x-if="isActiveRunningOrRetrying()">
                                <div class="d-grid gap-2">
                                    <div class="safety-box server-safe-box">
                                        <div class="server-safe-title">
                                            <i class="ni ni-server me-1"></i>
                                            DIPROSES DI SERVER &bull; AMAN PINDAH HALAMAN / TUTUP BROWSER
                                        </div>
                                        <div class="server-safe-sub">
                                            Progres disimpan otomatis dan dapat dipulihkan lintas sesi.
                                        </div>
                                    </div>

                                    {{-- State Default: 1 Tombol Batalkan Tugas (+ Coba Ulang bila macet) --}}
                                    <template x-if="isNotConfirmingCancel()">
                                        <div class="d-flex align-items-center gap-2">
                                            <template x-if="canShowStalledRetry()">
                                                <button type="button"
                                                    @click="retryActiveTask()"
                                                    :disabled="isBusyOnActive()"
                                                    class="scheduler-retry-btn flex-fill d-inline-flex align-items-center justify-content-center gap-1">
                                                    <span x-show="isNotBusyRetrying()">
                                                        <i class="ni ni-reload me-1"></i> Coba Ulang
                                                    </span>
                                                    <span x-show="isBusyRetrying()" x-cloak>
                                                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                                        Memproses...
                                                    </span>
                                                </button>
                                            </template>

                                            <button type="button"
                                                @click="requestCancelActiveTask()"
                                                :disabled="isBusyOnActive()"
                                                class="scheduler-cancel-btn flex-fill d-inline-flex align-items-center justify-content-center gap-1">
                                                <span x-show="isNotBusyCancelling()">
                                                    <i class="ni ni-cross-circle me-1"></i> Batalkan Tugas
                                                </span>
                                                <span x-show="isBusyCancelling()" x-cloak>
                                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                                    Membatalkan...
                                                </span>
                                            </button>
                                        </div>
                                    </template>

                                    {{-- State Konfirmasi: Terlihat hanya setelah tombol Batalkan Tugas diklik --}}
                                    <template x-if="isConfirmingCancel()">
                                        <div class="d-flex align-items-center gap-2">
                                            <button type="button"
                                                @click="confirmCancelActiveTask()"
                                                :disabled="isBusyOnActive()"
                                                class="scheduler-cancel-confirm-btn flex-fill d-inline-flex align-items-center justify-content-center gap-1">
                                                <i class="ni ni-check-circle me-1"></i> Yakin Batalkan?
                                            </button>
                                            <button type="button"
                                                @click="abortCancelConfirm()"
                                                class="scheduler-secondary-btn">
                                                Kembali
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            {{-- Footer Aksi Saat Done / Failed / Cancelled --}}
                            <template x-if="isNotActiveStatus()">
                                <div class="d-grid gap-2">
                                    <template x-if="canShowDownload()">
                                        <a :href="activeDownloadUrl()"
                                            class="btn-neon-blue-premium d-inline-flex align-items-center justify-content-center text-decoration-none">
                                            <i class="ni ni-download me-2"></i>
                                            <span>UNDUH FILE HASIL</span>
                                        </a>
                                    </template>

                                    <template x-if="canShowManualRetry()">
                                        <button type="button"
                                            @click="retryActiveTask()"
                                            :disabled="isBusyOnActive()"
                                            class="scheduler-retry-btn d-inline-flex align-items-center justify-content-center gap-1 py-2">
                                            <span x-show="isNotBusyRetrying()">
                                                <i class="ni ni-reload me-1"></i> COBA ULANG TUGAS
                                            </span>
                                            <span x-show="isBusyRetrying()" x-cloak>
                                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                                MENJADWALKAN ULANG...
                                            </span>
                                        </button>
                                    </template>

                                    <div class="d-flex align-items-center gap-2">
                                        <template x-if="canShowNavigateSource()">
                                            <a :href="activeSourceUrl()" wire:navigate
                                                class="scheduler-secondary-btn text-decoration-none text-center flex-fill">
                                                <i class="ni ni-external me-1"></i> Buka Halaman
                                            </a>
                                        </template>

                                        <button type="button"
                                            @click="dismissActiveTask()"
                                            class="btn-neon-blue-premium py-2.5 flex-fill"
                                            :class="activeDismissBtnClass()">
                                            <span x-text="activeDismissLabel()"></span>
                                            <i class="ni ni-check-circle ms-1"></i>
                                        </button>
                                    </div>

                                    <template x-if="hasMultipleFinished()">
                                        <button type="button"
                                            @click="dismissAllFinished()"
                                            class="btn btn-xs btn-link text-muted text-decoration-none py-0">
                                            Bersihkan semua tugas selesai (<span x-text="finishedCount()"></span>)
                                        </button>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>

                    {{-- Collapsed Mode (Smart Capsule) --}}
                    <template x-if="isMinimized()">
                        <div @click="toggleMinimize()" class="smart-capsule-mode" title="Klik untuk melihat detail progres tugas">
                            <div class="circular-progress-box">
                                <svg viewBox="0 0 36 36" class="circle-svg">
                                    <path class="circle-bg"
                                        d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                                    <path class="circle-active"
                                        :class="capsuleCircleActiveClass()"
                                        :stroke-dasharray="capsuleStrokeDasharray()"
                                        d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                                </svg>
                                <span class="circle-percent" x-text="activePercentText()"></span>
                            </div>
                            <div class="mini-meta flex-grow-1" style="min-width: 0;">
                                <span class="mini-title text-truncate" x-text="activeTitle()"></span>
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    <span class="mini-badge"
                                        :class="capsuleStatusBadgeClass()"
                                        x-text="capsuleStatusText()"></span>
                                    <template x-if="hasExtraTasks()">
                                        <span class="mini-extra-badge" x-text="extraTasksBadgeText()"></span>
                                    </template>
                                </div>
                            </div>
                            <template x-if="canDismissFromCapsule()">
                                <button type="button"
                                    @click.stop="dismissTaskFromCapsule()"
                                    class="capsule-dismiss-btn"
                                    title="Tutup tugas selesai">
                                    <i class="ni ni-cross"></i>
                                </button>
                            </template>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </div>
</div>
