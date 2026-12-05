@props([
    'id' => null,
    'title' => null,
    'description' => null,
    'size' => 'lg', // sm, md, lg, xl, 2xl, full
    'maxWidth' => null,
    'persistent' => false,
    'closeOnBackdrop' => true,
    'closeOnEscape' => true,
    'showCloseButton' => true,
    'scrollable' => true,
    'centered' => true,
    'zIndex' => 1055,
    'panelClass' => '',
    'headerGradient' => null, // optional: 'primary', 'blue', etc.
])

@php
    $id = $id ?? 'modal-' . md5(uniqid((string) mt_rand(), true));

    $sizeMap = [
        'sm' => '380px',
        'md' => '500px',
        'lg' => '720px',
        'xl' => '860px',
        '2xl' => '1024px',
        'full' => 'calc(100vw - 2rem)',
    ];

    $resolvedMaxWidth = $maxWidth ?? ($sizeMap[$size] ?? '720px');
    $canCloseOnBackdrop = $closeOnBackdrop && !$persistent;
    $canCloseOnEscape = $closeOnEscape && !$persistent;
@endphp

<div
    x-data="appModal({
        id: '{{ $id }}',
        persistent: {{ $persistent ? 'true' : 'false' }},
        closeOnBackdrop: {{ $canCloseOnBackdrop ? 'true' : 'false' }},
        closeOnEscape: {{ $canCloseOnEscape ? 'true' : 'false' }}
    })"
    x-cloak
    x-show="open"
    id="{{ $id }}"
    data-app-modal="{{ $id }}"
    :data-modal-open="open ? 'true' : 'false'"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}-title"
    @if ($description || isset($descriptionSlot)) aria-describedby="{{ $id }}-desc" @endif
    @open-modal.window="
        const d = $event.detail;
        const target = typeof d === 'string' ? d : (Array.isArray(d) ? (typeof d[0] === 'string' ? d[0] : (d[0]?.id || d[0]?.targetId)) : (d?.id || d?.targetId));
        if (target === id) openModal(d);
    "
    @close-modal.window="
        const d = $event.detail;
        const target = typeof d === 'string' ? d : (Array.isArray(d) ? (typeof d[0] === 'string' ? d[0] : (d[0]?.id || d[0]?.targetId)) : (d?.id || d?.targetId));
        if (!target || target === id) closeModal();
    "
    @keydown.window="handleKeyDown($event)"
    class="app-modal-root position-fixed top-0 start-0 w-100 h-100 d-flex {{ $centered ? 'align-items-center' : 'align-items-start' }} justify-content-center p-2 p-sm-3"
    style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; width: 100vw; height: 100vh; z-index: {{ $zIndex }}; display: flex; align-items: {{ $centered ? 'center' : 'flex-start' }}; justify-content: center; overflow-y: auto;"
    {{ $attributes->except(['id', 'title', 'size', 'maxWidth', 'persistent', 'closeOnBackdrop', 'closeOnEscape', 'showCloseButton', 'scrollable', 'centered', 'zIndex', 'panelClass', 'x-data', 'x-init']) }}
>
    <!-- Backdrop Overlay -->
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="handleBackdropClick($event)"
        class="app-modal-backdrop position-fixed top-0 start-0 w-100 h-100"
        style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; width: 100vw; height: 100vh; background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px); z-index: -1;"
        aria-hidden="true"
    ></div>

    <!-- Modal Dialog Panel -->
    <div
        x-ref="modalPanel"
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-3 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-3 scale-95"
        tabindex="-1"
        class="app-modal-panel card border-0 shadow-2xl rounded-4 mx-auto {{ $centered ? 'my-auto' : 'my-4' }} {{ $panelClass }}"
        style="width: 100%; max-width: {{ $resolvedMaxWidth }}; max-height: calc(100vh - 2rem); margin: {{ $centered ? 'auto' : '2rem auto' }} !important; display: flex; flex-direction: column; position: relative; z-index: 1; background: #ffffff; border-radius: 1rem;"
    >
        {{-- Custom Header Slot OR Standard Header --}}
        @if (isset($header))
            {{ $header }}
        @elseif ($title || isset($titleSlot))
            <div class="modal-header border-0 px-4 py-3.5 d-flex align-items-center justify-content-between"
                @if ($headerGradient === 'blue' || $headerGradient === 'primary')
                    style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 50%, #0284c7 100%); color: #ffffff;"
                @else
                    style="border-bottom: 1px solid rgba(0,0,0,0.06); background: #ffffff;"
                @endif
            >
                <div class="d-flex align-items-center gap-3">
                    @if (isset($headerIcon))
                        <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm flex-shrink-0"
                            style="width: 42px; height: 42px; {{ $headerGradient ? 'background: rgba(255, 255, 255, 0.2); backdrop-filter: blur(8px); color: #ffffff;' : 'background: #eff6ff; color: #2563eb;' }} font-size: 20px;">
                            {{ $headerIcon }}
                        </div>
                    @endif
                    <div>
                        <h5 id="{{ $id }}-title" class="modal-title fw-bold mb-0 fs-5 {{ $headerGradient ? 'text-white' : 'text-dark' }}">
                            {{ $titleSlot ?? $title }}
                        </h5>
                        @if ($description || isset($descriptionSlot))
                            <p id="{{ $id }}-desc" class="small mb-0 mt-0.5 {{ $headerGradient ? 'text-white-50' : 'text-muted' }}" style="font-size: 12px;">
                                {{ $descriptionSlot ?? $description }}
                            </p>
                        @endif
                    </div>
                </div>

                @if ($showCloseButton)
                    <button
                        type="button"
                        class="btn btn-sm btn-icon rounded-circle flex-shrink-0"
                        @click="closeModal()"
                        aria-label="Tutup modal"
                        style="{{ $headerGradient ? 'background: rgba(255, 255, 255, 0.15); color: #ffffff; width: 32px; height: 32px;' : 'background: #f1f5f9; color: #64748b; width: 32px; height: 32px;' }}"
                    >
                        <em class="icon ni ni-cross"></em>
                    </button>
                @endif
            </div>
        @endif

        {{-- Modal Body --}}
        <div
            class="modal-body px-4 py-4 {{ $scrollable ? 'overflow-y-auto' : '' }}"
            style="{{ $scrollable ? 'overflow-y: auto; max-height: calc(100vh - 12rem);' : '' }} flex: 1 1 auto; background: #ffffff;"
        >
            {{ $body ?? $slot }}
        </div>

        {{-- Custom Footer Slot --}}
        @if (isset($footer))
            <div class="modal-footer border-top px-4 py-3 bg-light-subtle d-flex align-items-center justify-content-end gap-2"
                style="background: #f8fafc; border-top: 1px solid #e2e8f0; flex-shrink: 0;">
                {{ $footer }}
            </div>
        @endif
    </div>
</div>

