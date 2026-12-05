<div>
    @if ($announcements->isNotEmpty())
        @once
            <style>
                .sys-announcement-banner {
                    border-radius: 12px;
                    padding: 12px 16px;
                    margin-bottom: 12px;
                    border: 1px solid transparent;
                }
                .sys-announcement-info { background: #eff6ff; border-color: #bfdbfe; color: #1e3a8a; }
                .sys-announcement-success { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
                .sys-announcement-warning { background: #fffbeb; border-color: #fde68a; color: #92400e; }
                .sys-announcement-danger { background: #fef2f2; border-color: #fecaca; color: #991b1b; }

                .dark-mode .sys-announcement-info,
                [data-theme="dark"] .sys-announcement-info,
                [data-bs-theme="dark"] .sys-announcement-info,
                html.dark-mode .sys-announcement-info,
                body.dark-mode .sys-announcement-info {
                    background: rgba(37, 99, 235, 0.16) !important;
                    border-color: rgba(96, 165, 250, 0.35) !important;
                    color: #dbeafe !important;
                }
                .dark-mode .sys-announcement-success,
                [data-theme="dark"] .sys-announcement-success,
                [data-bs-theme="dark"] .sys-announcement-success,
                html.dark-mode .sys-announcement-success,
                body.dark-mode .sys-announcement-success {
                    background: rgba(16, 185, 129, 0.16) !important;
                    border-color: rgba(52, 211, 153, 0.35) !important;
                    color: #d1fae5 !important;
                }
                .dark-mode .sys-announcement-warning,
                [data-theme="dark"] .sys-announcement-warning,
                [data-bs-theme="dark"] .sys-announcement-warning,
                html.dark-mode .sys-announcement-warning,
                body.dark-mode .sys-announcement-warning {
                    background: rgba(245, 158, 11, 0.16) !important;
                    border-color: rgba(251, 191, 36, 0.35) !important;
                    color: #fef3c7 !important;
                }
                .dark-mode .sys-announcement-danger,
                [data-theme="dark"] .sys-announcement-danger,
                [data-bs-theme="dark"] .sys-announcement-danger,
                html.dark-mode .sys-announcement-danger,
                body.dark-mode .sys-announcement-danger {
                    background: rgba(239, 68, 68, 0.18) !important;
                    border-color: rgba(248, 113, 113, 0.4) !important;
                    color: #fee2e2 !important;
                }
            </style>
        @endonce

        <div class="mb-3">
            @foreach ($announcements as $item)
                @php
                    $sev = in_array($item->severity, ['info', 'success', 'warning', 'danger'], true) ? $item->severity : 'info';
                    $icon = match ($sev) {
                        'success' => 'ni-check-circle-fill',
                        'warning' => 'ni-alert-fill',
                        'danger' => 'ni-cross-circle-fill',
                        default => 'ni-info-fill',
                    };
                @endphp
                <div class="sys-announcement-banner sys-announcement-{{ $sev }} d-flex align-items-start justify-content-between gap-3"
                    wire:key="sys-announcement-{{ $item->id }}" role="status">
                    <div class="d-flex align-items-start gap-2.5 min-w-0">
                        <em class="icon ni {{ $icon }} fs-18px mt-0.5 flex-shrink-0"></em>
                        <div class="min-w-0">
                            <div class="fw-bold fs-13px">{{ $item->title }}</div>
                            <div class="fs-12px mt-0.5">{!! $item->body !!}</div>
                            @if ($item->action_url && $item->action_label)
                                <a href="{{ $item->action_url }}" class="btn btn-xs btn-outline-primary rounded-pill mt-2">
                                    {{ $item->action_label }}
                                </a>
                            @endif
                        </div>
                    </div>
                    @if ($item->is_dismissible)
                        <button type="button"
                            class="btn btn-xs btn-icon border-0 bg-transparent opacity-75 flex-shrink-0"
                            wire:click="dismiss({{ $item->id }})"
                            wire:loading.attr="disabled"
                            wire:target="dismiss({{ $item->id }})"
                            aria-label="Tutup pengumuman"
                            title="Tutup pengumuman">
                            <span wire:loading.remove wire:target="dismiss({{ $item->id }})"><em class="icon ni ni-cross"></em></span>
                            <span wire:loading wire:target="dismiss({{ $item->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                        </button>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
