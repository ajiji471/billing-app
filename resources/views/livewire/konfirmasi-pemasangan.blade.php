<div>
    @if ($invalid)
        <h1>Link tidak valid</h1>
        <p>Link konfirmasi tidak ditemukan atau sudah tidak berlaku.</p>
    @elseif ($done)
        <h1>Terima kasih</h1>
        <p>Konfirmasi pemasangan Anda sudah tercatat. Selamat menikmati layanan.</p>
    @else
        <h1>Konfirmasi pemasangan</h1>
        <p>{{ $customer->user?->name }}, apakah WiFi sudah terpasang di lokasi Anda?</p>

        <button type="button" wire:click="confirm" wire:loading.attr="disabled">Ya, sudah terpasang</button>
    @endif
</div>
