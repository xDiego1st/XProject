@props(['insight'])

@if ($insight)
    <div class="alert alert-{{ $insight['type'] }} alert-icon mt-3">
        @if (isset($insight['icon']))
            <em class="icon ni ni-{{ $insight['icon'] }}"></em>
        @endif
        <strong>Insight:</strong> {{ $insight['message'] }}
    </div>
@endif
