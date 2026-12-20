<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Laboratorium;
use App\Models\Praktikum;
use App\Models\User;
use App\Services\JadwalBookingService;
use Database\Seeders\LaboratoriumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class JadwalBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_laboratorium_seeder_is_idempotent(): void
    {
        $this->seed(LaboratoriumSeeder::class);
        $this->seed(LaboratoriumSeeder::class);

        $this->assertSame(4, Laboratorium::query()->count());
    }

    public function test_four_official_laboratories_are_available_and_related_to_schedules(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikum();
        $laboratorium = Laboratorium::query()->where('nama', 'Lab Pemrograman')->firstOrFail();

        $jadwal = app(JadwalBookingService::class)->create($assistant, [
            ...$this->schedulePayload($praktikum, $laboratorium),
            'kelas' => 'A',
        ]);

        $this->assertSame([
            'Lab Pemrograman',
            'Lab Citra',
            'Lab Sistem Cerdas',
            'Lab Multimedia',
        ], Laboratorium::query()->orderBy('id')->pluck('nama')->all());
        $this->assertTrue($jadwal->laboratorium->is($laboratorium));
        $this->assertTrue($laboratorium->jadwals->contains($jadwal));
        $this->assertSame('A', $jadwal->kelas);
    }

    public function test_overlapping_schedule_in_the_same_laboratory_is_rejected(): void
    {
        $existingAssistant = User::factory()->create(['role' => 'assistant']);
        $newAssistant = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikum();
        $laboratorium = Laboratorium::query()->where('nama', 'Lab Citra')->firstOrFail();
        $service = app(JadwalBookingService::class);
        $service->create($existingAssistant, $this->schedulePayload($praktikum, $laboratorium));

        try {
            $service->create($newAssistant, [
                ...$this->schedulePayload($praktikum, $laboratorium),
                'kelas' => 'B',
                'waktu_mulai' => '09:00',
                'waktu_selesai' => '11:00',
            ]);
            $this->fail('Expected a laboratory conflict validation exception.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Laboratorium sudah digunakan pada waktu tersebut.',
                $exception->errors()['laboratorium_id'][0],
            );
        }

        $this->assertSame(1, Jadwal::query()->count());
    }

    public function test_different_laboratories_can_be_used_at_the_same_time(): void
    {
        $firstAssistant = User::factory()->create(['role' => 'assistant']);
        $secondAssistant = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikum();
        $firstLaboratorium = Laboratorium::query()->where('nama', 'Lab Pemrograman')->firstOrFail();
        $secondLaboratorium = Laboratorium::query()->where('nama', 'Lab Multimedia')->firstOrFail();
        $service = app(JadwalBookingService::class);

        $firstSchedule = $service->create($firstAssistant, $this->schedulePayload($praktikum, $firstLaboratorium));
        $secondSchedule = $service->create($secondAssistant, [
            ...$this->schedulePayload($praktikum, $secondLaboratorium),
            'kelas' => 'B',
        ]);

        $this->assertModelExists($firstSchedule);
        $this->assertModelExists($secondSchedule);
        $this->assertSame(2, Jadwal::query()->count());
    }

    public function test_overlapping_schedule_for_the_same_assistant_is_rejected_across_laboratories(): void
    {
        $this->seed(LaboratoriumSeeder::class);
        $assistant = User::factory()->create(['role' => 'assistant']);
        $existingPraktikum = $this->createPraktikumWithCode('PRAK-100', null, '2027/2028');
        $praktikum = $this->createPraktikumWithCode('PRAK-101');
        $firstLaboratorium = Laboratorium::query()->where('nama', 'Lab Pemrograman')->firstOrFail();
        $secondLaboratorium = Laboratorium::query()->where('nama', 'Lab Citra')->firstOrFail();
        $service = app(JadwalBookingService::class);
        $service->create($assistant, $this->schedulePayload($existingPraktikum, $firstLaboratorium));

        try {
            $service->create($assistant, [
                ...$this->schedulePayload($praktikum, $secondLaboratorium),
                'waktu_mulai' => '09:00',
                'waktu_selesai' => '11:00',
            ]);
            $this->fail('Expected an assistant conflict validation exception.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Asisten sudah memiliki jadwal yang bertabrakan pada hari dan waktu tersebut.',
                $exception->errors()['hari'][0],
            );
        }

        $this->assertSame(1, Jadwal::query()->count());
    }

    public function test_same_assistant_cannot_take_another_schedule_in_the_same_academic_year(): void
    {
        $this->seed(LaboratoriumSeeder::class);
        $assistant = User::factory()->create(['role' => 'assistant']);
        $firstPraktikum = $this->createPraktikumWithCode('BASDA');
        $secondPraktikum = $this->createPraktikumWithCode('RPL');
        $firstLaboratorium = Laboratorium::query()->where('nama', 'Lab Pemrograman')->firstOrFail();
        $secondLaboratorium = Laboratorium::query()->where('nama', 'Lab Sistem Cerdas')->firstOrFail();
        $service = app(JadwalBookingService::class);
        $service->create($assistant, $this->schedulePayload($firstPraktikum, $firstLaboratorium));

        try {
            $service->create($assistant, [
                ...$this->schedulePayload($secondPraktikum, $secondLaboratorium),
                'waktu_mulai' => '10:00',
                'waktu_selesai' => '12:00',
            ]);
            $this->fail('Expected the academic-year restriction.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Anda sudah mengambil satu mata kuliah praktikum pada periode Ganjil tahun ajaran 2026/2027.',
                $exception->errors()['praktikum_id'][0],
            );
        }

        $this->assertSame(1, Jadwal::query()->count());
    }

    public function test_same_assistant_cannot_take_another_class_of_the_same_course(): void
    {
        $this->seed(LaboratoriumSeeder::class);
        $assistant = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikumWithCode('BASDA');
        $laboratorium = Laboratorium::query()->where('nama', 'Lab Pemrograman')->firstOrFail();
        $service = app(JadwalBookingService::class);
        $service->create($assistant, [
            ...$this->schedulePayload($praktikum, $laboratorium),
            'kelas' => 'B1',
        ]);

        try {
            $service->create($assistant, [
                ...$this->schedulePayload($praktikum, $laboratorium),
                'kelas' => 'A1',
                'waktu_mulai' => '10:00',
                'waktu_selesai' => '12:00',
            ]);
            $this->fail('Expected the academic-year restriction.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Anda sudah mengambil satu mata kuliah praktikum pada periode Ganjil tahun ajaran 2026/2027.',
                $exception->errors()['praktikum_id'][0],
            );
        }

        $this->assertSame(1, Jadwal::query()->count());
    }

    public function test_different_assistants_can_take_the_same_course_with_different_classes(): void
    {
        $this->seed(LaboratoriumSeeder::class);
        $firstAssistant = User::factory()->create(['role' => 'assistant']);
        $secondAssistant = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikumWithCode('BASDA');
        $laboratorium = Laboratorium::query()->where('nama', 'Lab Pemrograman')->firstOrFail();
        $service = app(JadwalBookingService::class);

        $firstSchedule = $service->create($firstAssistant, [
            ...$this->schedulePayload($praktikum, $laboratorium),
            'kelas' => 'B1',
        ]);
        $secondSchedule = $service->create($secondAssistant, [
            ...$this->schedulePayload($praktikum, $laboratorium),
            'kelas' => 'A1',
            'hari' => 'Selasa',
        ]);

        $this->assertModelExists($firstSchedule);
        $this->assertModelExists($secondSchedule);
        $this->assertSame(2, Jadwal::query()->count());
    }

    public function test_same_course_and_class_cannot_be_taken_by_different_assistants(): void
    {
        $this->seed(LaboratoriumSeeder::class);
        $firstAssistant = User::factory()->create(['role' => 'assistant']);
        $secondAssistant = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikumWithCode('BASDA');
        $laboratorium = Laboratorium::query()->where('nama', 'Lab Pemrograman')->firstOrFail();
        $service = app(JadwalBookingService::class);
        $service->create($firstAssistant, [
            ...$this->schedulePayload($praktikum, $laboratorium),
            'kelas' => 'B1',
        ]);

        try {
            $service->create($secondAssistant, [
                ...$this->schedulePayload($praktikum, $laboratorium),
                'kelas' => 'b1',
                'hari' => 'Rabu',
            ]);
            $this->fail('Expected the course and class restriction.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Mata kuliah BASDA kelas B1 sudah diambil oleh asisten lain pada tahun ajaran 2026/2027.',
                $exception->errors()['kelas'][0],
            );
        }

        $this->assertSame(1, Jadwal::query()->count());
    }

    public function test_same_assistant_can_take_a_schedule_in_a_different_academic_year(): void
    {
        $this->seed(LaboratoriumSeeder::class);
        $assistant = User::factory()->create(['role' => 'assistant']);
        $firstPraktikum = $this->createPraktikumWithCode('BASDA', null, '2026/2027');
        $secondPraktikum = $this->createPraktikumWithCode('RPL', null, '2027/2028');
        $firstLaboratorium = Laboratorium::query()->where('nama', 'Lab Pemrograman')->firstOrFail();
        $secondLaboratorium = Laboratorium::query()->where('nama', 'Lab Sistem Cerdas')->firstOrFail();
        $service = app(JadwalBookingService::class);
        $service->create($assistant, $this->schedulePayload($firstPraktikum, $firstLaboratorium));

        $secondSchedule = $service->create($assistant, [
            ...$this->schedulePayload($secondPraktikum, $secondLaboratorium),
            'hari' => 'Selasa',
        ]);

        $this->assertModelExists($secondSchedule);
        $this->assertSame(2, Jadwal::query()->count());
    }

    public function test_invalid_time_range_is_rejected_before_booking(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikum();
        $laboratorium = Laboratorium::query()->firstOrFail();

        $this->expectException(ValidationException::class);

        app(JadwalBookingService::class)->create($assistant, [
            ...$this->schedulePayload($praktikum, $laboratorium),
            'waktu_mulai' => '12:00',
            'waktu_selesai' => '10:00',
        ]);
    }

    public function test_weekly_schedule_is_saved_successfully_on_a_weekday(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikum();
        $laboratorium = Laboratorium::query()->where('nama', 'Lab Pemrograman')->firstOrFail();

        $jadwal = app(JadwalBookingService::class)->create($assistant, [
            ...$this->schedulePayload($praktikum, $laboratorium),
            'hari' => 'Jumat',
        ]);

        $this->assertModelExists($jadwal);
        $this->assertSame('Jumat', $jadwal->hari);
    }

    public function test_weekend_day_is_rejected_with_an_indonesian_message(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikum();
        $laboratorium = Laboratorium::query()->where('nama', 'Lab Pemrograman')->firstOrFail();

        try {
            app(JadwalBookingService::class)->create($assistant, [
                ...$this->schedulePayload($praktikum, $laboratorium),
                'hari' => 'Sabtu',
            ]);
            $this->fail('Expected weekend days to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Hari mengajar hanya dapat dipilih dari Senin sampai Jumat.',
                $exception->errors()['hari'][0],
            );
        }

        $this->assertDatabaseCount('jadwals', 0);
    }

    public function test_non_ganjil_praktikum_cannot_be_booked(): void
    {
        $this->seed(LaboratoriumSeeder::class);
        $assistant = User::factory()->create(['role' => 'assistant']);
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $praktikum = Praktikum::create([
            'kode_mk' => 'GENAP-101',
            'nama_praktikum' => 'Praktikum Periode Lain',
            'semester' => 3,
            'periode_akademik' => 'Genap',
            'tahun_ajaran' => '2026/2027',
            'koordinator_id' => $coordinator->id,
        ]);
        $laboratorium = Laboratorium::query()->where('nama', 'Lab Pemrograman')->firstOrFail();

        try {
            app(JadwalBookingService::class)->create($assistant, $this->schedulePayload($praktikum, $laboratorium));
            $this->fail('Expected non-Ganjil practicals to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Pengambilan jadwal hanya tersedia untuk periode Ganjil.',
                $exception->errors()['praktikum_id'][0],
            );
        }

        $this->assertDatabaseCount('jadwals', 0);
    }

    public function test_equal_start_and_finish_times_use_the_correct_validation_message(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikum();
        $laboratorium = Laboratorium::query()->firstOrFail();

        try {
            app(JadwalBookingService::class)->create($assistant, [
                ...$this->schedulePayload($praktikum, $laboratorium),
                'waktu_mulai' => '08:00',
                'waktu_selesai' => '08:00',
            ]);
            $this->fail('Expected equal booking times to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Waktu selesai harus lebih besar daripada waktu mulai.',
                $exception->errors()['waktu_selesai'][0],
            );
        }
    }

    public function test_finish_time_before_start_time_uses_the_correct_validation_message(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikum();
        $laboratorium = Laboratorium::query()->firstOrFail();

        try {
            app(JadwalBookingService::class)->create($assistant, [
                ...$this->schedulePayload($praktikum, $laboratorium),
                'waktu_mulai' => '10:00',
                'waktu_selesai' => '08:00',
            ]);
            $this->fail('Expected an earlier finish time to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Waktu selesai harus lebih besar daripada waktu mulai.',
                $exception->errors()['waktu_selesai'][0],
            );
        }
    }

    public function test_configured_course_and_class_laboratory_mappings_are_allowed(): void
    {
        $mappings = [
            ['kode_mk' => 'Kompro', 'kelas' => 'A', 'laboratorium' => 'Lab Pemrograman'],
            ['kode_mk' => 'BASDA', 'kelas' => 'A', 'laboratorium' => 'Lab Pemrograman'],
            ['kode_mk' => 'PBKK', 'kelas' => 'A1', 'laboratorium' => 'Lab Pemrograman'],
            ['kode_mk' => 'PBKK', 'kelas' => 'B1', 'laboratorium' => 'Lab Pemrograman'],
            ['kode_mk' => 'PBKK', 'kelas' => 'A2', 'laboratorium' => 'Lab Citra'],
            ['kode_mk' => 'PBKK', 'kelas' => 'B2', 'laboratorium' => 'Lab Sistem Cerdas'],
            ['kode_mk' => 'ALIN', 'kelas' => 'A', 'laboratorium' => 'Lab Citra'],
            ['kode_mk' => 'PSM', 'kelas' => 'A', 'laboratorium' => 'Lab Citra'],
            ['kode_mk' => 'RPL', 'kelas' => 'A', 'laboratorium' => 'Lab Sistem Cerdas'],
            ['kode_mk' => 'SO', 'kelas' => 'A', 'laboratorium' => 'Lab Sistem Cerdas'],
        ];

        $this->seed(LaboratoriumSeeder::class);
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $service = app(JadwalBookingService::class);
        $praktikums = [];
        $weekdays = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

        foreach ($mappings as $index => $mapping) {
            $praktikum = $praktikums[$mapping['kode_mk']] ??= $this->createPraktikumWithCode($mapping['kode_mk'], $coordinator);
            $laboratorium = Laboratorium::query()->where('nama', $mapping['laboratorium'])->firstOrFail();

            $jadwal = $service->create(User::factory()->create(['role' => 'assistant']), [
                ...$this->schedulePayload($praktikum, $laboratorium),
                'kelas' => $mapping['kelas'],
                'hari' => $weekdays[$index],
            ]);

            $this->assertSame($laboratorium->id, $jadwal->laboratorium_id);
        }
    }

    public function test_unapproved_course_class_laboratory_combination_is_rejected(): void
    {
        $this->seed(LaboratoriumSeeder::class);
        $praktikum = $this->createPraktikumWithCode('PBKK');
        $laboratorium = Laboratorium::query()->where('nama', 'Lab Citra')->firstOrFail();

        try {
            app(JadwalBookingService::class)->create(User::factory()->create(['role' => 'assistant']), [
                ...$this->schedulePayload($praktikum, $laboratorium),
                'kelas' => 'A1',
            ]);
            $this->fail('Expected an invalid course, class, and laboratory combination.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Laboratorium tidak sesuai dengan mata kuliah dan kelas yang dipilih.',
                $exception->errors()['laboratorium_id'][0],
            );
        }

        $this->assertSame(0, Jadwal::query()->count());
    }

    private function createPraktikum(): Praktikum
    {
        $this->seed(LaboratoriumSeeder::class);
        $coordinator = User::factory()->create(['role' => 'coordinator']);

        return $this->createPraktikumWithCode('PRAK-101', $coordinator);
    }

    private function createPraktikumWithCode(
        string $kodeMk,
        ?User $coordinator = null,
        string $tahunAjaran = '2026/2027',
    ): Praktikum {
        $coordinator ??= User::factory()->create(['role' => 'coordinator']);

        return Praktikum::create([
            'kode_mk' => $kodeMk,
            'nama_praktikum' => 'Praktikum Pengujian Jadwal',
            'semester' => 3,
            'periode_akademik' => 'Ganjil',
            'tahun_ajaran' => $tahunAjaran,
            'koordinator_id' => $coordinator->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function schedulePayload(Praktikum $praktikum, Laboratorium $laboratorium): array
    {
        return [
            'praktikum_id' => $praktikum->id,
            'laboratorium_id' => $laboratorium->id,
            'kelas' => 'A',
            'hari' => 'Senin',
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '10:00',
        ];
    }
}
