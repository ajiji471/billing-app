<div class="space-y-4">
    <div>
        <h1 class="text-xl font-semibold">Masuk Admin</h1>
        <p class="text-sm text-muted">Gunakan nomor WA pemilik usaha.</p>
    </div>

    @if ($passwordMode)
        <form wire:submit="loginWithPassword" class="space-y-4">
            <div>
                <label for="phone" class="mb-1.5 block text-sm text-muted">Nomor WA</label>
                <input id="phone" type="text" wire:model="phone" placeholder="0812..."
                       class="h-11 w-full rounded-lg border border-border bg-surface-2 px-3 text-fg placeholder:text-muted focus-visible:ring-2 focus-visible:ring-primary focus:outline-none">
                @error('phone') <p class="mt-1.5 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-sm text-muted">Password</label>
                <input id="password" type="password" wire:model="password"
                       class="h-11 w-full rounded-lg border border-border bg-surface-2 px-3 text-fg placeholder:text-muted focus-visible:ring-2 focus-visible:ring-primary focus:outline-none">
                @error('password') <p class="mt-1.5 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <button type="submit"
                    class="min-h-11 w-full rounded-lg bg-primary px-4 font-medium text-on-primary disabled:opacity-50"
                    wire:loading.attr="disabled">
                Masuk
            </button>
            <button type="button" wire:click="$set('passwordMode', false)"
                    class="min-h-11 w-full rounded-lg border border-border px-4 text-sm text-muted">
                Gunakan kode OTP
            </button>
        </form>
    @else
        <form wire:submit.prevent="sendCode" class="space-y-4">
            <div>
                <label for="phone" class="mb-1.5 block text-sm text-muted">Nomor WA</label>
                <input id="phone" type="text" wire:model="phone" placeholder="0812..."
                       class="h-11 w-full rounded-lg border border-border bg-surface-2 px-3 text-fg placeholder:text-muted focus-visible:ring-2 focus-visible:ring-primary focus:outline-none">
                @error('phone') <p class="mt-1.5 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <button type="submit"
                    class="min-h-11 w-full rounded-lg bg-primary px-4 font-medium text-on-primary disabled:opacity-50"
                    wire:loading.attr="disabled">
                Kirim kode
            </button>
        </form>

        @if ($codeSent)
            <form wire:submit.prevent="verify" class="space-y-4">
                <div>
                    <label for="code" class="mb-1.5 block text-sm text-muted">Kode 6 digit</label>
                    <input id="code" type="text" inputmode="numeric" wire:model="code" maxlength="6"
                           class="h-11 w-full rounded-lg border border-border bg-surface-2 px-3 tracking-widest text-fg placeholder:text-muted focus-visible:ring-2 focus-visible:ring-primary focus:outline-none">
                    @error('code') <p class="mt-1.5 text-sm text-danger">{{ $message }}</p> @enderror
                </div>

                <button type="submit"
                        class="min-h-11 w-full rounded-lg bg-primary px-4 font-medium text-on-primary disabled:opacity-50"
                        wire:loading.attr="disabled">
                    Verifikasi
                </button>
                <button type="button" wire:click="sendCode"
                        class="min-h-11 w-full rounded-lg border border-border px-4 text-sm text-muted">
                    Kirim ulang
                </button>
            </form>
        @endif

        <button type="button" wire:click="$set('passwordMode', true)"
                class="min-h-11 w-full rounded-lg border border-border px-4 text-sm text-muted">
            Masuk dengan password
        </button>
    @endif
</div>
