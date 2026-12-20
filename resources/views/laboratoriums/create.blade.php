@extends('layouts.app', ['title' => 'Tambah Laboratorium'])

@section('content')
    <div class="mx-auto grid max-w-3xl gap-8">
        <div>
            <a href="{{ route('laboratoriums.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-slate-900">
                <i data-lucide="arrow-left" class="size-4"></i>
                Kembali ke Laboratorium
            </a>
            <h1 class="mt-5 text-3xl font-semibold tracking-tight text-slate-950">Tambah Laboratorium</h1>
            <p class="mt-2 text-sm text-slate-500">Tambahkan laboratorium yang dapat digunakan untuk jadwal praktikum.</p>
        </div>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            @include('laboratoriums._form')
        </section>
    </div>
@endsection
