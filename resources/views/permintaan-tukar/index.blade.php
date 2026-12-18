@extends('layouts.app', ['title' => 'Tukar Shift'])

@section('content')
    <div class="grid gap-8">
        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <p class="text-sm font-semibold text-teal-600">Bursa tukar shift</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Pertukaran Shift</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Ajukan pertukaran jadwal dengan asisten lain. Jadwal berubah hanya setelah penerima dan Koordinator Lab menyetujui.</p>
            </div>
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

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <div class="flex items-start gap-3">
                    <i data-lucide="circle-alert" class="mt-0.5 size-4 shrink-0"></i>
                    <div class="grid gap-1">
                        <p class="font-semibold">Permintaan pertukaran belum dapat diproses.</p>
                        <ul class="list-disc space-y-1 pl-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-slate-950">Ajukan pertukaran shift</h2>
                    <p class="mt-1 text-sm text-slate-500">Pilih jadwal Anda dan jadwal asisten lain yang ingin ditukar.</p>
                </div>
                <i data-lucide="arrow-right-left" class="size-5 text-slate-400"></i>
            </div>

            @if ($mySchedules->isEmpty() || $targetSchedules->isEmpty())
                <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 px-5 py-8 text-center">
                    <p class="text-sm font-medium text-slate-700">Belum dapat mengajukan pertukaran</p>
                    <p class="mt-1 text-sm text-slate-500">
                        @if ($mySchedules->isEmpty())
                            Anda belum memiliki jadwal praktikum untuk dipertukarkan.
                        @else
                            Belum ada jadwal asisten lain yang dapat dipertukarkan.
                        @endif
                    </p>
                </div>
            @else
                <form method="POST" action="{{ route('assistant.swap-requests.store') }}" class="mt-6 grid gap-5">
                    @csrf
                    <div class="grid gap-5 lg:grid-cols-2">
                        <div class="grid gap-2">
                            <label for="jadwal_asal_id" class="text-sm font-semibold text-slate-700">Jadwal Saya (Asal)</label>
                            <select id="jadwal_asal_id" name="jadwal_asal_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm text-slate-900 outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
                                <option value="">Pilih jadwal Anda</option>
                                @foreach ($mySchedules as $schedule)
                                    <option value="{{ $schedule->id }}" @selected(old('jadwal_asal_id') == $schedule->id)>
                                        {{ $schedule->praktikum->kode_mk }} — Kelas {{ $schedule->kelas ?? '—' }} — {{ $schedule->hari }} {{ substr($schedule->waktu_mulai, 0, 5) }}–{{ substr($schedule->waktu_selesai, 0, 5) }} — {{ $schedule->laboratorium?->nama ?? $schedule->ruang }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid gap-2">
                            <label for="jadwal_tujuan_id" class="text-sm font-semibold text-slate-700">Jadwal Tujuan</label>
                            <select id="jadwal_tujuan_id" name="jadwal_tujuan_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm text-slate-900 outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
                                <option value="">Pilih jadwal asisten lain</option>
                                @foreach ($targetSchedules as $schedule)
                                    <option value="{{ $schedule->id }}" @selected(old('jadwal_tujuan_id') == $schedule->id)>
                                        {{ $schedule->assistant->name }} — {{ $schedule->praktikum->kode_mk }} — Kelas {{ $schedule->kelas ?? '—' }} — {{ $schedule->hari }} {{ substr($schedule->waktu_mulai, 0, 5) }}–{{ substr($schedule->waktu_selesai, 0, 5) }} — {{ $schedule->laboratorium?->nama ?? $schedule->ruang }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid gap-2 lg:col-span-2">
                            <label for="alasan" class="text-sm font-semibold text-slate-700">Alasan Pertukaran</label>
                            <textarea id="alasan" name="alasan" rows="3" required maxlength="1000" placeholder="Jelaskan alasan Anda menukar jadwal..." class="w-full rounded-xl border border-slate-200 px-3 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:ring-2 focus:ring-teal-100">{{ old('alasan') }}</textarea>
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-slate-100 pt-5">
                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-teal-700">
                            <i data-lucide="send" class="size-4"></i>
                            Ajukan Pertukaran
                        </button>
                    </div>
                </form>
            @endif
        </section>

        <div class="grid gap-6 xl:grid-cols-2">
            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="font-semibold text-slate-950">Permintaan masuk</h2>
                        <p class="mt-1 text-sm text-slate-500">Permintaan yang menunggu persetujuan Anda.</p>
                    </div>
                    <i data-lucide="inbox" class="size-5 text-slate-400"></i>
                </div>

                @if ($receivedRequests->isEmpty())
                    <div class="px-5 py-12 text-center">
                        <i data-lucide="inbox" class="mx-auto size-8 text-slate-300"></i>
                        <p class="mt-3 text-sm font-medium text-slate-700">Belum ada permintaan masuk</p>
                        <p class="mt-1 text-sm text-slate-500">Permintaan pertukaran dari asisten lain akan tampil di sini.</p>
                    </div>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($receivedRequests as $swapRequest)
                            <article class="grid gap-4 px-5 py-5">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="font-semibold text-slate-900">Dari {{ $swapRequest->requester->name }}</p>
                                        <p class="mt-1 text-xs text-slate-500">Diajukan {{ $swapRequest->tanggal_pengajuan?->locale('id')->translatedFormat('d F Y, H:i') ?? '—' }}</p>
                                    </div>
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $swapRequest->statusTone() }}">{{ $swapRequest->statusLabel() }}</span>
                                </div>

                                <div class="grid gap-3 rounded-xl bg-slate-50 p-4 text-sm text-slate-600 sm:grid-cols-2">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-teal-700">Jadwal Asal</p>
                                        <p class="mt-1 font-medium text-slate-900">{{ $swapRequest->sourceSchedule?->praktikum?->nama_praktikum ?? '—' }}</p>
                                        <p class="mt-1">{{ $swapRequest->sourceSchedule?->hari ?? '—' }} · {{ $swapRequest->sourceSchedule ? substr($swapRequest->sourceSchedule->waktu_mulai, 0, 5).'–'.substr($swapRequest->sourceSchedule->waktu_selesai, 0, 5) : '—' }}</p>
                                        <p class="mt-1 text-xs">{{ $swapRequest->sourceSchedule?->laboratorium?->nama ?? $swapRequest->sourceSchedule?->ruang ?? '—' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-teal-700">Jadwal Tujuan</p>
                                        <p class="mt-1 font-medium text-slate-900">{{ $swapRequest->targetSchedule?->praktikum?->nama_praktikum ?? '—' }}</p>
                                        <p class="mt-1">{{ $swapRequest->targetSchedule?->hari ?? '—' }} · {{ $swapRequest->targetSchedule ? substr($swapRequest->targetSchedule->waktu_mulai, 0, 5).'–'.substr($swapRequest->targetSchedule->waktu_selesai, 0, 5) : '—' }}</p>
                                        <p class="mt-1 text-xs">{{ $swapRequest->targetSchedule?->laboratorium?->nama ?? $swapRequest->targetSchedule?->ruang ?? '—' }}</p>
                                    </div>
                                </div>

                                <p class="text-sm text-slate-600"><span class="font-semibold text-slate-800">Alasan:</span> {{ $swapRequest->alasan }}</p>

                                @if ($swapRequest->status === 'pending_receiver')
                                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                        <form method="POST" action="{{ route('assistant.swap-requests.reject', $swapRequest) }}" onsubmit="return confirm('Tolak permintaan pertukaran ini?');">
                                            @csrf
                                            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-rose-200 px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 sm:w-auto">
                                                <i data-lucide="ban" class="size-4"></i>
                                                Tolak
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('assistant.swap-requests.approve', $swapRequest) }}" onsubmit="return confirm('Setujui permintaan pertukaran ini? Permintaan akan diteruskan ke koordinator.');">
                                            @csrf
                                            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700 sm:w-auto">
                                                <i data-lucide="check" class="size-4"></i>
                                                Setujui
                                            </button>
                                        </form>
                                    </div>
                                @elseif ($swapRequest->status === 'pending_coordinator')
                                    <p class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">Anda sudah menyetujui permintaan ini. Menunggu keputusan Koordinator Lab.</p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="font-semibold text-slate-950">Permintaan saya</h2>
                        <p class="mt-1 text-sm text-slate-500">Permintaan pertukaran yang Anda ajukan.</p>
                    </div>
                    <i data-lucide="send" class="size-5 text-slate-400"></i>
                </div>

                @if ($submittedRequests->isEmpty())
                    <div class="px-5 py-12 text-center">
                        <i data-lucide="send" class="mx-auto size-8 text-slate-300"></i>
                        <p class="mt-3 text-sm font-medium text-slate-700">Belum ada permintaan diajukan</p>
                        <p class="mt-1 text-sm text-slate-500">Permintaan yang Anda ajukan akan tampil di sini.</p>
                    </div>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($submittedRequests as $swapRequest)
                            <article class="grid gap-4 px-5 py-5">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="font-semibold text-slate-900">Kepada {{ $swapRequest->receiver->name }}</p>
                                        <p class="mt-1 text-xs text-slate-500">Diajukan {{ $swapRequest->tanggal_pengajuan?->locale('id')->translatedFormat('d F Y, H:i') ?? '—' }}</p>
                                    </div>
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $swapRequest->statusTone() }}">{{ $swapRequest->statusLabel() }}</span>
                                </div>

                                <div class="grid gap-3 rounded-xl bg-slate-50 p-4 text-sm text-slate-600 sm:grid-cols-2">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-teal-700">Jadwal Anda</p>
                                        <p class="mt-1 font-medium text-slate-900">{{ $swapRequest->sourceSchedule?->praktikum?->nama_praktikum ?? '—' }}</p>
                                        <p class="mt-1">{{ $swapRequest->sourceSchedule?->hari ?? '—' }} · {{ $swapRequest->sourceSchedule ? substr($swapRequest->sourceSchedule->waktu_mulai, 0, 5).'–'.substr($swapRequest->sourceSchedule->waktu_selesai, 0, 5) : '—' }}</p>
                                        <p class="mt-1 text-xs">{{ $swapRequest->sourceSchedule?->laboratorium?->nama ?? $swapRequest->sourceSchedule?->ruang ?? '—' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-teal-700">Jadwal Tujuan</p>
                                        <p class="mt-1 font-medium text-slate-900">{{ $swapRequest->targetSchedule?->praktikum?->nama_praktikum ?? '—' }}</p>
                                        <p class="mt-1">{{ $swapRequest->targetSchedule?->hari ?? '—' }} · {{ $swapRequest->targetSchedule ? substr($swapRequest->targetSchedule->waktu_mulai, 0, 5).'–'.substr($swapRequest->targetSchedule->waktu_selesai, 0, 5) : '—' }}</p>
                                        <p class="mt-1 text-xs">{{ $swapRequest->targetSchedule?->laboratorium?->nama ?? $swapRequest->targetSchedule?->ruang ?? '—' }}</p>
                                    </div>
                                </div>

                                <p class="text-sm text-slate-600"><span class="font-semibold text-slate-800">Alasan:</span> {{ $swapRequest->alasan }}</p>

                                @if ($swapRequest->catatan_koordinator)
                                    <p class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600"><span class="font-semibold text-slate-800">Catatan koordinator:</span> {{ $swapRequest->catatan_koordinator }}</p>
                                @endif

                                @if (in_array($swapRequest->status, ['pending_receiver', 'pending_coordinator'], true))
                                    <div class="flex justify-end">
                                        <form method="POST" action="{{ route('assistant.swap-requests.cancel', $swapRequest) }}" onsubmit="return confirm('Batalkan permintaan pertukaran ini?');">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                                                <i data-lucide="x" class="size-4"></i>
                                                Batalkan
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
