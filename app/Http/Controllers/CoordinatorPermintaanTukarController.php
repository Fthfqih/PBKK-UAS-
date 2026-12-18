<?php

namespace App\Http\Controllers;

use App\Http\Requests\PermintaanTukarDecisionRequest;
use App\Models\PermintaanTukar;
use App\Models\User;
use App\Services\PermintaanTukarService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CoordinatorPermintaanTukarController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $status = $request->string('status')->toString();
        $status = in_array($status, PermintaanTukar::statuses(), true) ? $status : '';

        $swapRequests = PermintaanTukar::query()
            ->with([
                'requester',
                'receiver',
                'sourceSchedule.praktikum',
                'sourceSchedule.laboratorium',
                'targetSchedule.praktikum',
                'targetSchedule.laboratorium',
            ])
            ->when($status !== '', function (Builder $query) use ($status): void {
                $query->where('status', $status);
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

                $query->where(function (Builder $query) use ($like): void {
                    $query->whereHas('requester', function (Builder $query) use ($like): void {
                        $query->where('name', 'like', $like);
                    })->orWhereHas('receiver', function (Builder $query) use ($like): void {
                        $query->where('name', 'like', $like);
                    });
                });
            })
            ->latest('tanggal_pengajuan')
            ->latest('id')
            ->get();

        $statusCounts = PermintaanTukar::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('coordinator.permintaan-tukar.index', [
            'swapRequests' => $swapRequests,
            'statusCounts' => $statusCounts,
            'statuses' => PermintaanTukar::statuses(),
            'filters' => [
                'q' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function show(PermintaanTukar $permintaanTukar): View
    {
        $permintaanTukar->load([
            'requester',
            'receiver',
            'coordinator',
            'sourceSchedule.praktikum',
            'sourceSchedule.assistant',
            'sourceSchedule.laboratorium',
            'targetSchedule.praktikum',
            'targetSchedule.assistant',
            'targetSchedule.laboratorium',
        ]);

        return view('coordinator.permintaan-tukar.show', [
            'swapRequest' => $permintaanTukar,
        ]);
    }

    public function decide(
        PermintaanTukarDecisionRequest $request,
        PermintaanTukar $permintaanTukar,
        PermintaanTukarService $service,
    ): RedirectResponse {
        /** @var User $coordinator */
        $coordinator = $request->user();

        $validated = $request->validated();

        $updatedRequest = $service->decideByCoordinator(
            $coordinator,
            $permintaanTukar,
            $validated['decision'],
            $validated['catatan_koordinator'] ?? null,
        );

        $message = $updatedRequest->status === PermintaanTukar::STATUS_APPROVED
            ? 'Permintaan pertukaran shift disetujui. Jadwal asisten telah diperbarui.'
            : 'Permintaan pertukaran shift ditolak.';

        return redirect()
            ->route('coordinator.swap-requests.show', $updatedRequest)
            ->with('status', $message);
    }
}
