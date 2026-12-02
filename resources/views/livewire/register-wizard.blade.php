<div class="space-y-6">
    @if ($submitted)
        <div class="space-y-3">
            <span class="inline-flex items-center rounded-full border border-success/30 bg-success/15 px-2.5 py-0.5 text-xs font-medium text-success">
                Terkirim
            </span>
            <h1 class="text-xl font-semibold">Pendaftaran dikirim</h1>
            <p class="text-sm text-muted">
                Terima kasih, {{ $name }}. Pendaftaran Anda menunggu verifikasi lokasi oleh admin.
            </p>
        </div>

    @else

    {{-- Step indicator (mockup Register: bar1/2/3) --}}
    <div class="flex gap-2" aria-hidden="true">
        @foreach ([1, 2, 3] as $bar)
            <span wire:key="bar-{{ $bar }}" class="h-1.5 flex-1 rounded-full {{ $step >= $bar ? 'bg-primary' : 'bg-surface-2 border border-border' }}"></span>
        @endforeach
    </div>

    <p class="text-xs tracking-widest text-muted">LANGKAH {{ $step }} DARI 3</p>

    @if ($step === 1)
        <div class="space-y-1">
            <h1 class="text-xl font-semibold">Buat akun</h1>
            <p class="text-sm text-muted">Daftar sebagai pelanggan baru.</p>
        </div>

        <form wire:submit.prevent="nextStep" class="space-y-4">
            <div>
                <label for="name" class="mb-1.5 block text-sm text-muted">Nama lengkap</label>
                <input id="name" type="text" wire:model="name" autocomplete="name"
                       class="h-11 w-full rounded-lg border border-border bg-surface-2 px-3 text-fg placeholder:text-muted focus-visible:ring-2 focus-visible:ring-primary focus:outline-none">
                @error('name') <p class="mt-1.5 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="phone" class="mb-1.5 block text-sm text-muted">Nomor WA</label>
                <input id="phone" type="tel" wire:model="phone" placeholder="0812..." autocomplete="tel"
                       class="h-11 w-full rounded-lg border border-border bg-surface-2 px-3 text-fg placeholder:text-muted focus-visible:ring-2 focus-visible:ring-primary focus:outline-none">
                @error('phone') <p class="mt-1.5 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-sm text-muted">Password</label>
                <input id="password" type="password" wire:model="password" autocomplete="new-password"
                       class="h-11 w-full rounded-lg border border-border bg-surface-2 px-3 text-fg placeholder:text-muted focus-visible:ring-2 focus-visible:ring-primary focus:outline-none">
                @error('password') <p class="mt-1.5 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password_confirmation" class="mb-1.5 block text-sm text-muted">Ulangi password</label>
                <input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password"
                       class="h-11 w-full rounded-lg border border-border bg-surface-2 px-3 text-fg placeholder:text-muted focus-visible:ring-2 focus-visible:ring-primary focus:outline-none">
            </div>

            <button type="submit"
                    class="min-h-11 w-full rounded-lg bg-primary px-4 font-medium text-on-primary disabled:opacity-50"
                    wire:loading.attr="disabled">
                Lanjut
            </button>
        </form>
    @endif

    @if ($step === 2)
        <div class="space-y-1">
            <h1 class="text-xl font-semibold">Alamat &amp; paket</h1>
            <p class="text-sm text-muted">Di mana pemasangan, dan paket apa yang dipilih?</p>
        </div>

        <form wire:submit.prevent="nextStep" class="space-y-4">
            <div>
                <label for="address" class="mb-1.5 block text-sm text-muted">Alamat lengkap</label>
                <input id="address" type="text" wire:model="address" placeholder="Jl., no., RT/RW"
                       class="h-11 w-full rounded-lg border border-border bg-surface-2 px-3 text-fg placeholder:text-muted focus-visible:ring-2 focus-visible:ring-primary focus:outline-none">
                @error('address') <p class="mt-1.5 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="packageId" class="mb-1.5 block text-sm text-muted">Paket</label>
                <select id="packageId" wire:model="packageId"
                        class="h-11 w-full rounded-lg border border-border bg-surface-2 px-3 text-fg focus-visible:ring-2 focus-visible:ring-primary focus:outline-none">
                    <option value="">Pilih paket</option>
                    @foreach ($packages as $p)
                        <option wire:key="pkg-{{ $p->id }}" value="{{ $p->id }}">{{ $p->name }} — {{ $p->speed }} — Rp {{ number_format($p->price, 0, ',', '.') }}</option>
                    @endforeach
                </select>
                @error('packageId') <p class="mt-1.5 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="notes" class="mb-1.5 block text-sm text-muted">Catatan (opsional)</label>
                <textarea id="notes" wire:model="notes" rows="3"
                          class="w-full rounded-lg border border-border bg-surface-2 px-3 py-2 text-fg placeholder:text-muted focus-visible:ring-2 focus-visible:ring-primary focus:outline-none"
                          placeholder="Patokan rumah, jam pemasangan, dll."></textarea>
                @error('notes') <p class="mt-1.5 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="flex flex-col gap-3 sm:flex-row">
                <button type="submit"
                        class="min-h-11 w-full rounded-lg bg-primary px-4 font-medium text-on-primary disabled:opacity-50 sm:w-auto"
                        wire:loading.attr="disabled">
                    Lanjut
                </button>
                <button type="button" wire:click="prevStep"
                        class="min-h-11 w-full rounded-lg border border-border px-4 text-sm text-muted sm:w-auto">
                    Kembali
                </button>
            </div>
        </form>
    @endif

    @if ($step === 3)
        <div class="space-y-1">
            <h1 class="text-xl font-semibold">Periksa data</h1>
            <p class="text-sm text-muted">Pastikan data sudah benar sebelum dikirim.</p>
        </div>

        <dl class="divide-y divide-border rounded-lg border border-border bg-surface">
            <div class="flex items-start justify-between gap-3 px-4 py-3">
                <dt class="text-sm text-muted">Nama</dt>
                <dd class="min-w-0 break-words text-right text-sm">{{ $name }}</dd>
            </div>
            <div class="flex items-start justify-between gap-3 px-4 py-3">
                <dt class="text-sm text-muted">Nomor WA</dt>
                <dd class="min-w-0 whitespace-nowrap text-right text-sm tabular-nums">{{ $phone }}</dd>
            </div>
            <div class="flex items-start justify-between gap-3 px-4 py-3">
                <dt class="text-sm text-muted">Alamat</dt>
                <dd class="min-w-0 break-words text-right text-sm">{{ $address }}</dd>
            </div>
            <div class="flex items-start justify-between gap-3 px-4 py-3">
                <dt class="text-sm text-muted">Paket</dt>
                <dd class="min-w-0 break-words text-right text-sm">
                    @if ($selectedPackage)
                        {{ $selectedPackage->name }} — {{ $selectedPackage->speed }}<br>
                        <span class="tabular-nums">Rp {{ number_format($selectedPackage->price, 0, ',', '.') }}</span>
                    @endif
                </dd>
            </div>
            @if ($notes !== '')
                <div class="flex items-start justify-between gap-3 px-4 py-3">
                    <dt class="text-sm text-muted">Catatan</dt>
                    <dd class="min-w-0 break-words text-right text-sm">{{ $notes }}</dd>
                </div>
            @endif
        </dl>

        <div class="flex flex-col gap-3 sm:flex-row">
            <button type="button" wire:click="submit"
                    class="min-h-11 w-full rounded-lg bg-primary px-4 font-medium text-on-primary disabled:opacity-50 sm:w-auto"
                    wire:loading.attr="disabled">
                Kirim pendaftaran
            </button>
            <button type="button" wire:click="prevStep"
                    class="min-h-11 w-full rounded-lg border border-border px-4 text-sm text-muted sm:w-auto">
                Kembali
            </button>
        </div>
    @endif

    @endif
</div>
