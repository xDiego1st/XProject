<div x-data="commandPaletteShell">
    @once
        <style>
            .cmd-palette-backdrop {
                position: fixed;
                inset: 0;
                z-index: 1085;
                background: rgba(15, 23, 42, 0.55);
                backdrop-filter: blur(4px);
                display: flex;
                align-items: flex-start;
                justify-content: center;
                padding: 8vh 16px 16px;
            }
            .cmd-palette-dialog {
                width: 100%;
                max-width: 640px;
                border-radius: 16px;
                overflow: hidden;
                background: #ffffff;
                border: 1px solid #e2e8f0;
                box-shadow: 0 24px 60px -12px rgba(15, 23, 42, 0.35);
            }
            .cmd-palette-item {
                display: flex;
                align-items: center;
                gap: 12px;
                padding: 10px 14px;
                border-radius: 10px;
                text-decoration: none;
                color: #0f172a;
                transition: background-color 0.15s ease;
            }
            .cmd-palette-item:hover {
                background: #eef2ff;
                color: #3730a3;
            }
            .dark-mode .cmd-palette-dialog,
            [data-theme="dark"] .cmd-palette-dialog,
            [data-bs-theme="dark"] .cmd-palette-dialog,
            html.dark-mode .cmd-palette-dialog,
            body.dark-mode .cmd-palette-dialog {
                background: #141c26 !important;
                border-color: #2b3d52 !important;
                color: #e2e8f0 !important;
            }
            .dark-mode .cmd-palette-item,
            [data-theme="dark"] .cmd-palette-item,
            [data-bs-theme="dark"] .cmd-palette-item,
            html.dark-mode .cmd-palette-item,
            body.dark-mode .cmd-palette-item {
                color: #e2e8f0 !important;
            }
            .dark-mode .cmd-palette-item:hover,
            [data-theme="dark"] .cmd-palette-item:hover,
            [data-bs-theme="dark"] .cmd-palette-item:hover,
            html.dark-mode .cmd-palette-item:hover,
            body.dark-mode .cmd-palette-item:hover {
                background: rgba(99, 102, 241, 0.18) !important;
                color: #ffffff !important;
            }
        </style>
    @endonce

    @if ($isOpen)
        <div class="cmd-palette-backdrop" role="dialog" aria-modal="true" aria-label="Global Command Palette"
            wire:click.self="close">
            <div class="cmd-palette-dialog">
                <div class="d-flex align-items-center gap-2 px-3 py-2.5 border-bottom">
                    <em class="icon ni ni-search fs-18px text-primary"></em>
                    <input id="global-command-palette-input"
                        type="text"
                        class="form-control border-0 shadow-none bg-transparent fs-14px"
                        wire:model.live.debounce.250ms="query"
                        placeholder="{{ __('navigation.command_palette.placeholder') }}"
                        autocomplete="off"
                        autofocus />
                    <span wire:loading wire:target="query" style="display: none;">
                        <span class="spinner-border spinner-border-sm text-primary"></span>
                    </span>
                    <button type="button" class="btn btn-xs btn-icon btn-light rounded-circle" wire:click="close" aria-label="{{ __('navigation.command_palette.close_aria') }}">
                        <em class="icon ni ni-cross"></em>
                    </button>
                </div>

                <div class="p-2" style="max-height: 62vh; overflow-y: auto;">
                    @forelse ($groups as $group)
                        <div class="mb-2" wire:key="cmd-group-{{ $group['key'] }}">
                            <div class="px-2 py-1 text-uppercase fw-bold text-muted fs-11px">
                                {{ $group['label'] }}
                            </div>
                            @foreach ($group['items'] as $idx => $item)
                                <a href="{{ $item['url'] }}"
                                    wire:click="close"
                                    wire:key="cmd-item-{{ $group['key'] }}-{{ $idx }}"
                                    class="cmd-palette-item">
                                    <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-dim text-primary flex-shrink-0"
                                        style="width: 34px; height: 34px;">
                                        <em class="icon {{ $item['icon'] }}"></em>
                                    </span>
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="fw-semibold fs-13px text-truncate">{{ ui_trans($item['title']) }}</div>
                                        <div class="text-muted fs-11px text-truncate">{{ ui_trans($item['subtitle']) }}</div>
                                    </div>
                                    <span class="badge badge-soft-indigo rounded-pill px-2 py-0.5 fs-10px flex-shrink-0">
                                        {{ ui_trans($item['category']) }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted">
                            <em class="icon ni ni-search fs-2 d-block mb-1 opacity-50"></em>
                            <div class="fs-13px">{{ __('navigation.command_palette.empty') }}</div>
                        </div>
                    @endforelse
                </div>

                <div class="px-3 py-2 border-top d-flex align-items-center justify-content-between text-muted fs-11px">
                    <span>{{ app()->getLocale() === 'en' ? 'Automatically filtered by IAM authorization & active extensions' : 'Terfilter otomatis sesuai otorisasi IAM & ekstensi aktif' }}</span>
                    <span><kbd>Ctrl</kbd> + <kbd>K</kbd> • <kbd>Esc</kbd> {{ __('navigation.command_palette.hint_close') }}</span>
                </div>
            </div>
        </div>
    @endif
</div>
