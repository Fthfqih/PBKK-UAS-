@extends('layouts.auth')

@section('content')
    <div class="mb-8">
        <p class="mb-2 text-sm font-semibold text-cyan-600">Selamat datang kembali</p>
        <h1 class="text-3xl font-semibold tracking-tight text-slate-950">Masuk ke SiAsprak</h1>
        <p class="mt-2 text-sm leading-6 text-slate-500">Gunakan akun yang dikelola oleh Koordinator Lab.</p>
    </div>

    @if (session('status'))
        <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="mb-2 block text-sm font-medium text-slate-700">Email</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="email"
                class="block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-cyan-400 focus:bg-white focus:ring-2 focus:ring-cyan-400/20"
                placeholder="nama@kampus.ac.id"
            >
            @error('email')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="mb-2 block text-sm font-medium text-slate-700">Password</label>
            <div class="relative">
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    class="block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3.5 pr-12 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-cyan-400 focus:bg-white focus:ring-2 focus:ring-cyan-400/20"
                    placeholder="Masukkan password"
                >
                <button type="button" data-password-toggle="password" aria-controls="password" aria-label="Tampilkan kata sandi" aria-pressed="false" class="absolute inset-y-0 right-0 inline-flex w-12 items-center justify-center rounded-r-xl text-slate-500 transition hover:text-cyan-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-cyan-500">
                    <i data-lucide="eye" class="size-4"></i>
                </button>
            </div>
            @error('password')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 via-cyan-600 to-teal-600 px-4 py-3.5 text-sm font-semibold text-white shadow-lg shadow-cyan-500/25 transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-cyan-500/30 focus:outline-none focus:ring-2 focus:ring-cyan-400 focus:ring-offset-2">
            <i data-lucide="log-in" class="size-4"></i>
            Masuk ke akun
        </button>
    </form>

    <div class="mt-8 flex items-start gap-3 rounded-xl border border-cyan-400/20 bg-cyan-400/10 px-4 py-3.5">
        <i data-lucide="shield-check" class="mt-0.5 size-4 shrink-0 text-blue-600"></i>
        <p class="text-xs leading-5 text-slate-600">Akses sistem hanya tersedia untuk pengguna SiAsprak yang terdaftar.</p>
    </div>

    <p class="mt-6 text-center text-sm text-slate-500">
        Asisten belum punya akun?
        <a href="{{ route('register') }}" class="font-semibold text-cyan-700 transition hover:text-blue-700">Daftar di sini</a>
    </p>
@endsection
