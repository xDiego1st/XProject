@props(['msg', 'target', 'color' => 'blue'])

@php
    // Definisikan map warna untuk masing-masing opsi
    $colorMap = [
        'blue' => [
            'gradient_start' => 'rgba(0, 123, 255, 0.9)',
            'gradient_end' => 'rgba(0, 83, 175, 0.95)',
            'accent' => '#3498db',
            'pen' => '#ff9800',
        ],
        'red' => [
            'gradient_start' => 'rgba(220, 53, 69, 0.9)',
            'gradient_end' => 'rgba(178, 34, 52, 0.95)',
            'accent' => '#e74c3c',
            'pen' => '#ffc107',
        ],
        'green' => [
            'gradient_start' => 'rgba(40, 167, 69, 0.9)',
            'gradient_end' => 'rgba(25, 135, 84, 0.95)',
            'accent' => '#2ecc71',
            'pen' => '#ff9800',
        ],
        'yellow' => [
            'gradient_start' => 'rgba(255, 193, 7, 0.9)',
            'gradient_end' => 'rgba(236, 151, 31, 0.95)',
            'accent' => '#f39c12',
            'pen' => '#e74c3c',
        ],
        'purple' => [
            'gradient_start' => 'rgba(111, 66, 193, 0.9)',
            'gradient_end' => 'rgba(87, 52, 152, 0.95)',
            'accent' => '#9b59b6',
            'pen' => '#f1c40f',
        ],
        'orange' => [
            'gradient_start' => 'rgba(253, 126, 20, 0.9)',
            'gradient_end' => 'rgba(224, 88, 0, 0.95)',
            'accent' => '#e67e22',
            'pen' => '#3498db',
        ],
        'teal' => [
            'gradient_start' => 'rgba(32, 201, 151, 0.9)',
            'gradient_end' => 'rgba(20, 164, 132, 0.95)',
            'accent' => '#1abc9c',
            'pen' => '#e74c3c',
        ],
        'dark' => [
            'gradient_start' => 'rgba(52, 58, 64, 0.9)',
            'gradient_end' => 'rgba(33, 37, 41, 0.95)',
            'accent' => '#495057',
            'pen' => '#ffc107',
        ],
    ];

    // Gunakan warna default jika warna yang diminta tidak ada dalam map
    $selectedColor = isset($colorMap[$color]) ? $colorMap[$color] : $colorMap['blue'];
@endphp

<div wire:loading wire:target='{{ $target }}'>
    <div class="loading-overlay loading-overlay-{{ $color }}" wire:ignore>
        <!-- Particle effect background -->
        <div class="particles">
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
        </div>

        <div class="loading-content">
            <div class="loading-icon">
                <div class="loading-spinner"></div>
                <div class="loading-inner-spinner"></div>
                <div class="loading-document"></div>
                <div class="loading-pen loading-pen-{{ $color }}"></div>
            </div>

            <div class="loading-message">
                {{ $msg }}
            </div>

            <div class="progress-bar">
                <div class="progress-fill"></div>
            </div>

            <div class="warning-message">
                <span class="warning-icon">⚠️</span>
                Mohon Jangan Menutup Aplikasi!
            </div>
        </div>
    </div>
</div>
