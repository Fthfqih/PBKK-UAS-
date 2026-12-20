<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;

class AssistantDashboardController extends Controller
{
    public function __invoke(): View
    {
        /** @var User $assistant */
        $assistant = auth()->user();

        $mySchedules = $assistant->jadwalsAsAssistant()
            ->with('praktikum')
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 ELSE 6 END")
            ->orderBy('waktu_mulai')
            ->limit(5)
            ->get();

        $submittedSwapRequests = $assistant->submittedSwapRequests()
            ->with(['receiver', 'sourceSchedule.praktikum', 'targetSchedule.praktikum'])
            ->latest('tanggal_pengajuan')
            ->limit(5)
            ->get();

        $receivedSwapRequests = $assistant->receivedSwapRequests()
            ->with(['requester', 'sourceSchedule.praktikum', 'targetSchedule.praktikum'])
            ->latest('tanggal_pengajuan')
            ->limit(5)
            ->get();

        return view('dashboards.assistant', [
            'myScheduleCount' => $assistant->jadwalsAsAssistant()->count(),
            'submittedSwapRequestCount' => $assistant->submittedSwapRequests()->count(),
            'receivedSwapRequestCount' => $assistant->receivedSwapRequests()->count(),
            'mySchedules' => $mySchedules,
            'submittedSwapRequests' => $submittedSwapRequests,
            'receivedSwapRequests' => $receivedSwapRequests,
        ]);
    }
}
