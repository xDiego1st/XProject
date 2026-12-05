@props([
    'backStep' => null,
    'nextAction' => null,
    'nextLabel' => 'Lanjutkan',
    'nextIcon' => 'ni-arrow-right',
    'nextVariant' => 'primary',
    'nextDisabled' => false,
])

<div class="d-flex align-items-center justify-content-between w-100 flex-wrap gap-2">
    <div>
        @if ($backStep !== null)
            <button type="button"
                wire:click="goToStep({{ (int) $backStep }})"
                wire:loading.attr="disabled"
                wire:target="goToStep({{ (int) $backStep }})"
                class="btn btn-outline-secondary">
                <em class="icon ni ni-arrow-left me-1" wire:loading.remove wire:target="goToStep({{ (int) $backStep }})"></em>
                <span class="spinner-border spinner-border-sm me-1" style="display: none;" wire:loading wire:target="goToStep({{ (int) $backStep }})"></span>
                <span>Kembali</span>
            </button>
        @else
            {{ $left ?? '' }}
        @endif
    </div>

    <div class="d-flex align-items-center gap-2">
        {{ $extra ?? '' }}

        @if ($nextAction)
            <button type="button"
                wire:click="{{ $nextAction }}"
                wire:loading.attr="disabled"
                wire:target="{{ $nextAction }}"
                @if ($nextDisabled) disabled @endif
                class="btn btn-{{ $nextVariant }} fw-semibold">
                <span wire:loading.remove wire:target="{{ $nextAction }}">
                    <span>{{ $nextLabel }}</span>
                    <em class="icon ni {{ $nextIcon }} ms-1"></em>
                </span>
                <span style="display: none;" wire:loading wire:target="{{ $nextAction }}">
                    <span class="spinner-border spinner-border-sm me-1"></span>
                    <span>Memproses...</span>
                </span>
            </button>
        @endif
    </div>
</div>
