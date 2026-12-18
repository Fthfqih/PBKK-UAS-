<?php

namespace Tests\Feature;

use App\Models\Laboratorium;
use App\Models\PermintaanTukar;
use App\Models\Praktikum;
use App\Models\User;
use App\Services\JadwalBookingService;
use Database\Seeders\LaboratoriumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JadwalControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_assistant_can_view_available_praktikums_and_booking_form(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $praktikum = $this->createPraktikum($coordinator);
        $this->seed(LaboratoriumSeeder::class);

        $response = $this->actingAs($assistant)->get(route('assistant.jadwals.create'));

        $response->assertOk()
            ->assertViewIs('jadwals.create')
            ->assertSee($praktikum->nama_praktikum)
            ->assertSee('Lab Pemrograman')
            ->assertSee('Pilih hari');
    }

    public function test_assistant_can_book_a_schedule_and_see_it_on_my_schedules_page(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $praktikum = $this->createPraktikum($coordinator);
        $this->seed(LaboratoriumSeeder::class);
        $laboratorium = Laboratorium::query()->where('nama', 'Lab Pemrograman')->firstOrFail();

        $response = $this->actingAs($assistant)->post(route('assistant.jadwals.store'), [
            ...$this->bookingPayload($praktikum, $laboratorium),
            'kelas' => 'B',
        ]);

        $response->assertRedirect(route('assistant.jadwals.index'))
            ->assertSessionHas('status', 'Jadwal praktikum berhasil diambil.');
        $this->assertDatabaseHas('jadwals', [
            'praktikum_id' => $praktikum->id,
            'asisten_id' => $assistant->id,
            'laboratorium_id' => $laboratorium->id,
            'kelas' => 'B',
        ]);

        $this->actingAs($assistant)
            ->get(route('assistant.jadwals.index'))
            ->assertOk()
            ->assertViewIs('jadwals.index')
            ->assertSee($praktikum->nama_praktikum)
            ->assertSee('Lab Pemrograman')
            ->assertSee('Kelas B')
            ->assertSee('Senin')
            ->assertSee('Hapus');
    }

    public function test_assistant_can_delete_owned_schedule(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $praktikum = $this->createPraktikum($coordinator);
        $this->seed(LaboratoriumSeeder::class);
        $laboratorium = Laboratorium::query()->where('nama', 'Lab Pemrograman')->firstOrFail();
        $jadwal = app(JadwalBookingService::class)->create(
            $assistant,
            $this->bookingPayload($praktikum, $laboratorium),
        );

        $response = $this->actingAs($assistant)->delete(route('assistant.jadwals.destroy', $jadwal));

        $response->assertRedirect(route('assistant.jadwals.index'))
            ->assertSessionHas('status', 'Jadwal praktikum berhasil dihapus.');
        $this->assertDatabaseMissing('jadwals', ['id' => $jadwal->id]);
        $this->actingAs($assistant)
            ->get(route('assistant.jadwals.index'))
            ->assertOk()
            ->assertDontSee($praktikum->nama_praktikum);
    }

    public function test_assistant_cannot_delete_another_assistants_schedule(): void
    {
        $owner = User::factory()->create(['role' => 'assistant']);
        $otherAssistant = User::factory()->create(['role' => 'assistant']);
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $praktikum = $this->createPraktikum($coordinator);
        $this->seed(LaboratoriumSeeder::class);
        $laboratorium = Laboratorium::query()->where('nama', 'Lab Pemrograman')->firstOrFail();
        $jadwal = app(JadwalBookingService::class)->create(
            $owner,
            $this->bookingPayload($praktikum, $laboratorium),
        );

        $this->actingAs($otherAssistant)
            ->delete(route('assistant.jadwals.destroy', $jadwal))
            ->assertForbidden();

        $this->assertModelExists($jadwal);
    }

    public function test_schedule_with_swap_history_cannot_be_deleted(): void
    {
        $owner = User::factory()->create(['role' => 'assistant']);
        $receiver = User::factory()->create(['role' => 'assistant']);
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $praktikum = $this->createPraktikum($coordinator);
        $this->seed(LaboratoriumSeeder::class);
        $laboratorium = Laboratorium::query()->where('nama', 'Lab Pemrograman')->firstOrFail();
        $service = app(JadwalBookingService::class);
        $source = $service->create($owner, $this->bookingPayload($praktikum, $laboratorium));
        $target = $service->create($receiver, [
            ...$this->bookingPayload($praktikum, $laboratorium),
            'kelas' => 'B',
            'hari' => 'Selasa',
        ]);
        $swapRequest = PermintaanTukar::create([
            'pengaju_id' => $owner->id,
            'penerima_id' => $receiver->id,
            'koordinator_id' => $coordinator->id,
            'jadwal_asal_id' => $source->id,
            'jadwal_tujuan_id' => $target->id,
            'status' => 'pending_receiver',
            'alasan' => 'Pertukaran jadwal untuk pengujian.',
        ]);

        $response = $this->actingAs($owner)->delete(route('assistant.jadwals.destroy', $source));

        $response->assertRedirect(route('assistant.jadwals.index'))
            ->assertSessionHas('error', 'Jadwal tidak dapat dihapus karena masih memiliki permintaan atau riwayat pertukaran shift.');
        $this->assertModelExists($source);
        $this->assertModelExists($swapRequest);

        $this->actingAs($receiver)
            ->delete(route('assistant.jadwals.destroy', $target))
            ->assertRedirect(route('assistant.jadwals.index'))
            ->assertSessionHas('error', 'Jadwal tidak dapat dihapus karena masih memiliki permintaan atau riwayat pertukaran shift.');
        $this->assertModelExists($target);
    }

    public function test_deleted_schedule_frees_the_slot_for_another_assistant(): void
    {
        $owner = User::factory()->create(['role' => 'assistant']);
        $otherAssistant = User::factory()->create(['role' => 'assistant']);
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $praktikum = $this->createPraktikum($coordinator);
        $this->seed(LaboratoriumSeeder::class);
        $laboratorium = Laboratorium::query()->where('nama', 'Lab Pemrograman')->firstOrFail();
        $service = app(JadwalBookingService::class);
        $jadwal = $service->create($owner, $this->bookingPayload($praktikum, $laboratorium));

        $this->actingAs($owner)->delete(route('assistant.jadwals.destroy', $jadwal));
        $replacement = $service->create($otherAssistant, $this->bookingPayload($praktikum, $laboratorium));

        $this->assertModelExists($replacement);
        $this->assertDatabaseCount('jadwals', 1);
    }

    public function test_non_assistant_cannot_open_or_submit_a_booking(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $praktikum = $this->createPraktikum($coordinator);
        $this->seed(LaboratoriumSeeder::class);
        $laboratorium = Laboratorium::query()->firstOrFail();

        $this->actingAs($coordinator)
            ->get(route('assistant.jadwals.create'))
            ->assertForbidden();

        $this->actingAs($coordinator)
            ->post(route('assistant.jadwals.store'), $this->bookingPayload($praktikum, $laboratorium))
            ->assertForbidden();

        $this->assertDatabaseCount('jadwals', 0);
    }

    public function test_booking_form_reports_a_laboratory_conflict_without_creating_a_second_schedule(): void
    {
        $firstAssistant = User::factory()->create(['role' => 'assistant']);
        $secondAssistant = User::factory()->create(['role' => 'assistant']);
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $praktikum = $this->createPraktikum($coordinator);
        $this->seed(LaboratoriumSeeder::class);
        $laboratorium = Laboratorium::query()->where('nama', 'Lab Citra')->firstOrFail();
        $service = app(JadwalBookingService::class);
        $service->create($firstAssistant, $this->bookingPayload($praktikum, $laboratorium));

        $response = $this->actingAs($secondAssistant)
            ->from(route('assistant.jadwals.create'))
            ->post(route('assistant.jadwals.store'), [
                ...$this->bookingPayload($praktikum, $laboratorium),
                'kelas' => 'B',
                'waktu_mulai' => '09:00',
                'waktu_selesai' => '11:00',
            ]);

        $response->assertRedirect(route('assistant.jadwals.create'))
            ->assertSessionHasErrors([
                'laboratorium_id' => 'Laboratorium sudah digunakan pada waktu tersebut.',
            ]);
        $this->assertDatabaseCount('jadwals', 1);
    }

    public function test_booking_form_reports_equal_times_with_the_correct_message(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $praktikum = $this->createPraktikum($coordinator);
        $this->seed(LaboratoriumSeeder::class);
        $laboratorium = Laboratorium::query()->firstOrFail();

        $response = $this->actingAs($assistant)
            ->from(route('assistant.jadwals.create'))
            ->post(route('assistant.jadwals.store'), [
                ...$this->bookingPayload($praktikum, $laboratorium),
                'waktu_mulai' => '08:00',
                'waktu_selesai' => '08:00',
            ]);

        $response->assertRedirect(route('assistant.jadwals.create'))
            ->assertSessionHasErrors([
                'waktu_selesai' => 'Waktu selesai harus lebih besar daripada waktu mulai.',
            ]);
        $this->assertDatabaseCount('jadwals', 0);
    }

    public function test_booking_form_rejects_weekend_dates_on_the_server(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $praktikum = $this->createPraktikum($coordinator);
        $this->seed(LaboratoriumSeeder::class);
        $laboratorium = Laboratorium::query()->where('nama', 'Lab Pemrograman')->firstOrFail();

        $response = $this->actingAs($assistant)
            ->from(route('assistant.jadwals.create'))
            ->post(route('assistant.jadwals.store'), [
                ...$this->bookingPayload($praktikum, $laboratorium),
                'hari' => 'Sabtu',
            ]);

        $response->assertRedirect(route('assistant.jadwals.create'))
            ->assertSessionHasErrors([
                'hari' => 'Hari mengajar hanya dapat dipilih dari Senin sampai Jumat.',
            ]);
        $this->assertDatabaseCount('jadwals', 0);
    }

    public function test_availability_endpoint_reports_available_and_unavailable_slots(): void
    {
        $firstAssistant = User::factory()->create(['role' => 'assistant']);
        $secondAssistant = User::factory()->create(['role' => 'assistant']);
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $praktikum = $this->createPraktikum($coordinator);
        $this->seed(LaboratoriumSeeder::class);
        $busyLaboratorium = Laboratorium::query()->where('nama', 'Lab Citra')->firstOrFail();
        $availableLaboratorium = Laboratorium::query()->where('nama', 'Lab Multimedia')->firstOrFail();
        app(JadwalBookingService::class)->create(
            $firstAssistant,
            $this->bookingPayload($praktikum, $busyLaboratorium),
        );

        $unavailableResponse = $this->actingAs($secondAssistant)->getJson(route('assistant.jadwals.availability', [
            ...$this->bookingPayload($praktikum, $busyLaboratorium),
            'kelas' => 'B',
        ]));
        $availableResponse = $this->actingAs($secondAssistant)->getJson(route('assistant.jadwals.availability', [
            ...$this->bookingPayload($praktikum, $availableLaboratorium),
            'kelas' => 'B',
        ]));

        $unavailableResponse->assertOk()->assertJson([
            'available' => false,
            'laboratorium_available' => false,
            'assistant_available' => true,
            'message' => 'Laboratorium sudah digunakan pada waktu tersebut.',
        ]);
        $availableResponse->assertOk()->assertJson([
            'available' => true,
            'laboratorium_available' => true,
            'assistant_available' => true,
            'message' => 'Slot tersedia untuk diambil.',
        ]);
    }

    public function test_laboratory_options_endpoint_uses_the_selected_course_and_class_mapping(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $praktikum = $this->createPraktikum($coordinator, 'PBKK');
        $this->seed(LaboratoriumSeeder::class);

        $response = $this->actingAs($assistant)->getJson(route('assistant.jadwals.laboratoriums', [
            'praktikum_id' => $praktikum->id,
            'kelas' => 'A2',
        ]));

        $response->assertOk()->assertJson([
            'laboratoriums' => [
                ['nama' => 'Lab Citra'],
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function bookingPayload(Praktikum $praktikum, Laboratorium $laboratorium): array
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

    private function createPraktikum(User $coordinator, string $kodeMk = 'PRAK-101'): Praktikum
    {
        return Praktikum::create([
            'kode_mk' => $kodeMk,
            'nama_praktikum' => 'Praktikum Pengujian Booking',
            'semester' => 3,
            'periode_akademik' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
            'koordinator_id' => $coordinator->id,
        ]);
    }
}
