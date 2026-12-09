@props(['delay' => 0])

<div
    {{ $attributes->merge(['class' => 'reveal']) }}
    style="--d: {{ (int) $delay }}ms"
    x-data="{ shown: false }"
    x-intersect.once.threshold.15="shown = true"
    :class="{ 'is-in': shown }"
>{{ $slot }}</div>