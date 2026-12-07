@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $labels = [
        'paid' => 'Lunas',
        'unpaid' => 'Belum bayar',
        'pending_verification' => 'Menunggu verifikasi',
    ];
    $total = $invoice->amount + ($method === 'midtrans' ? $fee : 0);
    $overdue = $invoice->status === 'unpaid' && $invoice->due_date->lt(today());
@endphp

<div class="space-y-4">
    @if ($status)
        <div class="rounded-xl border border-success/30 bg-success/10 px-4 py-3 text-sm text-success" role="status">
            {{ $status }}
        </div>
    @endif

    @if ($invoice->status !== 'unpaid')
        <div class="rounded-xl border border-border bg-surface p-6 text-center">
            <p class="font-semibold">Tagihan ini sudah {{ $labels[$invoice->status] ?? $invoice->status }}</p>
            <p class="mt-1 text-sm text-muted">Tidak perlu membayar lagi.</p>
        </div>
    @else
        {{-- Kartu tagihan --}}
        <section class="rounded-3xl border border-border bg-surface p-5" aria-label="Detail tagihan">
            <div class="flex items-center justify-between gap-3">
                <p class="text-xs tabular-nums text-muted" title="{{ $invoice->number }}">{{ $invoice->number }}</p>
                <x-badge-status
                    :status="$overdue ? 'terlambat' : $invoice->status"
                    :label="$overdue ? 'Menunggak' : ($labels[$invoice->status] ?? $invoice->status)"
                />
            </div>
            <p class="mt-4 text-xs font-semibold tracking-[0.06em] text-muted">TOTAL TAGIHAN</p>
            <p class="mt-1 text-3xl font-bold tabular-nums">{{ $rupiah($total) }}</p>
            <dl class="mt-4 space-y-1.5 text-xs text-muted">
                <div class="flex justify-between gap-3">
                    <dt>Periode</dt>
                    <dd class="text-fg">{{ $invoice->period_start->format('F Y') }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt>Jatuh tempo</dt>
                    <dd class="text-fg">{{ $invoice->due_date->format('d M Y') }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt>Paket</dt>
                    <dd class="text-fg">{{ $invoice->customer->package?->speed ?? $invoice->customer->package?->name ?? '-' }}</dd>
                </div>
                @if ($method === 'midtrans')
                    <div class="flex justify-between gap-3">
                        <dt>Biaya layanan Midtrans</dt>
                        <dd class="text-info">{{ $rupiah($fee) }}</dd>
                    </div>
                @endif
            </dl>
        </section>

        {{-- Pilih metode --}}
        <h2 class="pt-1 text-xs font-semibold tracking-[0.06em] text-muted">PILIH METODE PEMBAYARAN</h2>

        <button type="button" wire:click="$set('method', 'midtrans')"
                wire:key="method-midtrans"
                class="flex h-[70px] w-full items-center gap-3 rounded-[22px] border bg-surface p-3.5 text-left {{ $method === 'midtrans' ? 'border-primary/35 bg-primary/10' : 'border-border' }}">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl border p-2 {{ $method === 'midtrans' ? 'border-primary/30 bg-primary/10 text-primary' : 'border-border bg-surface-2 text-muted' }}">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-sm font-semibold">Midtrans</span>
                <span class="block truncate text-xs text-muted">VA &middot; QRIS &middot; e-wallet, konfirmasi instan</span>
            </span>
            <span class="flex size-[22px] shrink-0 items-center justify-center rounded-full border-2 {{ $method === 'midtrans' ? 'border-primary' : 'border-border' }}">
                @if ($method === 'midtrans') <span class="size-3 rounded-full bg-primary"></span> @endif
            </span>
        </button>

        <button type="button" wire:click="$set('method', 'transfer')"
                wire:key="method-transfer"
                class="flex h-[70px] w-full items-center gap-3 rounded-[22px] border bg-surface p-3.5 text-left {{ $method === 'transfer' ? 'border-success/35 bg-success/10' : 'border-border' }}">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl border p-2 {{ $method === 'transfer' ? 'border-success/30 bg-success/10 text-success' : 'border-border bg-surface-2 text-muted' }}">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" />
                </svg>
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-sm font-semibold">Transfer manual</span>
                <span class="block truncate text-xs text-muted">{{ $rupiah($invoice->amount) }} tanpa biaya layanan &middot; upload bukti</span>
            </span>
            <span class="flex size-[22px] shrink-0 items-center justify-center rounded-full border-2 {{ $method === 'transfer' ? 'border-success' : 'border-border' }}">
                @if ($method === 'transfer') <span class="size-3 rounded-full bg-success"></span> @endif
            </span>
        </button>

        @if ($method === 'transfer')
            <form wire:submit="submitManual" class="space-y-4">
                <section class="rounded-[22px] border border-border bg-surface p-4" aria-label="Rekening tujuan">
                    <div class="flex items-center justify-between gap-3 text-xs">
                        <span class="text-muted">Bank</span>
                        <span class="font-semibold">
                            {{ $bank['name'] ? $bank['name'].' · '.$bank['account_no'].' a.n. '.$bank['holder'] : 'Rekening belum diisi, hubungi admin' }}
                        </span>
                    </div>
                    <div class="mt-2 flex items-center justify-between gap-3 text-xs">
                        <span class="text-muted">Nominal</span>
                        <span class="font-semibold text-success">{{ $rupiah($invoice->amount) }} persis</span>
                    </div>
                </section>

                <label class="flex min-h-[47px] cursor-pointer items-center justify-center gap-2 rounded-[18px] border border-dashed border-border bg-surface p-3.5 text-xs text-muted">
                    <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0 3 3m-3-3-3 3M6.75 19.5a4.5 4.5 0 0 1-1.41-8.775 5.25 5.25 0 0 1 10.233-2.33 3 3 0 0 1 3.758 3.848A3.752 3.752 0 0 1 18 19.5H6.75Z" />
                    </svg>
                    {{ $proof ? 'Bukti: '.$proof->getClientOriginalName() : 'Upload bukti transfer (JPG/PNG/PDF, maks 2 MB)' }}
                    <input type="file" accept=".jpg,.jpeg,.png,.pdf" wire:model="proof" class="sr-only">
                </label>
                @error('proof') <p class="text-sm text-danger">{{ $message }}</p> @enderror

                <button type="submit"
                        class="min-h-[52px] w-full rounded-[18px] bg-primary font-bold text-on-primary disabled:opacity-50"
                        wire:loading.attr="disabled">
                    Kirim bukti pembayaran
                </button>
            </form>
        @endif

        @if ($method === 'midtrans')
            <button type="button" wire:click="startMidtrans"
                    class="min-h-[52px] w-full rounded-[18px] bg-primary font-bold text-on-primary disabled:opacity-50"
                    wire:loading.attr="disabled">
                Bayar {{ $rupiah($total) }} via Midtrans
            </button>
        @endif

        @if ($payment)
            <section wire:poll.10s="pollStatus" class="rounded-[22px] border border-border bg-surface p-4">
                <p class="text-sm">Transaksi <span class="tabular-nums">{{ $payment->midtrans_order_id }}</span> sedang menunggu pembayaran di Midtrans.</p>
                <p class="mt-1 text-xs text-muted">Belum menerima konfirmasi? Cek status secara manual.</p>
                <button type="button" wire:click="cekStatus"
                        class="mt-3 min-h-11 w-full rounded-lg border border-border px-4 text-sm text-muted"
                        wire:loading.attr="disabled">
                    Cek status pembayaran
                </button>
            </section>
        @endif

        <p class="py-1 text-center text-[11px] text-muted">Pembayaran aman via Midtrans &middot; status tagihan diperbarui di halaman ini</p>
    @endif
</div>