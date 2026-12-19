<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#020617">
        <title>{{ config('app.name', 'SiAsprak') }}</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased">
        <main class="flex min-h-screen items-center justify-center p-4 sm:p-6 lg:p-10">
            <div class="grid w-full max-w-6xl overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-900/10 lg:min-h-[640px] lg:grid-cols-[0.88fr_1.12fr]">
                <section class="flex flex-col justify-between bg-slate-950 p-7 text-white sm:p-10 lg:p-12">
                    <a href="{{ route('home') }}" class="flex items-center gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-teal-400 text-[11px] font-bold tracking-[0.08em] text-slate-950">SA</span>
                        <span class="leading-tight">
                            <span class="block text-xl font-semibold tracking-tight">Si<span class="text-teal-300">Asprak</span></span>
                            <span class="mt-0.5 block text-[10px] font-medium uppercase tracking-[0.14em] text-slate-500">Sistem Praktikum</span>
                        </span>
                    </a>

                    <div class="mt-12 max-w-sm lg:mt-0">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-teal-300">Ruang kerja akademik</p>
                        <h2 class="mt-4 text-3xl font-semibold leading-tight tracking-tight sm:text-4xl">Satu tempat untuk menjaga praktikum tetap berjalan.</h2>
                        <p class="mt-5 text-sm leading-6 text-slate-400">SiAsprak membantu koordinator dan asisten mengatur jadwal, laboratorium, serta pertukaran shift secara terkoordinasi.</p>

                        <div class="mt-8 grid gap-3 border-t border-slate-800 pt-6 text-sm text-slate-300">
                            <div class="flex items-center gap-3">
                                <span class="flex size-8 items-center justify-center rounded-lg bg-teal-400/10 text-teal-300"><i data-lucide="calendar-days" class="size-4"></i></span>
                                Penjadwalan praktikum terpusat
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="flex size-8 items-center justify-center rounded-lg bg-teal-400/10 text-teal-300"><i data-lucide="arrow-right-left" class="size-4"></i></span>
                                Koordinasi pertukaran shift
                            </div>
                        </div>
                    </div>

                    <p class="mt-12 text-[11px] leading-5 text-slate-500 lg:mt-0">Sistem Informasi Asisten Praktikum</p>
                </section>

                <section class="flex items-center bg-white px-7 py-10 sm:px-12 lg:px-16">
                    <div class="w-full max-w-md">
                        @yield('content')
                    </div>
                </section>
            </div>
        </main>
    </body>
</html>
