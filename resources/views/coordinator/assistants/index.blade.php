@extends('layouts.app', ['title' => 'Persetujuan Akun Asisten'])

@section('content')
    <div class="mx-auto grid max-w-5xl gap-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-cyan-600">Pengelolaan akses</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Persetujuan akun asisten</h1>
                <p class="mt-2 text-sm leading-6 text-slate-500">Tinjau pendaftaran sebelum akun dapat digunakan untuk masuk.</p>
            </div>
            <a href="{{ route('coordinator.assistants.create') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-cyan-300 hover:text-cyan-700">
                <i data-lucide="user-plus" class="size-4"></i>
                Buat akun langsung
            </a>
        </div>

        @if (session('status'))
            <div role="status" class="flex items-center gap-3 rounded-xl border border-teal-400/25 bg-teal-400/10 px-4 py-3 text-sm font-medium text-teal-700">
                <i data-lucide="circle-check" class="size-5 shrink-0"></i>
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="flex items-center gap-3 rounded-xl border border-red-400/25 bg-red-400/10 px-4 py-3 text-sm font-medium text-red-700">
                <i data-lucide="circle-alert" class="size-5 shrink-0"></i>
                {{ session('error') }}
            </div>
        @endif

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-4 border-b border-slate-200 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="font-semibold text-slate-950">Menunggu persetujuan</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ $pendingAssistants->count() }} pendaftaran</p>
                </div>
                <i data-lucide="users-round" class="size-5 text-cyan-600"></i>
            </div>

            @forelse ($pendingAssistants as $assistant)
                <div class="flex flex-col gap-4 border-b border-slate-200 px-5 py-5 last:border-b-0 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-slate-900">{{ $assistant->name }}</p>
                        <p class="mt-1 truncate text-sm text-slate-500">{{ $assistant->email }}</p>
                        <p class="mt-2 text-xs text-slate-400">Mendaftar {{ $assistant->created_at->format('d/m/Y H:i') }}</p>
                    </div>
                    <form method="POST" action="{{ route('coordinator.assistants.approve', $assistant) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 sm:w-auto">
                            <i data-lucide="check" class="size-4"></i>
                            Setujui akun
                        </button>
                    </form>
                </div>
            @empty
                <div class="px-5 py-14 text-center sm:px-6">
                    <i data-lucide="inbox" class="mx-auto size-9 text-slate-400"></i>
                    <p class="mt-3 font-medium text-slate-700">Belum ada pendaftaran baru</p>
                    <p class="mt-1 text-sm text-slate-500">Pendaftaran asisten yang menunggu akan muncul di sini.</p>
                </div>
            @endforelse
        </section>
    </div>
@endsection
