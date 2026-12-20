<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\Laboratorium;
use App\Models\Praktikum;
use App\Models\User;
use App\Services\JadwalBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $assistant */
        $assistant = $request->user();

        $schedules = $assistant->jadwalsAsAssistant()
            ->with(['praktikum', 'laboratorium'])
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 ELSE 6 END")
            ->orderBy('waktu_mulai')
            ->get();

        return view('jadwals.index', compact('schedules'));
    }

    public function create(): View
    {
        return view('jadwals.create', [
            'praktikums' => Praktikum::query()
                ->where('periode_akademik', 'Ganjil')
                ->orderBy('nama_praktikum')
                ->get(),
            'laboratoriums' => Laboratorium::query()->orderBy('nama')->get(),
        ]);
    }

    public function laboratoriums(Request $request, JadwalBookingService $bookingService): JsonResponse
    {
        $praktikum = Praktikum::query()->find($request->integer('praktikum_id'));
        $laboratoriums = $bookingService->laboratoriumsFor($praktikum, $request->string('kelas')->toString());

        return response()->json([
            'laboratoriums' => $laboratoriums->map(fn (Laboratorium $laboratorium): array => [
                'id' => $laboratorium->id,
                'nama' => $laboratorium->nama,
            ])->values(),
        ]);
    }

    public function store(Request $request, JadwalBookingService $bookingService): RedirectResponse
    {
        /** @var User $assistant */
        $assistant = $request->user();

        $bookingService->create($assistant, $request->only([
            'praktikum_id',
            'laboratorium_id',
            'kelas',
            'hari',
            'waktu_mulai',
            'waktu_selesai',
        ]));

        return redirect()->route('assistant.jadwals.index')
            ->with('status', 'Jadwal praktikum berhasil diambil.');
    }

    public function availability(Request $request, JadwalBookingService $bookingService): JsonResponse
    {
        /** @var User $assistant */
        $assistant = $request->user();

        return response()->json($bookingService->checkAvailability(
            $assistant,
            $request->only([
                'praktikum_id',
                'laboratorium_id',
                'kelas',
                'hari',
                'waktu_mulai',
                'waktu_selesai',
            ]),
        ));
    }

    public function destroy(Request $request, Jadwal $jadwal): RedirectResponse
    {
        /** @var User $assistant */
        $assistant = $request->user();

        abort_unless(
            (int) $jadwal->asisten_id === (int) $assistant->getKey(),
            403,
            'Anda hanya dapat menghapus jadwal milik sendiri.',
        );

        if ($jadwal->sourceSwapRequests()->exists() || $jadwal->targetSwapRequests()->exists()) {
            return redirect()->route('assistant.jadwals.index')
                ->with('error', 'Jadwal tidak dapat dihapus karena masih memiliki permintaan atau riwayat pertukaran shift.');
        }

        $jadwal->delete();

        return redirect()->route('assistant.jadwals.index')
            ->with('status', 'Jadwal praktikum berhasil dihapus.');
    }
}
