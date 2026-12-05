@props(['for', 'bag' => null])

@php
    $resolvedBag = $bag;
    if (! $resolvedBag && isset($errors) && $errors instanceof \Illuminate\Support\ViewErrorBag) {
        if ($errors->getBag('default')->has($for)) {
            $resolvedBag = 'default';
        } else {
            foreach ($errors->getBags() as $name => $messageBag) {
                if ($messageBag->has($for)) {
                    $resolvedBag = $name;
                    break;
                }
            }
        }
    }
    $resolvedBag = $resolvedBag ?? 'default';
@endphp

@error($for, $resolvedBag)
    <p {{ $attributes->merge(['class' => 'text-sm text-red-600']) }}>{{ $message }}</p>
@enderror
