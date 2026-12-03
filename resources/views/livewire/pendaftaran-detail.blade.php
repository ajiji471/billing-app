<div class="space-y-6">
    <div>
        <a href="{{ route('pendaftaran.index') }}" class="inline-flex min-h-11 items-center text-sm text-muted hover:text-fg">
            ← Kembali
        </a>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <h1 class="break-words text-xl font-semibold">{{ $customer->user?->name ?? 'Pelanggan' }}</h1>
            <p class="text-sm text-muted">{{ $customer->package?->name }} — {{ $customer->package?->speed }}</p>
        </div>
        <x-badge-status :status="$customer->status" />
    </div>

    @if (session('error') || $errors->any())
        <p class="rounded-lg border border-danger/30 bg-danger/15 px-4 py-3 text-sm text-danger">
            {{ session('error') ?? $errors->first() }}
        </p>
    @endif

    <dl class="divide-y divide-border rounded-xl border border-border bg-surface">
        <div class="flex items-start justify-between gap-3 px-4 py-3">
            <dt class="text-sm text-muted">Nomor WA</dt>
            <dd class="min-w-0 whitespace-nowrap text-right text-sm tabular-nums">{{ $customer->phone }}</dd>
        </div>
        <div class="flex items-start justify-between gap-3 px-4 py-3">
            <dt class="text-sm text-muted">Alamat</dt>
            <dd class="min-w-0 max-w-xs break-words text-right text-sm">{{ $customer->address }}</dd>
        </div>
        <div class="flex items-start justify-between gap-3 px-4 py-3">
            <dt class="text-sm text-muted">Paket</dt>
            <dd class="min-w-0 break-words text-right text-sm tabular-nums">
                Rp {{ number_format($customer->package?->price ?? 0, 0, ',', '.') }}
            </dd>
        </div>
        <div class="flex items-start justify-between gap-3 px-4 py-3">
            <dt class="text-sm text-muted">Catatan</dt>
            <dd class="min-w-0 max-w-xs break-words text-right text-sm text-muted">{{ $customer->notes ?? '-' }}</dd>
        </div>
        @if ($customer->latitude && $customer->longitude)
            <div class="flex items-start justify-between gap-3 px-4 py-3">
                <dt class="text-sm text-muted">Lokasi</dt>
                <dd class="min-w-0 text-right text-sm">
                    <a href="https://www.google.com/maps?q={{ $customer->latitude }},{{ $customer->longitude }}"
                       target="_blank" rel="noopener" class="text-primary hover:underline">
                        Buka rute di Google Maps
                    </a>
                </dd>
            </div>
        @endif
        @if ($customer->reject_reason)
            <div class="flex items-start justify-between gap-3 px-4 py-3">
                <dt class="text-sm text-muted">Alasan tolak</dt>
                <dd class="min-w-0 break-words text-right text-sm text-danger">{{ $customer->reject_reason }}</dd>
            </div>
        @endif
        @if ($customer->start_date)
            <div class="flex items-start justify-between gap-3 px-4 py-3">
                <dt class="text-sm text-muted">Mulai berlangganan</dt>
                <dd class="whitespace-nowrap text-right text-sm tabular-nums">{{ $customer->start_date->format('d/m/Y') }}</dd>
            </div>
        @endif
    </dl>

    @if ($customer->status === 'pending')
        <div class="space-y-4">
            <button type="button" wire:click="approve"
                    class="min-h-11 w-full rounded-lg bg-primary px-4 font-medium text-on-primary disabled:opacity-50 sm:w-auto"
                    wire:loading.attr="disabled">
                Setujui
            </button>

            <form wire:submit.prevent="reject" class="space-y-3">
                <div>
                    <label for="rejectReason" class="mb-1.5 block text-sm text-muted">Alasan penolakan</label>
                    <input id="rejectReason" type="text" wire:model="rejectReason"
                           placeholder="Mis. di luar area jangkauan"
                           class="h-11 w-full rounded-lg border border-border bg-surface-2 px-3 text-fg placeholder:text-muted focus-visible:ring-2 focus-visible:ring-primary focus:outline-none">
                    @error('rejectReason') <p class="mt-1.5 text-sm text-danger">{{ $message }}</p> @enderror
                </div>
                <button type="submit"
                        class="min-h-11 w-full rounded-lg border border-danger/40 px-4 text-sm font-medium text-danger disabled:opacity-50 sm:w-auto"
                        wire:loading.attr="disabled">
                    Tolak
                </button>
            </form>
        </div>
    @endif

    @if ($customer->status === 'approved')
        <div class="space-y-4">
            <button type="button" wire:click="markInstalled"
                    class="min-h-11 w-full rounded-lg bg-primary px-4 font-medium text-on-primary disabled:opacity-50 sm:w-auto"
                    wire:loading.attr="disabled">
                Tandai terpasang
            </button>

            @if ($customer->install_token)
                <div class="rounded-lg border border-border bg-surface p-4">
                    <p class="text-sm text-muted">Link konfirmasi pelanggan (bagikan via WA):</p>
                    <p class="mt-2 break-all rounded bg-surface-2 px-2 py-1.5 text-xs text-fg">
                        {{ route('install.confirm', $customer->install_token) }}
                    </p>
                </div>
            @endif
        </div>
    @endif
</div>
