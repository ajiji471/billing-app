@php
    $initials = fn (string $name): string => mb_strtoupper(mb_substr(explode(' ', $name)[0], 0, 1).mb_substr(collect(explode(' ', $name))->last(), 0, 1));
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $labels = [
        'paid' => 'Lunas',
        'unpaid' => 'Belum bayar',
        'pending_verification' => 'Menunggu verifikasi',
    ];
@endphp

<div class="space-y-4">
    @if (session('notice'))
        <p class="rounded-lg border border-success/30 bg-success/10 px-4 py-3 text-sm text-success">{{ session('notice') }}</p>
    @endif

    <x-reveal delay="0" class="block">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">Tagihan</h1>
            <p class="text-sm text-muted">
                {{ $counts['this_month'] }} tagihan bulan ini &middot; {{ $rupiah($paidThisMonth) }} lunas bulan ini
            </p>
        </div>
        <button
            type="button"
            wire:click="publishNow"
            wire:confirm="Terbitkan semua tagihan yang belum terbit sekarang?"
            wire:loading.attr="disabled"
            @disabled($counts['unpublished'] === 0)
            class="min-h-11 rounded-lg border border-primary/40 bg-primary/10 px-4 text-sm font-medium text-primary disabled:opacity-50"
        >
            Kirim sekarang ({{ $counts['unpublished'] }})
        </button>
    </div>
    </x-reveal>

    <input
        type="search"
        wire:model.live.debounce.300ms="search"
        placeholder="Cari nomor invoice atau nama pelanggan..."
        aria-label="Cari tagihan"
        class="h-11 w-full rounded-lg border border-border bg-surface-2 px-3 text-sm text-fg placeholder:text-muted focus-visible:ring-2 focus-visible:ring-primary focus:outline-none sm:max-w-sm"
    >

    {{-- Chip filter status --}}
    <x-reveal delay="0" class="block">
    <div class="flex flex-wrap gap-2">
        @foreach ($filters as $value => $label)
            <button
                type="button"
                wire:click="$set('status', '{{ $value }}')"
                wire:key="filter-{{ $value }}"
                class="min-h-11 rounded-full border px-3 py-1.5 text-sm {{ $status === $value ? 'border-primary bg-primary/10 text-primary' : 'border-border text-muted' }}"
                @if ($status === $value) aria-current="true" @endif
            >{{ $label }} {{ $counts[$value] }}</button>
        @endforeach
    </div>
    </x-reveal>

    @if ($invoices->isEmpty())
        <div class="rounded-xl border border-border bg-surface px-4 py-10 text-center">
            <p class="text-sm text-muted">Tidak ada tagihan dengan filter ini.</p>
        </div>
    @else
        {{-- Desktop: tabel --}}
        <x-reveal delay="0" class="block">
        <div class="hidden overflow-x-auto rounded-xl border border-border bg-surface md:block">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-border text-left text-xs tracking-wider text-muted">
                        <th class="px-4 py-3 font-medium">PELANGGAN</th>
                        <th class="px-4 py-3 font-medium">PAKET</th>
                        <th class="px-4 py-3 font-medium">STATUS</th>
                        <th class="px-4 py-3 font-medium">PERIODE</th>
                        <th class="px-4 py-3 text-right font-medium">NOMINAL</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach ($invoices as $invoice)
                        @php
                            $name = $invoice->customer?->user?->name ?? 'Tanpa nama';
                            $overdue = $invoice->status === 'unpaid' && $invoice->due_date->lt(today());
                        @endphp
                        <tr wire:key="invoice-{{ $invoice->id }}" class="hover:bg-surface-2">
                            <td class="px-4 py-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-surface-2 text-xs font-semibold">
                                        {{ $initials($name) }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium">{{ $name }}</p>
                                        <p class="truncate text-xs text-muted tabular-nums" title="{{ $invoice->number }}">{{ $invoice->number }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $invoice->customer?->package?->speed ?? $invoice->customer?->package?->name ?? '-' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <x-badge-status
                                        :status="$overdue ? 'terlambat' : $invoice->status"
                                        :label="$overdue ? 'Menunggak' : ($labels[$invoice->status] ?? $invoice->status)"
                                    />
                                    @unless ($invoice->isPublished())
                                        <x-badge-status status="stopped" label="Belum terbit" />
                                    @endunless
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-muted">{{ $invoice->period_start->format('M Y') }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-medium tabular-nums">{{ $rupiah($invoice->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        </x-reveal>

        {{-- Mobile: kartu --}}
        <x-reveal delay="0" class="block">
        <div class="grid gap-3 md:hidden">
            @foreach ($invoices as $invoice)
                @php
                    $name = $invoice->customer?->user?->name ?? 'Tanpa nama';
                    $overdue = $invoice->status === 'unpaid' && $invoice->due_date->lt(today());
                @endphp
                <div wire:key="card-{{ $invoice->id }}"
                     class="rounded-xl border border-border bg-surface p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-surface-2 text-xs font-semibold">
                                {{ $initials($name) }}
                            </span>
                            <div class="min-w-0">
                                <p class="break-words font-medium">{{ $name }}</p>
                                <p class="break-all text-xs text-muted">{{ $invoice->number }}</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                            <x-badge-status
                                :status="$overdue ? 'terlambat' : $invoice->status"
                                :label="$overdue ? 'Menunggak' : ($labels[$invoice->status] ?? $invoice->status)"
                            />
                            @unless ($invoice->isPublished())
                                <x-badge-status status="stopped" label="Belum terbit" />
                            @endunless
                        </div>
                    </div>
                    <div class="mt-3 flex items-center justify-between gap-3 text-sm">
                        <span class="text-muted">{{ $invoice->customer?->package?->speed ?? $invoice->customer?->package?->name ?? '-' }}</span>
                        <span class="font-semibold tabular-nums">{{ $rupiah($invoice->amount) }}</span>
                    </div>
                    <p class="mt-1 text-xs text-muted">
                        Periode {{ $invoice->period_start->format('M Y') }} &middot; jatuh tempo {{ $invoice->due_date->format('d M Y') }}
                    </p>
                </div>
            @endforeach
        </div>
        </x-reveal>

        <div class="text-sm">
            {{ $invoices->links() }}
        </div>
    @endif
</div>
