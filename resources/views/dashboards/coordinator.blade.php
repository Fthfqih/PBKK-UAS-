@extends('layouts.app', ['title' => 'Dashboard Koordinator'])

@section('content')
    <div class="grid gap-6">
        <x-ui.page-header
            eyebrow="Pusat kendali praktikum"
            title="Dashboard Koordinator"
            description="Pantau ritme praktikum, penempatan asisten, dan keputusan pertukaran shift dari satu ruang kerja."
        >
            <span class="inline-flex items-center gap-2 rounded-full bg-teal-50 px-3 py-1.5 text-xs font-semibold text-teal-700">
                <i data-lucide="shield-check" class="size-4"></i>
                Koordinator Lab
            </span>
        </x-ui.page-header>

        <x-ui.metric-strip
            aria-label="Ringkasan operasional"
            :items="[
                ['label' => 'Praktikum', 'value' => $praktikumCount, 'icon' => 'book-open', 'hint' => 'Mata praktikum terdaftar'],
                ['label' => 'Laboratorium', 'value' => $laboratoriumCount, 'icon' => 'flask-conical', 'hint' => 'Ruang yang tersedia'],
                ['label' => 'Asisten', 'value' => $assistantCount, 'icon' => 'users-round', 'hint' => 'Asisten terdaftar'],
                ['label' => 'Jadwal aktif', 'value' => $activeScheduleCount, 'icon' => 'calendar-days', 'hint' => 'Penempatan berjalan'],
            ]"
        />

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1.55fr)_minmax(20rem,0.85fr)]">
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="upcoming-schedules-heading">
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-5 sm:px-6">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-teal-700">Agenda mingguan</p>
                        <h2 id="upcoming-schedules-heading" class="mt-1.5 text-lg font-semibold tracking-tight text-slate-950">Jadwal praktikum terdekat</h2>
                        <p class="mt-1 text-sm text-slate-500">Urutan jadwal berdasarkan hari dan waktu mulai.</p>
                    </div>
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-slate-950 text-teal-300">
                        <i data-lucide="calendar-clock" class="size-5"></i>
                    </span>
                </div>

                @if ($upcomingSchedules->isEmpty())
                    <x-ui.empty-state
                        icon="calendar-off"
                        title="Belum ada jadwal mendatang"
                        description="Jadwal praktikum akan tampil setelah data tersedia."
                    />
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($upcomingSchedules as $schedule)
                            <article class="grid gap-4 px-5 py-4 sm:grid-cols-[5.5rem_minmax(0,1fr)_auto] sm:items-center sm:px-6">
                                <div class="border-l-2 border-teal-400 pl-3 sm:border-l-0 sm:border-r sm:border-slate-200 sm:pl-0 sm:pr-5">
                                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-teal-700">
                                        {{ $schedule->hari ?? ($schedule->tanggal?->locale('id')->dayName ?? 'Hari belum ditentukan') }}
                                    </p>
                                    <p class="mt-1 whitespace-nowrap text-sm font-semibold text-slate-950">
                                        {{ substr($schedule->waktu_mulai, 0, 5) }}–{{ substr($schedule->waktu_selesai, 0, 5) }}
                                    </p>
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-950">{{ $schedule->praktikum->nama_praktikum }}</p>
                                    <p class="mt-1 flex items-center gap-1.5 text-xs text-slate-500">
                                        <i data-lucide="map-pin" class="size-3.5 text-slate-400"></i>
                                        {{ $schedule->ruang }}
                                    </p>
                                </div>
                                <span class="w-fit rounded-md bg-slate-100 px-2.5 py-1.5 text-xs font-medium text-slate-600 sm:justify-self-end">Slot praktikum</span>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <aside class="grid content-start gap-6">
                <section class="overflow-hidden rounded-2xl border border-amber-200 bg-amber-50 shadow-sm" aria-labelledby="attention-heading">
                    <div class="border-b border-amber-200/80 px-5 py-5">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-amber-700">Tindakan koordinator</p>
                                <h2 id="attention-heading" class="mt-1.5 text-lg font-semibold tracking-tight text-amber-950">Perlu perhatian</h2>
                            </div>
                            <span class="flex size-10 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                                <i data-lucide="arrow-right-left" class="size-5"></i>
                            </span>
                        </div>
                        <div class="mt-5 flex items-end justify-between gap-4">
                            <div>
                                <p class="text-4xl font-semibold tracking-tight text-amber-950 tabular-nums">{{ $pendingSwapRequestCount }}</p>
                                <p class="mt-1 text-sm text-amber-800">permintaan menunggu persetujuan</p>
                            </div>
                            <a href="{{ route('coordinator.swap-requests.index') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-950 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
                                Tinjau sekarang
                                <i data-lucide="arrow-right-left" class="size-3.5 text-teal-300"></i>
                            </a>
                        </div>
                    </div>
                </section>

                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="swap-activity-heading">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                        <div>
                            <h2 id="swap-activity-heading" class="font-semibold text-slate-950">Aktivitas pertukaran</h2>
                            <p class="mt-1 text-xs text-slate-500">Pengajuan terbaru dari asisten.</p>
                        </div>
                        <a href="{{ route('coordinator.swap-requests.index') }}" class="shrink-0 text-xs font-semibold text-teal-700 hover:text-teal-800">Lihat semua</a>
                    </div>
                    @if ($latestSwapRequests->isEmpty())
                        <x-ui.empty-state
                            icon="inbox"
                            title="Belum ada permintaan tukar"
                            description="Permintaan baru akan muncul di sini."
                            class="px-5 py-8"
                        />
                    @else
                        <div class="divide-y divide-slate-100">
                            @foreach ($latestSwapRequests as $request)
                                <div class="px-5 py-3.5">
                                    <div class="flex items-start justify-between gap-3">
                                        <p class="min-w-0 truncate text-sm font-semibold text-slate-900">{{ $request->requester->name }} <span class="font-normal text-slate-500">ke {{ $request->receiver->name }}</span></p>
                                        <x-ui.badge class="shrink-0 {{ $request->statusTone() }}">{{ $request->statusLabel() }}</x-ui.badge>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-500">Diajukan {{ $request->tanggal_pengajuan->locale('id')->translatedFormat('d F Y, H:i') }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </aside>
        </div>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="assistant-schedules-heading">
            <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-teal-700">Pusat penempatan</p>
                        <x-ui.badge class="bg-slate-100 text-slate-600">{{ $allSchedules->count() }} jadwal</x-ui.badge>
                    </div>
                    <h2 id="assistant-schedules-heading" class="mt-1.5 text-lg font-semibold tracking-tight text-slate-950">Seluruh jadwal asisten</h2>
                    <p class="mt-1 text-sm text-slate-500">Pantau mata kuliah, asisten, kelas, laboratorium, hari, dan jam mengajar.</p>
                </div>
                <a href="{{ route('coordinator.jadwals.index') }}" class="inline-flex w-fit shrink-0 items-center gap-2 rounded-lg bg-slate-950 px-3.5 py-2.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                    Kelola jadwal
                    <i data-lucide="calendar-range" class="size-3.5 text-teal-300"></i>
                </a>
            </div>

            @if ($allSchedules->isEmpty())
                <x-ui.empty-state
                    icon="calendar-off"
                    title="Belum ada jadwal asisten"
                    description="Jadwal akan tampil setelah asisten mengambil slot praktikum."
                />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead class="bg-slate-950 text-[11px] uppercase tracking-[0.12em] text-slate-300">
                            <tr>
                                <th class="px-5 py-3.5 font-semibold">Mata Kuliah</th>
                                <th class="px-5 py-3.5 font-semibold">Asisten</th>
                                <th class="px-5 py-3.5 font-semibold">Kelas</th>
                                <th class="px-5 py-3.5 font-semibold">Laboratorium</th>
                                <th class="px-5 py-3.5 font-semibold">Hari</th>
                                <th class="px-5 py-3.5 font-semibold">Jam</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($allSchedules as $schedule)
                                <tr class="text-slate-700 transition hover:bg-teal-50/40">
                                    <td class="px-5 py-4">
                                        <p class="font-semibold text-slate-900">{{ $schedule->praktikum->nama_praktikum }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $schedule->praktikum->kode_mk }}</p>
                                    </td>
                                    <td class="px-5 py-4 font-medium text-slate-800">{{ $schedule->assistant->name }}</td>
                                    <td class="px-5 py-4">{{ $schedule->kelas ?? '—' }}</td>
                                    <td class="px-5 py-4">{{ $schedule->laboratorium?->nama ?? $schedule->ruang }}</td>
                                    <td class="px-5 py-4">{{ $schedule->hari ?? ($schedule->tanggal?->locale('id')->dayName ?? 'Hari belum ditentukan') }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 font-medium text-slate-800">{{ substr($schedule->waktu_mulai, 0, 5) }}–{{ substr($schedule->waktu_selesai, 0, 5) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
