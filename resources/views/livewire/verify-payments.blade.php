<div class="space-y-4">
    @php
        $initials = fn (string $name): string => mb_strtoupper(mb_substr(explode(' ', $name)[0], 0, 1).mb_substr(collect(explode(' ', $name))->last(), 0, 1));
        $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
        $methodLabels = ['transfer' => 'Transfer manual', 'midtrans' => 'Midtrans'];
        $chips = [
            'semua' => 'Semua',
            'transfer' => 'Transfer manual',
            'midtrans' => 'Midtrans',
        ];
    @endphp

    <x-reveal delay="0" class="block">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-xl font-semibold">Verifikasi Pembayaran</h1>
            <p class="text-sm text-muted">
                {{ $total }} bukti transfer menunggu review
                @if ($method !== 'semua')
                    &middot; filter: {{ $chips[$method] }}
                @endif
            </p>
        </div>
    </div>
    </x-reveal>

    @error('error')
        <div class="rounded-xl border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger">
            {{ $message }}
        </div>
    @enderror

    @if ($notice)
        <div role="status" class="rounded-xl border border-success/30 bg-success/10 px-4 py-3 text-sm text-success">
            {{ $notice }}
        </div>
    @endif

    {{-- Filter metode --}}
    <x-reveal delay="0" class="block">
    <div class="flex flex-wrap gap-2">
        @foreach ($chips as $value => $label)
            <button
                type="button"
                wire:click="$set('method', '{{ $value }}')"
                wire:key="filter-{{ $value }}"
                class="min-h-11 rounded-full border px-3 py-1.5 text-sm {{ $method === $value ? 'border-primary bg-primary/10 text-primary' : 'border-border text-muted' }}"
                @if ($method === $value) aria-current="true" @endif
            >{{ $label }} {{ $value === 'semua' ? $total : ($methodCounts[$value] ?? 0) }}</button>
        @endforeach
    </div>
    </x-reveal>

    @if ($queue->isEmpty())
        <x-empty-state title="Tidak ada bukti yang menunggu verifikasi." />
    @else
        {{-- Desktop: tabel --}}
        <x-reveal delay="0" class="block">
        <div class="hidden overflow-x-auto rounded-xl border border-border bg-surface md:block">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-border text-left text-xs tracking-wider text-muted">
                        <th class="px-4 py-3 font-medium">PELANGGAN</th>
                        <th class="px-4 py-3 font-medium">TAGIHAN</th>
                        <th class="px-4 py-3 text-right font-medium">NOMINAL</th>
                        <th class="px-4 py-3 font-medium">DIKIRIM</th>
                        <th class="px-4 py-3 font-medium">BUKTI</th>
                        <th class="px-4 py-3 font-medium">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach ($queue as $payment)
                        @php
                            $customer = $payment->invoice->customer;
                            $name = $customer->user->name ?? 'Tanpa nama';
                            $method = $payment->method;
                        @endphp
                        <tr wire:key="payment-{{ $payment->id }}" class="align-top hover:bg-surface-2">
                            <td class="px-4 py-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-surface-2 text-xs font-semibold">
                                        {{ $initials($name) }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium">{{ $name }}</p>
                                        <p class="truncate text-xs text-muted">{{ $customer->phone }}</p>
                                        <p class="truncate text-xs text-muted">{{ $customer->package?->speed ?? $customer->package?->name ?? '-' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="min-w-0 px-4 py-3">
                                <p class="truncate font-medium tabular-nums" title="{{ $payment->invoice->number }}">{{ $payment->invoice->number }}</p>
                                <p class="text-xs text-muted">Periode {{ $payment->invoice->period_start->format('M Y') }}</p>
                                <span class="mt-1 inline-flex rounded-full border border-border bg-surface-2 px-2 py-0.5 text-xs text-muted">
                                    {{ $methodLabels[$method] ?? $method }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums">{{ $rupiah($payment->amount) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-muted">{{ $payment->submitted_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($payment->proof_path)
                                    <button type="button" wire:click="openPreview({{ $payment->id }})" class="text-primary hover:underline">Buka bukti</button>
                                @else
                                    <span class="text-muted">Tidak ada</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        wire:click="approve({{ $payment->id }})"
                                        wire:target="approve({{ $payment->id }})"
                                        wire:loading.attr="disabled"
                                        class="rounded-lg bg-primary px-3 py-1.5 text-sm font-medium text-on-primary disabled:opacity-50"
                                    >Setujui</button>
                                    <button
                                        type="button"
                                        wire:click="toggleReject({{ $payment->id }})"
                                        class="rounded-lg border border-danger/40 px-3 py-1.5 text-sm font-medium text-danger disabled:opacity-50"
                                    >{{ ! empty($rejecting[$payment->id]) ? 'Batal' : 'Tolak' }}</button>
                                </div>

                                @if (! empty($rejecting[$payment->id]))
                                    <div wire:key="reject-{{ $payment->id }}" class="mt-3">
                                        <textarea
                                            wire:model="rejectReasons.{{ $payment->id }}"
                                            rows="2"
                                            placeholder="Alasan penolakan (wajib diisi)"
                                            class="w-full rounded-lg border border-border bg-surface-2 px-3 py-2 text-sm text-fg placeholder:text-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                        ></textarea>
                                        @error("rejectReasons.{$payment->id}") <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                        <button
                                            type="button"
                                            wire:click="reject({{ $payment->id }})"
                                            wire:target="reject({{ $payment->id }})"
                                            wire:loading.attr="disabled"
                                            class="mt-2 rounded-lg border border-danger/40 px-3 py-1.5 text-sm font-medium text-danger disabled:opacity-50"
                                        >Tolak pembayaran</button>
                                    </div>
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
            @foreach ($queue as $payment)
                @php
                    $customer = $payment->invoice->customer;
                    $name = $customer->user->name ?? 'Tanpa nama';
                    $method = $payment->method;
                @endphp
                <div wire:key="card-{{ $payment->id }}" class="rounded-xl border border-border bg-surface p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-surface-2 text-xs font-semibold">
                                {{ $initials($name) }}
                            </span>
                            <div class="min-w-0">
                                <p class="break-words font-medium">{{ $name }}</p>
                                <p class="text-xs text-muted">{{ $customer->phone }}</p>
                            </div>
                        </div>
                        <x-badge-status status="pending_verification" label="Menunggu Verifikasi" />
                    </div>

                    <div class="mt-3 rounded-lg border border-border bg-surface-2 p-3">
                        <p class="break-all text-sm font-medium tabular-nums">{{ $payment->invoice->number }}</p>
                        <p class="mt-0.5 text-xs text-muted">
                            Periode {{ $payment->invoice->period_start->format('M Y') }} &middot; {{ $methodLabels[$method] ?? $method }}
                        </p>
                        <div class="mt-2 flex items-center justify-between gap-3">
                            <span class="text-lg font-semibold tabular-nums">{{ $rupiah($payment->amount) }}</span>
                            <span class="text-xs text-muted">{{ $payment->submitted_at?->format('d M Y H:i') ?? '-' }}</span>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-col gap-2">
                        @if ($payment->proof_path)
                            <button type="button" wire:click="openPreview({{ $payment->id }})"
                                    class="text-center text-sm font-medium text-primary hover:underline">Buka bukti</button>
                        @endif
                        <div class="flex gap-2">
                            <button
                                type="button"
                                wire:click="approve({{ $payment->id }})"
                                wire:target="approve({{ $payment->id }})"
                                wire:loading.attr="disabled"
                                class="min-h-11 flex-1 rounded-lg bg-primary px-3 text-sm font-medium text-on-primary disabled:opacity-50"
                            >Setujui</button>
                            <button
                                type="button"
                                wire:click="toggleReject({{ $payment->id }})"
                                class="min-h-11 flex-1 rounded-lg border border-danger/40 px-3 text-sm font-medium text-danger disabled:opacity-50"
                            >{{ ! empty($rejecting[$payment->id]) ? 'Batal' : 'Tolak' }}</button>
                        </div>

                        @if (! empty($rejecting[$payment->id]))
                            <div wire:key="reject-mobile-{{ $payment->id }}" class="mt-1">
                                <textarea
                                    wire:model="rejectReasons.{{ $payment->id }}"
                                    rows="2"
                                    placeholder="Alasan penolakan (wajib diisi)"
                                    class="w-full rounded-lg border border-border bg-surface-2 px-3 py-2 text-sm text-fg placeholder:text-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                ></textarea>
                                @error("rejectReasons.{$payment->id}") <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                <button
                                    type="button"
                                    wire:click="reject({{ $payment->id }})"
                                    wire:target="reject({{ $payment->id }})"
                                    wire:loading.attr="disabled"
                                    class="mt-2 min-h-11 w-full rounded-lg border border-danger/40 px-3 text-sm font-medium text-danger disabled:opacity-50"
                                >Tolak pembayaran</button>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        </x-reveal>
    @endif

    {{-- Card pop-up bukti transfer (tanpa pindah URL) --}}
    @if ($preview)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Bukti transfer">
            <button type="button" wire:click="closePreview" class="absolute inset-0 bg-black/60" aria-label="Tutup pop-up"></button>
            <div class="relative max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-2xl border border-border bg-surface shadow-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-border p-4">
                    <div class="min-w-0">
                        <p class="truncate font-semibold">{{ $preview->invoice?->customer?->user?->name ?? 'Tanpa nama' }}</p>
                        <p class="truncate text-xs text-muted">{{ $preview->invoice?->number ?? '-' }}</p>
                    </div>
                    <button type="button" wire:click="closePreview"
                            class="flex size-8 shrink-0 items-center justify-center rounded-lg border border-border text-muted hover:text-fg"
                            aria-label="Tutup">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="p-4">
                    @if ($preview->proof_path)
                        <img src="{{ route('verify.proof', $preview) }}" alt="Bukti transfer" class="w-full rounded-lg border border-border">
                    @else
                        <p class="text-sm text-muted">Tidak ada bukti.</p>
                    @endif
                </div>
                <div class="flex items-center justify-between gap-3 border-t border-border p-4">
                    <span class="text-lg font-semibold tabular-nums">{{ $rupiah($preview->amount) }}</span>
                    <span class="text-xs text-muted">{{ $preview->submitted_at?->format('d M Y H:i') ?? '-' }}</span>
                </div>
            </div>
        </div>
    @endif
</div>