@php($isEditing = isset($laboratorium))

<form method="POST" action="{{ $isEditing ? route('laboratoriums.update', $laboratorium) : route('laboratoriums.store') }}" class="grid gap-6">
    @csrf
    @if ($isEditing)
        @method('PUT')
    @endif

    <div class="grid gap-2">
        <label for="nama" class="text-sm font-semibold text-slate-700">Nama Laboratorium</label>
        <input id="nama" name="nama" value="{{ old('nama', $laboratorium?->nama) }}" required maxlength="255" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
        @error('nama') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
        <a href="{{ route('laboratoriums.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-950 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
            <i data-lucide="save" class="size-4"></i>
            {{ $isEditing ? 'Simpan Perubahan' : 'Simpan Laboratorium' }}
        </button>
    </div>
</form>
