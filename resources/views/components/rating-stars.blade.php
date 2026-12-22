@props(['score' => 0, 'label' => null, 'size' => 'size-4'])

@php
    $value = max(0, min(5, (float) $score));
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-0.5']) }} role="img" aria-label="{{ $label ?? number_format($value, 1, ',', '.').' dari 5 bintang' }}">
    @for ($i = 1; $i <= 5; $i++)
        @php
            $fill = max(0, min(1, $value - ($i - 1)));
        @endphp
        <span class="relative inline-block shrink-0 {{ $size }}" aria-hidden="true">
            <x-star-icon :filled="false" class="block {{ $size }} text-muted/40" />
            @if ($fill > 0)
                <span class="absolute inset-y-0 left-0 overflow-hidden" style="width: {{ round($fill * 100, 2) }}%">
                    <x-star-icon :filled="true" class="block {{ $size }} text-warning" />
                </span>
            @endif
        </span>
    @endfor
</span>
