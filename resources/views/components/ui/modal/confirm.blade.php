@props([
    'id' => null,
    'title' => 'Konfirmasi Tindakan',
    'message' => 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
    'confirmText' => 'Ya, Lanjutkan',
    'cancelText' => 'Batal',
    'confirmAction' => null,
    'confirmTarget' => null,
    'variant' => 'danger', // danger, warning, primary, success
    'icon' => null,
    'size' => 'md',
    'persistent' => false,
])

@php
    $id = $id ?? 'confirm-modal-' . md5(uniqid((string) mt_rand(), true));
    $target = $confirmTarget ?? $confirmAction;

    $variantConfig = [
        'danger' => [
            'btnClass' => 'btn-danger',
            'icon' => 'trash',
            'iconBg' => '#fef2f2',
            'iconColor' => '#dc2626',
            'defaultConfirm' => 'Ya, Hapus Data',
        ],
        'warning' => [
            'btnClass' => 'btn-warning text-dark',
            'icon' => 'alert-circle',
            'iconBg' => '#fffbeb',
            'iconColor' => '#d97706',
            'defaultConfirm' => 'Ya, Lanjutkan',
        ],
        'primary' => [
            'btnClass' => 'btn-primary',
            'icon' => 'help',
            'iconBg' => '#eff6ff',
            'iconColor' => '#2563eb',
            'defaultConfirm' => 'Ya, Lanjutkan',
        ],
        'success' => [
            'btnClass' => 'btn-success',
            'icon' => 'check-circle',
            'iconBg' => '#f0fdf4',
            'iconColor' => '#16a34a',
            'defaultConfirm' => 'Ya, Konfirmasi',
        ],
    ];

    $cfg = $variantConfig[$variant] ?? $variantConfig['danger'];
    $iconName = $icon ?? $cfg['icon'];
    $btnText = $confirmText !== 'Ya, Lanjutkan' ? $confirmText : $cfg['defaultConfirm'];
@endphp

<x-ui.modal
    :id="$id"
    :size="$size"
    :persistent="$persistent"
    :show-close-button="true"
    :scrollable="false"
>
    <div class="p-4 text-center">
        <!-- Variant Icon -->
        <div class="mx-auto rounded-circle d-flex align-items-center justify-content-center shadow-sm mb-3"
            style="width: 58px; height: 58px; background-color: {{ $cfg['iconBg'] }}; color: {{ $cfg['iconColor'] }}; font-size: 28px;">
            <em class="icon ni ni-{{ $iconName }}"></em>
        </div>

        <!-- Title -->
        <h5 id="{{ $id }}-title" class="fw-bold text-dark mb-2 fs-5">
            {{ $title }}
        </h5>

        <!-- Message -->
        <p id="{{ $id }}-desc" class="text-muted small mb-4" style="line-height: 1.6;">
            {{ $message }}
            {{ $slot }}
        </p>

        <!-- Action Buttons -->
        <div class="d-flex align-items-center justify-content-center gap-2 pt-2">
            <button
                type="button"
                class="btn btn-light border rounded-3 px-3 py-2 fw-semibold text-secondary"
                @click="$dispatch('close-modal', '{{ $id }}')"
            >
                <em class="icon ni ni-cross me-1"></em>
                <span>{{ $cancelText }}</span>
            </button>

            <button
                type="button"
                @if ($confirmAction) wire:click="{{ $confirmAction }}" @endif
                @if ($target)
                    wire:loading.attr="disabled"
                    wire:target="{{ $target }}"
                @endif
                class="btn {{ $cfg['btnClass'] }} rounded-3 px-4 py-2 fw-semibold shadow-sm"
            >
                @if ($target)
                    <span wire:loading.remove wire:target="{{ $target }}">
                        <em class="icon ni ni-check me-1"></em>
                        <span>{{ $btnText }}</span>
                    </span>
                    <span wire:loading wire:target="{{ $target }}">
                        <span class="spinner-border spinner-border-sm me-1.5" role="status" aria-hidden="true"></span>
                        <span>Memproses...</span>
                    </span>
                @else
                    <em class="icon ni ni-check me-1"></em>
                    <span>{{ $btnText }}</span>
                @endif
            </button>
        </div>
    </div>
</x-ui.modal>

