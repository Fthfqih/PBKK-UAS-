@php
    $user = auth()->user();
    $isCoordinator = $user->role === 'coordinator';
    $roleLabel = $isCoordinator ? 'Koordinator Lab' : 'Asisten Praktikum';
    $initials = collect(explode(' ', $user->name))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $isActiveNavigation = fn (array $item): bool => request()->routeIs($item['route'])
        || ($item['route'] === 'praktikums.index' && request()->routeIs('praktikums.*'))
        || ($item['route'] === 'laboratoriums.index' && request()->routeIs('laboratoriums.*'))
        || ($item['route'] === 'coordinator.swap-requests.index' && request()->routeIs('coordinator.swap-requests.*'));
    $navigation = $isCoordinator
        ? [
            ['label' => 'Beranda', 'icon' => 'layout-dashboard', 'route' => 'coordinator.dashboard', 'section' => 'Utama'],
            ['label' => 'Praktikum', 'icon' => 'book-open', 'route' => 'praktikums.index', 'section' => 'Pengelolaan'],
            ['label' => 'Laboratorium', 'icon' => 'flask-conical', 'route' => 'laboratoriums.index', 'section' => 'Pengelolaan'],
            ['label' => 'Jadwal Asisten', 'icon' => 'calendar-days', 'route' => 'coordinator.jadwals.index', 'section' => 'Operasional'],
            ['label' => 'Persetujuan Shift', 'icon' => 'arrow-right-left', 'route' => 'coordinator.swap-requests.index', 'section' => 'Operasional'],
        ]
        : [
            ['label' => 'Beranda', 'icon' => 'layout-dashboard', 'route' => 'assistant.dashboard', 'section' => 'Utama'],
            ['label' => 'Jadwal Saya', 'icon' => 'calendar-days', 'route' => 'assistant.jadwals.index', 'section' => 'Jadwal'],
            ['label' => 'Ambil Jadwal', 'icon' => 'calendar-plus', 'route' => 'assistant.jadwals.create', 'section' => 'Jadwal'],
            ['label' => 'Tukar Shift', 'icon' => 'arrow-right-left', 'route' => 'assistant.swap-requests.index', 'section' => 'Kolaborasi'],
        ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#020617">
        <title>{{ $title ?? 'Dashboard' }} · {{ config('app.name', 'SiAsprak') }}</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-slate-950 focus:shadow-lg">
            Lewati ke konten
        </a>

        <div class="flex min-h-screen">
            <aside class="hidden w-[17rem] shrink-0 flex-col border-r border-slate-800/80 bg-slate-950 text-slate-300 lg:flex">
                <div class="flex h-[4.5rem] shrink-0 items-center border-b border-slate-800/80 px-5">
                    <a href="{{ route('home') }}" class="flex items-center gap-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-teal-400 text-[11px] font-bold tracking-[0.08em] text-slate-950">SA</span>
                        <span class="leading-tight">
                            <span class="block text-[15px] font-semibold tracking-tight text-white">Si<span class="text-teal-300">Asprak</span></span>
                            <span class="mt-0.5 block text-[10px] font-medium uppercase tracking-[0.14em] text-slate-500">Sistem Praktikum</span>
                        </span>
                    </a>
                </div>

                <div class="flex flex-1 flex-col p-4">
                    <div>
                        <p class="px-3 text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-500">
                            Ruang kerja
                        </p>
                        <nav class="mt-2 grid gap-1" aria-label="Navigasi utama">
                            @foreach ($navigation as $item)
                                @php($isActive = $isActiveNavigation($item))
                                @if ($loop->first || $navigation[$loop->index - 1]['section'] !== $item['section'])
                                    <p class="px-3 pb-1 pt-3 text-[9px] font-semibold uppercase tracking-[0.18em] text-slate-600 first:pt-0">
                                        {{ $item['section'] }}
                                    </p>
                                @endif
                                <a
                                    href="{{ route($item['route']) }}"
                                    @if ($isActive) aria-current="page" @endif
                                    class="group relative flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ $isActive ? 'bg-teal-400/10 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}"
                                >
                                    @if ($isActive)
                                        <span class="absolute left-0 top-1/2 h-5 w-0.5 -translate-y-1/2 rounded-full bg-teal-300" aria-hidden="true"></span>
                                    @endif
                                    <i data-lucide="{{ $item['icon'] }}" class="size-4 shrink-0 {{ $isActive ? 'text-teal-300' : 'text-slate-500 group-hover:text-slate-300' }}"></i>
                                    {{ $item['label'] }}
                                </a>
                            @endforeach
                        </nav>
                    </div>

                    <div class="mt-auto rounded-xl border border-slate-800 bg-slate-900/70 p-3">
                        <div class="flex items-center gap-3">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-slate-800 text-xs font-semibold text-teal-200">{{ $initials }}</span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-white">{{ $user->name }}</p>
                                <p class="mt-0.5 text-[11px] font-medium uppercase tracking-[0.1em] text-slate-500">{{ $roleLabel }}</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="mt-3">
                            @csrf
                            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg border border-slate-700 px-3 py-2 text-xs font-semibold text-slate-300 transition hover:border-slate-600 hover:bg-slate-800 hover:text-white">
                                <i data-lucide="log-out" class="size-3.5"></i>
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </aside>

            <div class="min-w-0 flex-1">
                <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
                    <div class="flex min-h-16 items-center justify-between gap-4 px-5 sm:px-8">
                        <a href="{{ route('home') }}" class="flex items-center gap-2.5 lg:hidden">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-teal-500 text-[10px] font-bold tracking-[0.08em] text-white">SA</span>
                            <span class="text-sm font-semibold tracking-tight text-slate-950">Si<span class="text-teal-700">Asprak</span></span>
                        </a>

                        <div class="hidden min-w-0 lg:block">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-teal-700">{{ $roleLabel }}</p>
                            <p class="mt-0.5 truncate text-sm font-semibold text-slate-900">{{ $title ?? 'Dashboard' }}</p>
                        </div>

                        <div class="flex items-center gap-2 sm:gap-3">
                            <span class="hidden items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-600 sm:inline-flex">
                                <span class="size-1.5 rounded-full bg-teal-500" aria-hidden="true"></span>
                                {{ $roleLabel }}
                            </span>
                            <form method="POST" action="{{ route('logout') }}" class="lg:hidden">
                                @csrf
                                <button type="submit" class="inline-flex size-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:bg-slate-50 hover:text-slate-950">
                                    <i data-lucide="log-out" class="size-4"></i>
                                    <span class="sr-only">Keluar</span>
                                </button>
                            </form>
                        </div>
                    </div>

                    <nav class="flex gap-2 overflow-x-auto border-t border-slate-100 px-5 py-2.5 lg:hidden" aria-label="Navigasi mobile">
                        @foreach ($navigation as $item)
                            @php($isActive = $isActiveNavigation($item))
                            <a
                                href="{{ route($item['route']) }}"
                                @if ($isActive) aria-current="page" @endif
                                class="inline-flex shrink-0 items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold transition {{ $isActive ? 'bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-200' : 'text-slate-600 hover:bg-slate-100' }}"
                            >
                                <i data-lucide="{{ $item['icon'] }}" class="size-3.5 {{ $isActive ? 'text-teal-600' : 'text-slate-400' }}"></i>
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </nav>
                </header>

                <main id="main-content" class="mx-auto w-full max-w-[1440px] px-5 py-8 sm:px-8 lg:py-10">
                    @yield('content')
                </main>
            </div>
        </div>
    </body>
</html>
