@props([
    'steps' => [],
    'current' => null,
    'currentStep' => null,
    'maxStepReached' => 1,
    'accent' => 'indigo',
    'allowStepBack' => false,
    'stepClickMethod' => 'goToStep',
])

@php
    $activeKey = $current ?? $currentStep ?? 1;
    $normalized = [];
    $seq = 1;

    foreach ($steps as $rawKey => $rawStep) {
        if (is_array($rawStep)) {
            $key = $rawStep['key'] ?? $rawKey;
            $normalized[] = [
                'key' => $key,
                'number' => $rawStep['number'] ?? $seq,
                'label' => $rawStep['label'] ?? (string) $key,
                'short' => $rawStep['short'] ?? ($rawStep['label'] ?? (string) $key),
                'is_final' => (bool) ($rawStep['is_final'] ?? false),
            ];
        } else {
            $key = is_int($rawKey) ? $rawKey : $seq;
            $normalized[] = [
                'key' => $key,
                'number' => $seq,
                'label' => (string) $rawStep,
                'short' => (string) $rawStep,
                'is_final' => false,
            ];
        }
        $seq++;
    }

    $currentIndex = 0;
    foreach ($normalized as $idx => $step) {
        if ((string) $step['key'] === (string) $activeKey) {
            $currentIndex = $idx;
            break;
        }
    }

    $totalSteps = count($normalized);
@endphp

<div {{ $attributes->merge(['class' => 'iw-stepper iw-accent-' . $accent]) }} role="navigation" aria-label="Tahapan Wizard Impor">
    @foreach ($normalized as $idx => $step)
        @php
            $isPast = $idx < $currentIndex;
            $isActive = $idx === $currentIndex;
            $isDone = $isPast || ($isActive && ($step['is_final'] || ($totalSteps > 1 && $idx === $totalSteps - 1)));
            $stateClasses = trim(($isActive ? 'active ' : '') . ($isDone ? 'completed' : ''));
            $isReachable = is_numeric($step['key']) ? ((int) $step['key'] <= (int) $maxStepReached) : $isPast;
            $canClick = $allowStepBack && ! $isActive && ($isPast || $isReachable) && ! empty($stepClickMethod);
            $argLiteral = is_numeric($step['key']) ? (int) $step['key'] : "'" . addslashes((string) $step['key']) . "'";
        @endphp

        <div class="iw-step-item {{ $stateClasses }} {{ $canClick ? 'is-clickable' : '' }}"
            @if ($canClick)
                role="button"
                tabindex="0"
                wire:click="{{ $stepClickMethod }}({{ $argLiteral }})"
            @endif>
            <span class="iw-step-badge">
                @if ($isDone)
                    <em class="icon ni ni-check"></em>
                @else
                    {{ $step['number'] }}
                @endif
            </span>
            <span class="d-none d-lg-inline">{{ $step['label'] }}</span>
            <span class="d-lg-none">{{ $step['short'] }}</span>
        </div>

        @if (! $loop->last)
            <div class="iw-step-line {{ $isPast ? 'completed' : '' }}" aria-hidden="true"></div>
        @endif
    @endforeach
</div>
