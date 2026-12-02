<div class="space-y-4 text-center">
    @if ($invalid)
        <span class="inline-flex items-center rounded-full border border-danger/30 bg-danger/15 px-2.5 py-0.5 text-xs font-medium text-danger">
            Tidak valid
        </span>
        <h1 class="text-xl font-semibold">Link tidak valid</h1>
        <p class="text-sm text-muted">Link konfirmasi tidak ditemukan atau sudah tidak berlaku.</p>
    @elseif ($done)
        <span class="inline-flex items-center rounded-full border border-success/30 bg-success/15 px-2.5 py-0.5 text-xs font-medium text-success">
            Terkonfirmasi
        </span>
        <h1 class="text-xl font-semibold">Terima kasih</h1>
        <p class="text-sm text-muted">Konfirmasi pemasangan Anda sudah tercatat. Selamat menikmati layanan.</p>
    @else
        <h1 class="text-xl font-semibold">Konfirmasi pemasangan</h1>
        <p class="text-sm text-muted">
            {{ $customer->user?->name ?? 'Pelanggan' }}, apakah WiFi sudah terpasang di lokasi Anda?
        </p>

        <button type="button" wire:click="confirm"
                class="min-h-11 w-full rounded-lg bg-primary px-4 font-medium text-on-primary disabled:opacity-50 sm:w-auto"
                wire:loading.attr="disabled">
            Ya, sudah terpasang
        </button>
    @endif
</div>
