@extends('layouts.app', ['title' => 'Jadwal Saya'])

@section('content')
    <div class="grid gap-8">
        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <p class="text-sm font-semibold text-teal-600">Ruang kerja personal</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Jadwal Saya</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Lihat seluruh jadwal praktikum yang Anda ambil sebagai asisten.</p>
            </div>
            <a href="{{ route('assistant.jadwals.create') }}" class="inline-flex w-fit items-center gap-2 rounded-xl bg-slate-950 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                <i data-lucide="calendar-plus" class="size-4"></i>
                Ambil jadwal
            </a>
        </div>

        @if (session('status'))
            <div class="flex items-center gap-3 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-800" role="status">
                <i data-lucide="circle-check" class="size-4 shrink-0"></i>
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <i data-lucide="circle-alert" class="size-4 shrink-0"></i>
                {{ session('error') }}
            </div>
        @endif

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-semibold text-slate-950">Daftar jadwal</h2>
                    <p class="mt-1 text-sm text-slate-500">Jadwal rutin mingguan berdasarkan hari dan jam mengajar.</p>
                </div>
                <i data-lucide="calendar-days" class="size-5 text-slate-400"></i>
            </div>

            @if ($schedules->isEmpty())
                <div class="px-5 py-14 text-center">
                    <i data-lucide="calendar-off" class="mx-auto size-9 text-slate-300"></i>
                    <p class="mt-3 text-sm font-medium text-slate-700">Belum ada jadwal</p>
                    <p class="mt-1 text-sm text-slate-500">Pilih praktikum dan slot yang sesuai untuk mulai mengambil jadwal.</p>
                    <a href="{{ route('assistant.jadwals.create') }}" class="mt-5 inline-flex items-center gap-2 rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700">
                        <i data-lucide="calendar-plus" class="size-4"></i>
                        Cari jadwal
                    </a>
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($schedules as $schedule)
                        <article class="flex flex-col gap-4 px-5 py-5 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-semibold text-slate-900">{{ $schedule->praktikum->nama_praktikum }}</p>
                                    <span class="rounded-full bg-teal-50 px-2.5 py-1 text-xs font-semibold text-teal-700">{{ $schedule->praktikum->kode_mk }}</span>
                                </div>
                                <p class="mt-2 text-sm text-slate-500">
                                    {{ $schedule->hari ?? ($schedule->tanggal?->locale('id')->dayName ?? 'Hari belum ditentukan') }}
                                    <span class="mx-1 text-slate-300">·</span>
                                    {{ substr($schedule->waktu_mulai, 0, 5) }}–{{ substr($schedule->waktu_selesai, 0, 5) }}
                                </p>
                            </div>
                            <div class="flex shrink-0 flex-wrap items-center gap-2 text-xs font-medium text-slate-600">
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5">
                                    <i data-lucide="map-pin" class="size-3.5 text-teal-600"></i>
                                    {{ $schedule->laboratorium?->nama ?? $schedule->ruang }}
                                </span>
                                <span class="rounded-lg bg-slate-100 px-2.5 py-1.5">Kelas {{ $schedule->kelas ?? '—' }}</span>
                                <form method="POST" action="{{ route('assistant.jadwals.destroy', $schedule) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus jadwal ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 px-2.5 py-1.5 font-semibold text-rose-700 transition hover:bg-rose-50">
                                        <i data-lucide="trash-2" class="size-3.5"></i>
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
