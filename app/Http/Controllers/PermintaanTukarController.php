<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\PermintaanTukar;
use App\Models\User;
use App\Services\PermintaanTukarService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PermintaanTukarController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $assistant */
        $assistant = $request->user();

        $mySchedules = $assistant->jadwalsAsAssistant()
            ->with(['praktikum', 'laboratorium'])
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 ELSE 6 END")
            ->orderBy('waktu_mulai')
            ->get();

        $targetSchedules = Jadwal::query()
            ->where('asisten_id', '!=', $assistant->getKey())
            ->whereHas('assistant', function (Builder $query): void {
                $query->where('role', 'assistant');
            })
            ->with(['assistant', 'praktikum', 'laboratorium'])
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 ELSE 6 END")
            ->orderBy('waktu_mulai')
            ->get();

        $receivedRequests = $assistant->receivedSwapRequests()
            ->with([
                'requester',
                'sourceSchedule.praktikum',
                'sourceSchedule.laboratorium',
                'targetSchedule.praktikum',
                'targetSchedule.laboratorium',
            ])
            ->latest('tanggal_pengajuan')
            ->latest('id')
            ->get();

        $submittedRequests = $assistant->submittedSwapRequests()
            ->with([
                'receiver',
                'sourceSchedule.praktikum',
                'sourceSchedule.laboratorium',
                'targetSchedule.praktikum',
                'targetSchedule.laboratorium',
            ])
            ->latest('tanggal_pengajuan')
            ->latest('id')
            ->get();

        return view('permintaan-tukar.index', [
            'mySchedules' => $mySchedules,
            'targetSchedules' => $targetSchedules,
            'receivedRequests' => $receivedRequests,
            'submittedRequests' => $submittedRequests,
        ]);
    }

    public function store(Request $request, PermintaanTukarService $service): RedirectResponse
    {
        /** @var User $assistant */
        $assistant = $request->user();

        $service->create($assistant, $request->only([
            'jadwal_asal_id',
            'jadwal_tujuan_id',
            'alasan',
        ]));

        return redirect()
            ->route('assistant.swap-requests.index')
            ->with('status', 'Permintaan pertukaran shift berhasil diajukan.');
    }

    public function approve(
        Request $request,
        PermintaanTukar $permintaanTukar,
        PermintaanTukarService $service,
    ): RedirectResponse {
        /** @var User $assistant */
        $assistant = $request->user();

        $service->approveByReceiver($assistant, $permintaanTukar);

        return redirect()
            ->route('assistant.swap-requests.index')
            ->with('status', 'Permintaan pertukaran shift disetujui dan diteruskan ke koordinator.');
    }

    public function reject(
        Request $request,
        PermintaanTukar $permintaanTukar,
        PermintaanTukarService $service,
    ): RedirectResponse {
        /** @var User $assistant */
        $assistant = $request->user();

        $service->rejectByReceiver($assistant, $permintaanTukar);

        return redirect()
            ->route('assistant.swap-requests.index')
            ->with('status', 'Permintaan pertukaran shift ditolak.');
    }

    public function cancel(
        Request $request,
        PermintaanTukar $permintaanTukar,
        PermintaanTukarService $service,
    ): RedirectResponse {
        /** @var User $assistant */
        $assistant = $request->user();

        $service->cancel($assistant, $permintaanTukar);

        return redirect()
            ->route('assistant.swap-requests.index')
            ->with('status', 'Permintaan pertukaran shift dibatalkan.');
    }
}
