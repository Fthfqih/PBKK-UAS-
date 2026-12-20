@php
    $isCoordinator = auth()->user()->role === 'coordinator';
    $isActiveNavigation = fn (array $item): bool => request()->routeIs($item['route'])
        || ($item['route'] === 'praktikums.index' && request()->routeIs('praktikums.*'))
        || ($item['route'] === 'laboratoriums.index' && request()->routeIs('laboratoriums.*'))
        || ($item['route'] === 'coordinator.swap-requests.index' && request()->routeIs('coordinator.swap-requests.*'));
    $navigation = $isCoordinator
        ? [
            ['label' => 'Beranda', 'icon' => 'layout-dashboard', 'route' => 'coordinator.dashboard'],
            ['label' => 'Persetujuan Akun', 'icon' => 'users-round', 'route' => 'coordinator.assistants.index'],
            ['label' => 'Tambah Akun Asisten', 'icon' => 'user-plus', 'route' => 'coordinator.assistants.create'],
            ['label' => 'Praktikum', 'icon' => 'book-open', 'route' => 'praktikums.index'],
            ['label' => 'Laboratorium', 'icon' => 'flask-conical', 'route' => 'laboratoriums.index'],
            ['label' => 'Jadwal Asisten', 'icon' => 'calendar-days', 'route' => 'coordinator.jadwals.index'],
            ['label' => 'Persetujuan Shift', 'icon' => 'arrow-right-left', 'route' => 'coordinator.swap-requests.index'],
        ]
        : [
            ['label' => 'Beranda', 'icon' => 'layout-dashboard', 'route' => 'assistant.dashboard'],
            ['label' => 'Jadwal saya', 'icon' => 'calendar-days', 'route' => 'assistant.jadwals.index'],
            ['label' => 'Pengambilan jadwal', 'icon' => 'calendar-plus', 'route' => 'assistant.jadwals.create'],
            ['label' => 'Tukar shift', 'icon' => 'arrow-right-left', 'route' => 'assistant.swap-requests.index'],
        ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" type="image/svg+xml" href="{{ asset('siasprak-mark.svg') }}">
        <title>{{ $title ?? 'Dashboard' }} · SiAsprak</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="theme-futuristic min-h-screen bg-[#f3f6fa] font-sans text-slate-900 antialiased">
        <div class="flex min-h-screen">
            <aside class="hidden w-64 shrink-0 border-r border-slate-800 bg-[#0b1525] text-slate-300 shadow-xl shadow-slate-950/20 lg:flex lg:flex-col">
                <div class="flex h-20 items-center border-b border-slate-800 px-6">
                    <a href="{{ route('home') }}" class="flex items-center gap-3 text-lg font-semibold tracking-tight text-white">
                        <img src="{{ asset('siasprak-mark.svg') }}" alt="" class="size-11 shrink-0">
                        <span>Si<span class="text-cyan-300">Asprak</span><span class="mt-0.5 block text-[10px] font-medium uppercase tracking-[0.18em] text-slate-400">Praktikum terkelola</span></span>
                    </a>
                </div>

                <div class="flex flex-1 flex-col justify-between p-4">
                    <nav class="grid gap-1" aria-label="Navigasi utama">
                        @foreach ($navigation as $item)
                            <a href="{{ route($item['route']) }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ $isActiveNavigation($item) ? 'bg-gradient-to-r from-blue-600 to-cyan-600 text-white shadow-lg shadow-cyan-950/30' : 'text-slate-300 hover:bg-white/[0.06] hover:text-white' }}">
                                <i data-lucide="{{ $item['icon'] }}" class="size-4 {{ $isActiveNavigation($item) ? 'text-white' : 'text-slate-400' }}"></i>
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </nav>

                    <div class="rounded-2xl border border-slate-700 bg-white/[0.04] p-4">
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-cyan-300">SiAsprak</p>
                        <p class="mt-2 text-sm leading-5 text-slate-300">Kelola jadwal praktikum dengan lebih teratur.</p>
                    </div>
                </div>
            </aside>

            <div class="min-w-0 flex-1">
                <header class="border-b border-slate-200 bg-white/90 shadow-sm shadow-slate-900/5 backdrop-blur-xl">
                    <div class="flex min-h-20 items-center justify-between gap-4 px-5 sm:px-8">
                        <div>
                            <a href="{{ route('home') }}" class="mb-2 flex w-fit items-center gap-2 lg:hidden">
                                <img src="{{ asset('siasprak-mark.svg') }}" alt="" class="size-9">
                                <span class="font-semibold tracking-tight text-slate-900">Si<span class="text-cyan-600">Asprak</span></span>
                            </a>
                            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-600">{{ $isCoordinator ? 'Koordinator Lab' : 'Asisten Praktikum' }}</p>
                            <p class="mt-1 text-sm text-slate-500">Ruang kerja SiAsprak</p>
                        </div>

                        <div class="flex items-center gap-3">
                            <div class="hidden text-right sm:block">
                                <p class="text-sm font-semibold text-slate-900">{{ auth()->user()->name }}</p>
                                <p class="text-xs text-slate-500">{{ $isCoordinator ? 'Koordinator' : 'Asisten' }}</p>
                            </div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-blue-100 bg-white px-3 py-2 text-sm font-medium text-slate-600 transition hover:border-red-200 hover:bg-red-50 hover:text-red-700">
                                    <i data-lucide="log-out" class="size-4"></i>
                                    <span class="hidden sm:inline">Keluar</span>
                                </button>
                            </form>
                        </div>
                    </div>

                    <nav class="flex gap-2 overflow-x-auto border-t border-slate-200 px-5 py-3 lg:hidden" aria-label="Navigasi mobile">
                        @foreach ($navigation as $item)
                            <a href="{{ route($item['route']) }}" class="inline-flex shrink-0 items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium {{ $isActiveNavigation($item) ? 'bg-gradient-to-r from-blue-600 to-cyan-600 text-white shadow-md shadow-blue-900/20' : 'bg-slate-100 text-slate-700' }}">
                                <i data-lucide="{{ $item['icon'] }}" class="size-4 {{ $isActiveNavigation($item) ? 'text-white' : 'text-blue-500' }}"></i>
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </nav>
                </header>

                <main class="mx-auto w-full max-w-[1440px] px-5 py-8 sm:px-8 lg:py-10">
                    @yield('content')
                </main>
            </div>
        </div>
    </body>
</html>
