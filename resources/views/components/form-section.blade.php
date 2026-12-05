@props(['submit', 'title' => null, 'description' => null])

@php
    $hasTitle = filled($title);
@endphp

<div {{ $attributes->merge(['class' => $hasTitle ? 'md:grid md:grid-cols-3 md:gap-6' : '']) }}>
    @if ($hasTitle)
        <x-section-title>
            <x-slot name="title">{{ $title }}</x-slot>
            <x-slot name="description">{{ $description ?? '' }}</x-slot>
        </x-section-title>
    @endif

    <div class="{{ $hasTitle ? 'mt-5 md:mt-0 md:col-span-2' : 'md:mt-0' }}">
        <form wire:submit="{{ $submit }}" class="w-full">
            <div
                class="px-4 py-5 bg-white sm:p-6 card-bordered {{ isset($actions) ? 'sm:rounded-tl-md sm:rounded-tr-md' : 'sm:rounded-md' }}">
                {{-- Parent grid untuk item-item form Jetstream --}}
                <div class="grid gy-2">
                    {{ $form }}
                </div>
            </div>

            @if (isset($actions))
                <div
                    class="flex items-center justify-end px-4 py-3 text-right card-bordered sm:px-6 sm:rounded-bl-md sm:rounded-br-md">
                    {{ $actions }}
                </div>
            @endif
        </form>
    </div>
</div>
