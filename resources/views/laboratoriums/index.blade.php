@extends('layouts.app', ['title' => 'Data Laboratorium'])

@section('content')
    <div class="grid gap-8">
        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <p class="text-sm font-semibold text-teal-600">Data fasilitas</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Pengelolaan Laboratorium</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Kelola daftar laboratorium yang tersedia untuk penempatan jadwal praktikum.</p>
            </div>
            <a href="{{ route('laboratoriums.create') }}" class="inline-flex w-fit items-center gap-2 rounded-xl bg-slate-950 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                <i data-lucide="plus" class="size-4"></i>
                Tambah Laboratorium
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
            <div class="overflow-x-auto">
                <table class="w-full min-w-[620px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Nama Laboratorium</th>
                            <th class="px-5 py-3 font-semibold">Jadwal Aktif</th>
                            <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($laboratoriums as $laboratorium)
                            <tr class="text-slate-700">
                                <td class="px-5 py-4 font-semibold text-slate-900">{{ $laboratorium->nama }}</td>
                                <td class="px-5 py-4">{{ $laboratorium->jadwals_count }} jadwal</td>
                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('laboratoriums.edit', $laboratorium) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-2.5 py-2 text-xs font-semibold text-slate-600 transition hover:border-teal-300 hover:text-teal-700">
                                            <i data-lucide="pencil" class="size-3.5"></i>
                                            Ubah
                                        </a>
                                        <form method="POST" action="{{ route('laboratoriums.destroy', $laboratorium) }}" onsubmit="return confirm('Hapus laboratorium ini? Laboratorium dengan jadwal terkait tidak dapat dihapus.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 px-2.5 py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-50">
                                                <i data-lucide="trash-2" class="size-3.5"></i>
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-12 text-center">
                                    <i data-lucide="flask-conical" class="mx-auto size-8 text-slate-300"></i>
                                    <p class="mt-3 text-sm font-medium text-slate-700">Belum ada data laboratorium</p>
                                    <p class="mt-1 text-sm text-slate-500">Tambahkan laboratorium untuk menyediakan pilihan penempatan jadwal.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
