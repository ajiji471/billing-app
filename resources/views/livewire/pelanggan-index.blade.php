@php
    $initials = fn (string $name): string => mb_strtoupper(mb_substr(explode(' ', $name)[0], 0, 1).mb_substr(collect(explode(' ', $name))->last(), 0, 1));
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $labels = [
        'active' => 'Aktif',
        'pending' => 'Menunggu',
        'approved' => 'Disetujui',
        'stopped' => 'Berhenti',
        'rejected' => 'Ditolak',
        'overdue' => 'Menunggak',
    ];
@endphp

<div class="space-y-4">
    <div>
        <h1 class="text-xl font-semibold">Pelanggan</h1>
        <p class="text-sm text-muted">
            {{ $counts['active'] }} aktif &middot; {{ $counts['pending'] }} menunggu pemasangan &middot; {{ $counts['stopped'] }} berhenti
        </p>
    </div>

    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <input
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Cari nama atau nomor WA..."
            aria-label="Cari pelanggan"
            class="h-11 w-full rounded-lg border border-border bg-surface-2 px-3 text-sm text-fg placeholder:text-muted focus-visible:ring-2 focus-visible:ring-primary focus:outline-none sm:max-w-xs"
        >
    </div>

    {{-- Chip filter status --}}
    <div class="flex flex-wrap gap-2">
        @foreach ($filters as $value => $label)
            <button
                type="button"
                wire:click="$set('status', '{{ $value }}')"
                wire:key="filter-{{ $value }}"
                class="rounded-full border px-3 py-1.5 text-sm {{ $status === $value ? 'border-primary bg-primary/10 text-primary' : 'border-border text-muted' }}"
                @if ($status === $value) aria-current="true" @endif
            >{{ $label }} {{ $counts[$value] }}</button>
        @endforeach
    </div>

    @if ($customers->isEmpty())
        <div class="rounded-xl border border-border bg-surface px-4 py-10 text-center">
            <p class="text-sm text-muted">Tidak ada pelanggan dengan filter ini.</p>
        </div>
    @else
        {{-- Desktop: tabel --}}
        <div class="hidden overflow-x-auto rounded-xl border border-border bg-surface md:block">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-border text-left text-xs tracking-wider text-muted">
                        <th class="px-4 py-3 font-medium">PELANGGAN</th>
                        <th class="px-4 py-3 font-medium">PAKET</th>
                        <th class="px-4 py-3 font-medium">STATUS</th>
                        <th class="px-4 py-3 font-medium">MULAI</th>
                        <th class="px-4 py-3 font-medium">BIAYA BULANAN</th>
                        <th class="px-4 py-3 text-right font-medium">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach ($customers as $customer)
                        @php $name = $customer->user?->name ?? 'Tanpa akun'; @endphp
                        <tr wire:key="customer-{{ $customer->id }}" class="hover:bg-surface-2">
                            <td class="px-4 py-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-surface-2 text-xs font-semibold">
                                        {{ $initials($name) }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium">{{ $name }}</p>
                                        <p class="whitespace-nowrap text-xs text-muted tabular-nums">WA {{ $customer->phone ?? '-' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $customer->package?->speed ?? $customer->package?->name ?? '-' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <x-badge-status :status="$customer->status" :label="$labels[$customer->status] ?? null" />
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-muted">{{ $customer->start_date?->format('M Y') ?? '-' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 tabular-nums">{{ $rupiah((int) ($customer->package?->price ?? 0)) }}</td>
                            <td class="px-4 py-3 text-right">
                                @if ($customer->phone)
                                    <a href="https://wa.me/{{ $customer->phone }}"
                                       target="_blank" rel="noopener"
                                       class="inline-flex min-h-11 items-center text-primary hover:underline">
                                        WA
                                    </a>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile: kartu --}}
        <div class="grid gap-3 md:hidden">
            @foreach ($customers as $customer)
                @php $name = $customer->user?->name ?? 'Tanpa akun'; @endphp
                <div wire:key="card-{{ $customer->id }}"
                     class="rounded-xl border border-border bg-surface p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-surface-2 text-xs font-semibold">
                                {{ $initials($name) }}
                            </span>
                            <div class="min-w-0">
                                <p class="break-words font-medium">{{ $name }}</p>
                                <p class="text-xs text-muted tabular-nums">WA {{ $customer->phone ?? '-' }}</p>
                            </div>
                        </div>
                        <x-badge-status :status="$customer->status" :label="$labels[$customer->status] ?? null" />
                    </div>
                    <div class="mt-3 flex items-center justify-between gap-3 text-sm">
                        <span class="text-muted">{{ $customer->package?->speed ?? $customer->package?->name ?? '-' }}</span>
                        <span class="font-semibold tabular-nums">{{ $rupiah((int) ($customer->package?->price ?? 0)) }}</span>
                    </div>
                    <p class="mt-1 text-xs text-muted">Mulai {{ $customer->start_date?->format('M Y') ?? '-' }}</p>
                    @if ($customer->phone)
                        <a href="https://wa.me/{{ $customer->phone }}"
                           target="_blank" rel="noopener"
                           class="mt-3 inline-flex min-h-11 items-center text-sm text-primary hover:underline">
                            Hubungi via WA →
                        </a>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="text-sm">
            {{ $customers->links() }}
        </div>
    @endif
</div>
