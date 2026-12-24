@props([
    'rows' => null,
    'columns' => [],
    'searchPlaceholder' => null,
    'searchModel' => 'search',
    'filters' => [],
    'filterModel' => 'status',
    'activeFilter' => null,
    'counts' => [],
    'emptyText' => 'Tidak ada data.',
    'cards' => '',
])

@php
    $isEmpty = $rows === null || $rows->isEmpty();
    $hasToolbar = filled($searchPlaceholder) || count($filters) > 0;
@endphp

<div class="space-y-4">
    @if ($hasToolbar)
        <x-reveal delay="0" class="space-y-3">
            @if (filled($searchPlaceholder))
                <input
                    type="search"
                    wire:model.live.debounce.300ms="{{ $searchModel }}"
                    placeholder="{{ $searchPlaceholder }}"
                    aria-label="{{ $searchPlaceholder }}"
                    class="h-11 w-full rounded-lg border border-border bg-surface-2 px-3 text-sm text-fg placeholder:text-muted focus-visible:ring-2 focus-visible:ring-primary focus:outline-none sm:max-w-sm"
                >
            @endif

            @if (count($filters) > 0)
                <div class="flex flex-wrap gap-2">
                    @foreach ($filters as $value => $label)
                        <button
                            type="button"
                            wire:click="$set('{{ $filterModel }}', '{{ $value }}')"
                            wire:key="filter-{{ $filterModel }}-{{ $value }}"
                            class="min-h-11 rounded-full border px-3 py-1.5 text-sm {{ $activeFilter === $value ? 'border-primary bg-primary/10 text-primary' : 'border-border text-muted' }}"
                            @if ($activeFilter === $value) aria-current="true" @endif
                        >{{ $label }}@if (isset($counts[$value])) {{ $counts[$value] }}@endif</button>
                    @endforeach
                </div>
            @endif
        </x-reveal>
    @endif

    @if ($isEmpty)
        <div class="rounded-xl border border-border bg-surface px-4 py-10 text-center">
            <p class="text-sm text-muted">{{ $emptyText }}</p>
        </div>
    @else
        <x-reveal delay="0" class="block">
            <div class="hidden overflow-x-auto rounded-xl border border-border bg-surface md:block">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-border text-left text-xs tracking-wider text-muted">
                            @foreach ($columns as $column)
                                @php
                                    $label = is_array($column) ? $column['label'] : $column;
                                    $alignRight = is_array($column) && ($column['align'] ?? null) === 'right';
                                @endphp
                                <th @class(['px-4 py-3 font-medium', 'text-right' => $alignRight])>{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        {{ $slot }}
                    </tbody>
                </table>
            </div>
        </x-reveal>

        <x-reveal delay="0" class="block">
            <div class="grid gap-3 md:hidden">
                {{ $cards }}
            </div>
        </x-reveal>

        @if (method_exists($rows, 'links'))
            <div class="text-sm">
                {{ $rows->links() }}
            </div>
        @endif
    @endif
</div>
