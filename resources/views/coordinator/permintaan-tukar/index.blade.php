@extends('layouts.app', ['title' => 'Persetujuan Pertukaran Shift'])

@section('content')
    <div class="grid gap-8">
        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <p class="text-sm font-semibold text-teal-600">Persetujuan pertukaran shift</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Persetujuan Pertukaran Shift</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Tinjau permintaan pertukaran shift yang telah disetujui penerima sebelum jadwal benar-benar berubah.</p>
            </div>
            <span class="inline-flex w-fit items-center gap-2 rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700">
                <i data-lucide="clock" class="size-4"></i>
                {{ $statusCounts->get('pending_coordinator', 0) }} menunggu keputusan
            </span>
        </div>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan status pertukaran">
            @foreach ([
                ['status' => 'pending_receiver', 'label' => 'Menunggu penerima', 'icon' => 'send', 'tone' => 'bg-blue-50 text-blue-700'],
                ['status' => 'pending_coordinator', 'label' => 'Menunggu koordinator', 'icon' => 'shield-check', 'tone' => 'bg-amber-50 text-amber-700'],
                ['status' => 'approved', 'label' => 'Disetujui', 'icon' => 'circle-check', 'tone' => 'bg-teal-50 text-teal-700'],
                ['status' => 'rejected', 'label' => 'Ditolak', 'icon' => 'ban', 'tone' => 'bg-rose-50 text-rose-700'],
            ] as $summary)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm text-slate-500">{{ $summary['label'] }}</p>
                            <p class="mt-3 text-3xl font-semibold tracking-tight text-slate-950">{{ $statusCounts->get($summary['status'], 0) }}</p>
                        </div>
                        <span class="flex size-10 items-center justify-center rounded-xl {{ $summary['tone'] }}">
                            <i data-lucide="{{ $summary['icon'] }}" class="size-5"></i>
                        </span>
                    </div>
                </div>
            @endforeach
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-label="Filter permintaan pertukaran">
            <form method="GET" action="{{ route('coordinator.swap-requests.index') }}" class="grid gap-4 md:grid-cols-[1.6fr_1fr_auto] md:items-end">
                <div class="grid gap-2">
                    <label for="q" class="text-sm font-semibold text-slate-700">Cari asisten</label>
                    <div class="relative">
                        <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400"></i>
                        <input id="q" name="q" value="{{ $filters['q'] }}" placeholder="Nama pengaju atau penerima..." class="w-full rounded-xl border border-slate-200 py-2.5 pl-9 pr-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
                    </div>
                </div>

                <div class="grid gap-2">
                    <label for="filter_status" class="text-sm font-semibold text-slate-700">Status</label>
                    <select id="filter_status" name="status" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $statusOption)
                            @php($label = match ($statusOption) {
                                'pending_receiver' => 'Menunggu penerima',
                                'pending_coordinator' => 'Menunggu koordinator',
                                'approved' => 'Disetujui',
                                'rejected' => 'Ditolak',
                                'cancelled' => 'Dibatalkan',
                                default => $statusOption,
                            })
                            <option value="{{ $statusOption }}" @selected($filters['status'] === $statusOption)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('coordinator.swap-requests.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                        <i data-lucide="rotate-ccw" class="size-4"></i>
                        Reset
                    </a>
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700">
                        <i data-lucide="filter" class="size-4"></i>
                        Terapkan
                    </button>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-semibold text-slate-950">Daftar permintaan pertukaran</h2>
                    <p class="mt-1 text-sm text-slate-500">Pilih permintaan untuk melihat detail jadwal dan memberikan keputusan.</p>
                </div>
                <i data-lucide="arrow-right-left" class="size-5 text-slate-400"></i>
            </div>

            @if ($swapRequests->isEmpty())
                <div class="px-5 py-14 text-center">
                    <i data-lucide="inbox" class="mx-auto size-9 text-slate-300"></i>
                    <p class="mt-3 text-sm font-medium text-slate-700">Belum ada permintaan pertukaran</p>
                    <p class="mt-1 text-sm text-slate-500">Permintaan yang diajukan asisten akan tampil di sini.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1000px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3 font-semibold">Pengaju</th>
                                <th class="px-5 py-3 font-semibold">Penerima</th>
                                <th class="px-5 py-3 font-semibold">Jadwal Asal</th>
                                <th class="px-5 py-3 font-semibold">Jadwal Tujuan</th>
                                <th class="px-5 py-3 font-semibold">Status</th>
                                <th class="px-5 py-3 font-semibold">Diajukan</th>
                                <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($swapRequests as $swapRequest)
                                <tr class="text-slate-700 align-top">
                                    <td class="px-5 py-4 font-medium text-slate-900">{{ $swapRequest->requester->name }}</td>
                                    <td class="px-5 py-4 font-medium text-slate-900">{{ $swapRequest->receiver->name }}</td>
                                    <td class="px-5 py-4">
                                        <p class="font-medium text-slate-800">{{ $swapRequest->sourceSchedule?->praktikum?->nama_praktikum ?? '—' }}</p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ $swapRequest->sourceSchedule?->hari ?? '—' }} · {{ $swapRequest->sourceSchedule ? substr($swapRequest->sourceSchedule->waktu_mulai, 0, 5).'–'.substr($swapRequest->sourceSchedule->waktu_selesai, 0, 5) : '—' }}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $swapRequest->sourceSchedule?->laboratorium?->nama ?? $swapRequest->sourceSchedule?->ruang ?? '—' }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="font-medium text-slate-800">{{ $swapRequest->targetSchedule?->praktikum?->nama_praktikum ?? '—' }}</p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ $swapRequest->targetSchedule?->hari ?? '—' }} · {{ $swapRequest->targetSchedule ? substr($swapRequest->targetSchedule->waktu_mulai, 0, 5).'–'.substr($swapRequest->targetSchedule->waktu_selesai, 0, 5) : '—' }}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $swapRequest->targetSchedule?->laboratorium?->nama ?? $swapRequest->targetSchedule?->ruang ?? '—' }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $swapRequest->statusTone() }}">{{ $swapRequest->statusLabel() }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-xs text-slate-500">{{ $swapRequest->tanggal_pengajuan?->locale('id')->translatedFormat('d F Y, H:i') ?? '—' }}</td>
                                    <td class="px-5 py-4 text-right">
                                        <a href="{{ route('coordinator.swap-requests.show', $swapRequest) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700">
                                            <i data-lucide="eye" class="size-3.5"></i>
                                            Lihat detail
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
