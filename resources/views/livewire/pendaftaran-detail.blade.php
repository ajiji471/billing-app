<div>
    <p><a href="{{ route('pendaftaran.index') }}">Kembali</a></p>

    <h1>{{ $customer->user?->name ?? 'Pelanggan' }}</h1>
    <p>Status: {{ $customer->status }}</p>

    <dl>
        <dt>Nomor WA</dt><dd>{{ $customer->phone }}</dd>
        <dt>Alamat</dt><dd>{{ $customer->address }}</dd>
        <dt>Paket</dt>
        <dd>{{ $customer->package?->name }} — {{ $customer->package?->speed }} — Rp {{ number_format($customer->package?->price ?? 0, 0, ',', '.') }}</dd>
        <dt>Catatan</dt><dd>{{ $customer->notes ?? '-' }}</dd>
        @if ($customer->latitude && $customer->longitude)
            <dt>Lokasi</dt>
            <dd>
                <a href="https://www.google.com/maps?q={{ $customer->latitude }},{{ $customer->longitude }}" target="_blank" rel="noopener">
                    Buka rute di Google Maps
                </a>
            </dd>
        @endif
        @if ($customer->reject_reason)
            <dt>Alasan tolak</dt><dd>{{ $customer->reject_reason }}</dd>
        @endif
        @if ($customer->start_date)
            <dt>Mulai berlangganan</dt><dd>{{ $customer->start_date->format('d/m/Y') }}</dd>
        @endif
    </dl>

    @if (session('error') || $errors->any())
        <p>{{ session('error') ?? $errors->first() }}</p>
    @endif

    @if ($customer->status === 'pending')
        <button type="button" wire:click="approve" wire:loading.attr="disabled">Setujui</button>

        <form wire:submit.prevent="reject">
            <label for="rejectReason">Alasan penolakan</label>
            <input id="rejectReason" type="text" wire:model="rejectReason">
            @error('rejectReason') <p>{{ $message }}</p> @enderror
            <button type="submit" wire:loading.attr="disabled">Tolak</button>
        </form>
    @endif

    @if ($customer->status === 'approved')
        <button type="button" wire:click="markInstalled" wire:loading.attr="disabled">Tandai terpasang</button>
        <p>
            Link konfirmasi pelanggan:
            <code>{{ route('install.confirm', $customer->install_token) }}</code>
        </p>
    @endif
</div>
