<div class="space-y-6">
    <x-reveal delay="0" class="block">
    <div>
        <h1 class="text-2xl font-semibold">Pengaturan</h1>
        <p class="mt-1 text-sm text-muted">Notifikasi WhatsApp dan publikasi tagihan.</p>
    </div>
    </x-reveal>

    @if ($notice)
        <p class="rounded-lg border border-success/30 bg-success/10 px-4 py-3 text-sm text-success">{{ $notice }}</p>
    @endif

    <x-reveal delay="0" class="block">
    <section class="rounded-xl border border-border bg-surface p-4">
        <h2 class="font-semibold">Notifikasi WhatsApp</h2>
        <p class="mt-1 text-sm text-muted">Pengingat tagihan terkirim otomatis tiap hari lewat cron (Fonnte).</p>

        <form wire:submit="save" class="mt-4 space-y-4">
            <div>
                <label for="template" class="mb-1 block text-sm font-medium">Isi pesan</label>
                <textarea
                    id="template"
                    wire:model="template"
                    rows="5"
                    class="w-full rounded-lg border border-border bg-bg px-3 py-2 text-sm text-fg outline-none focus:border-primary"
                ></textarea>
                <p class="mt-1 text-xs text-muted">
                    Variabel: <code>{nama}</code> <code>{no_invoice}</code> <code>{nominal}</code> <code>{jatuh_tempo}</code>
                </p>
                @error('template') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="sendTime" class="mb-1 block text-sm font-medium">Jam kirim (WIB)</label>
                    <input
                        id="sendTime"
                        type="time"
                        wire:model="sendTime"
                        class="w-full rounded-lg border border-border bg-bg px-3 py-2 text-sm text-fg outline-none focus:border-primary"
                    >
                    @error('sendTime') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
                <div class="flex items-end">
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" wire:model="remindersEnabled" class="size-4 rounded border-border bg-bg text-primary">
                        Aktifkan pengingat otomatis
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-between gap-3">
                <p class="text-xs text-muted">
                    {{ $hasSent }} pesan terkirim · {{ $hasFailed }} gagal
                </p>
                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-bg">
                    Simpan
                </button>
            </div>
        </form>
    </section>
    </x-reveal>

    <x-reveal delay="0" class="block">
    <section class="rounded-xl border border-border bg-surface p-4">
        <h2 class="font-semibold">Publikasi Tagihan</h2>
        <p class="mt-1 text-sm text-muted">Tagihan yang belum terbit tidak terlihat dan tidak bisa dibayar pelanggan.</p>

        <form wire:submit="savePublication" class="mt-4 space-y-4">
            <fieldset>
                <legend class="mb-1 text-sm font-medium">Mode publikasi</legend>
                <div class="grid gap-2 sm:grid-cols-2">
                    <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-border bg-bg px-3 text-sm">
                        <input type="radio" wire:model.live="publishMode" value="manual" class="size-4 border-border bg-bg text-primary">
                        Manual (kirim sendiri)
                    </label>
                    <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-border bg-bg px-3 text-sm">
                        <input type="radio" wire:model.live="publishMode" value="terjadwal" class="size-4 border-border bg-bg text-primary">
                        Terjadwal (otomatis)
                    </label>
                </div>
                @error('publishMode') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </fieldset>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="publishDay" class="mb-1 block text-sm font-medium">Tanggal terbit</label>
                    <input
                        id="publishDay"
                        type="number"
                        min="1"
                        max="28"
                        wire:model="publishDay"
                        @disabled($publishMode === 'manual')
                        class="w-full rounded-lg border border-border bg-bg px-3 py-2 text-sm text-fg outline-none focus:border-primary disabled:opacity-50"
                    >
                    <p class="mt-1 text-xs text-muted">Antara tanggal 1–28.</p>
                    @error('publishDay') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="publishTime" class="mb-1 block text-sm font-medium">Jam terbit (WIB)</label>
                    <input
                        id="publishTime"
                        type="time"
                        wire:model="publishTime"
                        @disabled($publishMode === 'manual')
                        class="w-full rounded-lg border border-border bg-bg px-3 py-2 text-sm text-fg outline-none focus:border-primary disabled:opacity-50"
                    >
                    @error('publishTime') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
            </div>

            <p class="text-xs text-muted">
                Mode terjadwal menerbitkan semua tagihan yang belum terbit pada atau setelah tanggal &amp; jam di atas.
                Kirim manual lewat tombol "Kirim sekarang" di halaman Tagihan.
            </p>

            <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-bg">
                Simpan publikasi
            </button>
        </form>
    </section>
    </x-reveal>

    <x-reveal delay="0" class="block">
    <section class="rounded-xl border border-border bg-surface p-4">
        <h2 class="font-semibold">Pengaturan Akun</h2>
        <p class="mt-1 text-sm text-muted">Nama dan nomor HP untuk login admin.</p>

        <form wire:submit="saveProfile" class="mt-4 space-y-4">
            <div>
                <label for="name" class="mb-1 block text-sm font-medium">Nama</label>
                <input
                    id="name"
                    type="text"
                    wire:model="name"
                    class="w-full rounded-lg border border-border bg-bg px-3 py-2 text-sm text-fg outline-none focus:border-primary"
                >
                @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="phone" class="mb-1 block text-sm font-medium">Nomor HP</label>
                <input
                    id="phone"
                    type="text"
                    inputmode="tel"
                    wire:model="phone"
                    class="w-full rounded-lg border border-border bg-bg px-3 py-2 text-sm text-fg outline-none focus:border-primary"
                >
                <p class="mt-1 text-xs text-muted">Format: 081234567890 atau 6281234567890.</p>
                @error('phone') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-bg">Simpan</button>
        </form>
    </section>
    </x-reveal>

    <x-reveal delay="0" class="block">
    <section class="rounded-xl border border-border bg-surface p-4">
        <h2 class="font-semibold">Kata Sandi</h2>
        <p class="mt-1 text-sm text-muted">Ganti kata sandi untuk login admin.</p>

        <form wire:submit="changePassword" class="mt-4 space-y-4">
            <div>
                <label for="currentPassword" class="mb-1 block text-sm font-medium">Kata sandi saat ini</label>
                <input
                    id="currentPassword"
                    type="password"
                    wire:model="currentPassword"
                    autocomplete="current-password"
                    class="w-full rounded-lg border border-border bg-bg px-3 py-2 text-sm text-fg outline-none focus:border-primary"
                >
                @error('currentPassword') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="newPassword" class="mb-1 block text-sm font-medium">Kata sandi baru</label>
                <input
                    id="newPassword"
                    type="password"
                    wire:model="newPassword"
                    autocomplete="new-password"
                    class="w-full rounded-lg border border-border bg-bg px-3 py-2 text-sm text-fg outline-none focus:border-primary"
                >
                @error('newPassword') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="newPasswordConfirmation" class="mb-1 block text-sm font-medium">Konfirmasi kata sandi baru</label>
                <input
                    id="newPasswordConfirmation"
                    type="password"
                    wire:model="newPasswordConfirmation"
                    autocomplete="new-password"
                    class="w-full rounded-lg border border-border bg-bg px-3 py-2 text-sm text-fg outline-none focus:border-primary"
                >
                @error('newPasswordConfirmation') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-bg">Simpan</button>
        </form>
    </section>
    </x-reveal>
</div>