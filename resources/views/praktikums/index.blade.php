@extends('layouts.app', ['title' => 'Data Praktikum'])

@section('content')
    <div class="grid gap-8">
        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <p class="text-sm font-semibold text-teal-600">Data akademik</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Pengelolaan Praktikum</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Kelola informasi mata kuliah praktikum, semester, dan tahun ajaran.</p>
            </div>
            <a href="{{ route('praktikums.create') }}" class="inline-flex w-fit items-center gap-2 rounded-xl bg-slate-950 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                <i data-lucide="plus" class="size-4"></i>
                Tambah Praktikum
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

        <section class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <form method="GET" action="{{ route('praktikums.index') }}" class="flex flex-col gap-3 sm:flex-row">
                <label for="search" class="sr-only">Cari praktikum</label>
                <div class="relative min-w-0 flex-1">
                    <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400"></i>
                    <input id="search" name="search" value="{{ $search }}" type="search" placeholder="Cari kode mata kuliah atau nama praktikum" class="w-full rounded-xl border border-slate-200 py-2.5 pl-10 pr-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
                </div>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    <i data-lucide="search" class="size-4"></i>
                    Cari
                </button>
            </form>

            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Kode MK</th>
                            <th class="px-4 py-3 font-semibold">Nama Praktikum</th>
                            <th class="px-4 py-3 font-semibold">Semester</th>
                            <th class="px-4 py-3 font-semibold">Periode</th>
                            <th class="px-4 py-3 font-semibold">Tahun Ajaran</th>
                            <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($praktikums as $praktikum)
                            <tr class="text-slate-700">
                                <td class="whitespace-nowrap px-4 py-4 font-semibold text-slate-900">{{ $praktikum->kode_mk }}</td>
                                <td class="px-4 py-4">{{ $praktikum->nama_praktikum }}</td>
                                <td class="whitespace-nowrap px-4 py-4">Semester {{ $praktikum->semester }}</td>
                                <td class="whitespace-nowrap px-4 py-4">{{ $praktikum->periode_akademik ?? 'Belum diisi' }}</td>
                                <td class="whitespace-nowrap px-4 py-4">{{ $praktikum->tahun_ajaran }}</td>
                                <td class="px-4 py-4">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('praktikums.edit', $praktikum) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-2.5 py-2 text-xs font-semibold text-slate-600 transition hover:border-teal-300 hover:text-teal-700">
                                            <i data-lucide="pencil" class="size-3.5"></i>
                                            Ubah
                                        </a>
                                        <form method="POST" action="{{ route('praktikums.destroy', $praktikum) }}" onsubmit="return confirm('Hapus data praktikum ini? Data dengan jadwal terkait tidak dapat dihapus.');">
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
                                <td colspan="6" class="px-4 py-12 text-center">
                                    <i data-lucide="book-open" class="mx-auto size-8 text-slate-300"></i>
                                    <p class="mt-3 text-sm font-medium text-slate-700">Belum ada data praktikum</p>
                                    <p class="mt-1 text-sm text-slate-500">Tambahkan praktikum pertama untuk mulai mengelola data.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($praktikums->hasPages())
                <div>{{ $praktikums->links() }}</div>
            @endif
        </section>
    </div>
@endsection
