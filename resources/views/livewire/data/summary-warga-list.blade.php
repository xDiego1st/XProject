<div wire:init="initData">
    <div class="row">
        @foreach ($config_view as $item)
            @php
                $layout = $item['layout'] ?? [];
                $colLg = $layout['col_lg'] ?? 12;
                $colMd = $layout['col_md'] ?? 12;
                $colSm = $layout['col_sm'] ?? 12;
            @endphp

            <div class="col-lg-{{ $colLg }} col-md-{{ $colMd }} col-sm-{{ $colSm }} col-12 mb-4">
                <x-custom.etc.modern-summary-card :item="$item" :readyToLoad="$readyToLoad" />
            </div>
        @endforeach
    </div>
</div>
