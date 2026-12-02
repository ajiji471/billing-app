<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'WiFi Billing' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-bg text-fg antialiased">
    {{-- Desktop: sidebar kiri --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col border-r border-border bg-surface p-4 lg:flex">
        <span class="rounded-full border border-border bg-surface-2 px-3 py-1.5 text-sm font-semibold">
            WiFi Billing
        </span>
        <nav class="mt-6 flex flex-col gap-1">
            <a
                href="{{ route('dashboard') }}"
                class="flex min-h-11 items-center rounded-lg px-3 text-sm {{ request()->routeIs('dashboard') ? 'bg-surface-2 text-fg' : 'text-muted' }}"
            >Dashboard</a>
            <a
                href="{{ route('pendaftaran.index') }}"
                class="flex min-h-11 items-center rounded-lg px-3 text-sm {{ request()->routeIs('pendaftaran.*') ? 'bg-surface-2 text-fg' : 'text-muted' }}"
            >Pendaftaran</a>
        </nav>
    </aside>

    <div class="min-w-0 lg:pl-64">
        {{-- Topbar --}}
        <header class="sticky top-0 z-20 flex items-center justify-between gap-3 border-b border-border bg-bg/80 px-4 py-3 backdrop-blur sm:px-6">
            <span class="truncate text-sm font-semibold lg:hidden">WiFi Billing</span>
            <span class="hidden truncate text-sm text-muted lg:block">Pendaftaran pelanggan</span>
            <div class="flex min-w-0 items-center gap-3">
                <span class="truncate text-sm text-muted">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="min-h-11 rounded-lg border border-border px-3 text-sm text-muted">
                        Keluar
                    </button>
                </form>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl px-4 py-6 pb-24 sm:px-6 lg:pb-6">
            {{ $slot }}
        </main>
    </div>

    {{-- Mobile: bottom nav --}}
    <nav class="fixed inset-x-0 bottom-0 z-20 grid grid-cols-1 border-t border-border bg-surface lg:hidden">
        <a
            href="{{ route('pendaftaran.index') }}"
            class="flex min-h-11 items-center justify-center gap-2 px-4 py-3 text-sm {{ request()->routeIs('pendaftaran.*') ? 'text-primary' : 'text-muted' }}"
        >
            <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5A3.375 3.375 0 0 0 10.125 2.25H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
            </svg>
            Pendaftaran
        </a>
    </nav>
</body>
</html>
