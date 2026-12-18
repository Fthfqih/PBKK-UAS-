@extends('layouts.auth')

@section('content')
    <section class="rounded-2xl border border-slate-800 bg-slate-900 p-8 shadow-2xl shadow-slate-950/40 sm:p-10">
        <div class="mb-8">
            <p class="mb-2 text-sm font-medium text-teal-300">Ruang kerja praktikum</p>
            <h1 class="text-2xl font-semibold tracking-tight text-white">Masuk ke SiAsprak</h1>
            <p class="mt-2 text-sm leading-6 text-slate-400">Gunakan akun yang dikelola oleh Koordinator Lab.</p>
        </div>

        @if (session('status'))
            <div class="mb-6 rounded-xl border border-teal-400/20 bg-teal-400/10 px-4 py-3 text-sm text-teal-200">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
            @csrf

            <div>
                <label for="email" class="mb-2 block text-sm font-medium text-slate-200">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="email"
                    class="block w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none transition placeholder:text-slate-600 focus:border-teal-400 focus:ring-2 focus:ring-teal-400/20"
                    placeholder="nama@kampus.ac.id"
                >
                @error('email')
                    <p class="mt-2 text-sm text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-2 block text-sm font-medium text-slate-200">Password</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    class="block w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none transition placeholder:text-slate-600 focus:border-teal-400 focus:ring-2 focus:ring-teal-400/20"
                    placeholder="Masukkan password"
                >
                @error('password')
                    <p class="mt-2 text-sm text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-teal-400 px-4 py-3 text-sm font-semibold text-slate-950 transition hover:bg-teal-300 focus:outline-none focus:ring-2 focus:ring-teal-300 focus:ring-offset-2 focus:ring-offset-slate-900">
                <i data-lucide="log-in" class="size-4"></i>
                Masuk
            </button>
        </form>
    </section>

    <p class="mt-6 text-center text-xs leading-5 text-slate-500">Akses sistem hanya tersedia untuk pengguna SiAsprak yang terdaftar.</p>
@endsection
