<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Tagihan Saya' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-bg text-fg antialiased">
    <header class="sticky top-0 z-20 border-b border-border bg-bg/80 backdrop-blur">
        <div class="mx-auto flex h-14 w-full max-w-3xl items-center justify-between gap-3 px-4 sm:px-6">
            <div class="flex min-w-0 items-center gap-2">
                @unless (request()->routeIs('billing.my'))
                    <a href="{{ route('billing.my') }}" aria-label="Kembali ke daftar tagihan"
                       class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-border bg-surface">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                        </svg>
                    </a>
                @endunless
                <h1 class="truncate text-base font-semibold">{{ $title ?? 'Tagihan Saya' }}</h1>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="min-h-11 rounded-lg border border-border px-3 text-sm text-muted">
                    Keluar
                </button>
            </form>
        </div>
    </header>

    <main class="mx-auto w-full max-w-3xl px-4 py-6 sm:px-6">
        {{ $slot }}
    </main>
</body>
</html>