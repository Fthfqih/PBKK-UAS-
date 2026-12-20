<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\PermintaanTukar;
use App\Models\Praktikum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinator_dashboard_displays_database_statistics_and_latest_data(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $assistant = User::factory()->create(['role' => 'assistant']);
        $receiver = User::factory()->create(['role' => 'assistant']);
        $praktikum = Praktikum::create([
            'kode_mk' => 'PRAK-101',
            'nama_praktikum' => 'Praktikum Basis Data',
            'semester' => 3,
            'tahun_ajaran' => '2026/2027',
            'koordinator_id' => $coordinator->id,
        ]);
        $sourceSchedule = Jadwal::create([
            'praktikum_id' => $praktikum->id,
            'asisten_id' => $assistant->id,
            'tanggal' => today()->addDay(),
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '10:00',
            'ruang' => 'Lab A',
        ]);
        $targetSchedule = Jadwal::create([
            'praktikum_id' => $praktikum->id,
            'asisten_id' => $receiver->id,
            'tanggal' => today()->addDays(2),
            'waktu_mulai' => '10:00',
            'waktu_selesai' => '12:00',
            'ruang' => 'Lab B',
        ]);
        PermintaanTukar::create([
            'pengaju_id' => $assistant->id,
            'penerima_id' => $receiver->id,
            'jadwal_asal_id' => $sourceSchedule->id,
            'jadwal_tujuan_id' => $targetSchedule->id,
            'status' => 'pending_coordinator',
            'alasan' => 'Pertukaran jadwal praktikum.',
        ]);

        $response = $this->actingAs($coordinator)->get(route('coordinator.dashboard'));

        $response->assertOk()->assertViewIs('dashboards.coordinator');
        $response->assertViewHas('praktikumCount', 1);
        $response->assertViewHas('assistantCount', 2);
        $response->assertViewHas('laboratoriumCount', 0);
        $response->assertViewHas('activeScheduleCount', 2);
        $response->assertViewHas('pendingSwapRequestCount', 1);
        $response->assertViewHas('allSchedules', fn ($schedules): bool => $schedules->count() === 2);
        $response->assertSee('Praktikum Basis Data')
            ->assertSee('Seluruh jadwal asisten')
            ->assertSee($assistant->name)
            ->assertSee($receiver->name);
    }

    public function test_assistant_dashboard_only_displays_the_authenticated_assistant_data(): void
    {
        $assistant = User::factory()->create(['name' => 'Asisten Satu', 'role' => 'assistant']);
        $otherAssistant = User::factory()->create(['name' => 'Asisten Dua', 'role' => 'assistant']);
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $myPraktikum = Praktikum::create([
            'kode_mk' => 'PRAK-201',
            'nama_praktikum' => 'Praktikum Milik Saya',
            'semester' => 4,
            'tahun_ajaran' => '2026/2027',
            'koordinator_id' => $coordinator->id,
        ]);
        $otherPraktikum = Praktikum::create([
            'kode_mk' => 'PRAK-202',
            'nama_praktikum' => 'Praktikum Asisten Lain',
            'semester' => 4,
            'tahun_ajaran' => '2026/2027',
            'koordinator_id' => $coordinator->id,
        ]);
        Jadwal::create([
            'praktikum_id' => $myPraktikum->id,
            'asisten_id' => $assistant->id,
            'tanggal' => today()->addDay(),
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '10:00',
            'ruang' => 'Lab A',
        ]);
        Jadwal::create([
            'praktikum_id' => $otherPraktikum->id,
            'asisten_id' => $otherAssistant->id,
            'tanggal' => today()->addDay(),
            'waktu_mulai' => '13:00',
            'waktu_selesai' => '15:00',
            'ruang' => 'Lab B',
        ]);

        $response = $this->actingAs($assistant)->get(route('assistant.dashboard'));

        $response->assertOk()->assertViewIs('dashboards.assistant');
        $response->assertViewHas('myScheduleCount', 1);
        $response->assertViewHas('submittedSwapRequestCount', 0);
        $response->assertViewHas('receivedSwapRequestCount', 0);
        $response->assertSee('Praktikum Milik Saya');
        $response->assertDontSee('Praktikum Asisten Lain');
    }

    public function test_dashboards_show_informative_empty_states(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $assistant = User::factory()->create(['role' => 'assistant']);

        $this->actingAs($coordinator)
            ->get(route('coordinator.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada jadwal mendatang');

        $this->actingAs($assistant)
            ->get(route('assistant.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada jadwal');
    }
}
