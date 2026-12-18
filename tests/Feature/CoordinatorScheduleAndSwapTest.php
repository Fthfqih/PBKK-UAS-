<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Laboratorium;
use App\Models\PermintaanTukar;
use App\Models\Praktikum;
use App\Models\User;
use Database\Seeders\LaboratoriumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoordinatorScheduleAndSwapTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinator_can_view_all_assistant_schedules(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $alice = User::factory()->create(['name' => 'Alice Asisten', 'role' => 'assistant']);
        $bob = User::factory()->create(['name' => 'Bob Asisten', 'role' => 'assistant']);
        $this->seed(LaboratoriumSeeder::class);

        $basisData = $this->createPraktikum($coordinator, [
            'kode_mk' => 'BASDA',
            'nama_praktikum' => 'Praktikum Basis Data',
        ]);
        $pbkk = $this->createPraktikum($coordinator, [
            'kode_mk' => 'PBKK',
            'nama_praktikum' => 'Proyek Berbasis Kerangka Kerja',
        ]);
        $labPemrograman = $this->laboratory('Lab Pemrograman');
        $labCitra = $this->laboratory('Lab Citra');

        $this->createSchedule($alice, $basisData, $labPemrograman, [
            'kelas' => 'A1',
            'hari' => 'Senin',
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '10:00',
        ]);
        $this->createSchedule($bob, $pbkk, $labCitra, [
            'kelas' => 'B1',
            'hari' => 'Selasa',
            'waktu_mulai' => '13:00',
            'waktu_selesai' => '15:00',
        ]);

        $response = $this->actingAs($coordinator)->get(route('coordinator.jadwals.index'));

        $response->assertOk()
            ->assertViewIs('coordinator.jadwals.index')
            ->assertSee('Jadwal Asisten')
            ->assertSee('Praktikum Basis Data')
            ->assertSee('Proyek Berbasis Kerangka Kerja')
            ->assertSee('Alice Asisten')
            ->assertSee('Bob Asisten')
            ->assertSee('Kelas A1')
            ->assertSee('Kelas B1')
            ->assertSee('Lab Pemrograman')
            ->assertSee('Lab Citra')
            ->assertSee('Senin')
            ->assertSee('Selasa')
            ->assertSee('08:00–10:00')
            ->assertSee('13:00–15:00');
    }

    public function test_coordinator_schedule_list_supports_search_and_filters(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $alice = User::factory()->create(['name' => 'Alice Asisten', 'role' => 'assistant']);
        $bob = User::factory()->create(['name' => 'Bob Asisten', 'role' => 'assistant']);
        $this->seed(LaboratoriumSeeder::class);

        $basisData = $this->createPraktikum($coordinator, [
            'kode_mk' => 'BASDA',
            'nama_praktikum' => 'Praktikum Basis Data',
        ]);
        $pbkk = $this->createPraktikum($coordinator, [
            'kode_mk' => 'PBKK',
            'nama_praktikum' => 'Proyek Berbasis Kerangka Kerja',
        ]);
        $labPemrograman = $this->laboratory('Lab Pemrograman');
        $labCitra = $this->laboratory('Lab Citra');

        $this->createSchedule($alice, $basisData, $labPemrograman, [
            'kelas' => 'A1',
            'hari' => 'Senin',
        ]);
        $this->createSchedule($bob, $pbkk, $labCitra, [
            'kelas' => 'B1',
            'hari' => 'Selasa',
        ]);

        $this->actingAs($coordinator)
            ->get(route('coordinator.jadwals.index', ['q' => 'Alice']))
            ->assertOk()
            ->assertSee('Alice Asisten')
            ->assertDontSee('Bob Asisten');

        $this->actingAs($coordinator)
            ->get(route('coordinator.jadwals.index', ['q' => 'Lab Citra']))
            ->assertOk()
            ->assertSee('Bob Asisten')
            ->assertDontSee('Alice Asisten');

        $this->actingAs($coordinator)
            ->get(route('coordinator.jadwals.index', ['praktikum_id' => $pbkk->id]))
            ->assertOk()
            ->assertSee('Bob Asisten')
            ->assertDontSee('Alice Asisten');

        $this->actingAs($coordinator)
            ->get(route('coordinator.jadwals.index', ['laboratorium_id' => $labPemrograman->id]))
            ->assertOk()
            ->assertSee('Alice Asisten')
            ->assertDontSee('Bob Asisten');

        $this->actingAs($coordinator)
            ->get(route('coordinator.jadwals.index', ['hari' => 'Selasa']))
            ->assertOk()
            ->assertSee('Bob Asisten')
            ->assertDontSee('Alice Asisten');
    }

    public function test_assistant_booked_schedule_appears_and_filters_correctly_in_coordinator_page(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $firstAssistant = User::factory()->create(['name' => 'Asisten Integrasi', 'role' => 'assistant']);
        $secondAssistant = User::factory()->create(['name' => 'Asisten Pembanding', 'role' => 'assistant']);
        $this->seed(LaboratoriumSeeder::class);

        $firstPraktikum = $this->createPraktikum($coordinator, [
            'kode_mk' => 'INT-101',
            'nama_praktikum' => 'Praktikum Integrasi Jadwal',
        ]);
        $secondPraktikum = $this->createPraktikum($coordinator, [
            'kode_mk' => 'INT-202',
            'nama_praktikum' => 'Praktikum Pembanding Jadwal',
        ]);
        $firstLaboratory = $this->laboratory('Lab Pemrograman');
        $secondLaboratory = $this->laboratory('Lab Citra');

        $this->actingAs($firstAssistant)
            ->post(route('assistant.jadwals.store'), [
                'praktikum_id' => $firstPraktikum->id,
                'laboratorium_id' => $firstLaboratory->id,
                'kelas' => 'A1',
                'hari' => 'Kamis',
                'waktu_mulai' => '13:00',
                'waktu_selesai' => '15:00',
            ])
            ->assertRedirect(route('assistant.jadwals.index'))
            ->assertSessionHas('status', 'Jadwal praktikum berhasil diambil.');

        $bookedSchedule = Jadwal::query()->firstOrFail();
        $comparisonSchedule = $this->createSchedule($secondAssistant, $secondPraktikum, $secondLaboratory, [
            'kelas' => 'B1',
            'hari' => 'Jumat',
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '10:00',
        ]);

        $page = $this->actingAs($coordinator)->get(route('coordinator.jadwals.index'));

        $page->assertOk()
            ->assertViewIs('coordinator.jadwals.index')
            ->assertSee('Praktikum Integrasi Jadwal')
            ->assertSee('INT-101')
            ->assertSee('Asisten Integrasi')
            ->assertSee('Kelas A1')
            ->assertSee('Lab Pemrograman')
            ->assertSee('Kamis')
            ->assertSee('13:00–15:00')
            ->assertSee('Praktikum Pembanding Jadwal')
            ->assertSee('Asisten Pembanding')
            ->assertSee('Kelas B1')
            ->assertSee('Lab Citra')
            ->assertSee('Jumat')
            ->assertSee('08:00–10:00');

        $page->assertViewHas(
            'schedules',
            fn ($schedules): bool => $schedules->count() === 2
                && $schedules->pluck('id')->all() === [$bookedSchedule->id, $comparisonSchedule->id],
        );

        $filterCases = [
            [['q' => 'Asisten Integrasi'], $bookedSchedule->id],
            [['q' => 'INT-202'], $comparisonSchedule->id],
            [['q' => 'A1'], $bookedSchedule->id],
            [['q' => 'Lab Citra'], $comparisonSchedule->id],
            [['praktikum_id' => $firstPraktikum->id], $bookedSchedule->id],
            [['laboratorium_id' => $secondLaboratory->id], $comparisonSchedule->id],
            [['hari' => 'Kamis'], $bookedSchedule->id],
            [['hari' => 'Jumat'], $comparisonSchedule->id],
        ];

        foreach ($filterCases as [$filters, $expectedScheduleId]) {
            $this->actingAs($coordinator)
                ->get(route('coordinator.jadwals.index', $filters))
                ->assertOk()
                ->assertViewHas(
                    'schedules',
                    fn ($schedules): bool => $schedules->count() === 1
                        && $schedules->first()->id === $expectedScheduleId,
                );
        }

        $this->actingAs($coordinator)
            ->get(route('coordinator.jadwals.index', ['q' => 'Tidak Ada Jadwal']))
            ->assertOk()
            ->assertViewHas('schedules', fn ($schedules): bool => $schedules->isEmpty());
    }

    public function test_coordinator_pages_are_only_accessible_to_coordinators(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $assistant = User::factory()->create(['role' => 'assistant']);

        $this->actingAs($assistant)
            ->get(route('coordinator.jadwals.index'))
            ->assertForbidden();

        $this->actingAs($assistant)
            ->get(route('coordinator.swap-requests.index'))
            ->assertForbidden();

        $this->actingAs($coordinator)
            ->get(route('assistant.swap-requests.index'))
            ->assertForbidden();
    }

    public function test_assistant_swap_flow_only_changes_schedules_after_receiver_and_coordinator_approval(): void
    {
        $coordinator = User::factory()->create(['name' => 'Koordinator Lab', 'role' => 'coordinator']);
        $requester = User::factory()->create(['name' => 'Pengaju Shift', 'role' => 'assistant']);
        $receiver = User::factory()->create(['name' => 'Penerima Shift', 'role' => 'assistant']);
        $this->seed(LaboratoriumSeeder::class);

        $praktikum = $this->createPraktikum($coordinator, [
            'kode_mk' => 'PRAK-101',
            'nama_praktikum' => 'Praktikum Pertukaran',
        ]);
        $source = $this->createSchedule($requester, $praktikum, $this->laboratory('Lab Pemrograman'), [
            'kelas' => 'A',
            'hari' => 'Senin',
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '10:00',
        ]);
        $target = $this->createSchedule($receiver, $praktikum, $this->laboratory('Lab Citra'), [
            'kelas' => 'B',
            'hari' => 'Selasa',
            'waktu_mulai' => '10:00',
            'waktu_selesai' => '12:00',
        ]);

        $this->actingAs($requester)
            ->post(route('assistant.swap-requests.store'), [
                'jadwal_asal_id' => $source->id,
                'jadwal_tujuan_id' => $target->id,
                'alasan' => 'Bentrok dengan jadwal kegiatan kampus.',
            ])
            ->assertRedirect(route('assistant.swap-requests.index'))
            ->assertSessionHas('status', 'Permintaan pertukaran shift berhasil diajukan.');

        $swapRequest = PermintaanTukar::query()->firstOrFail();
        $this->assertSame(PermintaanTukar::STATUS_PENDING_RECEIVER, $swapRequest->status);
        $this->assertSame($requester->id, $swapRequest->pengaju_id);
        $this->assertSame($receiver->id, $swapRequest->penerima_id);
        $this->assertSame((int) $requester->id, (int) $source->fresh()->asisten_id);
        $this->assertSame((int) $receiver->id, (int) $target->fresh()->asisten_id);

        $this->actingAs($receiver)
            ->post(route('assistant.swap-requests.approve', $swapRequest))
            ->assertRedirect(route('assistant.swap-requests.index'))
            ->assertSessionHas('status', 'Permintaan pertukaran shift disetujui dan diteruskan ke koordinator.');

        $this->assertSame(PermintaanTukar::STATUS_PENDING_COORDINATOR, $swapRequest->fresh()->status);
        $this->assertSame((int) $requester->id, (int) $source->fresh()->asisten_id);
        $this->assertSame((int) $receiver->id, (int) $target->fresh()->asisten_id);

        $this->actingAs($coordinator)
            ->get(route('coordinator.swap-requests.show', $swapRequest))
            ->assertOk()
            ->assertViewIs('coordinator.permintaan-tukar.show')
            ->assertSee('Pengaju Shift')
            ->assertSee('Penerima Shift')
            ->assertSee('Praktikum Pertukaran')
            ->assertSee('Bentrok dengan jadwal kegiatan kampus.')
            ->assertSee('Keputusan Koordinator');

        $this->actingAs($coordinator)
            ->post(route('coordinator.swap-requests.decide', $swapRequest), [
                'decision' => 'approve',
                'catatan_koordinator' => 'Disetujui untuk kebutuhan jadwal.',
            ])
            ->assertRedirect(route('coordinator.swap-requests.show', $swapRequest))
            ->assertSessionHas('status', 'Permintaan pertukaran shift disetujui. Jadwal asisten telah diperbarui.');

        $swapRequest->refresh();
        $this->assertSame(PermintaanTukar::STATUS_APPROVED, $swapRequest->status);
        $this->assertSame($coordinator->id, $swapRequest->koordinator_id);
        $this->assertSame('Disetujui untuk kebutuhan jadwal.', $swapRequest->catatan_koordinator);
        $this->assertSame((int) $receiver->id, (int) $source->fresh()->asisten_id);
        $this->assertSame((int) $requester->id, (int) $target->fresh()->asisten_id);
    }

    public function test_coordinator_can_reject_a_pending_swap_without_changing_schedules(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $requester = User::factory()->create(['role' => 'assistant']);
        $receiver = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikum($coordinator);
        $source = $this->createSchedule($requester, $praktikum, $this->laboratory('Lab Pemrograman'));
        $target = $this->createSchedule($receiver, $praktikum, $this->laboratory('Lab Citra'), [
            'kelas' => 'B',
            'hari' => 'Selasa',
        ]);
        $swapRequest = $this->createSwapRequest($requester, $receiver, $source, $target, PermintaanTukar::STATUS_PENDING_COORDINATOR);

        $this->actingAs($coordinator)
            ->post(route('coordinator.swap-requests.decide', $swapRequest), [
                'decision' => 'reject',
                'catatan_koordinator' => 'Jadwal belum dapat dipertukarkan.',
            ])
            ->assertRedirect(route('coordinator.swap-requests.show', $swapRequest))
            ->assertSessionHas('status', 'Permintaan pertukaran shift ditolak.');

        $swapRequest->refresh();
        $this->assertSame(PermintaanTukar::STATUS_REJECTED, $swapRequest->status);
        $this->assertSame($coordinator->id, $swapRequest->koordinator_id);
        $this->assertSame('Jadwal belum dapat dipertukarkan.', $swapRequest->catatan_koordinator);
        $this->assertSame((int) $requester->id, (int) $source->fresh()->asisten_id);
        $this->assertSame((int) $receiver->id, (int) $target->fresh()->asisten_id);
    }

    public function test_swap_cannot_be_approved_before_receiver_approval(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $requester = User::factory()->create(['role' => 'assistant']);
        $receiver = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikum($coordinator);
        $source = $this->createSchedule($requester, $praktikum, $this->laboratory('Lab Pemrograman'));
        $target = $this->createSchedule($receiver, $praktikum, $this->laboratory('Lab Citra'), [
            'kelas' => 'B',
            'hari' => 'Selasa',
        ]);
        $swapRequest = $this->createSwapRequest($requester, $receiver, $source, $target, PermintaanTukar::STATUS_PENDING_RECEIVER);

        $this->actingAs($coordinator)
            ->from(route('coordinator.swap-requests.show', $swapRequest))
            ->post(route('coordinator.swap-requests.decide', $swapRequest), [
                'decision' => 'approve',
            ])
            ->assertRedirect(route('coordinator.swap-requests.show', $swapRequest))
            ->assertSessionHasErrors([
                'status' => 'Permintaan pertukaran tidak sedang menunggu persetujuan koordinator.',
            ]);

        $this->assertSame(PermintaanTukar::STATUS_PENDING_RECEIVER, $swapRequest->fresh()->status);
        $this->assertSame((int) $requester->id, (int) $source->fresh()->asisten_id);
        $this->assertSame((int) $receiver->id, (int) $target->fresh()->asisten_id);
    }

    public function test_only_receiver_can_respond_to_received_swap_request(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $requester = User::factory()->create(['role' => 'assistant']);
        $receiver = User::factory()->create(['role' => 'assistant']);
        $otherAssistant = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikum($coordinator);
        $source = $this->createSchedule($requester, $praktikum, $this->laboratory('Lab Pemrograman'));
        $target = $this->createSchedule($receiver, $praktikum, $this->laboratory('Lab Citra'), [
            'kelas' => 'B',
            'hari' => 'Selasa',
        ]);
        $swapRequest = $this->createSwapRequest($requester, $receiver, $source, $target);

        $this->actingAs($otherAssistant)
            ->post(route('assistant.swap-requests.approve', $swapRequest))
            ->assertForbidden();

        $this->actingAs($requester)
            ->post(route('assistant.swap-requests.reject', $swapRequest))
            ->assertForbidden();

        $this->assertSame(PermintaanTukar::STATUS_PENDING_RECEIVER, $swapRequest->fresh()->status);
    }

    public function test_receiver_rejection_prevents_coordinator_from_changing_schedules(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $requester = User::factory()->create(['role' => 'assistant']);
        $receiver = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikum($coordinator);
        $source = $this->createSchedule($requester, $praktikum, $this->laboratory('Lab Pemrograman'));
        $target = $this->createSchedule($receiver, $praktikum, $this->laboratory('Lab Citra'), [
            'kelas' => 'B',
            'hari' => 'Selasa',
        ]);
        $swapRequest = $this->createSwapRequest($requester, $receiver, $source, $target);

        $this->actingAs($receiver)
            ->post(route('assistant.swap-requests.reject', $swapRequest))
            ->assertRedirect(route('assistant.swap-requests.index'))
            ->assertSessionHas('status', 'Permintaan pertukaran shift ditolak.');

        $this->assertSame(PermintaanTukar::STATUS_REJECTED, $swapRequest->fresh()->status);

        $this->actingAs($coordinator)
            ->from(route('coordinator.swap-requests.show', $swapRequest))
            ->post(route('coordinator.swap-requests.decide', $swapRequest), [
                'decision' => 'approve',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame((int) $requester->id, (int) $source->fresh()->asisten_id);
        $this->assertSame((int) $receiver->id, (int) $target->fresh()->asisten_id);
    }

    public function test_coordinator_approval_is_blocked_when_assistant_schedule_conflicts(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $requester = User::factory()->create(['role' => 'assistant']);
        $receiver = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikum($coordinator);
        $source = $this->createSchedule($requester, $praktikum, $this->laboratory('Lab Pemrograman'), [
            'kelas' => 'A',
            'hari' => 'Senin',
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '10:00',
        ]);
        $target = $this->createSchedule($receiver, $praktikum, $this->laboratory('Lab Citra'), [
            'kelas' => 'B',
            'hari' => 'Selasa',
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '10:00',
        ]);
        $this->createSchedule($requester, $praktikum, $this->laboratory('Lab Sistem Cerdas'), [
            'kelas' => 'C',
            'hari' => 'Selasa',
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '11:00',
        ]);
        $swapRequest = $this->createSwapRequest($requester, $receiver, $source, $target, PermintaanTukar::STATUS_PENDING_COORDINATOR);

        $this->actingAs($coordinator)
            ->from(route('coordinator.swap-requests.show', $swapRequest))
            ->post(route('coordinator.swap-requests.decide', $swapRequest), [
                'decision' => 'approve',
            ])
            ->assertRedirect(route('coordinator.swap-requests.show', $swapRequest))
            ->assertSessionHasErrors([
                'pertukaran' => 'Pengaju memiliki jadwal lain yang bertabrakan dengan jadwal tujuan setelah pertukaran.',
            ]);

        $this->assertSame(PermintaanTukar::STATUS_PENDING_COORDINATOR, $swapRequest->fresh()->status);
        $this->assertSame((int) $requester->id, (int) $source->fresh()->asisten_id);
        $this->assertSame((int) $receiver->id, (int) $target->fresh()->asisten_id);
    }

    public function test_coordinator_approval_is_blocked_when_laboratory_conflicts(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $requester = User::factory()->create(['role' => 'assistant']);
        $receiver = User::factory()->create(['role' => 'assistant']);
        $otherAssistant = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikum($coordinator);
        $labPemrograman = $this->laboratory('Lab Pemrograman');
        $source = $this->createSchedule($requester, $praktikum, $labPemrograman, [
            'kelas' => 'A',
            'hari' => 'Senin',
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '10:00',
        ]);
        $target = $this->createSchedule($receiver, $praktikum, $this->laboratory('Lab Citra'), [
            'kelas' => 'B',
            'hari' => 'Selasa',
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '10:00',
        ]);
        $swapRequest = $this->createSwapRequest($requester, $receiver, $source, $target, PermintaanTukar::STATUS_PENDING_COORDINATOR);

        $this->createSchedule($otherAssistant, $praktikum, $labPemrograman, [
            'kelas' => 'C',
            'hari' => 'Senin',
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '11:00',
        ]);

        $this->actingAs($coordinator)
            ->from(route('coordinator.swap-requests.show', $swapRequest))
            ->post(route('coordinator.swap-requests.decide', $swapRequest), [
                'decision' => 'approve',
            ])
            ->assertRedirect(route('coordinator.swap-requests.show', $swapRequest))
            ->assertSessionHasErrors([
                'pertukaran' => 'Jadwal asal bertabrakan dengan penggunaan laboratorium lain setelah pertukaran.',
            ]);

        $this->assertSame(PermintaanTukar::STATUS_PENDING_COORDINATOR, $swapRequest->fresh()->status);
        $this->assertSame((int) $requester->id, (int) $source->fresh()->asisten_id);
        $this->assertSame((int) $receiver->id, (int) $target->fresh()->asisten_id);
    }

    public function test_coordinator_swap_index_displays_and_filters_requests(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $requester = User::factory()->create(['name' => 'Pengaju Satu', 'role' => 'assistant']);
        $receiver = User::factory()->create(['name' => 'Penerima Satu', 'role' => 'assistant']);
        $otherRequester = User::factory()->create(['name' => 'Pengaju Dua', 'role' => 'assistant']);
        $otherReceiver = User::factory()->create(['name' => 'Penerima Dua', 'role' => 'assistant']);
        $praktikum = $this->createPraktikum($coordinator, [
            'kode_mk' => 'PRAK-202',
            'nama_praktikum' => 'Praktikum Pemantauan Tukar',
        ]);

        $firstRequest = $this->createSwapRequest(
            $requester,
            $receiver,
            $this->createSchedule($requester, $praktikum, $this->laboratory('Lab Pemrograman')),
            $this->createSchedule($receiver, $praktikum, $this->laboratory('Lab Citra'), [
                'kelas' => 'B',
                'hari' => 'Selasa',
            ]),
            PermintaanTukar::STATUS_PENDING_COORDINATOR,
        );

        $this->createSwapRequest(
            $otherRequester,
            $otherReceiver,
            $this->createSchedule($otherRequester, $praktikum, $this->laboratory('Lab Sistem Cerdas'), [
                'kelas' => 'C',
                'hari' => 'Rabu',
            ]),
            $this->createSchedule($otherReceiver, $praktikum, $this->laboratory('Lab Multimedia'), [
                'kelas' => 'D',
                'hari' => 'Kamis',
            ]),
            PermintaanTukar::STATUS_PENDING_RECEIVER,
        );

        $this->actingAs($coordinator)
            ->get(route('coordinator.swap-requests.index'))
            ->assertOk()
            ->assertViewIs('coordinator.permintaan-tukar.index')
            ->assertSee('Persetujuan Pertukaran Shift')
            ->assertSee('Pengaju Satu')
            ->assertSee('Penerima Satu')
            ->assertSee('Menunggu koordinator')
            ->assertSee('Menunggu penerima');

        $this->actingAs($coordinator)
            ->get(route('coordinator.swap-requests.index', ['status' => PermintaanTukar::STATUS_PENDING_RECEIVER]))
            ->assertOk()
            ->assertSee('Pengaju Dua')
            ->assertDontSee('Pengaju Satu');

        $this->actingAs($coordinator)
            ->get(route('coordinator.swap-requests.index', ['q' => 'Pengaju Satu']))
            ->assertOk()
            ->assertSee('Pengaju Satu')
            ->assertDontSee('Pengaju Dua');

        $this->actingAs($coordinator)
            ->get(route('coordinator.swap-requests.show', $firstRequest))
            ->assertOk()
            ->assertSee('Detail Pertukaran Shift')
            ->assertSee('Praktikum Pemantauan Tukar')
            ->assertSee('Keputusan Koordinator');
    }

    public function test_pending_receiver_request_detail_does_not_offer_coordinator_decision(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $requester = User::factory()->create(['role' => 'assistant']);
        $receiver = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikum($coordinator);
        $swapRequest = $this->createSwapRequest(
            $requester,
            $receiver,
            $this->createSchedule($requester, $praktikum, $this->laboratory('Lab Pemrograman')),
            $this->createSchedule($receiver, $praktikum, $this->laboratory('Lab Citra'), [
                'kelas' => 'B',
                'hari' => 'Selasa',
            ]),
            PermintaanTukar::STATUS_PENDING_RECEIVER,
        );

        $this->actingAs($coordinator)
            ->get(route('coordinator.swap-requests.show', $swapRequest))
            ->assertOk()
            ->assertSee('Menunggu persetujuan penerima')
            ->assertDontSee('Keputusan Koordinator');
    }

    public function test_swap_request_validation_rejects_invalid_schedules_and_decision_input(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $requester = User::factory()->create(['role' => 'assistant']);
        $receiver = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikum($coordinator);
        $source = $this->createSchedule($requester, $praktikum, $this->laboratory('Lab Pemrograman'));
        $target = $this->createSchedule($receiver, $praktikum, $this->laboratory('Lab Citra'), [
            'kelas' => 'B',
            'hari' => 'Selasa',
        ]);

        $this->actingAs($requester)
            ->from(route('assistant.swap-requests.index'))
            ->post(route('assistant.swap-requests.store'), [
                'jadwal_asal_id' => $target->id,
                'jadwal_tujuan_id' => $source->id,
                'alasan' => 'Ingin menukar jadwal.',
            ])
            ->assertRedirect(route('assistant.swap-requests.index'))
            ->assertSessionHasErrors([
                'jadwal_asal_id' => 'Jadwal asal harus merupakan jadwal milik Anda.',
            ]);

        $this->actingAs($requester)
            ->from(route('assistant.swap-requests.index'))
            ->post(route('assistant.swap-requests.store'), [
                'jadwal_asal_id' => $source->id,
                'jadwal_tujuan_id' => $target->id,
                'alasan' => '',
            ])
            ->assertRedirect(route('assistant.swap-requests.index'))
            ->assertSessionHasErrors([
                'alasan' => 'Alasan pertukaran wajib diisi.',
            ]);

        $this->assertDatabaseCount('permintaan_tukars', 0);

        $swapRequest = $this->createSwapRequest($requester, $receiver, $source, $target, PermintaanTukar::STATUS_PENDING_COORDINATOR);

        $this->actingAs($coordinator)
            ->from(route('coordinator.swap-requests.show', $swapRequest))
            ->post(route('coordinator.swap-requests.decide', $swapRequest), [
                'catatan_koordinator' => str_repeat('a', 1001),
            ])
            ->assertRedirect(route('coordinator.swap-requests.show', $swapRequest))
            ->assertSessionHasErrors(['decision', 'catatan_koordinator']);

        $this->assertSame(PermintaanTukar::STATUS_PENDING_COORDINATOR, $swapRequest->fresh()->status);
    }

    public function test_assistant_swap_center_displays_requests_and_allows_cancellation(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $requester = User::factory()->create(['name' => 'Pengaju Shift', 'role' => 'assistant']);
        $receiver = User::factory()->create(['name' => 'Penerima Shift', 'role' => 'assistant']);
        $praktikum = $this->createPraktikum($coordinator, [
            'kode_mk' => 'PRAK-303',
            'nama_praktikum' => 'Praktikum Bursa Shift',
        ]);
        $source = $this->createSchedule($requester, $praktikum, $this->laboratory('Lab Pemrograman'));
        $target = $this->createSchedule($receiver, $praktikum, $this->laboratory('Lab Citra'), [
            'kelas' => 'B',
            'hari' => 'Selasa',
        ]);
        $swapRequest = $this->createSwapRequest($requester, $receiver, $source, $target);

        $this->actingAs($requester)
            ->get(route('assistant.swap-requests.index'))
            ->assertOk()
            ->assertViewIs('permintaan-tukar.index')
            ->assertSee('Pertukaran Shift')
            ->assertSee('Praktikum Bursa Shift')
            ->assertSee('Penerima Shift')
            ->assertSee('Ajukan Pertukaran')
            ->assertSee('Batalkan');

        $this->actingAs($receiver)
            ->get(route('assistant.swap-requests.index'))
            ->assertOk()
            ->assertSee('Pengaju Shift')
            ->assertSee('Setujui')
            ->assertSee('Tolak');

        $this->actingAs($requester)
            ->post(route('assistant.swap-requests.cancel', $swapRequest))
            ->assertRedirect(route('assistant.swap-requests.index'))
            ->assertSessionHas('status', 'Permintaan pertukaran shift dibatalkan.');

        $this->assertSame(PermintaanTukar::STATUS_CANCELLED, $swapRequest->fresh()->status);
        $this->assertSame((int) $requester->id, (int) $source->fresh()->asisten_id);
        $this->assertSame((int) $receiver->id, (int) $target->fresh()->asisten_id);
    }

    public function test_assistant_cannot_submit_duplicate_active_swap_for_same_schedule(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $requester = User::factory()->create(['role' => 'assistant']);
        $receiver = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikum($coordinator);
        $source = $this->createSchedule($requester, $praktikum, $this->laboratory('Lab Pemrograman'));
        $target = $this->createSchedule($receiver, $praktikum, $this->laboratory('Lab Citra'), [
            'kelas' => 'B',
            'hari' => 'Selasa',
        ]);
        $this->createSwapRequest($requester, $receiver, $source, $target);

        $this->actingAs($requester)
            ->from(route('assistant.swap-requests.index'))
            ->post(route('assistant.swap-requests.store'), [
                'jadwal_asal_id' => $source->id,
                'jadwal_tujuan_id' => $target->id,
                'alasan' => 'Pengajuan kedua untuk jadwal yang sama.',
            ])
            ->assertRedirect(route('assistant.swap-requests.index'))
            ->assertSessionHasErrors([
                'jadwal_asal_id' => 'Salah satu jadwal masih memiliki permintaan pertukaran yang sedang diproses.',
            ]);

        $this->assertDatabaseCount('permintaan_tukars', 1);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createPraktikum(User $coordinator, array $overrides = []): Praktikum
    {
        return Praktikum::create([
            'kode_mk' => 'PRAK-101',
            'nama_praktikum' => 'Praktikum Pengujian',
            'semester' => 3,
            'periode_akademik' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
            'koordinator_id' => $coordinator->id,
            ...$overrides,
        ]);
    }

    private function laboratory(string $nama): Laboratorium
    {
        return Laboratorium::query()->firstOrCreate(['nama' => $nama]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createSchedule(
        User $assistant,
        Praktikum $praktikum,
        Laboratorium $laboratorium,
        array $overrides = [],
    ): Jadwal {
        return Jadwal::create([
            'praktikum_id' => $praktikum->id,
            'asisten_id' => $assistant->id,
            'laboratorium_id' => $laboratorium->id,
            'kelas' => 'A',
            'hari' => 'Senin',
            'tanggal' => null,
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '10:00',
            'ruang' => $laboratorium->nama,
            ...$overrides,
        ]);
    }

    private function createSwapRequest(
        User $requester,
        User $receiver,
        Jadwal $source,
        Jadwal $target,
        string $status = PermintaanTukar::STATUS_PENDING_RECEIVER,
    ): PermintaanTukar {
        return PermintaanTukar::create([
            'pengaju_id' => $requester->id,
            'penerima_id' => $receiver->id,
            'jadwal_asal_id' => $source->id,
            'jadwal_tujuan_id' => $target->id,
            'tanggal_pengajuan' => now(),
            'status' => $status,
            'alasan' => 'Pertukaran jadwal untuk pengujian.',
        ]);
    }
}
