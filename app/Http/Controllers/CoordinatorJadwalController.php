<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\Laboratorium;
use App\Models\Praktikum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CoordinatorJadwalController extends Controller
{
    /**
     * @var list<string>
     */
    private const WEEKDAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $praktikumId = $request->integer('praktikum_id');
        $laboratoriumId = $request->integer('laboratorium_id');
        $hari = $request->string('hari')->toString();
        $hari = in_array($hari, self::WEEKDAYS, true) ? $hari : '';

        $schedules = Jadwal::query()
            ->with(['praktikum', 'assistant', 'laboratorium'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

                $query->where(function (Builder $query) use ($like): void {
                    $query->where('kelas', 'like', $like)
                        ->orWhere('hari', 'like', $like)
                        ->orWhere('ruang', 'like', $like)
                        ->orWhereHas('praktikum', function (Builder $query) use ($like): void {
                            $query->where('nama_praktikum', 'like', $like)
                                ->orWhere('kode_mk', 'like', $like);
                        })
                        ->orWhereHas('assistant', function (Builder $query) use ($like): void {
                            $query->where('name', 'like', $like);
                        })
                        ->orWhereHas('laboratorium', function (Builder $query) use ($like): void {
                            $query->where('nama', 'like', $like);
                        });
                });
            })
            ->when($praktikumId > 0, function (Builder $query) use ($praktikumId): void {
                $query->where('praktikum_id', $praktikumId);
            })
            ->when($laboratoriumId > 0, function (Builder $query) use ($laboratoriumId): void {
                $query->where('laboratorium_id', $laboratoriumId);
            })
            ->when($hari !== '', function (Builder $query) use ($hari): void {
                $query->where('hari', $hari);
            })
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 ELSE 6 END")
            ->orderBy('waktu_mulai')
            ->orderBy('id')
            ->get();

        return view('coordinator.jadwals.index', [
            'schedules' => $schedules,
            'praktikums' => Praktikum::query()->orderBy('nama_praktikum')->get(),
            'laboratoriums' => Laboratorium::query()->orderBy('nama')->get(),
            'weekdays' => self::WEEKDAYS,
            'filters' => [
                'q' => $search,
                'praktikum_id' => $praktikumId > 0 ? $praktikumId : null,
                'laboratorium_id' => $laboratoriumId > 0 ? $laboratoriumId : null,
                'hari' => $hari,
            ],
        ]);
    }
}
