@php
    $initials = fn (string $name): string => mb_strtoupper(mb_substr(explode(' ', $name)[0], 0, 1).mb_substr(collect(explode(' ', $name))->last(), 0, 1));
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
@endphp

<div class="space-y-4">
    <div>
        <h1 class="text-xl font-semibold">Paket</h1>
        <p class="text-sm text-muted">{{ $counts['semua'] }} paket &middot; {{ $activeSubscribers }} pelanggan aktif</p>
    </div>

    <input
        type="search"
        wire:model.live.debounce.300ms="search"
        placeholder="Cari nama atau kecepatan..."
        aria-label="Cari paket"
        class="h-11 w-full rounded-lg border border-border bg-surface-2 px-3 text-sm text-fg placeholder:text-muted focus-visible:ring-2 focus-visible:ring-primary focus:outline-none sm:max-w-xs"
    >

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

    @if ($packages->isEmpty())
        <div class="rounded-xl border border-border bg-surface px-4 py-10 text-center">
            <p class="text-sm text-muted">Tidak ada paket dengan filter ini.</p>
        </div>
    @else
        {{-- Desktop: tabel --}}
        <div class="hidden overflow-x-auto rounded-xl border border-border bg-surface md:block">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-border text-left text-xs tracking-wider text-muted">
                        <th class="px-4 py-3 font-medium">PAKET</th>
                        <th class="px-4 py-3 font-medium">KECEPATAN</th>
                        <th class="px-4 py-3 font-medium">STATUS</th>
                        <th class="px-4 py-3 font-medium">PELANGGAN</th>
                        <th class="px-4 py-3 font-medium">HARGA</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach ($packages as $package)
                        <tr wire:key="package-{{ $package->id }}" class="hover:bg-surface-2">
                            <td class="px-4 py-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-surface-2 text-xs font-semibold">
                                        {{ $initials($package->name) }}
                                    </span>
                                    <p class="truncate font-medium">{{ $package->name }}</p>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $package->speed }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <x-badge-status :status="$package->is_active ? 'active' : 'stopped'" :label="$package->is_active ? 'Aktif' : 'Nonaktif'" />
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-muted">{{ $package->subscribers_count }} pelanggan</td>
                            <td class="whitespace-nowrap px-4 py-3 tabular-nums">{{ $rupiah($package->price) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile: kartu --}}
        <div class="grid gap-3 md:hidden">
            @foreach ($packages as $package)
                <div wire:key="card-{{ $package->id }}"
                     class="rounded-xl border border-border bg-surface p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-surface-2 text-xs font-semibold">
                                {{ $initials($package->name) }}
                            </span>
                            <p class="break-words font-medium">{{ $package->name }}</p>
                        </div>
                        <x-badge-status :status="$package->is_active ? 'active' : 'stopped'" :label="$package->is_active ? 'Aktif' : 'Nonaktif'" />
                    </div>
                    <div class="mt-3 flex items-center justify-between gap-3 text-sm">
                        <span class="text-muted">{{ $package->speed }}</span>
                        <span class="font-semibold tabular-nums">{{ $rupiah($package->price) }}</span>
                    </div>
                    <p class="mt-1 text-xs text-muted">{{ $package->subscribers_count }} pelanggan aktif</p>
                </div>
            @endforeach
        </div>

        <div class="text-sm">
            {{ $packages->links() }}
        </div>
    @endif
</div>
