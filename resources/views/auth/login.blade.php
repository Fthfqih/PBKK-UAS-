@extends('layouts.auth')

@section('content')
    <div>
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-teal-700">Akses anggota</p>
        <h1 class="mt-3 text-3xl font-semibold tracking-tight text-slate-950">Masuk ke SiAsprak</h1>
        <p class="mt-3 text-sm leading-6 text-slate-500">Gunakan akun yang dikelola oleh Koordinator Lab untuk membuka ruang kerja praktikum.</p>
    </div>

    @if (session('status'))
        <x-ui.alert type="success" class="mt-6">
            {{ session('status') }}
        </x-ui.alert>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5">
        @csrf

        <div>
            <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="email"
                class="block w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm text-slate-950 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:bg-white focus:ring-2 focus:ring-teal-500/20"
                placeholder="nama@kampus.ac.id"
            >
            @error('email')
                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Password</label>
            <input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="current-password"
                class="block w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm text-slate-950 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:bg-white focus:ring-2 focus:ring-teal-500/20"
                placeholder="Masukkan password"
            >
            @error('password')
                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-slate-950 px-4 py-3.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
            <i data-lucide="log-in" class="size-4 text-teal-300"></i>
            Masuk ke ruang kerja
        </button>
    </form>

    <p class="mt-6 border-t border-slate-100 pt-5 text-xs leading-5 text-slate-500">Akses sistem hanya tersedia untuk pengguna SiAsprak yang terdaftar.</p>
@endsection
