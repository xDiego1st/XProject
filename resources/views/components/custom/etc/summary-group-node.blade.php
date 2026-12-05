@php
    $children = $node['children'] ?? [];
    $title = $node['title'] ?? '-';
    $value = $node['value'] ?? null;
    $icon = $node['icon'] ?? 'ni ni-users';
@endphp

<div class="sgc-tile">

    {{-- MAIN ROW --}}
    <div class="sgc-tile-content">

        <div class="sgc-tile-icon">
            <i class="{{ $icon }}"></i>
        </div>

        <div class="sgc-tile-text">
            <span class="sgc-tile-label">{{ $title }}</span>

            @if (!is_null($value))
                <span class="sgc-tile-val">
                    {{ number_format($value, 0, ',', '.') }}
                </span>
            @endif
        </div>

        {{-- TOGGLE BUTTON --}}
        @if (!empty($children))
            <div x-data="{ open: false }">

                <button @click="open = !open" class="sgc-btn-corner">
                    <i class="ni ni-bold-down sgc-chevron" :class="open && 'is-active'"></i>
                </button>

                {{-- CHILDREN --}}
                <div x-show="open" x-collapse x-cloak class="sgc-grid">
                    @foreach ($children as $child)
                        @include('components.custom.etc.summary-group-node', ['node' => $child])
                    @endforeach
                </div>

            </div>
        @endif

    </div>

</div>