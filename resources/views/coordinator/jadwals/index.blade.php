@extends('layouts.app', ['title' => 'Jadwal Asisten'])

@section('content')
    <div class="grid gap-8">
        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <p class="text-sm font-semibold text-teal-600">Pemantauan jadwal praktikum</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Jadwal Asisten</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Pantau seluruh jadwal asisten beserta mata kuliah, kelas, laboratorium, hari, dan jam mengajar.</p>
            </div>
            <span class="inline-flex w-fit items-center gap-2 rounded-full bg-teal-50 px-3 py-1.5 text-xs font-semibold text-teal-700">
                <i data-lucide="calendar-days" class="size-4"></i>
                {{ $schedules->count() }} jadwal ditemukan
            </span>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-label="Pencarian dan filter jadwal">
            <form method="GET" action="{{ route('coordinator.jadwals.index') }}" class="grid gap-4">
                <div class="grid gap-4 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
                    <div class="grid gap-2">
                        <label for="q" class="text-sm font-semibold text-slate-700">Cari jadwal</label>
                        <div class="relative">
                            <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400"></i>
                            <input id="q" name="q" value="{{ $filters['q'] }}" placeholder="Mata kuliah, asisten, kelas, laboratorium..." class="w-full rounded-xl border border-slate-200 py-2.5 pl-9 pr-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <label for="filter_praktikum_id" class="text-sm font-semibold text-slate-700">Mata Kuliah</label>
                        <select id="filter_praktikum_id" name="praktikum_id" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
                            <option value="">Semua mata kuliah</option>
                            @foreach ($praktikums as $praktikum)
                                <option value="{{ $praktikum->id }}" @selected((int) $filters['praktikum_id'] === $praktikum->id)>{{ $praktikum->kode_mk }} — {{ $praktikum->nama_praktikum }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid gap-2">
                        <label for="filter_laboratorium_id" class="text-sm font-semibold text-slate-700">Laboratorium</label>
                        <select id="filter_laboratorium_id" name="laboratorium_id" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
                            <option value="">Semua laboratorium</option>
                            @foreach ($laboratoriums as $laboratorium)
                                <option value="{{ $laboratorium->id }}" @selected((int) $filters['laboratorium_id'] === $laboratorium->id)>{{ $laboratorium->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid gap-2">
                        <label for="filter_hari" class="text-sm font-semibold text-slate-700">Hari</label>
                        <select id="filter_hari" name="hari" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
                            <option value="">Semua hari</option>
                            @foreach ($weekdays as $weekday)
                                <option value="{{ $weekday }}" @selected($filters['hari'] === $weekday)>{{ $weekday }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <a href="{{ route('coordinator.jadwals.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                        <i data-lucide="rotate-ccw" class="size-4"></i>
                        Reset
                    </a>
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700">
                        <i data-lucide="filter" class="size-4"></i>
                        Terapkan Filter
                    </button>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-semibold text-slate-950">Daftar jadwal asisten</h2>
                    <p class="mt-1 text-sm text-slate-500">Jadwal rutin mingguan yang sedang aktif.</p>
                </div>
                <i data-lucide="calendar-range" class="size-5 text-slate-400"></i>
            </div>

            @if ($schedules->isEmpty())
                <div class="px-5 py-14 text-center">
                    <i data-lucide="calendar-off" class="mx-auto size-9 text-slate-300"></i>
                    <p class="mt-3 text-sm font-medium text-slate-700">Tidak ada jadwal yang sesuai</p>
                    <p class="mt-1 text-sm text-slate-500">Ubah kata kunci atau filter untuk melihat jadwal lainnya.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[920px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3 font-semibold">Mata Kuliah</th>
                                <th class="px-5 py-3 font-semibold">Asisten</th>
                                <th class="px-5 py-3 font-semibold">Kelas</th>
                                <th class="px-5 py-3 font-semibold">Laboratorium</th>
                                <th class="px-5 py-3 font-semibold">Hari</th>
                                <th class="px-5 py-3 font-semibold">Jam</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($schedules as $schedule)
                                <tr class="text-slate-700">
                                    <td class="px-5 py-4">
                                        <p class="font-semibold text-slate-900">{{ $schedule->praktikum->nama_praktikum }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $schedule->praktikum->kode_mk }} · Semester {{ $schedule->praktikum->semester }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="font-medium text-slate-800">{{ $schedule->assistant->name }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $schedule->assistant->email }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-600">Kelas {{ $schedule->kelas ?? '—' }}</span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-medium text-slate-600">
                                            <i data-lucide="map-pin" class="size-3.5 text-teal-600"></i>
                                            {{ $schedule->laboratorium?->nama ?? $schedule->ruang }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">{{ $schedule->hari ?? ($schedule->tanggal?->locale('id')->dayName ?? 'Hari belum ditentukan') }}</td>
                                    <td class="whitespace-nowrap px-5 py-4">{{ substr($schedule->waktu_mulai, 0, 5) }}–{{ substr($schedule->waktu_selesai, 0, 5) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
