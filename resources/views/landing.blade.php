<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Arie Net — Langganan WiFi Rumahan</title>
    <meta name="description" content="WiFi rumahan cepat, stabil, dan harga jujur dari Arie Net. Pilih paket dan langganan sekarang.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-bg text-fg antialiased">
    {{-- Header --}}
    <header class="sticky top-0 z-20 border-b border-border bg-bg/80 backdrop-blur">
        <div class="mx-auto flex h-16 w-full max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 rounded-xl focus-visible:ring-2 focus-visible:ring-primary focus:outline-none">
                <span class="flex size-9 items-center justify-center rounded-xl border border-border bg-surface p-1.5">
                    <img src="{{ asset('img/logo-arie-net-white.png') }}" alt="" class="h-full w-full object-contain">
                </span>
                <span class="text-sm font-semibold whitespace-nowrap sm:text-base">Arie Net</span>
            </a>

            <nav class="hidden items-center gap-6 text-sm text-muted sm:flex" aria-label="Navigasi utama">
                <a href="#paket" class="hover:text-fg">Paket</a>
                <a href="#penilaian" class="hover:text-fg">Penilaian</a>
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ route('login') }}"
                   class="inline-flex min-h-11 items-center rounded-lg border border-border px-4 text-sm text-muted hover:text-fg">
                    Masuk
                </a>
                <a href="{{ route('register') }}"
                   class="inline-flex min-h-11 items-center rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary">
                    Langganan sekarang
                </a>
            </div>
        </div>
    </header>

    <main>
        {{-- Hero --}}
        <section class="relative overflow-hidden">
            <div class="pointer-events-none absolute -top-40 left-1/2 h-96 w-[42rem] -translate-x-1/2 rounded-full bg-primary/15 blur-3xl" aria-hidden="true"></div>

            <div class="relative mx-auto max-w-6xl px-4 pt-16 pb-14 text-center sm:px-6 sm:pt-24 sm:pb-20">
                <p class="inline-flex items-center gap-2 rounded-full border border-border bg-surface px-4 py-1.5 text-xs text-muted">
                    <span class="size-2 rounded-full bg-success" aria-hidden="true"></span>
                    Internet rumahan langsung ke rumah Anda
                </p>

                <h1 class="mx-auto mt-6 max-w-3xl text-3xl leading-tight font-semibold tracking-tight sm:text-5xl">
                    WiFi cepat dan stabil untuk keluarga di rumah
                </h1>

                <p class="mx-auto mt-4 max-w-xl text-base text-muted sm:text-lg">
                    Tanpa kontrak berbelit. Pilih paket sesuai kebutuhan, bayar bulanan lewat Midtrans atau transfer, tagihan tercatat rapi.
                </p>

                <div class="mt-8 flex flex-col items-stretch justify-center gap-3 sm:flex-row sm:items-center">
                    <a href="{{ route('register') }}"
                       class="inline-flex min-h-12 items-center justify-center rounded-xl bg-primary px-6 font-semibold text-on-primary">
                        Langganan sekarang
                    </a>
                    <a href="#paket"
                       class="inline-flex min-h-12 items-center justify-center rounded-xl border border-border bg-surface px-6 font-medium">
                        Lihat paket
                    </a>
                </div>

                @if ($packages->isNotEmpty())
                    <p class="mt-4 text-xs text-muted">Mulai Rp {{ number_format($packages->first()->price, 0, ',', '.') }}/bulan &middot; pemasangan oleh teknisi Arie Net</p>
                @endif
            </div>

            <div class="relative mx-auto max-w-6xl px-4 pb-14 sm:px-6">
                <dl class="grid gap-3 rounded-2xl border border-border bg-surface p-4 sm:grid-cols-3 sm:p-6">
                    <div class="flex flex-col-reverse gap-1 rounded-xl bg-surface-2 px-4 py-5 text-center">
                        <dt class="text-sm text-muted">Jumlah pelanggan aktif</dt>
                        <dd class="text-3xl font-semibold tabular-nums">{{ number_format($customerCount, 0, ',', '.') }} pelanggan</dd>
                    </div>
                    <div class="flex flex-col-reverse gap-1 rounded-xl bg-surface-2 px-4 py-5 text-center">
                        <dt class="text-sm text-muted">Penilaian bulan ini</dt>
                        <dd class="flex flex-col items-center gap-1.5 text-3xl font-semibold tabular-nums">
                            @if ($summary['this_month_avg'] !== null)
                                <x-rating-stars :score="$summary['this_month_avg']" size="size-5" />
                                <span>{{ number_format($summary['this_month_avg'], 1, ',', '.') }} <span class="text-base font-normal text-muted">/ 5</span></span>
                            @else
                                <span class="text-base font-normal text-muted">Belum ada penilaian</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex flex-col-reverse gap-1 rounded-xl bg-surface-2 px-4 py-5 text-center">
                        <dt class="text-sm text-muted">Penilaian selama ini</dt>
                        <dd class="flex flex-col items-center gap-1.5 text-3xl font-semibold tabular-nums">
                            @if ($summary['overall_avg'] !== null)
                                <x-rating-stars :score="$summary['overall_avg']" size="size-5" />
                                <span>{{ number_format($summary['overall_avg'], 1, ',', '.') }} <span class="text-base font-normal text-muted">/ 5</span></span>
                            @else
                                <span class="text-base font-normal text-muted">Belum ada penilaian</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>
        </section>

        {{-- Paket --}}
        <section id="paket" class="border-t border-border bg-bg">
            <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
                <div class="mx-auto max-w-xl text-center sm:mx-0 sm:text-left">
                    <h2 class="text-2xl font-semibold sm:text-3xl">Pilih paket kecepatan</h2>
                    <p class="mt-2 text-sm text-muted">Harga bulanan, sudah termasuk sewa perangkat. Pilih kecepatan sesuai kebutuhan rumah.</p>
                </div>

                <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @forelse ($packages as $package)
                        <article wire:key="package-{{ $package->id }}"
                                 class="flex flex-col items-center rounded-2xl border border-border bg-surface p-5 text-center sm:items-start sm:text-left">
                            <h3 class="text-base font-semibold">{{ $package->name }}</h3>
                            <p class="mt-5 text-2xl font-semibold tabular-nums">
                                Rp {{ number_format($package->price, 0, ',', '.') }}
                                <span class="text-sm font-normal text-muted">/bulan</span>
                            </p>
                            <p class="mt-1 text-xs text-muted">Kecepatan {{ $package->speed }}</p>
                            <a href="{{ route('register') }}"
                               class="mt-5 inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-primary/40 bg-primary/10 px-4 text-sm font-medium text-primary sm:w-auto">
                                Langganan sekarang
                            </a>
                        </article>
                    @empty
                        <p class="text-sm text-muted sm:col-span-2 lg:col-span-4">Paket belum tersedia.</p>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- Penilaian pelanggan --}}
        <section id="penilaian" class="border-t border-border bg-surface/40">
            <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
                <div class="text-center sm:text-left">
                    <h2 class="text-2xl font-semibold sm:text-3xl">Kata pelanggan</h2>
                </div>

                <div class="mt-8 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-2xl border border-border bg-surface p-5 text-center sm:text-left">
                        <p class="text-sm text-muted">Penilaian bulan ini</p>
                        @if ($summary['this_month_avg'] !== null)
                            <div class="mt-2 flex items-center justify-center gap-2 sm:justify-start">
                                <x-rating-stars :score="$summary['this_month_avg']" size="size-6" />
                                <span class="text-3xl font-semibold tabular-nums">{{ number_format($summary['this_month_avg'], 1, ',', '.') }} <span class="text-base font-normal text-muted">/ 5</span></span>
                            </div>
                            <p class="mt-1 text-xs text-muted">dari {{ number_format($summary['this_month_count'], 0, ',', '.') }} ulasan bulan ini</p>
                        @else
                            <p class="mt-2 text-sm text-muted">Belum ada penilaian</p>
                        @endif
                    </div>
                    <div class="rounded-2xl border border-border bg-surface p-5 text-center sm:text-left">
                        <p class="text-sm text-muted">Penilaian selama ini</p>
                        @if ($summary['overall_avg'] !== null)
                            <div class="mt-2 flex items-center justify-center gap-2 sm:justify-start">
                                <x-rating-stars :score="$summary['overall_avg']" size="size-6" />
                                <span class="text-3xl font-semibold tabular-nums">{{ number_format($summary['overall_avg'], 1, ',', '.') }} <span class="text-base font-normal text-muted">/ 5</span></span>
                            </div>
                            <p class="mt-1 text-xs text-muted">dari {{ number_format($summary['overall_count'], 0, ',', '.') }} ulasan</p>
                        @else
                            <p class="mt-2 text-sm text-muted">Belum ada penilaian</p>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- CTA akhir --}}
        <section class="border-t border-border">
            <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
                <div class="rounded-2xl border border-primary/30 bg-primary/10 px-6 py-10 text-center">
                    <h2 class="text-2xl font-semibold sm:text-3xl">Siap pasang WiFi di rumah?</h2>
                    <p class="mx-auto mt-2 max-w-lg text-sm text-muted">
                        Isi data alamat dan pilih paket. Admin akan menghubungi Anda untuk jadwal pemasangan.
                    </p>
                    <a href="{{ route('register') }}"
                       class="mt-6 inline-flex min-h-12 items-center justify-center rounded-xl bg-primary px-6 font-semibold text-on-primary">
                        Langganan sekarang
                    </a>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-border">
        <div class="mx-auto flex w-full max-w-6xl flex-col items-center justify-between gap-3 px-4 py-8 text-xs text-muted sm:flex-row sm:px-6">
            <p>Arie Net &middot; WiFi rumahan</p>
            <p>Pembayaran aman via Midtrans</p>
        </div>
    </footer>
</body>
</html>
