<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Laboratorium;
use App\Models\Praktikum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaboratoriumTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinator_can_manage_laboratorium_data(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);

        $this->actingAs($coordinator)
            ->get(route('laboratoriums.index'))
            ->assertOk()
            ->assertViewIs('laboratoriums.index');

        $createResponse = $this->actingAs($coordinator)->post(route('laboratoriums.store'), [
            'nama' => 'Lab Pengujian',
        ]);

        $createResponse->assertRedirect(route('laboratoriums.index'))
            ->assertSessionHas('status', 'Data laboratorium berhasil ditambahkan.');
        $laboratorium = Laboratorium::query()->where('nama', 'Lab Pengujian')->firstOrFail();

        $this->actingAs($coordinator)->put(route('laboratoriums.update', $laboratorium), [
            'nama' => 'Lab Pengujian Baru',
        ])->assertRedirect(route('laboratoriums.index'))
            ->assertSessionHas('status', 'Data laboratorium berhasil diperbarui.');

        $this->assertDatabaseHas('laboratoriums', [
            'id' => $laboratorium->id,
            'nama' => 'Lab Pengujian Baru',
        ]);
    }

    public function test_laboratorium_with_related_schedule_cannot_be_deleted(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $assistant = User::factory()->create(['role' => 'assistant']);
        $laboratorium = Laboratorium::create(['nama' => 'Lab Terpakai']);
        $praktikum = Praktikum::create([
            'kode_mk' => 'LAB-101',
            'nama_praktikum' => 'Praktikum Pengujian Laboratorium',
            'semester' => 1,
            'periode_akademik' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
            'koordinator_id' => $coordinator->id,
        ]);
        $jadwal = Jadwal::create([
            'praktikum_id' => $praktikum->id,
            'asisten_id' => $assistant->id,
            'laboratorium_id' => $laboratorium->id,
            'kelas' => 'A',
            'hari' => 'Senin',
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '10:00',
            'ruang' => $laboratorium->nama,
        ]);

        $response = $this->actingAs($coordinator)->delete(route('laboratoriums.destroy', $laboratorium));

        $response->assertRedirect(route('laboratoriums.index'))
            ->assertSessionHas('error', 'Laboratorium tidak dapat dihapus karena masih memiliki jadwal terkait.');
        $this->assertModelExists($laboratorium);
        $this->assertModelExists($jadwal);
    }

    public function test_coordinator_can_delete_laboratorium_without_related_schedule(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $laboratorium = Laboratorium::create(['nama' => 'Lab Kosong']);

        $response = $this->actingAs($coordinator)->delete(route('laboratoriums.destroy', $laboratorium));

        $response->assertRedirect(route('laboratoriums.index'))
            ->assertSessionHas('status', 'Data laboratorium berhasil dihapus.');
        $this->assertDatabaseMissing('laboratoriums', ['id' => $laboratorium->id]);
    }

    public function test_assistant_cannot_manage_laboratorium_data(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);

        $this->actingAs($assistant)
            ->get(route('laboratoriums.index'))
            ->assertForbidden();

        $this->assertDatabaseCount('laboratoriums', 0);
    }

    public function test_laboratorium_name_is_required_and_unique(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        Laboratorium::create(['nama' => 'Lab Unik']);

        $this->actingAs($coordinator)
            ->from(route('laboratoriums.create'))
            ->post(route('laboratoriums.store'), ['nama' => 'Lab Unik'])
            ->assertRedirect(route('laboratoriums.create'))
            ->assertSessionHasErrors(['nama' => 'Nama laboratorium sudah digunakan.']);
    }
}
