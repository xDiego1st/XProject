@props([
    'method', // Nama method Livewire (wajib)
    'icon', // Nama ikon Nio (wajib untuk tombol ikon saja)
    'tooltip' => null, // Tooltip
    'color' => 'primary', // Warna background
    'outline' => 'danger', // Warna outline
    'textColor' => 'white', // Warna ikon
    'rounded' => true, // Rounded class
])

@php
    $classes = ['btn', 'btn-icon', 'btn-trigger', "bg-{$color}", "btn-outline-{$outline}", "link-{$textColor}"];

    if ($rounded) {
        $classes[] = 'round-sm';
    }

    $classes[] = 'p-1';
    $btnClass = implode(' ', $classes);
@endphp

<button wire:click.prevent="{{ $method }}" wire:loading.attr="disabled" wire:target="{{ $method }}"
    type="button" class="{{ $btnClass }}"
    @if ($tooltip) data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $tooltip }}" @endif
    {{ $attributes }}>
    <span wire:loading.remove wire:target="{{ $method }}">
        <em class="text-{{ $textColor }} icon ni ni-{{ $icon }}"></em>
    </span>
    <span wire:loading wire:target="{{ $method }}">
        <i class="spinner-border spinner-border-sm text-{{ $textColor }}"></i>
    </span>
</button>
