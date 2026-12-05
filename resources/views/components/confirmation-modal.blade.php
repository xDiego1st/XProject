{{-- resources/views/components/modal.blade.php --}}
@props([
    'id' => null,
    'maxWidth' => '2xl', // sm, md, lg, xl, 2xl
])

@php
    $maxWidths = [
        'sm' => '24rem',
        'md' => '28rem',
        'lg' => '32rem',
        'xl' => '36rem',
        '2xl' => '42rem',
    ];
    $dialogMaxWidth = $maxWidths[$maxWidth] ?? $maxWidths['2xl'];
    $wireModel = $attributes->wire('model');
@endphp

{{-- ===== WRAPPER MODAL ===== --}}
<div @if ($wireModel) x-data="{ open: @entangle($attributes->wire('model')).live }"
        x-show="open"
        x-cloak
        x-on:keydown.escape.window="open = false"
        x-trap.noscroll="open" @endif
    id="{{ $id ?? 'modal-' . Str::random(6) }}" role="dialog" aria-modal="true"
    aria-labelledby="{{ $id ? $id . '-title' : 'modal-title' }}" {{-- BACKDROP + CENTERING langsung di wrapper --}}
    style="
        position: fixed;
        inset: 0;
        z-index: 10050;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(0,0,0,0.5);
        padding: 16px;
        overflow-y: auto;
    "
    {{ $attributes->except(['wire:model']) }}>
    {{-- Fallback tampil kalau tidak pakai x-show --}}
    @unless ($wireModel)
        <script @nonce>
            (function() {
                var el = document.currentScript?.parentElement;
                if (el) el.style.display = 'flex';
            })();
        </script>
    @endunless

    {{-- ===== PANEL / ISI MODAL ===== --}}
    <div class="jetstream-modal-dialog" @if ($wireModel) x-show="open"
            x-transition:enter="ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95 translate-y-2"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="ease-in duration-100"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-2" @endif
        style="
            width:100%;
            max-width:{{ $dialogMaxWidth }};
            border-radius:0.75rem;
            box-shadow:0 10px 15px -3px rgba(0,0,0,0.1),
                       0 4px 6px -4px rgba(0,0,0,0.1);
            display:flex;
            flex-direction:column;
            overflow:hidden;
            max-height:90vh;
            margin-left: auto !important;
            margin-right: auto !important;
            margin-top: 15rem !important;
        ">
        {{-- HEADER + BODY --}}
        <div style="padding:16px 16px 12px 16px;">
            <div style="display:flex; gap:12px; align-items:flex-start;">
                <div
                    style="
                        flex:0 0 auto;
                        display:flex;
                        align-items:center;
                        justify-content:center;
                        height:40px;
                        width:40px;
                        border-radius:9999px;
                        background:#fee2e2;
                    ">
                    <svg xmlns="http://www.w3.org/2000/svg" style="height:24px;width:24px;color:#dc2626;" fill="none"
                        viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                </div>

                <div style="flex:1 1 auto; min-width:0;">
                    <h3 id="{{ $id ? $id . '-title' : 'modal-title' }}"
                        class="jetstream-modal-title"
                        style="margin:0; font-size:1.125rem; line-height:1.75rem; font-weight:600;">
                        {{ $title ?? '' }}
                    </h3>

                    <div
                        class="jetstream-modal-content"
                        style="margin-top:12px; font-size:0.875rem; line-height:1.25rem; max-height:55vh; overflow:auto;">
                        {{ $content ?? '' }}
                    </div>
                </div>

                {{-- Tombol Close --}}
                @if ($wireModel)
                    <button type="button" x-on:click="open = false" aria-label="Close"
                        class="jetstream-modal-close"
                        style="margin-left:8px; border:none; background:transparent; cursor:pointer; line-height:0; padding:4px;">
                        <svg xmlns="http://www.w3.org/2000/svg" style="height:20px;width:20px;"
                            viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd"
                                d="M10 8.586l4.95-4.95 1.414 1.414L11.414 10l4.95 4.95-1.414 1.414L10 11.414l-4.95 4.95-1.414-1.414L8.586 10l-4.95-4.95L5.05 3.636 10 8.586z"
                                clip-rule="evenodd" />
                        </svg>
                    </button>
                @endif
            </div>
        </div>

        {{-- FOOTER --}}
        <div class="jetstream-modal-footer"
            style="padding:12px 16px; border-top:1px solid #e5e7eb; display:flex; justify-content:flex-end; gap:8px;">
            {{ $footer ?? '' }}
        </div>
    </div>
</div>
