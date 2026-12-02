<div>
    @if ($submitted)
        <h1>Pendaftaran dikirim</h1>
        <p>Terima kasih, {{ $name }}. Pendaftaran Anda menunggu verifikasi lokasi oleh admin.</p>

    @else

    <p>Langkah {{ $step }} dari 3</p>

    @if ($step === 1)
        <h1>Buat akun</h1>
        <p>Daftar sebagai pelanggan baru</p>

        <form wire:submit.prevent="sendCode">
            <label for="name">Nama lengkap</label>
            <input id="name" type="text" wire:model="name">
            @error('name') <p>{{ $message }}</p> @enderror

            <label for="phone">Nomor WA</label>
            <input id="phone" type="text" wire:model="phone" placeholder="0812...">
            @error('phone') <p>{{ $message }}</p> @enderror

            <button type="submit" wire:loading.attr="disabled">Kirim kode verifikasi</button>
        </form>

        @if ($codeSent)
            <form wire:submit.prevent="verifyCode">
                <label for="code">Kode 6 digit</label>
                <input id="code" type="text" inputmode="numeric" wire:model="code" maxlength="6">
                @error('code') <p>{{ $message }}</p> @enderror

                <button type="submit" wire:loading.attr="disabled">Verifikasi nomor</button>
            </form>
        @endif

        @if ($otpVerified)
            <p>Nomor terverifikasi.</p>
        @endif

        <button type="button" wire:click="nextStep" @disabled(! $otpVerified)>Lanjut</button>
    @endif

    @if ($step === 2)
        <h1>Alamat &amp; paket</h1>

        <form wire:submit.prevent="nextStep">
            <label for="address">Alamat lengkap</label>
            <input id="address" type="text" wire:model="address" placeholder="Jl., no., RT/RW">
            @error('address') <p>{{ $message }}</p> @enderror

            <label for="packageId">Paket</label>
            <select id="packageId" wire:model="packageId">
                <option value="">Pilih paket</option>
                @foreach ($packages as $p)
                    <option value="{{ $p->id }}">{{ $p->name }} — {{ $p->speed }} — Rp {{ number_format($p->price, 0, ',', '.') }}</option>
                @endforeach
            </select>
            @error('packageId') <p>{{ $message }}</p> @enderror

            <label for="notes">Catatan (opsional)</label>
            <textarea id="notes" wire:model="notes" rows="3"></textarea>
            @error('notes') <p>{{ $message }}</p> @enderror

            <button type="submit" wire:loading.attr="disabled">Lanjut</button>
            <button type="button" wire:click="prevStep">Kembali</button>
        </form>
    @endif

    @if ($step === 3)
        <h1>Periksa data</h1>

        <dl>
            <dt>Nama</dt><dd>{{ $name }}</dd>
            <dt>Nomor WA</dt><dd>{{ $phone }}</dd>
            <dt>Alamat</dt><dd>{{ $address }}</dd>
            <dt>Paket</dt>
            <dd>
                @if ($selectedPackage)
                    {{ $selectedPackage->name }} — {{ $selectedPackage->speed }} — Rp {{ number_format($selectedPackage->price, 0, ',', '.') }}
                @endif
            </dd>
            @if ($notes !== '')
                <dt>Catatan</dt><dd>{{ $notes }}</dd>
            @endif
        </dl>

        <button type="button" wire:click="submit" wire:loading.attr="disabled">Kirim pendaftaran</button>
        <button type="button" wire:click="prevStep">Kembali</button>
    @endif

    @endif
</div>
