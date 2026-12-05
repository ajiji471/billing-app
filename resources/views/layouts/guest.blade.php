<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Arie Net Billing' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-bg text-fg antialiased flex flex-col items-center justify-center px-4 py-8">
    <header class="mb-6 w-full max-w-md text-center">
        <span class="inline-flex items-center gap-2.5 rounded-full border border-border bg-surface px-4 py-2 text-sm font-semibold">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-surface-2 p-1">
                <img src="{{ asset('img/logo-arie-net-white.png') }}" alt="Arie Net" class="h-full w-full object-contain">
            </span>
            Arie Net Billing
        </span>
        <p class="mt-2 text-xs tracking-widest text-muted">BILLING SUITE</p>
    </header>

    <main class="w-full max-w-md">
        {{ $slot }}
    </main>

    <footer class="mt-8 w-full max-w-md text-center text-xs text-muted">
        Arie Net Billing · Pembayaran aman via Midtrans
    </footer>
</body>
</html>
