<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" type="image/svg+xml" href="{{ asset('siasprak-mark.svg') }}">
        <title>{{ $authTitle ?? 'Masuk' }} · SiAsprak</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="theme-futuristic min-h-screen bg-[#11152f] font-sans text-slate-900 antialiased">
        <main class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-8 sm:px-6 lg:px-8">
            <div class="relative grid w-full max-w-6xl overflow-hidden rounded-[2rem] border border-white/10 bg-white shadow-2xl shadow-blue-950/40 md:grid-cols-[1.05fr_.95fr]">
                <section class="relative hidden min-h-[720px] flex-col justify-between overflow-hidden bg-gradient-to-br from-[#10233A] via-blue-900 to-cyan-900 p-8 text-white md:flex lg:p-10 xl:p-14">
                    <div class="relative z-10">
                        <a href="{{ route('home') }}" class="flex w-fit items-center gap-3">
                            <img src="{{ asset('siasprak-mark.svg') }}" alt="" class="size-12">
                            <span class="text-xs font-semibold uppercase tracking-[0.2em] text-cyan-100/80">Ruang kerja praktikum</span>
                        </a>

                        <div class="mt-12 max-w-lg">
                            <h1 class="text-6xl font-semibold leading-[0.92] tracking-[-0.07em] xl:text-7xl">Si<span class="text-cyan-300">Asprak</span></h1>
                            <p class="mt-5 max-w-md text-lg font-medium leading-7 text-slate-100">Jadwal praktikum, <span class="text-cyan-300">lebih terarah.</span></p>
                            <p class="mt-2 max-w-md text-sm leading-6 text-blue-100/75">Atur jadwal, laboratorium, dan pertukaran shift dalam satu ruang kerja.</p>
                        </div>
                    </div>

                    <img src="{{ asset('siasprak-schedule-hero.svg') }}" alt="Ilustrasi agenda jadwal praktikum" class="relative z-10 -mb-3 mt-4 w-full self-center object-contain">
                    <p class="relative z-10 mt-5 text-[10px] font-medium uppercase tracking-[0.2em] text-blue-100/55">Sistem operasional laboratorium · SiAsprak</p>
                </section>

                <section class="flex items-center bg-white px-6 py-10 sm:px-10 lg:px-12">
                    <div class="mx-auto w-full max-w-md">
                        <a href="{{ route('home') }}" class="mb-9 flex w-fit items-center gap-2 md:hidden">
                            <img src="{{ asset('siasprak-mark.svg') }}" alt="" class="size-10">
                            <span class="text-lg font-semibold tracking-tight text-slate-900">Si<span class="text-cyan-600">Asprak</span></span>
                        </a>

                        @yield('content')
                    </div>
                </section>
            </div>
        </main>
    </body>
</html>
