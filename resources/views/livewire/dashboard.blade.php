<div class="space-y-6">
    @php
        $h = (int) now()->format('H');
        $greeting = $h < 11 ? 'Selamat pagi' : ($h < 15 ? 'Selamat siang' : ($h < 19 ? 'Selamat sore' : 'Selamat malam'));
        $initials = fn (string $name): string => mb_strtoupper(mb_substr(explode(' ', $name)[0], 0, 1).mb_substr(collect(explode(' ', $name))->last(), 0, 1));
        $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    @endphp

    {{-- Header mobile --}}
    <div class="flex items-center justify-between gap-3 lg:hidden">
        <div class="min-w-0">
            <p class="text-sm text-muted">{{ $greeting }},</p>
            <h1 class="truncate text-xl font-semibold">{{ auth()->user()->name }}</h1>
        </div>
        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-surface-2 text-sm font-semibold text-fg">
            {{ $initials(auth()->user()->name) }}
        </span>
    </div>

    {{-- Header desktop --}}
    <div class="hidden lg:block">
        <h1 class="text-2xl font-semibold">Dashboard</h1>
        <p class="mt-1 text-sm text-muted">Ringkasan usaha bulan ini.</p>
    </div>

    {{-- KPI --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-border bg-surface p-4">
            <p class="text-xs text-muted">Pendapatan bulan ini</p>
            <p class="mt-2 text-lg font-semibold tabular-nums lg:text-2xl">{{ $rupiah($revenue) }}</p>
            <p class="mt-1 text-xs {{ $revenueDeltaPct !== null && $revenueDeltaPct >= 0 ? 'text-success' : 'text-danger' }}">
                {{ $revenueDeltaPct !== null ? ($revenueDeltaPct >= 0 ? '+' : '').number_format($revenueDeltaPct, 1, ',', '.').'% vs bulan lalu' : 'Belum ada data bulan lalu' }}
            </p>
        </div>
        <div class="rounded-xl border border-border bg-surface p-4">
            <p class="text-xs text-muted">Belum Bayar</p>
            <p class="mt-2 text-lg font-semibold tabular-nums lg:text-2xl">{{ $rupiah($outstanding) }}</p>
            <p class="mt-1 text-xs text-muted">{{ $unpaidCount }} tagihan belum dibayar</p>
        </div>
        <div class="rounded-xl border border-border bg-surface p-4">
            <p class="text-xs text-muted">Pelanggan Aktif</p>
            <p class="mt-2 text-lg font-semibold tabular-nums lg:text-2xl">{{ $activeCount }}</p>
            <p class="mt-1 text-xs text-muted">+{{ $newThisMonth }} baru bulan ini</p>
        </div>
        <div class="rounded-xl border border-border bg-surface p-4">
            <p class="text-xs text-muted">Menunggu Verifikasi</p>
            <p class="mt-2 text-lg font-semibold tabular-nums lg:text-2xl">{{ $pendingVerification }}</p>
            <p class="mt-1 text-xs text-muted">bukti transfer untuk direview</p>
        </div>
    </div>

    {{-- Tagihan belum dibayar --}}
    <section class="rounded-xl border border-border bg-surface">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border p-4">
            <div class="min-w-0">
                <h2 class="font-semibold">Tagihan Belum Dibayar</h2>
                <p class="text-xs text-muted">{{ $unpaidCount }} tagihan periode ini</p>
            </div>
            <button
                type="button"
                disabled
                title="Pengingat WhatsApp menyusul (plan-06)"
                class="rounded-lg border border-border px-3 py-2 text-sm text-muted disabled:opacity-60"
            >Kirim Semua Pengingat</button>
        </div>

        @if ($unpaidInvoices->isEmpty())
            <p class="p-4 text-sm text-muted">Tidak ada tagihan belum dibayar.</p>
        @else
            <ul class="divide-y divide-border">
                @foreach ($unpaidInvoices as $invoice)
                    @php
                        $customer = $invoice->customer;
                        $badge = $invoice->status === 'paid' ? ['paid', 'Lunas']
                            : ($invoice->status === 'pending_verification' ? ['pending_verification', 'Menunggu Verifikasi']
                            : ($invoice->due_date->lt(now()->startOfDay()) ? ['terlambat', 'Terlambat'] : ['unpaid', 'Belum Dibayar']));
                    @endphp
                    <li class="flex min-w-0 items-center gap-3 px-4 py-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-surface-2 text-xs font-semibold">
                            {{ $initials($customer->user->name) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">{{ $customer->user->name }}</p>
                            <p class="truncate text-xs text-muted">{{ $customer->package->speed }} · WA {{ $customer->phone }} · {{ $invoice->number }}</p>
                        </div>
                        <span class="hidden shrink-0 text-sm font-semibold tabular-nums md:block">{{ $rupiah($invoice->amount) }}</span>
                        <x-badge-status :status="$badge[0]" :label="$badge[1]" />
                        <button
                            type="button"
                            disabled
                            title="Pengingat WhatsApp menyusul (plan-06)"
                            class="hidden rounded-lg border border-border px-3 py-1.5 text-sm text-muted disabled:opacity-60 sm:block"
                        >Ingatkan</button>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Menunggu verifikasi + sering telat --}}
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-border bg-surface">
            <div class="flex items-center justify-between gap-3 border-b border-border p-4">
                <h2 class="font-semibold">Menunggu Verifikasi</h2>
                <x-badge-status status="pending_verification" :label="(string) $pendingVerification" />
            </div>
            @if ($verificationQueue->isEmpty())
                <p class="p-4 text-sm text-muted">Tidak ada bukti yang menunggu.</p>
            @else
                <ul class="divide-y divide-border">
                    @foreach ($verificationQueue as $payment)
                        @php $customer = $payment->invoice->customer; @endphp
                        <li class="flex min-w-0 items-center gap-3 px-4 py-3">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-surface-2 text-xs font-semibold">
                                {{ $initials($customer->user->name) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">{{ $customer->user->name }}</p>
                                <p class="text-xs text-muted">Bukti · {{ $rupiah($payment->amount) }}</p>
                            </div>
                            <button type="button" disabled title="Verifikasi menyusul (plan-05)" class="rounded-lg px-3 py-1.5 text-sm font-medium text-success disabled:opacity-60">Setujui</button>
                            <button type="button" disabled title="Verifikasi menyusul (plan-05)" class="rounded-lg px-3 py-1.5 text-sm font-medium text-danger disabled:opacity-60">Tolak</button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="rounded-xl border border-border bg-surface">
            <div class="border-b border-border p-4">
                <h2 class="font-semibold">Sering Telat</h2>
                <p class="text-xs text-muted">Jumlah telat 3 bulan terakhir</p>
            </div>
            @if ($latePayers->isEmpty())
                <p class="p-4 text-sm text-muted">Tidak ada pelanggan telat.</p>
            @else
                <ul class="divide-y divide-border">
                    @foreach ($latePayers as $customer)
                        <li class="flex items-center gap-3 px-4 py-3">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-surface-2 text-xs font-semibold">
                                {{ $initials($customer->user->name) }}
                            </span>
                            <p class="min-w-0 flex-1 truncate text-sm font-medium">{{ $customer->user->name }}</p>
                            <span class="text-sm font-semibold tabular-nums">{{ $customer->late_count }}× telat</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>