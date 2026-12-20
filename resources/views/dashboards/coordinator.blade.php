@extends('layouts.app', ['title' => 'Dashboard Koordinator'])

@section('content')
    <div class="grid gap-8">
        <div class="relative isolate min-h-[230px] overflow-hidden rounded-3xl bg-gradient-to-r from-blue-700 via-cyan-700 to-teal-700 p-6 text-white shadow-xl shadow-cyan-950/25 sm:p-8">
            <img src="{{ asset('siasprak-schedule-hero.svg') }}" alt="" class="pointer-events-none absolute -right-16 top-1/2 hidden w-[54%] max-w-[600px] -translate-y-1/2 opacity-70 mix-blend-screen lg:block">
            <div class="relative z-10 flex min-h-[182px] flex-col justify-between gap-4 md:flex-row md:items-end">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-cyan-100">Ringkasan operasional</p>
                    <h1 class="mt-3 text-3xl font-semibold tracking-tight text-white sm:text-4xl">Dashboard Koordinator</h1>
                    <p class="mt-2 max-w-xl text-sm leading-6 text-white/80">Pantau praktikum, jadwal aktif, dan persetujuan pertukaran shift dari satu tempat.</p>
                </div>
                <span class="inline-flex w-fit items-center gap-2 rounded-full border border-white/25 bg-slate-950/20 px-3 py-1.5 text-xs font-semibold text-white backdrop-blur">
                    <i data-lucide="shield-check" class="size-4"></i>
                    Akses Koordinator
                </span>
            </div>
        </div>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Statistik utama">
            @foreach ([
                ['label' => 'Praktikum', 'value' => $praktikumCount, 'icon' => 'book-open', 'tone' => 'bg-blue-50 text-blue-700'],
                ['label' => 'Laboratorium', 'value' => $laboratoriumCount, 'icon' => 'flask-conical', 'tone' => 'bg-cyan-50 text-cyan-700'],
                ['label' => 'Jadwal aktif', 'value' => $activeScheduleCount, 'icon' => 'calendar-days', 'tone' => 'bg-teal-50 text-teal-700'],
                ['label' => 'Menunggu persetujuan', 'value' => $pendingSwapRequestCount, 'icon' => 'arrow-right-left', 'tone' => 'bg-amber-50 text-amber-700'],
            ] as $stat)
                <div class="rounded-2xl border border-white/80 bg-white/90 p-5 shadow-lg shadow-blue-950/5 transition hover:-translate-y-1 hover:shadow-xl hover:shadow-blue-950/10">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm text-slate-500">{{ $stat['label'] }}</p>
                            <p class="mt-3 text-3xl font-semibold tracking-tight text-slate-950">{{ $stat['value'] }}</p>
                        </div>
                        <span class="flex size-10 items-center justify-center rounded-xl {{ $stat['tone'] }}">
                            <i data-lucide="{{ $stat['icon'] }}" class="size-5"></i>
                        </span>
                    </div>
                </div>
            @endforeach
        </section>

        <div class="grid gap-6 xl:grid-cols-[1.25fr_1fr]">
            <section class="rounded-2xl border border-white/80 bg-white/90 shadow-lg shadow-blue-950/5">
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="font-semibold text-slate-950">Jadwal terdekat</h2>
                        <p class="mt-1 text-sm text-slate-500">Jadwal praktikum rutin mingguan.</p>
                    </div>
                    <i data-lucide="calendar-clock" class="size-5 text-slate-400"></i>
                </div>
                @if ($upcomingSchedules->isEmpty())
                    <div class="px-5 py-12 text-center">
                        <i data-lucide="calendar-off" class="mx-auto size-8 text-slate-300"></i>
                        <p class="mt-3 text-sm font-medium text-slate-700">Belum ada jadwal mendatang</p>
                        <p class="mt-1 text-sm text-slate-500">Jadwal praktikum akan tampil setelah data tersedia.</p>
                    </div>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($upcomingSchedules as $schedule)
                            <div class="flex items-center justify-between gap-4 px-5 py-4">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-900">{{ $schedule->praktikum->nama_praktikum }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $schedule->hari ?? ($schedule->tanggal?->locale('id')->dayName ?? 'Hari belum ditentukan') }} · {{ substr($schedule->waktu_mulai, 0, 5) }}–{{ substr($schedule->waktu_selesai, 0, 5) }}</p>
                                </div>
                                <span class="shrink-0 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-medium text-slate-600">{{ $schedule->ruang }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="rounded-2xl border border-white/80 bg-white/90 shadow-lg shadow-blue-950/5">
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="font-semibold text-slate-950">Permintaan terbaru</h2>
                        <p class="mt-1 text-sm text-slate-500">Pertukaran shift yang terakhir diajukan.</p>
                    </div>
                    <a href="{{ route('coordinator.swap-requests.index') }}" class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700">
                        Lihat semua
                        <i data-lucide="arrow-right-left" class="size-3.5"></i>
                    </a>
                </div>
                @if ($latestSwapRequests->isEmpty())
                    <div class="px-5 py-12 text-center">
                        <i data-lucide="inbox" class="mx-auto size-8 text-slate-300"></i>
                        <p class="mt-3 text-sm font-medium text-slate-700">Belum ada permintaan tukar</p>
                        <p class="mt-1 text-sm text-slate-500">Permintaan baru akan muncul di sini.</p>
                    </div>
                @else
                        <div class="divide-y divide-slate-100">
                        @foreach ($latestSwapRequests as $request)
                            <div class="flex items-center justify-between gap-4 px-5 py-4">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-900">{{ $request->requester->name }} <span class="font-normal text-slate-500">ke {{ $request->receiver->name }}</span></p>
                                    <p class="mt-1 text-xs text-slate-500">Diajukan {{ $request->tanggal_pengajuan->locale('id')->translatedFormat('d F Y, H:i') }}</p>
                                </div>
                                <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $request->statusTone() }}">{{ $request->statusLabel() }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <section class="overflow-hidden rounded-2xl border border-white/80 bg-white/90 shadow-lg shadow-blue-950/5">
            <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-semibold text-slate-950">Seluruh jadwal asisten</h2>
                    <p class="mt-1 text-sm text-slate-500">Pantau penempatan mata kuliah, kelas, laboratorium, hari, dan jam.</p>
                </div>
                <a href="{{ route('coordinator.jadwals.index') }}" class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700">
                    Kelola jadwal
                    <i data-lucide="calendar-range" class="size-3.5"></i>
                </a>
            </div>
            @if ($allSchedules->isEmpty())
                <div class="px-5 py-12 text-center">
                    <i data-lucide="calendar-off" class="mx-auto size-8 text-slate-300"></i>
                    <p class="mt-3 text-sm font-medium text-slate-700">Belum ada jadwal asisten</p>
                    <p class="mt-1 text-sm text-slate-500">Jadwal akan tampil setelah asisten mengambil slot praktikum.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-sm">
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
                            @foreach ($allSchedules as $schedule)
                                <tr class="text-slate-700">
                                    <td class="px-5 py-4">
                                        <p class="font-semibold text-slate-900">{{ $schedule->praktikum->nama_praktikum }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $schedule->praktikum->kode_mk }}</p>
                                    </td>
                                    <td class="px-5 py-4">{{ $schedule->assistant->name }}</td>
                                    <td class="px-5 py-4">{{ $schedule->kelas ?? '—' }}</td>
                                    <td class="px-5 py-4">{{ $schedule->laboratorium?->nama ?? $schedule->ruang }}</td>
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
