<?php

namespace App\Services;

use App\Models\Jadwal;
use App\Models\Laboratorium;
use App\Models\Praktikum;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator as ValidationValidator;

class JadwalBookingService
{
    private const WEEKDAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

    /**
     * @return Collection<int, Laboratorium>
     */
    public function laboratoriumsFor(?Praktikum $praktikum, ?string $kelas): Collection
    {
        $laboratoriumNames = $this->allowedLaboratoriumNames($praktikum, $kelas);

        return Laboratorium::query()
            ->when(
                $laboratoriumNames !== null,
                fn (Builder $query): Builder => $query->whereIn('nama', $laboratoriumNames),
            )
            ->orderBy('nama')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, bool|string>
     */
    public function checkAvailability(User $assistant, array $attributes): array
    {
        if ($assistant->role !== 'assistant') {
            throw new AuthorizationException('Hanya Asisten Praktikum yang dapat mengambil jadwal.');
        }

        $validated = $this->validateBookingAttributes($attributes);
        $validated['kelas'] = $this->normalizeClass($validated['kelas']);
        $this->ensureLaboratoriumIsAllowed($validated);
        $praktikum = Praktikum::query()->find($validated['praktikum_id']);
        $this->ensureGanjilPraktikum($praktikum);
        $assistantHasSchedule = $praktikum !== null
            && $this->assistantHasScheduleInAcademicPeriod($assistant, $praktikum);
        $courseClassIsTaken = $praktikum !== null
            && $this->courseClassIsTaken($praktikum, $validated['kelas']);
        $laboratoriumIsBusy = $this->hasOverlappingSchedule(
            'laboratorium_id',
            $validated['laboratorium_id'],
            $validated['hari'],
            $validated['waktu_mulai'],
            $validated['waktu_selesai'],
        );
        $assistantIsBusy = $this->hasOverlappingSchedule(
            'asisten_id',
            $assistant->getKey(),
            $validated['hari'],
            $validated['waktu_mulai'],
            $validated['waktu_selesai'],
        );

        return [
            'available' => ! $assistantHasSchedule && ! $courseClassIsTaken
                && ! $laboratoriumIsBusy && ! $assistantIsBusy,
            'laboratorium_available' => ! $laboratoriumIsBusy,
            'assistant_available' => ! $assistantIsBusy,
            'academic_year_available' => ! $assistantHasSchedule,
            'course_class_available' => ! $courseClassIsTaken,
            'message' => match (true) {
                $assistantHasSchedule => $this->academicPeriodRestrictionMessage($praktikum),
                $courseClassIsTaken => $this->courseClassRestrictionMessage($praktikum, $validated['kelas']),
                $laboratoriumIsBusy => 'Laboratorium sudah digunakan pada waktu tersebut.',
                $assistantIsBusy => 'Anda sudah memiliki jadwal yang bertabrakan.',
                default => 'Slot tersedia untuk diambil.',
            },
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $assistant, array $attributes): Jadwal
    {
        if ($assistant->role !== 'assistant') {
            throw new AuthorizationException('Hanya Asisten Praktikum yang dapat mengambil jadwal.');
        }

        $validated = $this->validateBookingAttributes($attributes);
        $validated['kelas'] = $this->normalizeClass($validated['kelas']);
        $this->ensureLaboratoriumIsAllowed($validated);

        return DB::transaction(function () use ($assistant, $validated): Jadwal {
            $lockedAssistant = User::query()
                ->whereKey($assistant->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedAssistant === null) {
                throw ValidationException::withMessages([
                    'asisten_id' => 'Asisten tidak ditemukan.',
                ]);
            }

            $praktikum = Praktikum::query()
                ->whereKey($validated['praktikum_id'])
                ->lockForUpdate()
                ->first();

            if ($praktikum === null) {
                throw ValidationException::withMessages([
                    'praktikum_id' => 'Mata kuliah tidak tersedia.',
                ]);
            }

            $this->ensureGanjilPraktikum($praktikum);

            if ($this->assistantHasScheduleInAcademicPeriod($lockedAssistant, $praktikum)) {
                throw ValidationException::withMessages([
                    'praktikum_id' => $this->academicPeriodRestrictionMessage($praktikum),
                ]);
            }

            if ($this->courseClassIsTaken($praktikum, $validated['kelas'])) {
                throw ValidationException::withMessages([
                    'kelas' => $this->courseClassRestrictionMessage($praktikum, $validated['kelas']),
                ]);
            }

            $laboratorium = Laboratorium::query()
                ->whereKey($validated['laboratorium_id'])
                ->lockForUpdate()
                ->first();

            if ($laboratorium === null) {
                throw ValidationException::withMessages([
                    'laboratorium_id' => 'Laboratorium tidak ditemukan.',
                ]);
            }

            if ($this->hasOverlappingSchedule(
                'laboratorium_id',
                $validated['laboratorium_id'],
                $validated['hari'],
                $validated['waktu_mulai'],
                $validated['waktu_selesai'],
            )) {
                throw ValidationException::withMessages([
                    'laboratorium_id' => 'Laboratorium sudah digunakan pada waktu tersebut.',
                ]);
            }

            if ($this->hasOverlappingSchedule(
                'asisten_id',
                $lockedAssistant->getKey(),
                $validated['hari'],
                $validated['waktu_mulai'],
                $validated['waktu_selesai'],
            )) {
                throw ValidationException::withMessages([
                    'hari' => 'Asisten sudah memiliki jadwal yang bertabrakan pada hari dan waktu tersebut.',
                ]);
            }

            return Jadwal::create([
                ...$validated,
                'asisten_id' => $lockedAssistant->getKey(),
                'ruang' => $laboratorium->nama,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function validateBookingAttributes(array $attributes): array
    {
        $validator = Validator::make($attributes, [
            'praktikum_id' => ['required', 'integer', 'exists:praktikums,id'],
            'laboratorium_id' => ['required', 'integer', 'exists:laboratoriums,id'],
            'kelas' => ['required', 'string', 'max:100'],
            'hari' => ['required', 'string', Rule::in(self::WEEKDAYS)],
            'waktu_mulai' => ['required', 'date_format:H:i'],
            'waktu_selesai' => ['required', 'date_format:H:i'],
        ], [
            'praktikum_id.required' => 'Mata kuliah wajib dipilih.',
            'praktikum_id.exists' => 'Mata kuliah tidak tersedia.',
            'laboratorium_id.required' => 'Laboratorium wajib dipilih.',
            'laboratorium_id.exists' => 'Laboratorium tidak tersedia.',
            'kelas.required' => 'Kelas wajib diisi.',
            'kelas.max' => 'Kelas maksimal 100 karakter.',
            'hari.required' => 'Hari mengajar wajib dipilih.',
            'hari.in' => 'Hari mengajar hanya dapat dipilih dari Senin sampai Jumat.',
            'waktu_mulai.required' => 'Waktu mulai wajib diisi.',
            'waktu_mulai.date_format' => 'Waktu mulai harus menggunakan format HH:MM.',
            'waktu_selesai.required' => 'Waktu selesai wajib diisi.',
            'waktu_selesai.date_format' => 'Waktu selesai harus menggunakan format HH:MM.',
        ]);

        $validator->after(function (ValidationValidator $validator) use ($attributes): void {
            if ($validator->errors()->hasAny(['hari', 'waktu_mulai', 'waktu_selesai'])) {
                return;
            }

            $waktuMulai = CarbonImmutable::createFromFormat('H:i', (string) $attributes['waktu_mulai']);
            $waktuSelesai = CarbonImmutable::createFromFormat('H:i', (string) $attributes['waktu_selesai']);

            if ($waktuSelesai->lessThanOrEqualTo($waktuMulai)) {
                $validator->errors()->add('waktu_selesai', 'Waktu selesai harus lebih besar daripada waktu mulai.');
            }
        });

        return $validator->validate();
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function ensureLaboratoriumIsAllowed(array $validated): void
    {
        $praktikum = Praktikum::query()->find($validated['praktikum_id']);
        $allowedLaboratoriums = $this->laboratoriumsFor($praktikum, $validated['kelas']);

        if ($allowedLaboratoriums->contains('id', $validated['laboratorium_id'])) {
            return;
        }

        throw ValidationException::withMessages([
            'laboratorium_id' => 'Laboratorium tidak sesuai dengan mata kuliah dan kelas yang dipilih.',
        ]);
    }

    private function ensureGanjilPraktikum(?Praktikum $praktikum): void
    {
        if ($praktikum?->periode_akademik === 'Ganjil') {
            return;
        }

        throw ValidationException::withMessages([
            'praktikum_id' => 'Pengambilan jadwal hanya tersedia untuk periode Ganjil.',
        ]);
    }

    private function normalizeClass(string $kelas): string
    {
        return strtoupper(trim($kelas));
    }

    private function assistantHasScheduleInAcademicPeriod(User $assistant, Praktikum $praktikum): bool
    {
        return Jadwal::query()
            ->where('asisten_id', $assistant->getKey())
            ->whereHas('praktikum', function (Builder $query) use ($praktikum): void {
                $query->where('periode_akademik', 'Ganjil')
                    ->where('tahun_ajaran', $praktikum->tahun_ajaran);
            })
            ->exists();
    }

    private function courseClassIsTaken(Praktikum $praktikum, string $kelas): bool
    {
        return Jadwal::query()
            ->whereRaw('UPPER(TRIM(kelas)) = ?', [$kelas])
            ->whereHas('praktikum', function (Builder $query) use ($praktikum): void {
                $query->where('kode_mk', $praktikum->kode_mk)
                    ->where('periode_akademik', 'Ganjil')
                    ->where('tahun_ajaran', $praktikum->tahun_ajaran);
            })
            ->exists();
    }

    private function academicPeriodRestrictionMessage(Praktikum $praktikum): string
    {
        return "Anda sudah mengambil satu mata kuliah praktikum pada periode Ganjil tahun ajaran {$praktikum->tahun_ajaran}.";
    }

    private function courseClassRestrictionMessage(Praktikum $praktikum, string $kelas): string
    {
        return "Mata kuliah {$praktikum->kode_mk} kelas {$kelas} sudah diambil oleh asisten lain pada tahun ajaran {$praktikum->tahun_ajaran}.";
    }

    /**
     * @return list<string>|null
     */
    private function allowedLaboratoriumNames(?Praktikum $praktikum, ?string $kelas): ?array
    {
        if ($praktikum === null) {
            return [];
        }

        return match (strtoupper($praktikum->kode_mk)) {
            'KOMPRO', 'BASDA' => ['Lab Pemrograman'],
            'ALIN', 'PSM' => ['Lab Citra'],
            'RPL', 'SO' => ['Lab Sistem Cerdas'],
            'PBKK' => match (strtoupper(str_replace(' ', '', (string) $kelas))) {
                'A1', 'B1' => ['Lab Pemrograman'],
                'A2' => ['Lab Citra'],
                'B2' => ['Lab Sistem Cerdas'],
                default => [],
            },
            default => null,
        };
    }

    private function hasOverlappingSchedule(
        string $column,
        int $value,
        string $hari,
        string $waktuMulai,
        string $waktuSelesai,
    ): bool {
        return Jadwal::query()
            ->where($column, $value)
            ->where('hari', $hari)
            ->where(function (Builder $query) use ($waktuMulai, $waktuSelesai): void {
                $query->where('waktu_mulai', '<', $waktuSelesai)
                    ->where('waktu_selesai', '>', $waktuMulai);
            })
            ->exists();
    }
}
