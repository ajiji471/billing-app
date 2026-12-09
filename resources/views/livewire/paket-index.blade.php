@php
    $initials = fn (string $name): string => mb_strtoupper(mb_substr(explode(' ', $name)[0], 0, 1).mb_substr(collect(explode(' ', $name))->last(), 0, 1));
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
@endphp

<div class="space-y-4">
    <x-reveal delay="0" class="block">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">Paket</h1>
            <p class="text-sm text-muted">{{ $counts['semua'] }} paket &middot; {{ $activeSubscribers }} pelanggan aktif</p>
        </div>
        <button
            type="button"
            wire:click="openCreate"
            class="inline-flex h-11 shrink-0 items-center gap-1.5 rounded-lg bg-primary px-3 text-sm font-medium text-on-primary hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-primary focus:outline-none"
        >
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-4" aria-hidden="true"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" /></svg>
            Tambah paket
        </button>
    </div>
    </x-reveal>

    @if ($notice)
        <div wire:key="notice" class="rounded-lg border border-success/30 bg-success/10 px-3 py-2 text-sm text-success" role="status">{{ $notice }}</div>
    @endif
    @if ($error)
        <div wire:key="error" class="rounded-lg border border-danger/30 bg-danger/10 px-3 py-2 text-sm text-danger" role="alert">{{ $error }}</div>
    @endif

    <input
        type="search"
        wire:model.live.debounce.300ms="search"
        placeholder="Cari nama atau kecepatan..."
        aria-label="Cari paket"
        class="h-11 w-full rounded-lg border border-border bg-surface-2 px-3 text-sm text-fg placeholder:text-muted focus-visible:ring-2 focus-visible:ring-primary focus:outline-none sm:max-w-xs"
    >

    {{-- Chip filter status --}}
    <x-reveal delay="0" class="block">
    <div class="flex flex-wrap gap-2">
        @foreach ($filters as $value => $label)
            <button
                type="button"
                wire:click="$set('status', '{{ $value }}')"
                wire:key="filter-{{ $value }}"
                class="rounded-full border px-3 py-1.5 text-sm {{ $status === $value ? 'border-primary bg-primary/10 text-primary' : 'border-border text-muted' }}"
                @if ($status === $value) aria-current="true" @endif
            >{{ $label }} {{ $counts[$value] }}</button>
        @endforeach
    </div>
    </x-reveal>

    @if ($packages->isEmpty())
        <div class="rounded-xl border border-border bg-surface px-4 py-10 text-center">
            <p class="text-sm text-muted">Tidak ada paket dengan filter ini.</p>
        </div>
    @else
        {{-- Desktop: tabel --}}
        <x-reveal delay="0" class="block">
        <div class="hidden overflow-x-auto rounded-xl border border-border bg-surface md:block">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-border text-left text-xs tracking-wider text-muted">
                        <th class="px-4 py-3 font-medium">PAKET</th>
                        <th class="px-4 py-3 font-medium">KECEPATAN</th>
                        <th class="px-4 py-3 font-medium">STATUS</th>
                        <th class="px-4 py-3 font-medium">PELANGGAN</th>
                        <th class="px-4 py-3 font-medium">HARGA</th>
                        <th class="px-4 py-3 text-right font-medium">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach ($packages as $package)
                        <tr wire:key="package-{{ $package->id }}" class="hover:bg-surface-2">
                            <td class="px-4 py-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-surface-2 text-xs font-semibold">
                                        {{ $initials($package->name) }}
                                    </span>
                                    <p class="truncate font-medium">{{ $package->name }}</p>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $package->speed }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <x-badge-status :status="$package->is_active ? 'active' : 'stopped'" :label="$package->is_active ? 'Aktif' : 'Nonaktif'" />
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-muted">{{ $package->subscribers_count }} pelanggan</td>
                            <td class="whitespace-nowrap px-4 py-3 tabular-nums">{{ $rupiah($package->price) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <div class="relative inline-block">
                                    <button
                                        type="button"
                                        wire:click="toggleMenu({{ $package->id }})"
                                        aria-label="Aksi {{ $package->name }}"
                                        aria-expanded="{{ $menuOpen === $package->id ? 'true' : 'false' }}"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-muted hover:bg-surface-2 hover:text-fg focus-visible:ring-2 focus-visible:ring-primary focus:outline-none"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-5" aria-hidden="true"><path d="M3 10a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0ZM8.5 10a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0ZM15.5 8.5a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Z" /></svg>
                                    </button>
                                    @if ($menuOpen === $package->id)
                                        <div wire:key="menu-desktop-{{ $package->id }}" class="absolute right-0 top-full z-20 mt-1 w-36 rounded-lg border border-border bg-surface py-1 shadow-xl">
                                            <button type="button" wire:click="openEdit({{ $package->id }})" class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-primary hover:bg-surface-2">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-4" aria-hidden="true"><path d="m5.433 13.917 1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z" /><path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z" /></svg>
                                                Edit
                                            </button>
                                            <button type="button" wire:click="askDelete({{ $package->id }})" class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-danger hover:bg-surface-2">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-4" aria-hidden="true"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd" /></svg>
                                                Hapus
                                            </button>
                                        </div>
                                    @endif
                                </div>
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
            @foreach ($packages as $package)
                <div wire:key="card-{{ $package->id }}"
                     class="rounded-xl border border-border bg-surface p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-surface-2 text-xs font-semibold">
                                {{ $initials($package->name) }}
                            </span>
                            <p class="break-words font-medium">{{ $package->name }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            <x-badge-status :status="$package->is_active ? 'active' : 'stopped'" :label="$package->is_active ? 'Aktif' : 'Nonaktif'" />
                            <div class="relative">
                            <button
                                type="button"
                                wire:click="toggleMenu({{ $package->id }})"
                                aria-label="Aksi {{ $package->name }}"
                                aria-expanded="{{ $menuOpen === $package->id ? 'true' : 'false' }}"
                                class="inline-flex size-8 items-center justify-center rounded-lg text-muted hover:bg-surface-2 hover:text-fg focus-visible:ring-2 focus-visible:ring-primary focus:outline-none"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-5" aria-hidden="true"><path d="M3 10a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0ZM8.5 10a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0ZM15.5 8.5a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Z" /></svg>
                            </button>
                            @if ($menuOpen === $package->id)
                                <div wire:key="menu-mobile-{{ $package->id }}" class="absolute right-0 top-full z-20 mt-1 w-36 rounded-lg border border-border bg-surface py-1 shadow-xl">
                                    <button type="button" wire:click="openEdit({{ $package->id }})" class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-primary hover:bg-surface-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-4" aria-hidden="true"><path d="m5.433 13.917 1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z" /><path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z" /></svg>
                                        Edit
                                    </button>
                                    <button type="button" wire:click="askDelete({{ $package->id }})" class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-danger hover:bg-surface-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-4" aria-hidden="true"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd" /></svg>
                                        Hapus
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="mt-3 flex items-center justify-between gap-3 text-sm">
                        <span class="text-muted">{{ $package->speed }}</span>
                        <span class="font-semibold tabular-nums">{{ $rupiah($package->price) }}</span>
                    </div>
                    <p class="mt-1 text-xs text-muted">{{ $package->subscribers_count }} pelanggan aktif</p>
                </div>
            @endforeach
        </div>
        </x-reveal>

        <div class="text-sm">
            {{ $packages->links() }}
        </div>
    @endif

    {{-- Modal form tambah/edit --}}
    <div>
    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="{{ $editingId ? 'Edit paket' : 'Tambah paket' }}">
            <button type="button" wire:click="closeForm" class="absolute inset-0 bg-black/60" aria-label="Tutup pop-up"></button>
            <div class="relative max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-2xl border border-border bg-surface p-5 shadow-2xl">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold">{{ $editingId ? 'Edit paket' : 'Tambah paket' }}</h2>
                    <button type="button" wire:click="closeForm" class="inline-flex size-8 items-center justify-center rounded-lg text-muted hover:bg-surface-2 hover:text-fg focus-visible:ring-2 focus-visible:ring-primary focus:outline-none" aria-label="Tutup">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-5" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" /></svg>
                    </button>
                </div>

                <form wire:submit="save" class="space-y-4">
                    <div>
                        <label for="package-name" class="mb-1 block text-sm font-medium">Nama paket</label>
                        <input id="package-name" type="text" wire:model="name" placeholder="mis. Home 30 Mbps" class="h-11 w-full rounded-lg border border-border bg-surface-2 px-3 text-sm text-fg placeholder:text-muted focus-visible:ring-2 focus-visible:ring-primary focus:outline-none">
                        @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="package-speed" class="mb-1 block text-sm font-medium">Kecepatan</label>
                        <input id="package-speed" type="text" wire:model="speed" placeholder="mis. 30 Mbps" class="h-11 w-full rounded-lg border border-border bg-surface-2 px-3 text-sm text-fg placeholder:text-muted focus-visible:ring-2 focus-visible:ring-primary focus:outline-none">
                        @error('speed') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="package-price" class="mb-1 block text-sm font-medium">Harga (Rp)</label>
                        <input id="package-price" type="number" wire:model="price" min="10000" step="1000" placeholder="mis. 200000" class="h-11 w-full rounded-lg border border-border bg-surface-2 px-3 text-sm text-fg placeholder:text-muted focus-visible:ring-2 focus-visible:ring-primary focus:outline-none">
                        @error('price') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>

                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-lg border border-border bg-surface-2 px-3 py-2.5">
                        <span class="text-sm font-medium">Aktif / Nonaktif</span>
                        <button type="button" role="switch" aria-checked="{{ $is_active ? 'true' : 'false' }}" wire:click="$toggle('is_active')" class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full {{ $is_active ? 'bg-primary' : 'bg-border' }} focus-visible:ring-2 focus-visible:ring-primary focus:outline-none">
                            <span class="inline-block size-4 translate-x-1 rounded-full bg-white transition-transform {{ $is_active ? 'translate-x-6' : '' }}"></span>
                        </button>
                    </label>

                    <div class="flex gap-3 pt-1">
                        <button type="button" wire:click="closeForm" class="min-h-11 flex-1 rounded-lg border border-border px-4 text-sm font-medium text-muted hover:bg-surface-2">Batal</button>
                        <button type="submit" class="min-h-11 flex-1 rounded-lg bg-primary px-4 text-sm font-medium text-on-primary hover:bg-primary/90 disabled:opacity-50">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
    </div>

    {{-- Modal konfirmasi hapus --}}
    <div>
    @if ($confirmDeleteId)
        @php $target = $packages->getCollection()->firstWhere('id', $confirmDeleteId); @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="alertdialog" aria-modal="true" aria-label="Hapus paket">
            <button type="button" wire:click="cancelDelete" class="absolute inset-0 bg-black/60" aria-label="Tutup pop-up"></button>
            <div class="relative w-full max-w-sm rounded-2xl border border-border bg-surface p-5 shadow-2xl">
                <h2 class="text-lg font-semibold">Hapus paket?</h2>
                <p class="mt-1 text-sm text-muted">{{ $target?->name ?? 'Paket ini' }} akan dihapus permanen.</p>
                <div class="mt-5 flex gap-3">
                    <button type="button" wire:click="cancelDelete" class="min-h-11 flex-1 rounded-lg border border-border px-4 text-sm font-medium text-muted hover:bg-surface-2">Batal</button>
                    <button type="button" wire:click="delete" class="min-h-11 flex-1 rounded-lg bg-danger px-4 text-sm font-medium text-white hover:bg-danger/90">Hapus</button>
                </div>
            </div>
        </div>
    @endif
    </div>
</div>
