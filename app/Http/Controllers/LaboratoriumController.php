<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLaboratoriumRequest;
use App\Http\Requests\UpdateLaboratoriumRequest;
use App\Models\Laboratorium;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class LaboratoriumController extends Controller
{
    public function index(): View
    {
        return view('laboratoriums.index', [
            'laboratoriums' => Laboratorium::query()->withCount('jadwals')->orderBy('nama')->get(),
        ]);
    }

    public function create(): View
    {
        return view('laboratoriums.create');
    }

    public function store(StoreLaboratoriumRequest $request): RedirectResponse
    {
        Laboratorium::create($request->validated());

        return redirect()->route('laboratoriums.index')
            ->with('status', 'Data laboratorium berhasil ditambahkan.');
    }

    public function edit(Laboratorium $laboratorium): View
    {
        return view('laboratoriums.edit', compact('laboratorium'));
    }

    public function update(UpdateLaboratoriumRequest $request, Laboratorium $laboratorium): RedirectResponse
    {
        $laboratorium->update($request->validated());

        return redirect()->route('laboratoriums.index')
            ->with('status', 'Data laboratorium berhasil diperbarui.');
    }

    public function destroy(Laboratorium $laboratorium): RedirectResponse
    {
        if ($laboratorium->jadwals()->exists()) {
            return redirect()->route('laboratoriums.index')
                ->with('error', 'Laboratorium tidak dapat dihapus karena masih memiliki jadwal terkait.');
        }

        try {
            $laboratorium->delete();
        } catch (QueryException $exception) {
            Log::warning('Gagal menghapus laboratorium karena relasi terkait.', [
                'laboratorium_id' => $laboratorium->id,
                'exception' => $exception->getMessage(),
            ]);

            return redirect()->route('laboratoriums.index')
                ->with('error', 'Laboratorium tidak dapat dihapus karena masih memiliki data terkait.');
        }

        return redirect()->route('laboratoriums.index')
            ->with('status', 'Data laboratorium berhasil dihapus.');
    }
}
