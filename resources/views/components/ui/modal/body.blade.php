@props([
    'scrollable' => true,
    'maxHeight' => 'calc(100vh - 12rem)',
])

<div {{ $attributes->merge(['class' => 'modal-body app-modal-body-surface px-4 py-4 ' . ($scrollable ? 'overflow-y-auto' : '')]) }}
     style="{{ $scrollable ? 'overflow-y: auto; max-height: ' . $maxHeight . ';' : '' }} flex: 1 1 auto;">
    {{ $slot }}
</div>

