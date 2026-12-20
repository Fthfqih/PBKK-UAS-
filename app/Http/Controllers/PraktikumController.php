<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePraktikumRequest;
use App\Http\Requests\UpdatePraktikumRequest;
use App\Models\Praktikum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PraktikumController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $praktikums = Praktikum::query()
            ->where('periode_akademik', 'Ganjil')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('kode_mk', 'like', "%{$search}%")
                        ->orWhere('nama_praktikum', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama_praktikum')
            ->paginate(10)
            ->withQueryString();

        return view('praktikums.index', compact('praktikums', 'search'));
    }

    public function create(): View
    {
        return view('praktikums.create', ['praktikum' => null]);
    }

    public function store(StorePraktikumRequest $request): RedirectResponse
    {
        Praktikum::create([
            ...$request->validated(),
            'koordinator_id' => $request->user()->id,
        ]);

        return redirect()->route('praktikums.index')
            ->with('status', 'Data praktikum berhasil ditambahkan.');
    }

    public function edit(Praktikum $praktikum): View
    {
        return view('praktikums.edit', compact('praktikum'));
    }

    public function update(UpdatePraktikumRequest $request, Praktikum $praktikum): RedirectResponse
    {
        $praktikum->update($request->validated());

        return redirect()->route('praktikums.index')
            ->with('status', 'Data praktikum berhasil diperbarui.');
    }

    public function destroy(Praktikum $praktikum): RedirectResponse
    {
        if ($praktikum->jadwals()->exists()) {
            return redirect()->route('praktikums.index')
                ->with('error', 'Praktikum tidak dapat dihapus karena masih memiliki jadwal terkait.');
        }

        try {
            $praktikum->delete();
        } catch (QueryException $exception) {
            Log::warning('Gagal menghapus praktikum karena relasi terkait.', [
                'praktikum_id' => $praktikum->id,
                'exception' => $exception->getMessage(),
            ]);

            return redirect()->route('praktikums.index')
                ->with('error', 'Praktikum tidak dapat dihapus karena masih memiliki data terkait.');
        }

        return redirect()->route('praktikums.index')
            ->with('status', 'Data praktikum berhasil dihapus.');
    }
}
