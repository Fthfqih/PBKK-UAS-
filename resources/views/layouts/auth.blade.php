<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'SiAsprak') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-950 font-sans text-slate-100 antialiased">
        <main class="flex min-h-screen items-center justify-center px-6 py-12">
            <div class="w-full max-w-md">
                <a href="{{ route('home') }}" class="mb-8 flex items-center justify-center gap-3 text-xl font-semibold tracking-tight">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-teal-400 text-slate-950">
                        <i data-lucide="layout-dashboard" class="size-5"></i>
                    </span>
                    <span>Si<span class="text-teal-300">Asprak</span></span>
                </a>

                @yield('content')
            </div>
        </main>
    </body>
</html>
