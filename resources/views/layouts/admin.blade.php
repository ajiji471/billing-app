<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Arie Net Billing' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-bg text-fg antialiased">
    @php
        $menu = [
            ['route' => 'dashboard', 'label' => 'Dashboard', 'match' => 'dashboard', 'icon' => 'M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z'],
            ['route' => 'pendaftaran.index', 'label' => 'Pendaftaran', 'match' => 'pendaftaran.*', 'icon' => 'M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z'],
            ['route' => 'customers.index', 'label' => 'Pelanggan', 'match' => 'customers.*', 'icon' => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z'],
            ['route' => 'packages.index', 'label' => 'Paket', 'match' => 'packages.*', 'icon' => 'm21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9'],
            ['route' => 'invoices.index', 'label' => 'Tagihan', 'match' => 'invoices.*', 'icon' => 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5A3.375 3.375 0 0 0 10.125 2.25H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z'],
            ['route' => 'verify.index', 'label' => 'Verifikasi', 'match' => 'verify.*', 'icon' => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z'],
            ['route' => 'reports.index', 'label' => 'Laporan', 'match' => 'reports.*', 'icon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z'],
            ['route' => 'settings.index', 'label' => 'Pengaturan', 'match' => 'settings.*', 'icon' => 'M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75'],
        ];
        $active = collect($menu)->first(fn (array $item) => request()->routeIs($item['match']));
        $user = auth()->user();
        $initials = mb_strtoupper(mb_substr(explode(' ', $user->name)[0], 0, 1).mb_substr(collect(explode(' ', $user->name))->last(), 0, 1));
    @endphp

    {{-- Desktop: sidebar kiri --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col gap-1.5 border-r border-border bg-surface p-4 lg:flex">
        <div class="flex items-center gap-3 px-1 py-1">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-surface-2 p-1.5">
                <img src="{{ asset('img/logo-arie-net-white.png') }}" alt="Arie Net" class="h-full w-full object-contain">
            </span>
            <span class="truncate text-sm font-semibold">Arie Net Billing</span>
        </div>

        <p class="mt-4 px-3 text-xs font-medium uppercase tracking-wider text-muted">Menu</p>

        <nav class="flex flex-col gap-1.5">
            @foreach ($menu as $item)
                <a
                    href="{{ route($item['route']) }}"
                    wire:key="nav-{{ $item['route'] }}"
                    class="flex min-h-11 items-center gap-2.5 rounded-2xl px-3.5 text-sm {{ request()->routeIs($item['match']) ? 'bg-primary/10 text-fg' : 'text-muted' }}"
                    @if (request()->routeIs($item['match'])) aria-current="page" @endif
                >
                    <svg class="size-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                    </svg>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="mt-auto flex items-center gap-2.5 rounded-2xl bg-surface-2 px-3 py-2.5">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-success/15 text-xs font-semibold text-success">{{ $initials }}</span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-medium">{{ $user->name }}</span>
                <span class="block truncate text-xs text-muted">Owner &middot; Admin</span>
            </span>
        </div>
    </aside>

    <div class="min-w-0 lg:pl-64">
        {{-- Topbar --}}
        <header class="sticky top-0 z-20 flex items-center justify-between gap-3 border-b border-border bg-bg/80 px-4 py-3 backdrop-blur sm:px-6">
            <span class="flex min-w-0 items-center gap-2 lg:hidden">
                <img src="{{ asset('img/logo-arie-net-line.png') }}" alt="Arie Net" class="h-6 w-auto shrink-0">
                <span class="truncate text-sm font-semibold">Arie Net Billing</span>
            </span>
            <span class="hidden truncate text-sm text-muted lg:block">{{ $active['label'] ?? 'Dashboard' }}</span>
            <div class="flex min-w-0 items-center gap-3">
                <span class="hidden truncate text-sm text-muted sm:block">{{ $user->name }}</span>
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
    <nav class="fixed inset-x-0 bottom-0 z-20 grid grid-cols-6 border-t border-border bg-surface lg:hidden">
        @foreach ([
            ['route' => 'dashboard', 'label' => 'Beranda', 'match' => 'dashboard', 'icon' => 'm2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25'],
            ['route' => 'pendaftaran.index', 'label' => 'Daftar', 'match' => 'pendaftaran.*', 'icon' => 'M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z'],
            ['route' => 'customers.index', 'label' => 'Pelanggan', 'match' => 'customers.*', 'icon' => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z'],
            ['route' => 'invoices.index', 'label' => 'Tagihan', 'match' => 'invoices.*', 'icon' => 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5A3.375 3.375 0 0 0 10.125 2.25H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z'],
            ['route' => 'verify.index', 'label' => 'Verifikasi', 'match' => 'verify.*', 'icon' => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z'],
            ['route' => 'settings.index', 'label' => 'Pengaturan', 'match' => 'settings.*', 'icon' => 'M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75'],
        ] as $item)
            <a
                href="{{ route($item['route']) }}"
                wire:key="bottom-{{ $item['route'] }}"
                class="flex min-h-11 flex-col items-center justify-center gap-0.5 px-1 py-2 text-[10px] {{ request()->routeIs($item['match']) ? 'text-primary' : 'text-muted' }}"
                @if (request()->routeIs($item['match'])) aria-current="page" @endif
            >
                <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                </svg>
                <span class="truncate">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>
</body>
</html>
