@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $labels = [
        'paid' => 'Lunas',
        'unpaid' => 'Belum bayar',
        'pending_verification' => 'Menunggu verifikasi',
    ];
@endphp

<div class="space-y-4">
    <x-reveal delay="0" class="block">
    <div>
        <h1 class="text-xl font-semibold">Halo, {{ auth()->user()->name }}</h1>
        <p class="text-sm text-muted">Tagihan langganan WiFi Anda.</p>
    </div>
    </x-reveal>

    @if ($status = session('status'))
        <p class="rounded-lg border border-success/30 bg-success/10 px-4 py-3 text-sm text-success">{{ $status }}</p>
    @endif

    @if ($hasPendingPayment)
        <div class="flex items-center justify-between gap-3 rounded-lg border border-border bg-surface px-4 py-3">
            <p class="text-sm text-muted">Ada pembayaran Midtrans yang belum dikonfirmasi.</p>
            <button type="button" wire:click="refreshStatus" wire:loading.attr="disabled"
                    class="min-h-11 shrink-0 rounded-lg border border-border px-3 text-sm">
                Segarkan status
            </button>
        </div>
    @endif

    @if (! $invoices || $invoices->isEmpty())
        <div class="rounded-xl border border-border bg-surface px-4 py-10 text-center">
            <p class="text-sm text-muted">Belum ada tagihan.</p>
        </div>
    @else
        {{-- Desktop: tabel --}}
        <x-reveal delay="0" class="block">
        <div class="hidden overflow-x-auto rounded-xl border border-border bg-surface md:block">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-border text-left text-xs tracking-wider text-muted">
                        <th class="px-4 py-3 font-medium">TAGIHAN</th>
                        <th class="px-4 py-3 font-medium">PERIODE</th>
                        <th class="px-4 py-3 font-medium">STATUS</th>
                        <th class="px-4 py-3 text-right font-medium">NOMINAL</th>
                        <th class="px-4 py-3 text-right font-medium">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach ($invoices as $invoice)
                        @php
                            $overdue = $invoice->status === 'unpaid' && $invoice->due_date->lt(today());
                        @endphp
                        <tr wire:key="invoice-{{ $invoice->id }}" class="hover:bg-surface-2">
                            <td class="px-4 py-3">
                                <p class="font-medium tabular-nums" title="{{ $invoice->number }}">{{ $invoice->number }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-muted">{{ $invoice->period_start->format('M Y') }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <x-badge-status
                                    :status="$overdue ? 'terlambat' : $invoice->status"
                                    :label="$overdue ? 'Menunggak' : ($labels[$invoice->status] ?? $invoice->status)"
                                />
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-medium tabular-nums">{{ $rupiah($invoice->amount) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                @if ($invoice->status === 'unpaid')
                                    <a href="{{ route('invoices.pay', $invoice) }}"
                                       class="inline-flex min-h-10 items-center rounded-lg bg-primary px-3 font-medium text-on-primary">
                                        Bayar
                                    </a>
                                @elseif ($invoice->status === 'paid' && ! $invoice->rating)
                                    <a href="{{ route('rating.create', $invoice) }}"
                                       class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border border-primary/40 bg-primary/10 px-3 font-medium text-primary">
                                        <x-star-icon class="size-4" />
                                        Beri penilaian
                                    </a>
                                @elseif ($invoice->status === 'paid' && $invoice->rating)
                                    <span class="inline-flex items-center gap-1.5">
                                        <x-rating-stars :score="$invoice->rating->score" />
                                        <span class="sr-only">Sudah dinilai ({{ $invoice->rating->score }}/5)</span>
                                    </span>
                                @endif
                            </td>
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
                    $overdue = $invoice->status === 'unpaid' && $invoice->due_date->lt(today());
                @endphp
                <div wire:key="card-{{ $invoice->id }}" class="rounded-xl border border-border bg-surface p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="break-all text-xs text-muted">{{ $invoice->number }}</p>
                            <p class="mt-0.5 text-sm text-muted">Periode {{ $invoice->period_start->format('M Y') }}</p>
                        </div>
                        <x-badge-status
                            :status="$overdue ? 'terlambat' : $invoice->status"
                            :label="$overdue ? 'Menunggak' : ($labels[$invoice->status] ?? $invoice->status)"
                        />
                    </div>
                    <div class="mt-3 flex items-center justify-between gap-3">
                        <span class="text-sm text-muted">Jatuh tempo {{ $invoice->due_date->format('d M Y') }}</span>
                        <span class="font-semibold tabular-nums">{{ $rupiah($invoice->amount) }}</span>
                    </div>
                    @if ($invoice->status === 'unpaid')
                        <a href="{{ route('invoices.pay', $invoice) }}"
                           class="mt-3 flex min-h-11 w-full items-center justify-center rounded-lg bg-primary font-medium text-on-primary">
                            Bayar sekarang
                        </a>
                    @elseif ($invoice->status === 'paid' && ! $invoice->rating)
                        <a href="{{ route('rating.create', $invoice) }}"
                           class="mt-3 flex min-h-11 w-full items-center justify-center gap-1.5 rounded-lg border border-primary/40 bg-primary/10 font-medium text-primary">
                            <x-star-icon class="size-4" />
                            Beri penilaian
                        </a>
                    @elseif ($invoice->status === 'paid' && $invoice->rating)
                        <p class="mt-3 flex items-center gap-2">
                            <x-rating-stars :score="$invoice->rating->score" />
                            <span class="sr-only">Sudah dinilai ({{ $invoice->rating->score }}/5)</span>
                        </p>
                    @endif
                </div>
            @endforeach
        </div>
        </x-reveal>

        <div class="text-sm">{{ $invoices->links() }}</div>
    @endif
</div>