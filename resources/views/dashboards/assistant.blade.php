@extends('layouts.app', ['title' => 'Dashboard Asisten'])

@section('content')
    <div class="grid gap-8">
        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <p class="text-sm font-semibold text-teal-600">Ruang kerja personal</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Dashboard Asisten</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Lihat jadwal mengajar dan pantau proses pertukaran shift Anda.</p>
            </div>
            <a href="{{ route('assistant.swap-requests.index') }}" class="inline-flex w-fit items-center gap-2 rounded-xl bg-slate-950 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                <i data-lucide="arrow-right-left" class="size-4"></i>
                Bursa tukar shift
            </a>
        </div>

        <section class="grid gap-4 sm:grid-cols-3" aria-label="Ringkasan asisten">
            @foreach ([
                ['label' => 'Total jadwal', 'value' => $myScheduleCount, 'icon' => 'calendar-days', 'tone' => 'bg-teal-50 text-teal-700'],
                ['label' => 'Permintaan diajukan', 'value' => $submittedSwapRequestCount, 'icon' => 'send', 'tone' => 'bg-blue-50 text-blue-700'],
                ['label' => 'Permintaan diterima', 'value' => $receivedSwapRequestCount, 'icon' => 'inbox', 'tone' => 'bg-violet-50 text-violet-700'],
            ] as $stat)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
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

        <div class="grid gap-6 xl:grid-cols-[1.1fr_1fr]">
            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="font-semibold text-slate-950">Jadwal saya</h2>
                        <p class="mt-1 text-sm text-slate-500">Jadwal praktikum rutin mingguan Anda.</p>
                    </div>
                    <i data-lucide="calendar-clock" class="size-5 text-slate-400"></i>
                </div>
                @if ($mySchedules->isEmpty())
                    <div class="px-5 py-12 text-center">
                        <i data-lucide="calendar-off" class="mx-auto size-8 text-slate-300"></i>
                        <p class="mt-3 text-sm font-medium text-slate-700">Belum ada jadwal</p>
                        <p class="mt-1 text-sm text-slate-500">Jadwal yang ditugaskan kepada Anda akan tampil di sini.</p>
                    </div>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($mySchedules as $schedule)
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

            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="font-semibold text-slate-950">Status permintaan</h2>
                        <p class="mt-1 text-sm text-slate-500">Permintaan yang Anda ajukan dan terima.</p>
                    </div>
                    <i data-lucide="arrow-right-left" class="size-5 text-slate-400"></i>
                </div>
                @if ($submittedSwapRequests->isEmpty() && $receivedSwapRequests->isEmpty())
                    <div class="px-5 py-12 text-center">
                        <i data-lucide="inbox" class="mx-auto size-8 text-slate-300"></i>
                        <p class="mt-3 text-sm font-medium text-slate-700">Belum ada permintaan</p>
                        <p class="mt-1 text-sm text-slate-500">Aktivitas bursa tukar shift akan tampil di sini.</p>
                    </div>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($submittedSwapRequests->concat($receivedSwapRequests)->sortByDesc('tanggal_pengajuan')->take(5) as $request)
                            <div class="flex items-center justify-between gap-4 px-5 py-4">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-900">
                                        {{ $request->requester->id === auth()->id() ? 'Diajukan kepada '.$request->receiver->name : 'Diterima dari '.$request->requester->name }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $request->tanggal_pengajuan->locale('id')->translatedFormat('d F Y, H:i') }}</p>
                                </div>
                                <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $request->statusTone() }}">{{ $request->statusLabel() }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
