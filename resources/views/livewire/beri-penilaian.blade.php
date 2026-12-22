@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
@endphp

<div class="space-y-4">
    <div>
        <h1 class="text-xl font-semibold">Beri penilaian</h1>
        <p class="text-sm text-muted">Bantu kami meningkatkan layanan Arie Net.</p>
    </div>

    <section class="rounded-xl border border-border bg-surface p-4">
        <p class="text-xs tracking-wider text-muted">TAGIHAN</p>
        <p class="mt-1 font-medium tabular-nums">{{ $invoice->number }}</p>
        <div class="mt-2 flex items-center justify-between gap-3 text-sm">
            <span class="text-muted">Periode {{ $invoice->period_start->format('M Y') }}</span>
            <span class="font-semibold tabular-nums">{{ $rupiah($invoice->amount) }}</span>
        </div>
    </section>

    <form wire:submit="submit" class="space-y-4 rounded-xl border border-border bg-surface p-4">
        <fieldset>
            <legend class="text-sm font-medium">Seberapa puas Anda dengan layanan kami?</legend>

            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ([1, 2, 3, 4, 5] as $value)
                    <label wire:key="star-{{ $value }}" class="relative">
                        <input
                            type="radio"
                            wire:model="score"
                            value="{{ $value }}"
                            class="peer sr-only"
                            aria-label="{{ $value }} bintang"
                        >
                        <span class="flex size-12 cursor-pointer items-center justify-center rounded-xl border border-border bg-surface-2 text-muted peer-checked:border-primary peer-checked:bg-primary/10 peer-checked:text-warning peer-focus-visible:ring-2 peer-focus-visible:ring-primary">
                            <x-star-icon class="size-7" />
                        </span>
                    </label>
                @endforeach
            </div>

            <p class="mt-2 text-xs text-muted">
                @if ($score !== '')
                    {{ $score }} dari 5 bintang
                @else
                    Pilih 1 sampai 5 bintang.
                @endif
            </p>
            @error('score') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </fieldset>

        <div>
            <label for="comment" class="mb-1 block text-sm font-medium">Komentar (opsional)</label>
            <textarea
                id="comment"
                wire:model="comment"
                rows="4"
                maxlength="500"
                placeholder="Ceritakan pengalaman Anda memakai WiFi Arie Net..."
                class="w-full rounded-lg border border-border bg-bg px-3 py-2 text-sm text-fg outline-none focus:border-primary"
            ></textarea>
            @error('comment') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>

        <button type="submit" wire:loading.attr="disabled"
                class="min-h-12 w-full rounded-xl bg-primary px-4 font-semibold text-on-primary disabled:opacity-50">
            Kirim penilaian
        </button>
    </form>
</div>
