<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\Laboratorium;
use App\Models\PermintaanTukar;
use App\Models\Praktikum;
use App\Models\User;
use Illuminate\View\View;

class CoordinatorDashboardController extends Controller
{
    public function __invoke(): View
    {
        $upcomingSchedules = Jadwal::query()
            ->with('praktikum')
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 ELSE 6 END")
            ->orderBy('waktu_mulai')
            ->limit(5)
            ->get();

        $latestSwapRequests = PermintaanTukar::query()
            ->with(['requester', 'receiver', 'sourceSchedule.praktikum', 'targetSchedule.praktikum'])
            ->latest('tanggal_pengajuan')
            ->limit(5)
            ->get();

        $allSchedules = Jadwal::query()
            ->with(['praktikum', 'assistant', 'laboratorium'])
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 ELSE 6 END")
            ->orderBy('waktu_mulai')
            ->get();

        return view('dashboards.coordinator', [
            'praktikumCount' => Praktikum::query()->count(),
            'laboratoriumCount' => Laboratorium::query()->count(),
            'assistantCount' => User::query()->where('role', 'assistant')->count(),
            'activeScheduleCount' => Jadwal::query()
                ->count(),
            'pendingSwapRequestCount' => PermintaanTukar::query()
                ->where('status', 'pending_coordinator')
                ->count(),
            'latestSwapRequests' => $latestSwapRequests,
            'upcomingSchedules' => $upcomingSchedules,
            'allSchedules' => $allSchedules,
        ]);
    }
}
