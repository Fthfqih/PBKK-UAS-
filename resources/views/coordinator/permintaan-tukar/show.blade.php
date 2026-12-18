@extends('layouts.app', ['title' => 'Detail Pertukaran Shift'])

@section('content')
    <div class="grid gap-8">
        <div>
            <a href="{{ route('coordinator.swap-requests.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-teal-700">
                <i data-lucide="arrow-left" class="size-4"></i>
                Kembali ke daftar permintaan
            </a>
            <div class="mt-4 flex flex-col justify-between gap-4 md:flex-row md:items-end">
                <div>
                    <p class="text-sm font-semibold text-teal-600">Detail pertukaran shift</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Permintaan #{{ $swapRequest->id }}</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Periksa asisten pengaju, penerima, serta jadwal asal dan tujuan sebelum mengambil keputusan.</p>
                </div>
                <span class="inline-flex w-fit items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold {{ $swapRequest->statusTone() }}">
                    <i data-lucide="arrow-right-left" class="size-4"></i>
                    {{ $swapRequest->statusLabel() }}
                </span>
            </div>
        </div>

        @if (session('status'))
            <div class="flex items-center gap-3 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-800" role="status">
                <i data-lucide="circle-check" class="size-4 shrink-0"></i>
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <div class="flex items-start gap-3">
                    <i data-lucide="circle-alert" class="mt-0.5 size-4 shrink-0"></i>
                    <div class="grid gap-1">
                        <p class="font-semibold">Keputusan belum dapat disimpan.</p>
                        <ul class="list-disc space-y-1 pl-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <section class="grid gap-6 md:grid-cols-3" aria-label="Informasi permintaan">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Asisten Pengaju</p>
                <p class="mt-2 font-semibold text-slate-900">{{ $swapRequest->requester->name }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ $swapRequest->requester->email }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Asisten Penerima</p>
                <p class="mt-2 font-semibold text-slate-900">{{ $swapRequest->receiver->name }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ $swapRequest->receiver->email }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Waktu Pengajuan</p>
                <p class="mt-2 font-semibold text-slate-900">{{ $swapRequest->tanggal_pengajuan?->locale('id')->translatedFormat('d F Y, H:i') ?? '—' }}</p>
                <p class="mt-1 text-sm text-slate-500">Alasan: {{ $swapRequest->alasan }}</p>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-6 xl:grid xl:grid-cols-[1fr_auto_1fr] xl:items-center">
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-teal-700">Jadwal Asal</p>
                        <span class="rounded-full bg-white px-2.5 py-1 text-xs font-medium text-slate-500">Milik {{ $swapRequest->requester->name }}</span>
                    </div>
                    @if ($swapRequest->sourceSchedule)
                        <p class="mt-3 text-lg font-semibold text-slate-950">{{ $swapRequest->sourceSchedule->praktikum->nama_praktikum }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ $swapRequest->sourceSchedule->praktikum->kode_mk }} · Kelas {{ $swapRequest->sourceSchedule->kelas ?? '—' }}</p>
                        <dl class="mt-4 grid gap-2 text-sm text-slate-600">
                            <div class="flex items-center gap-2">
                                <i data-lucide="calendar-days" class="size-4 text-teal-600"></i>
                                <span>{{ $swapRequest->sourceSchedule->hari ?? 'Hari belum ditentukan' }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <i data-lucide="clock" class="size-4 text-teal-600"></i>
                                <span>{{ substr($swapRequest->sourceSchedule->waktu_mulai, 0, 5) }}–{{ substr($swapRequest->sourceSchedule->waktu_selesai, 0, 5) }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <i data-lucide="map-pin" class="size-4 text-teal-600"></i>
                                <span>{{ $swapRequest->sourceSchedule->laboratorium?->nama ?? $swapRequest->sourceSchedule->ruang }}</span>
                            </div>
                        </dl>
                    @else
                        <p class="mt-3 text-sm text-slate-500">Jadwal asal sudah tidak tersedia.</p>
                    @endif
                </div>

                <div class="flex justify-center">
                    <span class="flex size-11 items-center justify-center rounded-full border border-teal-200 bg-teal-50 text-teal-700">
                        <i data-lucide="arrow-right-left" class="size-5"></i>
                    </span>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-teal-700">Jadwal Tujuan</p>
                        <span class="rounded-full bg-white px-2.5 py-1 text-xs font-medium text-slate-500">Milik {{ $swapRequest->receiver->name }}</span>
                    </div>
                    @if ($swapRequest->targetSchedule)
                        <p class="mt-3 text-lg font-semibold text-slate-950">{{ $swapRequest->targetSchedule->praktikum->nama_praktikum }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ $swapRequest->targetSchedule->praktikum->kode_mk }} · Kelas {{ $swapRequest->targetSchedule->kelas ?? '—' }}</p>
                        <dl class="mt-4 grid gap-2 text-sm text-slate-600">
                            <div class="flex items-center gap-2">
                                <i data-lucide="calendar-days" class="size-4 text-teal-600"></i>
                                <span>{{ $swapRequest->targetSchedule->hari ?? 'Hari belum ditentukan' }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <i data-lucide="clock" class="size-4 text-teal-600"></i>
                                <span>{{ substr($swapRequest->targetSchedule->waktu_mulai, 0, 5) }}–{{ substr($swapRequest->targetSchedule->waktu_selesai, 0, 5) }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <i data-lucide="map-pin" class="size-4 text-teal-600"></i>
                                <span>{{ $swapRequest->targetSchedule->laboratorium?->nama ?? $swapRequest->targetSchedule->ruang }}</span>
                            </div>
                        </dl>
                    @else
                        <p class="mt-3 text-sm text-slate-500">Jadwal tujuan sudah tidak tersedia.</p>
                    @endif
                </div>
            </div>
        </section>

        @if ($swapRequest->status === 'pending_coordinator')
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-950">Keputusan Koordinator</h2>
                        <p class="mt-1 text-sm text-slate-500">Jadwal hanya akan ditukar setelah Anda menyetujui permintaan ini.</p>
                    </div>
                    <i data-lucide="shield-check" class="size-5 text-slate-400"></i>
                </div>

                <form method="POST" action="{{ route('coordinator.swap-requests.decide', $swapRequest) }}" class="mt-6 grid gap-4">
                    @csrf
                    <div class="grid gap-2">
                        <label for="catatan_koordinator" class="text-sm font-semibold text-slate-700">Catatan Koordinator <span class="font-normal text-slate-400">(opsional)</span></label>
                        <textarea id="catatan_koordinator" name="catatan_koordinator" rows="3" maxlength="1000" placeholder="Tambahkan catatan untuk asisten pengaju dan penerima..." class="w-full rounded-xl border border-slate-200 px-3 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:ring-2 focus:ring-teal-100">{{ old('catatan_koordinator') }}</textarea>
                        @error('catatan_koordinator')
                            <p class="text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                        <button type="submit" name="decision" value="reject" class="inline-flex items-center justify-center gap-2 rounded-xl border border-rose-200 px-5 py-3 text-sm font-semibold text-rose-700 transition hover:bg-rose-50">
                            <i data-lucide="ban" class="size-4"></i>
                            Tolak Permintaan
                        </button>
                        <button type="submit" name="decision" value="approve" class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-teal-700">
                            <i data-lucide="check" class="size-4"></i>
                            Setujui &amp; Tukar Jadwal
                        </button>
                    </div>
                </form>
            </section>
        @else
            <section class="flex items-start gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-5 py-4 text-sm text-slate-600">
                <i data-lucide="circle-alert" class="mt-0.5 size-5 shrink-0 text-slate-400"></i>
                <div class="grid gap-1">
                    <p class="font-semibold text-slate-800">
                        @switch($swapRequest->status)
                            @case('pending_receiver')
                                Menunggu persetujuan penerima
                                @break
                            @case('approved')
                                Permintaan telah disetujui
                                @break
                            @case('rejected')
                                Permintaan ditolak
                                @break
                            @case('cancelled')
                                Permintaan dibatalkan
                                @break
                            @default
                                Status permintaan tidak diketahui
                        @endswitch
                    </p>
                    <p>
                        @switch($swapRequest->status)
                            @case('pending_receiver')
                                Keputusan koordinator dapat diberikan setelah {{ $swapRequest->receiver->name }} menyetujui permintaan ini.
                                @break
                            @case('approved')
                                Jadwal asisten sudah dipertukarkan dan tidak dapat diubah lagi.
                                @break
                            @case('rejected')
                                Permintaan ini tidak disetujui sehingga jadwal asisten tidak berubah.
                                @break
                            @case('cancelled')
                                Permintaan ini dibatalkan oleh asisten pengaju sehingga jadwal tidak berubah.
                                @break
                            @default
                                Silakan periksa kembali status permintaan.
                        @endswitch
                    </p>
                    @if ($swapRequest->catatan_koordinator)
                        <p class="mt-2 rounded-lg bg-white px-3 py-2 text-slate-700"><span class="font-semibold">Catatan koordinator:</span> {{ $swapRequest->catatan_koordinator }}</p>
                    @endif
                </div>
            </section>
        @endif
    </div>
@endsection
