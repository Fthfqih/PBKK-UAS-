<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Praktikum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PraktikumTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinator_can_view_praktikum_list_and_search_by_code_or_name(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $matchingPraktikum = $this->createPraktikum($coordinator, [
            'kode_mk' => 'BD-101',
            'nama_praktikum' => 'Praktikum Basis Data',
        ]);
        $otherPraktikum = $this->createPraktikum($coordinator, [
            'kode_mk' => 'WEB-201',
            'nama_praktikum' => 'Praktikum Pemrograman Web',
        ]);

        $response = $this->actingAs($coordinator)
            ->get(route('praktikums.index', ['search' => 'BD-101']));

        $response->assertOk()
            ->assertViewIs('praktikums.index')
            ->assertSee($matchingPraktikum->nama_praktikum)
            ->assertDontSee($otherPraktikum->nama_praktikum)
            ->assertSee('Semester '.$matchingPraktikum->semester)
            ->assertSee($matchingPraktikum->tahun_ajaran);
    }

    public function test_coordinator_can_open_the_create_praktikum_page_with_empty_fields(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);

        $response = $this->actingAs($coordinator)->get(route('praktikums.create'));

        $response->assertOk()
            ->assertViewIs('praktikums.create')
            ->assertSee('Tambah Praktikum')
            ->assertSee('value=""', false);
    }

    public function test_coordinator_can_open_the_edit_praktikum_page(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $praktikum = $this->createPraktikum($coordinator);

        $response = $this->actingAs($coordinator)->get(route('praktikums.edit', $praktikum));

        $response->assertOk()
            ->assertViewIs('praktikums.edit')
            ->assertSee('Ubah Praktikum')
            ->assertSee('value="'.$praktikum->kode_mk.'"', false)
            ->assertSee('value="'.$praktikum->nama_praktikum.'"', false)
            ->assertSee('value="'.$praktikum->semester.'"', false)
            ->assertSee($praktikum->periode_akademik)
            ->assertSee('value="'.$praktikum->tahun_ajaran.'"', false);
    }

    public function test_coordinator_can_create_praktikum(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);

        $response = $this->actingAs($coordinator)->post(route('praktikums.store'), $this->payload());

        $response->assertRedirect(route('praktikums.index'))
            ->assertSessionHas('status', 'Data praktikum berhasil ditambahkan.');
        $praktikum = Praktikum::query()->where('kode_mk', 'PRAK-101')->firstOrFail();
        $this->assertModelExists($praktikum);
        $this->assertSame($coordinator->id, $praktikum->koordinator_id);
    }

    public function test_coordinator_can_update_praktikum(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $praktikum = $this->createPraktikum($coordinator);

        $response = $this->actingAs($coordinator)->put(route('praktikums.update', $praktikum), [
            ...$this->payload(),
            'kode_mk' => 'PRAK-202',
            'nama_praktikum' => 'Praktikum Jaringan',
            'semester' => 4,
        ]);

        $response->assertRedirect(route('praktikums.index'))
            ->assertSessionHas('status', 'Data praktikum berhasil diperbarui.');
        $this->assertDatabaseHas('praktikums', [
            'id' => $praktikum->id,
            'kode_mk' => 'PRAK-202',
            'nama_praktikum' => 'Praktikum Jaringan',
            'semester' => 4,
        ]);
    }

    public function test_coordinator_can_delete_praktikum_without_related_schedule(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $praktikum = $this->createPraktikum($coordinator);

        $response = $this->actingAs($coordinator)->delete(route('praktikums.destroy', $praktikum));

        $response->assertRedirect(route('praktikums.index'))
            ->assertSessionHas('status', 'Data praktikum berhasil dihapus.');
        $this->assertDatabaseMissing('praktikums', ['id' => $praktikum->id]);
    }

    public function test_praktikum_with_related_schedule_cannot_be_deleted(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $assistant = User::factory()->create(['role' => 'assistant']);
        $praktikum = $this->createPraktikum($coordinator);
        Jadwal::create([
            'praktikum_id' => $praktikum->id,
            'asisten_id' => $assistant->id,
            'tanggal' => today()->addDay(),
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '10:00',
            'ruang' => 'Lab A',
        ]);

        $response = $this->actingAs($coordinator)->delete(route('praktikums.destroy', $praktikum));

        $response->assertRedirect(route('praktikums.index'))
            ->assertSessionHas('error', 'Praktikum tidak dapat dihapus karena masih memiliki jadwal terkait.');
        $this->assertModelExists($praktikum);
    }

    public function test_non_coordinator_cannot_manage_praktikum(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);

        $this->actingAs($assistant)
            ->get(route('praktikums.index'))
            ->assertForbidden();
    }

    public function test_required_praktikum_fields_are_rejected_with_messages(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);

        $this->actingAs($coordinator)
            ->from(route('praktikums.create'))
            ->post(route('praktikums.store'), [])
            ->assertRedirect(route('praktikums.create'))
            ->assertSessionHasErrors([
                'kode_mk' => 'Kode mata kuliah wajib diisi.',
                'nama_praktikum' => 'Nama praktikum wajib diisi.',
                'semester' => 'Semester wajib diisi.',
                'periode_akademik' => 'Periode akademik wajib dipilih.',
                'tahun_ajaran' => 'Tahun ajaran wajib diisi.',
            ]);
    }

    public function test_duplicate_course_code_is_rejected(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $this->createPraktikum($coordinator, ['kode_mk' => 'DUP-101']);

        $this->actingAs($coordinator)
            ->from(route('praktikums.create'))
            ->post(route('praktikums.store'), $this->payload(['kode_mk' => 'DUP-101']))
            ->assertRedirect(route('praktikums.create'))
            ->assertSessionHasErrors(['kode_mk' => 'Kode mata kuliah sudah digunakan.']);
    }

    public function test_semester_must_be_an_integer_in_the_allowed_range(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);

        $this->actingAs($coordinator)
            ->from(route('praktikums.create'))
            ->post(route('praktikums.store'), $this->payload(['semester' => 'bukan-angka']))
            ->assertRedirect(route('praktikums.create'))
            ->assertSessionHasErrors(['semester' => 'Semester harus berupa angka.']);
    }

    public function test_academic_period_must_be_ganjil(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);

        $this->actingAs($coordinator)
            ->from(route('praktikums.create'))
            ->post(route('praktikums.store'), $this->payload(['periode_akademik' => 'Tidak valid']))
            ->assertRedirect(route('praktikums.create'))
            ->assertSessionHasErrors(['periode_akademik' => 'Periode akademik yang tersedia saat ini hanya Ganjil.']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'kode_mk' => 'PRAK-101',
            'nama_praktikum' => 'Praktikum Basis Data',
            'semester' => 3,
            'periode_akademik' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createPraktikum(User $coordinator, array $overrides = []): Praktikum
    {
        return Praktikum::create([
            ...$this->payload(),
            ...$overrides,
            'koordinator_id' => $coordinator->id,
        ]);
    }
}
