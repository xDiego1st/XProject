@props([
    'withTrash' => false,
    'label' => 'data',
])

@if ($withTrash)
    <div class="alert alert-danger alert-icon bg-danger-dim border-danger rounded-0 m-0 px-4 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center">
            <em class="icon ni ni-trash-empty text-danger fs-4 me-2"></em>
            <div>
                <strong class="text-danger">{{ __('table.trash.active_label') }}:</strong>
                <span class="text-dark small ms-1">
                    {{ __('table.trash.description') }}
                </span>
            </div>
        </div>
        <button type="button" wire:click="toggleSwitchTrash"
            class="btn btn-xs btn-outline-danger rounded-pill px-3">
            <em class="icon ni ni-arrow-left me-1"></em> {{ __('table.trash.exit_trash') }}
        </button>
    </div>
@endif
