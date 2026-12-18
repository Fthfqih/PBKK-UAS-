@extends('layouts.app', ['title' => 'Pengambilan Jadwal'])

@section('content')
    <div class="grid gap-8">
        <div>
            <p class="text-[15px] font-semibold text-teal-600">Pengambilan jadwal mandiri</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Pengambilan Jadwal Praktikum</h1>
            <p class="mt-2 max-w-3xl text-[15px] leading-6 text-slate-500">Pilih mata kuliah, kelas, hari, dan waktu mengajar. Jadwal berlaku rutin setiap minggu selama periode Ganjil.</p>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <div class="flex items-start gap-3">
                    <i data-lucide="circle-alert" class="mt-0.5 size-4 shrink-0"></i>
                    <div class="grid gap-1">
                        <p class="font-semibold">Jadwal belum dapat diambil.</p>
                        <ul class="list-disc space-y-1 pl-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <div class="grid min-w-0 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
            <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:p-7">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-[17px] font-semibold text-slate-950">Daftar Praktikum</h2>
                        <p class="mt-1 text-[15px] text-slate-500">Mata kuliah yang dapat Anda pilih.</p>
                    </div>
                    <i data-lucide="book-open" class="size-5 text-slate-400"></i>
                </div>

                @if ($praktikums->isEmpty())
                    <div class="py-12 text-center">
                        <p class="text-sm font-medium text-slate-700">Belum ada praktikum tersedia</p>
                        <p class="mt-1 text-sm text-slate-500">Koordinator perlu menambahkan data praktikum terlebih dahulu.</p>
                    </div>
                @else
                    <div class="mt-5 grid gap-3">
                        @foreach ($praktikums as $praktikum)
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-teal-700">{{ $praktikum->kode_mk }}</p>
                                <p class="mt-1 text-[15px] font-semibold text-slate-900">{{ $praktikum->nama_praktikum }}</p>
                                <p class="mt-1 text-xs text-slate-500">Semester {{ $praktikum->semester }} · {{ $praktikum->tahun_ajaran }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:p-7">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-[17px] font-semibold text-slate-950">Rincian Jadwal</h2>
                        <p class="mt-1 text-[15px] text-slate-500">Lengkapi pilihan untuk melihat ketersediaan.</p>
                    </div>
                    <i data-lucide="calendar-plus" class="size-5 text-slate-400"></i>
                </div>

                <form
                    method="POST"
                    action="{{ route('assistant.jadwals.store') }}"
                    data-booking-form
                    data-availability-url="{{ route('assistant.jadwals.availability') }}"
                    data-laboratoriums-url="{{ route('assistant.jadwals.laboratoriums') }}"
                    class="mt-6 grid gap-5"
                >
                    @csrf

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="grid gap-2 sm:col-span-2">
                            <label for="praktikum_id" class="text-[15px] font-semibold text-slate-700">Mata Kuliah</label>
                            <select id="praktikum_id" name="praktikum_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-[15px] text-slate-900 outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
                                <option value="">Pilih mata kuliah</option>
                                @foreach ($praktikums as $praktikum)
                                    <option value="{{ $praktikum->id }}" @selected(old('praktikum_id') == $praktikum->id)>
                                        {{ $praktikum->kode_mk }} — {{ $praktikum->nama_praktikum }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid gap-2">
                            <label for="kelas" class="text-[15px] font-semibold text-slate-700">Kelas</label>
                            <input id="kelas" name="kelas" value="{{ old('kelas') }}" required maxlength="100" placeholder="Contoh: A1" class="w-full rounded-xl border border-slate-200 px-3 py-3 text-[15px] text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
                        </div>

                        <div class="grid gap-2">
                            <label for="laboratorium_id" class="text-[15px] font-semibold text-slate-700">Laboratorium</label>
                            <select id="laboratorium_id" name="laboratorium_id" required data-laboratorium-select class="w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-[15px] text-slate-900 outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
                                <option value="">Pilih laboratorium</option>
                                @foreach ($laboratoriums as $laboratorium)
                                    <option value="{{ $laboratorium->id }}" @selected(old('laboratorium_id') == $laboratorium->id)>{{ $laboratorium->nama }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid gap-2">
                            <label for="hari" class="text-[15px] font-semibold text-slate-700">Hari Mengajar</label>
                            <select id="hari" name="hari" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-[15px] text-slate-900 outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
                                <option value="">Pilih hari</option>
                                @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'] as $hari)
                                    <option value="{{ $hari }}" @selected(old('hari') === $hari)>{{ $hari }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid gap-2">
                            <label for="waktu_mulai" class="text-[15px] font-semibold text-slate-700">Waktu Mulai</label>
                            <input id="waktu_mulai" name="waktu_mulai" value="{{ old('waktu_mulai') }}" type="time" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-[15px] text-slate-900 outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
                        </div>

                        <div class="grid gap-2">
                            <label for="waktu_selesai" class="text-[15px] font-semibold text-slate-700">Waktu Selesai</label>
                            <input id="waktu_selesai" name="waktu_selesai" value="{{ old('waktu_selesai') }}" type="time" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-[15px] text-slate-900 outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
                        </div>
                    </div>

                    <div id="availability-message" class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-[15px] text-slate-600" role="status" aria-live="polite">
                        <i data-lucide="circle-alert" class="mt-0.5 size-4 shrink-0"></i>
                        <span>Lengkapi rincian jadwal untuk melihat ketersediaan.</span>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                        <a href="{{ route('assistant.jadwals.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-3 text-[15px] font-semibold text-slate-600 transition hover:bg-slate-50">Batal</a>
                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-600 px-5 py-3 text-[15px] font-semibold text-white transition hover:bg-teal-700">
                            <i data-lucide="calendar-plus" class="size-4"></i>
                            Simpan Jadwal
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection
