@php($praktikum = $praktikum ?? null)
@php($isEditing = $praktikum !== null)

<form method="POST" action="{{ $isEditing ? route('praktikums.update', $praktikum) : route('praktikums.store') }}" class="grid gap-6">
    @csrf
    @if ($isEditing)
        @method('PUT')
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <div class="grid gap-2">
            <label for="kode_mk" class="text-sm font-semibold text-slate-700">Kode Mata Kuliah</label>
            <input id="kode_mk" name="kode_mk" value="{{ old('kode_mk', $praktikum?->kode_mk) }}" required maxlength="255" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
            @error('kode_mk') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-2">
            <label for="nama_praktikum" class="text-sm font-semibold text-slate-700">Nama Praktikum</label>
            <input id="nama_praktikum" name="nama_praktikum" value="{{ old('nama_praktikum', $praktikum?->nama_praktikum) }}" required maxlength="255" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
            @error('nama_praktikum') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-2">
            <label for="semester" class="text-sm font-semibold text-slate-700">Semester</label>
            <input id="semester" name="semester" value="{{ old('semester', $praktikum?->semester) }}" required min="1" max="255" type="number" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
            @error('semester') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-2">
            <label for="periode_akademik" class="text-sm font-semibold text-slate-700">Periode Akademik</label>
            <select id="periode_akademik" name="periode_akademik" required class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
                <option value="Ganjil" @selected(old('periode_akademik', $praktikum?->periode_akademik ?? 'Ganjil') === 'Ganjil')>Ganjil</option>
            </select>
            @error('periode_akademik') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-2">
            <label for="tahun_ajaran" class="text-sm font-semibold text-slate-700">Tahun Ajaran</label>
            <input id="tahun_ajaran" name="tahun_ajaran" value="{{ old('tahun_ajaran', $praktikum?->tahun_ajaran) }}" required maxlength="255" placeholder="Contoh: 2026/2027" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
            @error('tahun_ajaran') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
        <a href="{{ route('praktikums.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-950 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
            <i data-lucide="save" class="size-4"></i>
            {{ $isEditing ? 'Simpan Perubahan' : 'Simpan Praktikum' }}
        </button>
    </div>
</form>
