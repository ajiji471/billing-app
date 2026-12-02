<div>
    <h1>Masuk Admin</h1>

    @if ($passwordMode)
        <form wire:submit="loginWithPassword">
            <label for="phone">Nomor WA</label>
            <input id="phone" type="text" wire:model="phone" placeholder="0812...">
            @error('phone') <p>{{ $message }}</p> @enderror

            <label for="password">Password</label>
            <input id="password" type="password" wire:model="password">
            @error('password') <p>{{ $message }}</p> @enderror

            <button type="submit">Masuk</button>
            <button type="button" wire:click="$set('passwordMode', false)">Gunakan kode OTP</button>
        </form>
    @else
        <form wire:submit.prevent="sendCode">
            <label for="phone">Nomor WA</label>
            <input id="phone" type="text" wire:model="phone" placeholder="0812...">
            @error('phone') <p>{{ $message }}</p> @enderror

            <button type="submit" wire:loading.attr="disabled">Kirim kode</button>
        </form>

        @if ($codeSent)
            <form wire:submit.prevent="verify">
                <label for="code">Kode 6 digit</label>
                <input id="code" type="text" inputmode="numeric" wire:model="code" maxlength="6">
                @error('code') <p>{{ $message }}</p> @enderror

                <button type="submit" wire:loading.attr="disabled">Verifikasi</button>
                <button type="button" wire:click="sendCode">Kirim ulang</button>
            </form>
        @endif

        <button type="button" wire:click="$set('passwordMode', true)">Masuk dengan password</button>
    @endif
</div>
